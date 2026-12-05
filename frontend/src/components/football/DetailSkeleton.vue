<template>
  <div class="grid animate-pulse gap-6" aria-hidden="true">
    <div class="flex items-center gap-4 rounded-xl border p-6">
      <div class="size-20 rounded-lg bg-muted" />
      <div class="grid flex-1 gap-2">
        <div class="h-6 w-1/3 rounded bg-muted" />
        <div class="h-4 w-1/4 rounded bg-muted" />
      </div>
    </div>
    <div class="grid gap-2">
      <div v-for="index in 6" :key="index" class="h-12 rounded-md bg-muted" />
    </div>
  </div>
</template>
