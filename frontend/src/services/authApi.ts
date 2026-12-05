import { http } from './http'
import type { AuthUser, LoginResponse } from '@/types/auth'

export const authApi = {
  async login(email: string, password: string): Promise<LoginResponse['data']> {
    const { data } = await http.post<LoginResponse>('/auth/login', { email, password })

    return data.data
  },

  async me(): Promise<AuthUser> {
    const { data } = await http.get<{ data: AuthUser }>('/auth/me')

    return data.data
  },

  async logout(): Promise<void> {
    await http.post('/auth/logout')
  },
}