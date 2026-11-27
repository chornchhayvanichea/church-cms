import axios from "axios";

// The browser and the Nuxt server need different bases:
//  - browser: no base, so /api/** stays same-origin and lands on our proxy.
//    The proxy is what attaches the Bearer token; the browser never holds it.
//  - server (SSR): the absolute API URL. Node's axios cannot resolve a relative
//    base, and SSR has no user token to forward anyway (public data only).
//
// The SSR value is published by server/plugins/runtime-config.ts: a request
// interceptor cannot call useRuntimeConfig(), because it runs after Nuxt's
// async context has unwound.
export const api = axios.create({
  headers: {
    Accept: "application/json",
  },
});

api.interceptors.request.use((config) => {
  if (import.meta.server) {
    config.baseURL =
      (globalThis as Record<string, unknown>).__apiBase as string;
  }
  return config;
});

// An expired or revoked token means the session is over: hard-navigate to login
// so no stale authenticated UI survives. A full reload also drops the cached
// user, which is simpler than poking the store from a module it imports.
api.interceptors.response.use(undefined, (error) => {
  if (
    error?.response?.status === 401 &&
    import.meta.client &&
    window.location.pathname !== "/auth/login"
  ) {
    window.location.assign("/auth/login");
  }
  return Promise.reject(error);
});
