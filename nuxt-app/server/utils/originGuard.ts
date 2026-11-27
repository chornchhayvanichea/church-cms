import type { H3Event } from "h3";

/**
 * Origins allowed to make browser calls to this app. The first entry is the
 * canonical frontend; the rest exist so `nuxt dev` on any port keeps working.
 * NUXT_FRONTEND_ORIGIN overrides the first entry in deployment.
 */
export function allowedOrigins(event: H3Event): string[] {
  const configured = useRuntimeConfig(event).frontendOrigin as string | undefined;
  const devOrigins = [
    "http://localhost:3000",
    "http://127.0.0.1:3000",
    "http://localhost:3001",
    "http://127.0.0.1:3001",
  ];
  return configured ? [configured, ...devOrigins] : devOrigins;
}

/** Exact match only: a lookalike host or a different scheme must not pass. */
export function isTrustedOrigin(origin: string | undefined, allowed: string[]): boolean {
  if (!origin) return false;
  return allowed.includes(origin.replace(/\/+$/, ""));
}

/**
 * Cross-origin writes are the CSRF risk: SameSite=Lax still lets a cross-site
 * HTML form POST through, and CORS only guards fetch/XHR. So a state-changing
 * request must name an allowed Origin. A missing Origin is rejected too — the
 * only callers that omit it are non-browser ones we do not need to serve.
 */
export function assertTrustedOrigin(event: H3Event): void {
  if (!isTrustedOrigin(getRequestHeader(event, "origin"), allowedOrigins(event))) {
    throw createError({ statusCode: 403, statusMessage: "Cross-origin request rejected" });
  }
}
