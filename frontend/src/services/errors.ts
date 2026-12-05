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