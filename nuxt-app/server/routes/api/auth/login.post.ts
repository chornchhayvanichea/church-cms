import {
  AUTH_COOKIE,
  assertJsonRequest,
  authCookieOptions,
} from "~~/server/utils/authCookie";
import { assertTrustedOrigin } from "~~/server/utils/originGuard";

/**
 * Owns the auth cookie. The token is returned by Laravel but never reaches the
 * browser: it is stored HttpOnly here and re-attached by the proxy on each call.
 */
export default defineEventHandler(async (event) => {
  // Checked before the body is read or Laravel is called, so a rejected request
  // can never mint a token or set the cookie.
  assertTrustedOrigin(event);
  assertJsonRequest(event);

  const apiBase = (useRuntimeConfig(event).apiBase || "http://localhost:8000").replace(/\/+$/, "");
  const body = await readBody(event);

  const headers: Record<string, string> = {
    Accept: "application/json",
    "Content-Type": "application/json",
  };
  // Without this every user shares the throttle:5,1 budget under this server's
  // single IP. Same trusted source the proxy uses (socket address, never the
  // client's own header).
  const clientIp = getRequestIP(event);
  if (clientIp) headers["X-Forwarded-For"] = clientIp;

  const response = await fetch(`${apiBase}/api/login`, {
    method: "POST",
    headers,
    body: JSON.stringify(body ?? {}),
  });

  const payload = (await response.json().catch(() => ({}))) as {
    token?: string;
    message?: string;
    success?: boolean;
  };

  if (!response.ok || !payload.token) {
    // Return Laravel's error body as-is so the form keeps its existing shape.
    setResponseStatus(event, response.status);
    return payload;
  }

  setCookie(event, AUTH_COOKIE, payload.token, authCookieOptions(event));

  return { message: payload.message, success: true };
});
