declare module '#app' {
  interface PageMeta {
    /** UX-only guard; the API enforces admin access independently. */
    requiresAdmin?: boolean
  }
}

export {}
