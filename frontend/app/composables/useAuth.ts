import type { Resource, User } from '~/types/api'

export const TOKEN_KEY = 'helpdesk_token'

/**
 * Authentication state. The API token is persisted so the session survives
 * page reloads.
 */
export function useAuth() {
  const config = useRuntimeConfig()
  const token = useState<string | null>('auth-token', () => localStorage.getItem(TOKEN_KEY))
  const user = useState<User | null>('auth-user', () => null)

  const isAuthenticated = computed(() => !!token.value)
  const isStaff = computed(() => user.value?.role === 'agent' || user.value?.role === 'admin')
  const isAdmin = computed(() => user.value?.role === 'admin')

  async function login(email: string, password: string): Promise<void> {
    const response = await $fetch<Resource<{ token: string, user: User }>>('/auth/login', {
      baseURL: config.public.apiBase,
      method: 'POST',
      body: { email, password },
      headers: { Accept: 'application/json' },
    })
    localStorage.setItem(TOKEN_KEY, response.data.token)
    token.value = response.data.token
    user.value = response.data.user
  }

  async function fetchUser(): Promise<User | null> {
    if (!token.value) return null
    try {
      const response = await useApi()<Resource<User>>('/auth/me')
      user.value = response.data
    }
    catch {
      clear()
    }
    return user.value
  }

  async function logout(): Promise<void> {
    clear()
    await navigateTo('/login')
  }

  function clear(): void {
    localStorage.removeItem(TOKEN_KEY)
    token.value = null
    user.value = null
  }

  return { token, user, isAuthenticated, isStaff, isAdmin, login, logout, fetchUser, clear }
}
