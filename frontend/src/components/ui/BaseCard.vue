<script setup lang="ts">
defineProps<{ title?: string; description?: string }>()
</script>

<template>
  <section
    class="flex flex-col gap-6 rounded-xl border bg-card py-6 text-card-foreground shadow-sm"
  >
    <header v-if="title || $slots.actions" class="flex items-start justify-between gap-4 px-6">
      <div class="grid gap-1.5">
        <h2 class="leading-none font-semibold">{{ title }}</h2>
        <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
      </div>
      <slot name="actions" />
    </header>
    <div class="px-6">
      <slot />
    </div>
  </section>
</template>
