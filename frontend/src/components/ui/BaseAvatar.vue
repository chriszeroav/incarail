<script setup lang="ts">
import { computed } from 'vue'

type Size = 'sm' | 'md' | 'lg'

const props = withDefaults(defineProps<{ name?: string | null; size?: Size }>(), { size: 'sm' })

const sizes: Record<Size, string> = {
  sm: 'size-8 text-xs',
  md: 'size-10 text-sm',
  lg: 'size-12 text-base',
}

const initials = computed(() =>
  (props.name ?? '?')
    .trim()
    .split(/\s+/)
    .map((part) => part[0])
    .join('')
    .slice(0, 2)
    .toUpperCase(),
)
</script>

<template>
  <span
    :class="[
      'inline-flex shrink-0 items-center justify-center rounded-lg bg-muted font-medium text-muted-foreground',
      sizes[size],
    ]"
    aria-hidden="true"
  >
    {{ initials }}
  </span>
</template>
