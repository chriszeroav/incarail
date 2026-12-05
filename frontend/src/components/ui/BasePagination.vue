<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeft, ChevronRight, Ellipsis } from '@lucide/vue'
import BaseButton from './BaseButton.vue'

type PageItem = number | 'ellipsis'

const page = defineModel<number>('page', { required: true })

const props = withDefaults(defineProps<{ total: number; perPage: number; siblings?: number }>(), {
  siblings: 1,
})

const lastPage = computed(() => Math.max(1, Math.ceil(props.total / props.perPage)))
const from = computed(() => (props.total === 0 ? 0 : (page.value - 1) * props.perPage + 1))
const to = computed(() => Math.min(page.value * props.perPage, props.total))

function range(start: number, end: number): number[] {
  return Array.from({ length: end - start + 1 }, (_, i) => start + i)
}

const items = computed<PageItem[]>(() => {
  const last = lastPage.value
  if (last <= props.siblings * 2 + 5) return range(1, last)

  const left = Math.max(page.value - props.siblings, 2)
  const right = Math.min(page.value + props.siblings, last - 1)

  return [
    1,
    ...(left > 2 ? (['ellipsis'] as const) : []),
    ...range(left, right),
    ...(right < last - 1 ? (['ellipsis'] as const) : []),
    last,
  ]
})

function goTo(target: number): void {
  if (target >= 1 && target <= lastPage.value && target !== page.value) page.value = target
}
</script>

<template>
  <nav aria-label="Paginación" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
    <p class="text-sm text-muted-foreground">Mostrando {{ from }}–{{ to }} de {{ total }}</p>

    <div class="flex items-center gap-1">
      <BaseButton
        variant="ghost"
        size="sm"
        square
        aria-label="Página anterior"
        :disabled="page <= 1"
        @click="goTo(page - 1)"
      >
        <ChevronLeft />
      </BaseButton>

      <template v-for="(item, index) in items" :key="index">
        <span
          v-if="item === 'ellipsis'"
          class="flex size-8 items-center justify-center text-muted-foreground"
          aria-hidden="true"
        >
          <Ellipsis class="size-4" />
        </span>
        <BaseButton
          v-else
          :variant="item === page ? 'outline' : 'ghost'"
          size="sm"
          square
          :aria-current="item === page ? 'page' : undefined"
          @click="goTo(item)"
        >
          {{ item }}
        </BaseButton>
      </template>

      <BaseButton
        variant="ghost"
        size="sm"
        square
        aria-label="Página siguiente"
        :disabled="page >= lastPage"
        @click="goTo(page + 1)"
      >
        <ChevronRight />
      </BaseButton>
    </div>
  </nav>
</template>
