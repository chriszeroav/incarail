<script setup lang="ts">
import { computed, ref, watch } from 'vue'

type Size = 'xs' | 'sm' | 'md' | 'lg' | 'xl'

const props = withDefaults(
  defineProps<{ src?: string | null; name?: string | null; size?: Size }>(),
  { size: 'sm' },
)

const sizes: Record<Size, string> = {
  xs: 'size-5 text-[0.5rem]',
  sm: 'size-8 text-xs',
  md: 'size-10 text-sm',
  lg: 'size-14 text-base',
  xl: 'size-20 text-xl',
}

const failed = ref(false)

watch(
  () => props.src,
  () => (failed.value = false),
)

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
  <img
    v-if="src && !failed"
    :src="src"
    alt=""
    loading="lazy"
    :class="['shrink-0 object-contain', sizes[size]]"
    @error="failed = true"
  />
  <span
    v-else
    :class="[
      'inline-flex shrink-0 items-center justify-center rounded-md bg-muted font-medium text-muted-foreground',
      sizes[size],
    ]"
    aria-hidden="true"
  >
    {{ initials }}
  </span>
</template>
