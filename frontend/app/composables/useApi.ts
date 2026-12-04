/**
 * Pre-configured `$fetch` for the Laravel API: base URL, JSON accept header
 * and bearer token. A 401 sends the user back to the login page.
 */
export function useApi() {
  const config = useRuntimeConfig()

  return $fetch.create({
    baseURL: config.public.apiBase,
    headers: { Accept: 'application/json' },
    onRequest({ options }) {
      const token = localStorage.getItem('helpdesk_token')
      if (token) {
        options.headers.set('Authorization', `Bearer ${token}`)
      }
    },
    async onResponseError({ response }) {
      if (response.status === 401) {
        localStorage.removeItem('helpdesk_token')
        useState('auth-token').value = null
        useState('auth-user').value = null
        await navigateTo('/login')
      }
    },
  })
}
