import { http } from './http'
import type { Competition } from '@/types/football'

export const competitionsApi = {
  async list(): Promise<Competition[]> {
    const { data } = await http.get<{ data: Competition[] }>('/competitions')

    return data.data
  },

  async get(identifier: string): Promise<Competition> {
    const { data } = await http.get<{ data: Competition }>(
      `/competitions/${encodeURIComponent(identifier)}`,
      { timeout: 60000 },
    )

    return data.data
  },
}
