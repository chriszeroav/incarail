<script setup lang="ts">
import { computed, type Component } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { useAbility } from '@casl/vue'
import { House, LogOut, Shield, Shirt, Trophy, Users } from '@lucide/vue'
import { useAuthStore } from '@/stores/auth'
import type { AppAbility } from '@/plugins/casl'
import { BaseAvatar, BaseButton } from '@/components/ui'

interface NavItem {
  title: string
  icon: Component
  to: RouteLocationRaw
  can?: { action: string; subject: string }
}

defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()

const auth = useAuthStore()
const router = useRouter()
const { can } = useAbility<AppAbility>()

const navItems: NavItem[] = [
  { title: 'Inicio', icon: House, to: { name: 'home' } },
  {
    title: 'Competiciones',
    icon: Trophy,
    to: { name: 'competitions' },
    can: { action: 'view', subject: 'competitions' },
  },
  {
    title: 'Equipos',
    icon: Shield,
    to: { name: 'teams' },
    can: { action: 'view', subject: 'teams' },
  },
  {
    title: 'Jugadores',
    icon: Shirt,
    to: { name: 'players' },
    can: { action: 'view', subject: 'players' },
  },
  {
    title: 'Usuarios',
    icon: Users,
    to: { name: 'users' },
    can: { action: 'view', subject: 'users' },
  },
]

const visibleItems = computed(() =>
  navItems.filter((item) => !item.can || can(item.can.action, item.can.subject)),
)

async function logout(): Promise<void> {
  await auth.logout()
  await router.replace({ name: 'login' })
}
</script>

<template>
  <Transition
    enter-active-class="transition-opacity duration-200"
    leave-active-class="transition-opacity duration-200"
    enter-from-class="opacity-0"
    leave-to-class="opacity-0"
  >
    <div
      v-if="open"
      class="fixed inset-0 z-30 bg-black/50 md:hidden"
      aria-hidden="true"
      @click="emit('close')"
    />
  </Transition>

  <aside
    :class="[
      'fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground transition-transform duration-200 md:translate-x-0',
      open ? 'translate-x-0' : '-translate-x-full',
    ]"
  >
    <div class="flex h-14 items-center px-4">
      <span class="text-sm font-semibold">Panel Deportivo</span>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-2" aria-label="Principal">
      <RouterLink
        v-for="item in visibleItems"
        :key="item.title"
        v-slot="{ href, navigate, isActive }"
        :to="item.to"
        custom
      >
        <a
          :href="href"
          :aria-current="isActive ? 'page' : undefined"
          :class="[
            'flex h-8 items-center gap-2 rounded-md px-2 text-sm transition-colors outline-none',
            'hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-ring',
            isActive && 'bg-sidebar-accent font-medium text-sidebar-accent-foreground',
          ]"
          @click="navigate"
        >
          <component :is="item.icon" class="size-4 shrink-0" aria-hidden="true" />
          {{ item.title }}
        </a>
      </RouterLink>
    </nav>

    <div class="flex items-center gap-2 border-t border-sidebar-border p-2">
      <BaseAvatar :name="auth.user?.name" />
      <div class="grid min-w-0 flex-1 leading-tight">
        <span class="truncate text-sm font-medium">{{ auth.user?.name }}</span>
        <span class="truncate text-xs text-muted-foreground">{{
          auth.user?.roles.join(', ')
        }}</span>
      </div>
      <BaseButton
        variant="ghost"
        size="sm"
        square
        title="Cerrar sesión"
        aria-label="Cerrar sesión"
        @click="logout"
      >
        <LogOut />
      </BaseButton>
    </div>
  </aside>
</template>
