import { json, isLoggedIn, cleanMenu, sameOrigin } from "./_lib.js";

// GET /api/menu  (public)  -> the saved menu, or the bundled menu.json until the first save
export async function onRequestGet({ request, env }) {
  if (env.MENU) {
    const saved = await env.MENU.get("menu");
    if (saved) {
      return new Response(saved, {
        headers: { "Content-Type": "application/json; charset=utf-8", "Cache-Control": "public, max-age=15" },
      });
    }
  }
  return env.ASSETS.fetch(new URL("/menu.json", request.url));
}

// PUT /api/menu  (admin only)  -> validate, keep the previous version as a backup, save
export async function onRequestPut({ request, env }) {
  if (!sameOrigin(request)) return json({ error: "bad origin" }, 403);
  if (!(await isLoggedIn(request, env))) return json({ error: "not logged in" }, 401);
  if (!env.MENU) return json({ error: "KV namespace MENU is not bound to this project" }, 500);

  let body;
  try { body = await request.json(); } catch { return json({ error: "invalid JSON" }, 400); }
  const menu = cleanMenu(body);
  if (!menu) return json({ error: "menu data is invalid or too large" }, 400);

  const previous = await env.MENU.get("menu");
  if (previous) await env.MENU.put("menu_backup", previous);
  await env.MENU.put("menu", JSON.stringify(menu));
  return json({ ok: true, savedAt: new Date().toISOString() });
}
