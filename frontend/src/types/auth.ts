export interface AbilityRule {
  action: string
  subject: string
}

export interface AuthUser {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
  permissions: AbilityRule[]
  created_at: string | null
}

export interface LoginResponse {
  data: {
    access_token: string
    token_type: 'Bearer'
    user: AuthUser
  }
}