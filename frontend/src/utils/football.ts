import type { Competition } from '@/types/football'

const POSITION_LABELS: Record<string, string> = {
  Goalkeeper: 'Portero',
  Defence: 'Defensa',
  Midfield: 'Centrocampista',
  Offence: 'Delantero',
}

const COMPETITION_TYPE_LABELS: Record<string, string> = {
  LEAGUE: 'Liga',
  CUP: 'Copa',
  PLAYOFFS: 'Playoffs',
}

export const POSITIONS = Object.keys(POSITION_LABELS)

export function positionLabel(position: string | null): string {
  if (!position) return '—'

  return POSITION_LABELS[position] ?? position
}

export function competitionTypeLabel(type: string | null): string | null {
  if (!type) return null

  return COMPETITION_TYPE_LABELS[type] ?? type
}

export function competitionIdentifier(competition: Competition): string {
  return competition.code ?? String(competition.external_id)
}

export function ageFrom(dateOfBirth: string | null): number | null {
  if (!dateOfBirth) return null

  const [year, month, day] = dateOfBirth.split('-').map(Number)
  if (!year || !month || !day) return null

  const today = new Date()
  const age = today.getFullYear() - year
  const hadBirthday =
    today.getMonth() + 1 > month || (today.getMonth() + 1 === month && today.getDate() >= day)

  return hadBirthday ? age : age - 1
}

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'medium' })
const dateTimeFormatter = new Intl.DateTimeFormat('es', {
  dateStyle: 'medium',
  timeStyle: 'short',
})

export function formatDate(value: string | null): string {
  if (!value) return '—'

  const [year, month, day] = value.slice(0, 10).split('-').map(Number)

  return year && month && day ? dateFormatter.format(new Date(year, month - 1, day)) : '—'
}

export function formatDateTime(value: string | null): string {
  return value ? dateTimeFormatter.format(new Date(value)) : '—'
}
