export interface User {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
  created_at: string | null
}

export interface Role {
  id: number
  name: string
  permissions: string[]
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}

export interface UserPayload {
  name: string
  email: string
  password?: string
  role: string
}