import axios, { type AxiosError } from 'axios'
import { tokenStorage } from './tokenStorage'

const SESSION_ENDPOINTS = ['/auth/login', '/auth/me']

export const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
  timeout: 15000,
})

http.interceptors.request.use((config) => {
  const token = tokenStorage.get()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

http.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    const url = error.config?.url ?? ''
    const isSessionEndpoint = SESSION_ENDPOINTS.some((endpoint) => url.includes(endpoint))

    if (error.response?.status === 401 && !isSessionEndpoint) {
      const [{ useAuthStore }, { default: router }] = await Promise.all([
        import('@/stores/auth'),
        import('@/router'),
      ])

      useAuthStore().clearSession()

      if (router.currentRoute.value.name !== 'login') {
        await router.push({
          name: 'login',
          query: { reason: 'expired', redirect: router.currentRoute.value.fullPath },
        })
      }
    }

    return Promise.reject(error)
  },
)