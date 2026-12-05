<script setup lang="ts">
import { Lock } from '@lucide/vue'
import { BaseButton, EmptyState } from '@/components/ui'
</script>

<template>
  <EmptyState
    :icon="Lock"
    title="No tienes permiso"
    description="Tu rol no tiene acceso a esta sección. Si crees que es un error, contacta a un administrador."
  >
    <template #actions>
      <BaseButton :to="{ name: 'home' }">Volver al inicio</BaseButton>
    </template>
  </EmptyState>
</template>
