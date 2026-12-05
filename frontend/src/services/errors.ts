import { isAxiosError } from 'axios'

export function getErrorMessage(error: unknown, fallback = 'Ocurrió un error inesperado.'): string {
  if (isAxiosError(error)) {
    if (!error.response) {
      return 'No se pudo conectar con el servidor.'
    }

    const data = error.response.data as { message?: string } | undefined

    return data?.message ?? fallback
  }

  return fallback
}

export function getValidationErrors(error: unknown): Record<string, string> {
  if (isAxiosError(error) && error.response?.status === 422) {
    const errors = (error.response.data as { errors?: Record<string, string[]> })?.errors ?? {}

    return Object.fromEntries(
      Object.entries(errors).map(([field, messages]) => [field, messages[0] ?? '']),
    )
  }

  return {}
}