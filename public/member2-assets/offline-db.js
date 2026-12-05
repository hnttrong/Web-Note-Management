const ready=new Promise((resolve,reject)=>{const r=indexedDB.open('stillnote-integrated-v2',1);r.onupgradeneeded=()=>{r.result.createObjectStore('state');};r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error);});
async function operation(mode,fn){const db=await ready;return new Promise((resolve,reject)=>{const tx=db.transaction('state',mode);const req=fn(tx.objectStore('state'));tx.oncomplete=()=>resolve(req.result);tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error);});}
export const load=key=>operation('readonly',s=>s.get(key));
export const store=(key,value)=>operation('readwrite',s=>s.put(value,key));
export const clear=()=>operation('readwrite',s=>s.clear());
