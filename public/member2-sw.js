const CACHE='stillnote-laravel-shell-v2';
const ASSETS=['/member2-assets/bootstrap.min.css','/member2-assets/style.css','/member2-assets/app.js','/member2-assets/offline-db.js','/member2-assets/manifest.json','/member2-assets/icon.svg'];
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(['/member2-shell',...ASSETS])).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('stillnote-laravel-shell-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{const r=e.request,u=new URL(r.url);if(r.method!=='GET'||u.origin!==self.location.origin)return;if(r.mode==='navigate'&&['/','/home','/member2'].includes(u.pathname)){e.respondWith(fetch(r).catch(()=>caches.match('/member2-shell')));return;}if(ASSETS.includes(u.pathname))e.respondWith(caches.match(r).then(c=>c||fetch(r)));});
