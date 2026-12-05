export interface Competition {
  id: number
  external_id: number
  code: string | null
  name: string
  type: string | null
  emblem: string | null
  area_name: string | null
  teams_synced_at: string | null
  teams_count?: number
  teams?: Team[]
}

export interface Team {
  id: number
  external_id: number
  name: string
  short_name: string | null
  tla: string | null
  crest: string | null
  venue: string | null
  founded: number | null
  club_colors: string | null
  website: string | null
  players_count?: number
  players?: Player[]
  competitions?: Competition[]
}

export interface Player {
  id: number
  external_id: number
  name: string
  position: string | null
  shirt_number: number | null
  nationality: string | null
  date_of_birth: string | null
  team?: Team
}

export interface TeamListParams {
  search?: string
  competitionId?: number
  page?: number
  perPage?: number
}

export interface PlayerListParams {
  search?: string
  teamId?: number
  position?: string
  page?: number
  perPage?: number
}
