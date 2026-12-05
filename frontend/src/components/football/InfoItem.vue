<script setup lang="ts">
defineProps<{ label: string }>()
</script>

<template>
  <div class="grid gap-0.5">
    <dt class="text-xs text-muted-foreground">{{ label }}</dt>
    <dd class="text-sm font-medium">
      <slot />
    </dd>
  </div>
</template>
