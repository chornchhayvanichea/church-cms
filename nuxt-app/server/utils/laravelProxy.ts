import type { H3Event } from "h3";
import { AUTH_COOKIE } from "~~/server/utils/authCookie";
import { assertTrustedOrigin } from "~~/server/utils/originGuard";

const WRITE_METHODS = new Set(["POST", "PUT", "PATCH", "DELETE"]);

// Headers we must not relay: hop-by-hop ones, and lengths/encoding that fetch
// recomputes for the body it actually sends back.
const DROP_REQUEST_HEADERS = new Set([
  "host",
  "connection",
  "content-length",
  "accept-encoding",
  "transfer-encoding",
  "keep-alive",
  "upgrade",
  "proxy-authorization",
  "proxy-connection",
  "te",
  "trailer",
  // Always replaced by the trusted Bearer below; a relayed value must never get
  // a chance to stand in for it.
  "authorization",
  // The token is injected as Bearer below. The browser's cookies (including the
  // Nuxt auth cookie itself) are never a credential Laravel should see.
  "cookie",
  // Client-controlled: relaying it would let a caller pick its own throttle
  // identity, because Laravel trusts proxies. The proxy IP is used instead.
  "x-forwarded-for",
]);

const DROP_RESPONSE_HEADERS = new Set([
  "content-encoding",
  "content-length",
  "transfer-encoding",
  "connection",
  "keep-alive",
  "set-cookie",
  // A redirect would point at the Laravel host, which is exactly what this
  // proxy exists to keep out of the browser.
  "location",
]);

/**
 * Forward the current request to Laravel and relay the response.
 *
 * Laravel keeps its own paths, so the incoming path can be appended to the
 * backend URL unchanged. The auth cookie is re-attached as a Bearer token here;
 * the browser never sends the token itself.
 */
export async function proxyToLaravel(event: H3Event) {
  const apiBase = (useRuntimeConfig(event).apiBase || "http://localhost:8000").replace(/\/+$/, "");
  const target = new URL(apiBase + event.path);

  const method = event.method.toUpperCase();

  // Writes need a trusted Origin: SameSite=Lax and CORS both leave gaps.
  if (WRITE_METHODS.has(method)) assertTrustedOrigin(event);

  const headers: Record<string, string> = {};
  for (const [key, value] of Object.entries(getRequestHeaders(event))) {
    if (value === undefined || DROP_REQUEST_HEADERS.has(key.toLowerCase())) continue;
    headers[key] = Array.isArray(value) ? value.join(", ") : String(value);
  }

  const token = getCookie(event, AUTH_COOKIE);
  if (token) headers.authorization = `Bearer ${token}`;

  // Origin/Referer are relayed from the browser untouched: rewriting them to the
  // proxy's own host erased the one signal Laravel needs to spot a cross-site
  // request. Only the forwarding hints are ours to set.
  headers["x-forwarded-host"] = getRequestHost(event);
  headers["x-forwarded-proto"] = getRequestProtocol(event);

  const clientIp = getRequestIP(event);
  if (clientIp) headers["x-forwarded-for"] = clientIp;

  // Raw bytes: multipart uploads must reach Laravel exactly as sent.
  const raw = method === "GET" || method === "HEAD" ? undefined : await readRawBody(event, false);
  // cast: h3 types it as string | undefined; Buffer is valid at runtime
  const body = raw as unknown as BodyInit | undefined;

  const response = await fetch(target, { method, headers, body, redirect: "manual" });

  setResponseStatus(event, response.status);

  response.headers.forEach((value, key) => {
    if (!DROP_RESPONSE_HEADERS.has(key.toLowerCase())) {
      setResponseHeader(event, key, value);
    }
  });

  // Set-Cookie must be relayed individually: a plain header copy collapses them
  // into one. Laravel may also set Domain to the API host, and a cookie carrying
  // that Domain is rejected by the browser on the Vercel origin.
  const cookies = response.headers.getSetCookie?.() ?? [];
  if (cookies.length) {
    setResponseHeader(event, "set-cookie", cookies.map(stripCookieDomain));
  }

  if (method === "HEAD" || response.status === 204 || response.status === 304) {
    return "";
  }

  return Buffer.from(await response.arrayBuffer());
}

/** Drop the Domain attribute so the cookie becomes host-only for this origin. */
const stripCookieDomain = (cookie: string) => cookie.replace(/;\s*domain=[^;]*/gi, "");
