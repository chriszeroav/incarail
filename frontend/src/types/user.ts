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
  permissions?: string[]
}

export interface UserPayload {
  name: string
  email: string
  password?: string
  role: string
}

export interface UserListParams {
  search?: string
  page?: number
  perPage?: number
}
