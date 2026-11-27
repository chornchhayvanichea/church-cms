// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: "2025-07-15",
  css: ["~/assets/css/main.css"],
  devtools: { enabled: true },
  modules: [
    "@nuxt/eslint",
    "@nuxt/ui",
    "@nuxt/icon",
    "@nuxtjs/color-mode",
    "@pinia/nuxt",
    "nuxt-music-flow",
  ],
  colorMode: {
    preference: "light", // Sets the default theme to light mode
    // cookie, not localStorage: the server can read it, so it renders the saved
    // theme. With localStorage every SSR response was light and the client had to
    // repair it after load, which is what made dark mode flip back to white.
    storage: "cookie",
  },
  runtimeConfig: {
    // Private (server-only). The public API host, used by SSR and by the proxy.
    // Set NUXT_API_BASE in the deploy environment; the default keeps local dev working.
    apiBase: "http://localhost:8000",
    // The canonical browser origin allowed to make write requests through this
    // proxy. Set NUXT_FRONTEND_ORIGIN in production (e.g. the Vercel URL).
    frontendOrigin: "http://localhost:3000",
  },
  vite: {
    optimizeDeps: {
      include: [
        "@nuxt/ui > prosemirror-state",
        "@nuxt/ui > prosemirror-transform",
        "@nuxt/ui > prosemirror-model",
        "@nuxt/ui > prosemirror-view",
        "@nuxt/ui > prosemirror-gapcursor",
      ],
    },
  },
});
