import { http } from './http'
import type { Paginated } from '@/types/api'
import type { Player, PlayerListParams } from '@/types/football'

export const playersApi = {
  async list({ search, teamId, position, page, perPage }: PlayerListParams = {}): Promise<
    Paginated<Player>
  > {
    const { data } = await http.get<Paginated<Player>>('/players', {
      params: {
        search: search || undefined,
        team_id: teamId,
        position: position || undefined,
        page,
        per_page: perPage,
      },
    })

    return data
  },
}
