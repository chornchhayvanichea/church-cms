import { AUTH_COOKIE, authCookieOptions } from "~~/server/utils/authCookie";
import { assertTrustedOrigin } from "~~/server/utils/originGuard";

/**
 * Revokes the token server-side, then clears the cookie. The cookie is cleared
 * even if Laravel rejects the token: an expired token must not stay in the jar.
 */
export default defineEventHandler(async (event) => {
  assertTrustedOrigin(event);

  const token = getCookie(event, AUTH_COOKIE);

  if (token) {
    const apiBase = (useRuntimeConfig(event).apiBase || "http://localhost:8000").replace(/\/+$/, "");

    await fetch(`${apiBase}/api/logout`, {
      method: "POST",
      headers: { Accept: "application/json", Authorization: `Bearer ${token}` },
    }).catch(() => undefined);
  }

  setCookie(event, AUTH_COOKIE, "", { ...authCookieOptions(event), maxAge: 0 });

  return { message: "user has logged out successfully!" };
});
