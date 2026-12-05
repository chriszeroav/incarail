<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { PanelLeft } from '@lucide/vue'
import { BaseButton } from '@/components/ui'
import AppSidebar from './partials/AppSidebar.vue'

const route = useRoute()

const sidebarOpen = ref(false)

const pageTitle = computed(() => route.meta.title ?? '')

watch(
  () => route.fullPath,
  () => (sidebarOpen.value = false),
)
</script>

<template>
  <div class="min-h-dvh" @keydown.esc="sidebarOpen = false">
    <AppSidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <div class="md:pl-64">
      <header
        class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b bg-background px-4 md:px-6"
      >
        <BaseButton
          variant="ghost"
          size="sm"
          square
          class="-ml-1 md:hidden"
          aria-label="Abrir menú"
          @click="sidebarOpen = true"
        >
          <PanelLeft />
        </BaseButton>
        <h1 class="text-sm font-medium">{{ pageTitle }}</h1>
      </header>

      <main class="p-4 md:p-6">
        <RouterView />
      </main>
    </div>
  </div>
</template>
