import { http } from './http'
import type { Paginated, Role, User, UserPayload } from '@/types/user'

export interface ListUsersParams {
  page?: number
  per_page?: number
  search?: string
}

export const usersApi = {
  async list(params: ListUsersParams = {}): Promise<Paginated<User>> {
    const { data } = await http.get<Paginated<User>>('/users', { params })
    return data
  },

  async create(payload: UserPayload): Promise<User> {
    const { data } = await http.post<{ data: User }>('/users', payload)
    return data.data
  },

  async update(id: number, payload: Partial<UserPayload>): Promise<User> {
    const { data } = await http.put<{ data: User }>(`/users/${id}`, payload)
    return data.data
  },

  async setStatus(id: number, isActive: boolean): Promise<User> {
    const { data } = await http.patch<{ data: User }>(`/users/${id}/status`, {
      is_active: isActive,
    })
    return data.data
  },

  async roles(): Promise<Role[]> {
    const { data } = await http.get<{ data: Role[] }>('/roles')
    return data.data
  },
}