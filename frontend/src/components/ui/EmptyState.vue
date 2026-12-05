<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ icon?: Component; title: string; description?: string }>()
</script>

<template>
  <div class="mx-auto flex max-w-sm flex-col items-center px-4 py-16 text-center">
    <div
      v-if="icon"
      class="mb-4 flex size-10 items-center justify-center rounded-lg bg-muted text-foreground"
    >
      <component :is="icon" class="size-5" aria-hidden="true" />
    </div>
    <h2 class="text-lg font-medium tracking-tight">{{ title }}</h2>
    <p v-if="description" class="mt-2 text-sm text-muted-foreground">{{ description }}</p>
    <div v-if="$slots.actions" class="mt-6 flex gap-2">
      <slot name="actions" />
    </div>
  </div>
</template>
