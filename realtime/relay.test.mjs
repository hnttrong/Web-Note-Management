import { test, before, after } from "node:test";
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { createHmac, randomBytes, randomUUID } from "node:crypto";
import { once } from "node:events";
import WebSocket from "ws";
const secret = randomBytes(32).toString("hex"),
  origin = "https://stillnote.id.vn";
const note = randomUUID(),
  other = randomUUID();
let server,
  url,
  clients = [];
before(async () => {
  server = spawn(process.execPath, ["server.mjs"], {
    cwd: new URL(".", import.meta.url),
    env: { ...process.env, PORT: "0", WS_SECRET: secret, WS_ORIGIN: origin },
    stdio: ["ignore", "pipe", "pipe"],
  });
  const output = await new Promise((res, rej) => {
    let t = setTimeout(() => rej(new Error("Server startup timeout")), 3000);
    server.stdout.on("data", (d) => {
      const m = d.toString().match(/listening on (\d+)/);
      if (m) {
        clearTimeout(t);
        res(m[1]);
      }
    });
    server.on("exit", (code) => {
      clearTimeout(t);
      rej(new Error("Exit " + code));
    });
  });
  url = "ws://127.0.0.1:" + output + "/ws";
});
after(async () => {
  for (const c of clients) c.terminate();
  if (server && !server.killed) {
    server.kill();
    await once(server, "exit");
  }
});
function signed(
  noteId,
  role,
  userId = 1,
  exp = Math.floor(Date.now() / 1000) + 120,
) {
  const data = Buffer.from(
    JSON.stringify({ noteId, role, userId, exp }),
  ).toString("base64url");
  return data + "." + createHmac("sha256", secret).update(data).digest("hex");
}
async function connect(noteId, role, userId) {
    const c = new WebSocket(url, { origin });
    clients.push(c);
    await once(c, 'open');

    const joined = next(c, 'joined');
    const initialPresence = next(c, 'presence');

    c.send(JSON.stringify({
        type: 'join',
        noteId,
        ticket: signed(noteId, role, userId)
    }));

    assert.deepEqual(await joined, { type: 'joined' });
    await initialPresence;
    return c;
}
const pause = (ms) => new Promise((r) => setTimeout(r, ms));
test("health endpoint", async () => {
  const r = await fetch(url.replace("ws:", "http:").replace("/ws", "/health"));
  assert.equal(r.status, 200);
  assert.equal((await r.json()).status, "ok");
});
test("UUID room, editor to owner, no content payload, isolation, view cannot send", async () => {
  const a = await connect(note, "owner", 1),
    b = await connect(note, "edit", 2),
    viewer = await connect(note, "view", 3),
    unrelated = await connect(other, "edit", 4);
  let outside = 0,
    forbidden = 0;
  unrelated.on("message", (d) => {
    if (JSON.parse(d).type === "changed") outside++;
  });
  a.on("message", (d) => {
    if (JSON.parse(d).type === "changed") forbidden++;
  });
  const peer = next(b, "changed"),
    read = next(viewer, "changed");
  a.send(JSON.stringify({ type: "changed", content: "not sent" }));
  assert.deepEqual(await peer, { type: "changed" });
  assert.deepEqual(await read, { type: "changed" });
  viewer.send(JSON.stringify({ type: "changed" }));
  await pause(300);
  assert.equal(forbidden, 0);
  assert.equal(outside, 0);
  const reply = next(a, "changed");
  b.send(JSON.stringify({ type: "changed" }));
  assert.deepEqual(await reply, { type: "changed" });
  assert.equal(outside, 0);
});
for (const [name, ticket] of [
  ["forged", "a." + "a".repeat(64)],
  ["other room", signed(other, "edit")],
  ["expired", signed(note, "edit", 1, Math.floor(Date.now() / 1000) - 5)],
])
  test("reject " + name, async () => {
    const c = new WebSocket(url, { origin });
    clients.push(c);
    await once(c, "open");
    const closed = once(c, "close");
    c.send(JSON.stringify({ type: "join", noteId: note, ticket }));
    assert.equal((await closed)[0], 1008);
  });
test("reject foreign browser origin", async () => {
  const c = new WebSocket(url, { origin: "https://not-stillnote.invalid" });
  clients.push(c);
  const [e] = await once(c, "error");
  assert.match(e.message, /403/);
});

function next(c, type) {
  return new Promise((resolve, reject) => {
    const timeout = setTimeout(() => {
      c.off("message", on);
      reject(new Error("Missing " + type));
    }, 3000);
    function on(raw) {
      const d = JSON.parse(raw);
      if (d.type === type) {
        clearTimeout(timeout);
        c.off("message", on);
        resolve(d);
      }
    }
    c.on("message", on);
  });
}
test("presence counts distinct users and stays within a note", async () => {
  const room = randomUUID();
  const a = await connect(room, "owner", 1);
  const incoming = next(a, "presence");
  const b = await connect(room, "edit", 2);
  assert.equal((await incoming).count, 2);
  const repeated = next(a, "presence");
  const b2 = await connect(room, "edit", 2);
  assert.equal((await repeated).count, 2);
  const leaving = next(a, "presence");
  b2.close();
  assert.equal((await leaving).count, 2);
  const last = next(a, "presence");
  b.close();
  assert.equal((await last).count, 1);
});
