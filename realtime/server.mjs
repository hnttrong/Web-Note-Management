import { createServer } from 'node:http';
import { createHmac, timingSafeEqual } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { WebSocketServer, WebSocket } from 'ws';

// Only read the realtime settings from the Laravel env when running beside it.
function localSetting(key) {
    try {
        const text=readFileSync(new URL('../.env',import.meta.url),'utf8');
        const m=text.match(new RegExp('^'+key+'\\s*=\\s*(.*)$','m'));
        return m ? m[1].trim().replace(/^(["'])(.*)\1$/,'$2') : '';
    } catch { return ''; }
}
const SECRET=process.env.WS_SECRET||process.env.REALTIME_SECRET||localSetting('REALTIME_SECRET');
const PORT=Number(process.env.PORT||process.env.WS_PORT||6001);
const ORIGIN=process.env.WS_ORIGIN||localSetting('REALTIME_ORIGIN')||'';
const UUID=/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
if(!SECRET||SECRET.length<32) { console.error('Cần cấu hình REALTIME_SECRET (ít nhất 32 ký tự).'); process.exit(1); }
const rooms=new Map();
const server=createServer((req,res)=>{
    if(req.url==='/health'){res.writeHead(200,{'Content-Type':'application/json','Cache-Control':'no-store'});res.end(JSON.stringify({status:'ok',service:'stillnote-realtime'}));}
    else {res.writeHead(404);res.end();}
});
const wss=new WebSocketServer({noServer:true,maxPayload:4096,perMessageDeflate:false});
server.on('upgrade',(req,socket,head)=>{
    const path=(req.url||'').split('?')[0];
    if(!['/','/ws'].includes(path)||(ORIGIN&&req.headers.origin!==ORIGIN)){socket.write('HTTP/1.1 403 Forbidden\r\nConnection: close\r\n\r\n');socket.destroy();return;}
    wss.handleUpgrade(req,socket,head,ws=>wss.emit('connection',ws,req));
});
function ticket(value,requested){
    if(typeof value!=='string'||typeof requested!=='string'||!UUID.test(requested))return null;
    const pieces=value.split('.');if(pieces.length!==2||!(/^[a-f0-9]{64}$/i.test(pieces[1])))return null;
    const [encoded,sig]=pieces;
    const expected=createHmac('sha256',SECRET).update(encoded).digest();
    if(!timingSafeEqual(expected,Buffer.from(sig,'hex')))return null;
    try{const p=JSON.parse(Buffer.from(encoded,'base64url').toString('utf8'));
        if(p.noteId!==requested||!Number.isInteger(p.userId)||p.userId<1||!['owner','edit','view'].includes(p.role)||!Number.isInteger(p.exp)||p.exp<=Date.now()/1000||p.exp>Date.now()/1000+240)return null;
        return p;
    }catch{return null;}
}
const send=(ws,data)=>{if(ws.readyState===WebSocket.OPEN)ws.send(JSON.stringify(data));};
function presence(id){const room=rooms.get(id);if(!room)return;const count=new Set([...room].filter(c=>c.identity?.exp>Date.now()/1000).map(c=>c.identity.userId)).size;for(const peer of room)send(peer,{type:'presence',count});}
function leave(ws){const id=ws.identity?.noteId;if(!id)return;const room=rooms.get(id);room?.delete(ws);if(!room?.size)rooms.delete(id);else presence(id);ws.identity=null;}
wss.on('connection',ws=>{
    ws.alive=true;ws.lastChange=0;
    const joinTimeout=setTimeout(()=>{if(!ws.identity)ws.close(1008,'Ticket required');},10000);
    let expires;
    ws.on('pong',()=>{ws.alive=true;});
    ws.on('message',(raw,isBinary)=>{
        if(isBinary)return;
        let msg;try{msg=JSON.parse(raw.toString());}catch{return;}
        if(!msg||typeof msg!=='object')return;
        if(msg.type==='join'){
            if(ws.identity){ws.close(1008,'Already joined');return;}
            const identity=ticket(msg.ticket,msg.noteId);
            if(!identity){ws.close(1008,'Unauthorized');return;}
            clearTimeout(joinTimeout);ws.identity=identity;
            if(!rooms.has(identity.noteId))rooms.set(identity.noteId,new Set());
            rooms.get(identity.noteId).add(ws);
            expires=setTimeout(()=>ws.close(1000,'Renew ticket'),Math.max(100,identity.exp*1000-Date.now()));
            send(ws,{type:'joined'});presence(identity.noteId);return;
        }
        const identity=ws.identity;
        if(!identity||identity.exp<=Date.now()/1000)return;
        if(msg.type==='changed'&&identity.role!=='view'&&Date.now()-ws.lastChange>=200){
            ws.lastChange=Date.now();
            // No content or user data is sent. Recipients fetch via Laravel, which rechecks permissions.
            for(const peer of rooms.get(identity.noteId)||[])if(peer!==ws)send(peer,{type:'changed'});
        }
    });
    ws.on('close',()=>{clearTimeout(joinTimeout);clearTimeout(expires);leave(ws);});
    ws.on('error',()=>{ws.terminate();});
});
const heartbeat=setInterval(()=>{for(const ws of wss.clients){if(!ws.alive){ws.terminate();continue;}ws.alive=false;ws.ping();}},30000);
wss.on('close',()=>clearInterval(heartbeat));
server.listen(PORT,process.env.WS_HOST||'0.0.0.0',()=>console.log('Stillnote WebSocket listening on '+server.address().port));
