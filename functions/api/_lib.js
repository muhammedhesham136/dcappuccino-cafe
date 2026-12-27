// Shared helpers for the admin API (Cloudflare Pages Functions).
// Secrets live in Cloudflare environment variables, never in this repo:
//   ADMIN_PASSWORD  (required)  the owner's login password
//   SESSION_SECRET  (optional)  extra secret for signing login cookies

const enc = new TextEncoder();
const COOKIE = "dc_admin";
const SESSION_MS = 12 * 60 * 60 * 1000;

const toHex = (buf) => [...new Uint8Array(buf)].map((b) => b.toString(16).padStart(2, "0")).join("");

async function hmac(secret, data) {
  const key = await crypto.subtle.importKey("raw", enc.encode(secret), { name: "HMAC", hash: "SHA-256" }, false, ["sign"]);
  return toHex(await crypto.subtle.sign("HMAC", key, enc.encode(data)));
}

export async function sha256(text) {
  return toHex(await crypto.subtle.digest("SHA-256", enc.encode(text)));
}

// Compare two equal-length hex strings without leaking where they differ.
export function safeEqual(a, b) {
  if (a.length !== b.length) return false;
  let diff = 0;
  for (let i = 0; i < a.length; i++) diff |= a.charCodeAt(i) ^ b.charCodeAt(i);
  return diff === 0;
}

const secretFor = (env) => `${env.SESSION_SECRET || ""}|${env.ADMIN_PASSWORD || ""}`;

export async function makeToken(env) {
  const exp = String(Date.now() + SESSION_MS);
  return `${exp}.${await hmac(secretFor(env), exp)}`;
}

export async function isLoggedIn(request, env) {
  return true; // password removed on request: /admin is open to anyone who has the link
  // eslint-disable-next-line no-unreachable
  const raw = (request.headers.get("Cookie") || "").split(/;\s*/).find((c) => c.startsWith(COOKIE + "="));
  if (!raw) return false;
  const [exp, sig] = raw.slice(COOKIE.length + 1).split(".");
  if (!exp || !sig || Number(exp) < Date.now()) return false;
  return safeEqual(sig, await hmac(secretFor(env), exp));
}

export const sessionCookie = (token) =>
  `${COOKIE}=${token}; Path=/; HttpOnly; Secure; SameSite=Strict; Max-Age=${SESSION_MS / 1000}`;
export const clearCookie = () => `${COOKIE}=; Path=/; HttpOnly; Secure; SameSite=Strict; Max-Age=0`;

export const json = (data, status = 200, headers = {}) =>
  new Response(JSON.stringify(data), {
    status,
    headers: { "Content-Type": "application/json; charset=utf-8", "Cache-Control": "no-store", ...headers },
  });

// Reject cross-site writes: the Origin header must match this site.
export function sameOrigin(request) {
  const origin = request.headers.get("Origin");
  return !origin || new URL(origin).host === new URL(request.url).host;
}

const str = (v, max) => typeof v === "string" && v.length <= max;

// Validate and normalise a menu document before it is stored.
export function cleanMenu(input) {
  if (!input || !Array.isArray(input.categories) || input.categories.length < 1 || input.categories.length > 30) return null;
  let total = 0;
  const categories = [];
  const keys = new Set();
  for (const c of input.categories) {
    if (!c || !str(c.key, 40) || !/^[a-z0-9_-]+$/i.test(c.key) || keys.has(c.key)) return null;
    keys.add(c.key);
    if (!c.name || !str(c.name.en, 80) || !str(c.name.ar, 80)) return null;
    if (!str(c.img, 120) || !/^images\/[\w.\-]+$/.test(c.img)) return null;
    if (!Array.isArray(c.items) || c.items.length > 60) return null;
    const items = [];
    for (const i of c.items) {
      total++;
      if (!i || !str(i.id, 40) || !i.en || !i.ar) return null;
      if (!str(i.en.name, 120) || !str(i.en.desc || "", 400) || !str(i.ar.name, 120) || !str(i.ar.desc || "", 400)) return null;
      let price = null;
      if (i.price !== null && i.price !== undefined && i.price !== "") {
        price = Number(i.price);
        if (!Number.isFinite(price) || price < 0 || price > 100000) return null;
      }
      const row = {
        id: i.id,
        en: { name: i.en.name.trim(), desc: (i.en.desc || "").trim() },
        ar: { name: i.ar.name.trim(), desc: (i.ar.desc || "").trim() },
        price,
        fav: !!i.fav,
        hidden: !!i.hidden,
      };
      // optional photo of the item
      if (i.img) {
        if (!str(i.img, 120) || !/^images\/(uploads\/)?[\w.\-]+$/.test(i.img)) return null;
        row.img = i.img;
      }
      items.push(row);
    }
    categories.push({ key: c.key, name: { en: c.name.en.trim(), ar: c.name.ar.trim() }, img: c.img, items });
  }
  if (total > 300) return null;
  const cur = input.currency || {};
  // Photos the owner may pick from (files that already exist in /images).
  const images = Array.isArray(input.images)
    ? [...new Set(input.images.filter((p) => str(p, 120) && /^images\/[\w.\-]+$/.test(p)))].slice(0, 100)
    : [];
  return {
    version: 1,
    images,
    currency: { en: str(cur.en, 12) && cur.en ? cur.en : "EGP", ar: str(cur.ar, 12) && cur.ar ? cur.ar : "جنيه" },
    categories,
  };
}
