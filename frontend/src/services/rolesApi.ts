import { http } from './http'
import type { Role } from '@/types/user'

export const rolesApi = {
  async list(): Promise<Role[]> {
    const { data } = await http.get<{ data: Role[] }>('/roles')

    return data.data
  },
}
