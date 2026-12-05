import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { ability } from '@/plugins/casl'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
    guestOnly?: boolean
    can?: { action: string; subject: string }
    title?: string
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: { guestOnly: true, title: 'Iniciar sesión' },
    },
    {
      path: '/',
      component: () => import('@/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'home',
          component: () => import('@/views/HomeView.vue'),
          meta: { title: 'Inicio' },
        },
        {
          path: 'competitions',
          meta: { can: { action: 'view', subject: 'competitions' } },
          children: [
            {
              path: '',
              name: 'competitions',
              component: () => import('@/views/competitions/CompetitionsView.vue'),
              meta: { title: 'Competiciones' },
            },
            {
              path: ':identifier',
              name: 'competition-detail',
              component: () => import('@/views/competitions/CompetitionDetailView.vue'),
              props: true,
              meta: { title: 'Competición' },
            },
          ],
        },
        {
          path: 'teams',
          meta: { can: { action: 'view', subject: 'teams' } },
          children: [
            {
              path: '',
              name: 'teams',
              component: () => import('@/views/teams/TeamsView.vue'),
              meta: { title: 'Equipos' },
            },
            {
              path: ':id(\\d+)',
              name: 'team-detail',
              component: () => import('@/views/teams/TeamDetailView.vue'),
              props: (route) => ({ id: Number(route.params.id) }),
              meta: { title: 'Equipo' },
            },
          ],
        },
        {
          path: 'players',
          name: 'players',
          component: () => import('@/views/players/PlayersView.vue'),
          meta: { title: 'Jugadores', can: { action: 'view', subject: 'players' } },
        },
        {
          path: 'users',
          name: 'users',
          component: () => import('@/views/users/UsersView.vue'),
          meta: { title: 'Usuarios', can: { action: 'view', subject: 'users' } },
        },
        {
          path: 'forbidden',
          name: 'forbidden',
          component: () => import('@/views/ForbiddenView.vue'),
          meta: { title: 'Acceso denegado' },
        },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'home' } },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  await auth.init()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'home' }
  }

  if (to.meta.can && ability.cannot(to.meta.can.action, to.meta.can.subject)) {
    return { name: 'forbidden' }
  }
})

export default router