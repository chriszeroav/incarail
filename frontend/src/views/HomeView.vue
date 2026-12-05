<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div class="grid gap-1">
    <h2 class="text-2xl font-semibold tracking-tight">Hola, {{ auth.user?.name }}</h2>
    <p class="text-sm text-muted-foreground">Bienvenido al panel deportivo.</p>
  </div>
</template>
