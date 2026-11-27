import type { H3Event } from "h3";

export const AUTH_COOKIE = "auth_token";

// Must match sanctum.expiration (10080 minutes); the cookie should never outlive
// the token it carries.
const AUTH_MAX_AGE_SECONDS = 60 * 60 * 24 * 7;

/**
 * The Sanctum token lives in an HttpOnly cookie so page scripts (and any XSS)
 * cannot read it. SameSite=Lax keeps it off cross-site requests; Secure follows
 * the actual request protocol so local http dev still works. Path is /api
 * because that is the only place the proxy reads it.
 */
export function authCookieOptions(event: H3Event) {
  return {
    httpOnly: true,
    sameSite: "lax" as const,
    secure: getRequestProtocol(event) === "https",
    path: "/api",
    maxAge: AUTH_MAX_AGE_SECONDS,
  };
}

/**
 * Reject anything that is not a JSON POST. A cross-site HTML form can only send
 * urlencoded/multipart, and it is a top-level navigation, so SameSite does not
 * stop it — the content type is what distinguishes a real login.
 */
export function assertJsonRequest(event: H3Event): void {
  const contentType = (getRequestHeader(event, "content-type") ?? "").toLowerCase();

  if (!contentType.startsWith("application/json")) {
    throw createError({ statusCode: 415, statusMessage: "Content-Type must be application/json" });
  }
}

