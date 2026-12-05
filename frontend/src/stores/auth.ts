import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { authApi } from '@/services/authApi'
import { tokenStorage } from '@/services/tokenStorage'
import { ability } from '@/plugins/casl'
import type { AuthUser } from '@/types/auth'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const initialized = ref(false)

  const isAuthenticated = computed(() => user.value !== null)

  function setUser(value: AuthUser | null): void {
    user.value = value
    ability.update(value?.permissions ?? [])
  }

  function clearSession(): void {
    tokenStorage.clear()
    setUser(null)
  }

  async function init(): Promise<void> {
    if (initialized.value) return
    initialized.value = true

    if (!tokenStorage.get()) return

    try {
      setUser(await authApi.me())
    } catch {
      clearSession()
    }
  }

  async function login(email: string, password: string): Promise<void> {
    const result = await authApi.login(email, password)
    tokenStorage.set(result.access_token)
    setUser(result.user)
  }

  async function logout(): Promise<void> {
    try {
      await authApi.logout()
    } finally {
      clearSession()
    }
  }

  return { user, isAuthenticated, init, login, logout, clearSession }
})