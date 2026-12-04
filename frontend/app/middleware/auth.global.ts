/**
 * Client-side route guard. This only improves UX: every permission is also
 * enforced by the API, which is the real security boundary.
 */
export default defineNuxtRouteMiddleware(async (to) => {
  const { isAuthenticated, user, fetchUser, isAdmin } = useAuth()

  if (to.path === '/login') {
    return isAuthenticated.value ? navigateTo('/') : undefined
  }

  if (!isAuthenticated.value) {
    return navigateTo('/login')
  }

  if (!user.value) {
    await fetchUser()
    if (!user.value) return navigateTo('/login')
  }

  if (to.meta.requiresAdmin && !isAdmin.value) {
    return navigateTo('/')
  }
})
