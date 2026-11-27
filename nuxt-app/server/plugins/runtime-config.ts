// The axios interceptor in app/services/axios.ts runs after Nuxt's async
// context has unwound, where useRuntimeConfig() throws "instance unavailable".
// Resolve the private config once at startup instead, and expose it for that
// one call site. server/ and app/ share this value, so NUXT_API_BASE stays the
// single source of truth.
export default defineNitroPlugin(() => {
  (globalThis as Record<string, unknown>).__apiBase = useRuntimeConfig().apiBase;
});
