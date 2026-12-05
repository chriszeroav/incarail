import { http } from './http'
import type { Paginated } from '@/types/api'
import type { Team, TeamListParams } from '@/types/football'

export const teamsApi = {
  async list({ search, competitionId, page, perPage }: TeamListParams = {}): Promise<
    Paginated<Team>
  > {
    const { data } = await http.get<Paginated<Team>>('/team', {
      params: {
        search: search || undefined,
        competition_id: competitionId,
        page,
        per_page: perPage,
      },
    })

    return data
  },

  async get(id: number): Promise<Team> {
    const { data } = await http.get<{ data: Team }>(`/team/${id}`)

    return data.data
  },
}
