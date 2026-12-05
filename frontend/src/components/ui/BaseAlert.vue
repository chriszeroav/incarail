<script setup lang="ts">
import { CircleAlert, Info } from '@lucide/vue'

type Variant = 'default' | 'destructive'

withDefaults(defineProps<{ variant?: Variant; title?: string }>(), { variant: 'default' })
</script>

<template>
  <div
    :role="variant === 'destructive' ? 'alert' : 'status'"
    :class="[
      'flex gap-3 rounded-lg border bg-card px-4 py-3 text-sm',
      variant === 'destructive' ? 'text-destructive' : 'text-card-foreground',
    ]"
  >
    <component
      :is="variant === 'destructive' ? CircleAlert : Info"
      class="mt-0.5 size-4 shrink-0"
      aria-hidden="true"
    />
    <div class="min-w-0">
      <p v-if="title" class="font-medium">{{ title }}</p>
      <div :class="variant === 'destructive' ? 'text-destructive/90' : 'text-muted-foreground'">
        <slot />
      </div>
    </div>
  </div>
</template>
