import { onScopeDispose, ref, shallowRef, watch, type WatchSource } from 'vue'
import { getErrorMessage } from '@/services/errors'
import type { Paginated } from '@/types/api'

export function usePaginatedList<T>(
  fetcher: (page: number) => Promise<Paginated<T>>,
  errorMessage: string,
) {
  const items = shallowRef<T[]>([])
  const total = ref(0)
  const page = ref(1)
  const loading = ref(false)
  const error = ref<string | null>(null)

  let requestId = 0

  async function load(): Promise<void> {
    const current = ++requestId
    loading.value = true
    error.value = null

    try {
      const result = await fetcher(page.value)
      if (current !== requestId) return

      items.value = result.data
      total.value = result.meta.total
    } catch (e) {
      if (current === requestId) error.value = getErrorMessage(e, errorMessage)
    } finally {
      if (current === requestId) loading.value = false
    }
  }

  function reload(): void {
    if (page.value === 1) load()
    else page.value = 1
  }

  watch(page, load)

  return { items, total, page, loading, error, load, reload }
}

export function watchDebounced(source: WatchSource, callback: () => void, delay = 300): void {
  let timer: ReturnType<typeof setTimeout> | undefined

  watch(source, () => {
    clearTimeout(timer)
    timer = setTimeout(callback, delay)
  })

  onScopeDispose(() => clearTimeout(timer))
}
