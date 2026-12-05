import { http } from './http'
import type { Paginated } from '@/types/api'
import type { User, UserListParams, UserPayload } from '@/types/user'

export const usersApi = {
  async list({ search, page, perPage }: UserListParams = {}): Promise<Paginated<User>> {
    const { data } = await http.get<Paginated<User>>('/users', {
      params: { search: search || undefined, page, per_page: perPage },
    })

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

  async updateStatus(id: number, isActive: boolean): Promise<User> {
    const { data } = await http.patch<{ data: User }>(`/users/${id}/status`, {
      is_active: isActive,
    })

    return data.data
  },
}
