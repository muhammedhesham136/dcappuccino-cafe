import { json, makeToken, isLoggedIn, sessionCookie, sha256, safeEqual, sameOrigin } from "./_lib.js";

// GET /api/login  -> { ok: true } when the visitor already has a valid session
export async function onRequestGet({ request, env }) {
  return (await isLoggedIn(request, env)) ? json({ ok: true }) : json({ ok: false }, 401);
}

// POST /api/login  { password }
export async function onRequestPost({ request, env }) {
  if (!sameOrigin(request)) return json({ error: "bad origin" }, 403);
  if (!env.ADMIN_PASSWORD) return json({ error: "ADMIN_PASSWORD is not set on the server" }, 500);

  let body = {};
  try { body = await request.json(); } catch { /* fall through to the failure path */ }
  const given = typeof body.password === "string" ? body.password : "";

  const ok = safeEqual(await sha256(given), await sha256(env.ADMIN_PASSWORD));
  if (!ok) {
    await new Promise((r) => setTimeout(r, 800)); // slow down guessing
    return json({ error: "wrong password" }, 401);
  }
  return json({ ok: true }, 200, { "Set-Cookie": sessionCookie(await makeToken(env)) });
}
