<script setup lang="ts">
type Variant = 'default' | 'secondary' | 'outline' | 'success' | 'destructive'

withDefaults(defineProps<{ variant?: Variant }>(), { variant: 'default' })

const variants: Record<Variant, string> = {
  default: 'border-transparent bg-primary text-primary-foreground',
  secondary: 'border-transparent bg-secondary text-secondary-foreground',
  outline: 'text-foreground',
  success: 'border-transparent bg-success/10 text-success',
  destructive: 'border-transparent bg-destructive/10 text-destructive',
}
</script>

<template>
  <span
    :class="[
      'inline-flex w-fit shrink-0 items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap [&_svg]:size-3',
      variants[variant],
    ]"
  >
    <slot />
  </span>
</template>
