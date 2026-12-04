// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({

  modules: ['@nuxt/eslint', '@nuxt/test-utils/module'],

  // The app is a client-side SPA that talks to the Laravel API with a bearer token.
  ssr: false,
  devtools: { enabled: true },

  app: {
    head: {
      title: 'Helpdesk',
      htmlAttrs: { lang: 'id' },
    },
  },

  css: ['~/assets/css/main.css'],

  runtimeConfig: {
    public: {
      // Override with NUXT_PUBLIC_API_BASE
      apiBase: 'http://localhost:8000/api/v1',
    },
  },

  devServer: {
    host: '0.0.0.0',
    port: 3000,
  },
  compatibilityDate: '2025-07-15',

  eslint: {
    config: { stylistic: true },
  },
})
