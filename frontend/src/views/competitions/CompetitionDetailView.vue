<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useAbility } from '@casl/vue'
import { ArrowLeft, RefreshCw, Search, TriangleAlert } from '@lucide/vue'
import { competitionsApi } from '@/services/competitionsApi'
import { getErrorMessage } from '@/services/errors'
import type { AppAbility } from '@/plugins/casl'
import {
  BaseAlert,
  BaseBadge,
  BaseButton,
  BaseCard,
  BaseInput,
  BaseTable,
  EmptyState,
} from '@/components/ui'
import type { TableColumn } from '@/components/ui'
import CrestImage from '@/components/football/CrestImage.vue'
import DetailSkeleton from '@/components/football/DetailSkeleton.vue'
import InfoItem from '@/components/football/InfoItem.vue'
import { competitionTypeLabel, formatDateTime } from '@/utils/football'
import type { Competition, Team } from '@/types/football'

const props = defineProps<{ identifier: string }>()

const { can } = useAbility<AppAbility>()

const competition = ref<Competition | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const search = ref('')

const columns: TableColumn<Team>[] = [
  { key: 'name', label: 'Equipo' },
  { key: 'venue', label: 'Estadio' },
  { key: 'founded', label: 'Fundación', align: 'right' },
  { key: 'players_count', label: 'Jugadores', align: 'right' },
]

const canViewTeams = computed(() => can('view', 'teams'))
const canImport = computed(() => can('import', 'competitions'))

const teams = computed(() => {
  const list = competition.value?.teams ?? []
  const term = search.value.trim().toLowerCase()
  if (!term) return list

  return list.filter((team) =>
    [team.name, team.short_name, team.tla].some((value) => value?.toLowerCase().includes(term)),
  )
})

let requestId = 0

async function load(): Promise<void> {
  const current = ++requestId
  loading.value = true
  error.value = null

  try {
    const result = await competitionsApi.get(props.identifier)
    if (current === requestId) competition.value = result
  } catch (e) {
    if (current === requestId) {
      competition.value = null
      error.value = getErrorMessage(e, 'No se pudo cargar la competición.')
    }
  } finally {
    if (current === requestId) loading.value = false
  }
}

watch(() => props.identifier, load, { immediate: true })
</script>

<template>
  <div class="grid gap-4">
    <div>
      <BaseButton variant="ghost" size="sm" class="-ml-2" :to="{ name: 'competitions' }">
        <ArrowLeft />
        Competiciones
      </BaseButton>
    </div>

    <template v-if="loading && !competition">
      <p v-if="canImport" class="text-sm text-muted-foreground" role="status">
        Cargando competición… si es la primera vez, se importarán sus equipos y jugadores desde
        football-data y puede tardar unos segundos.
      </p>
      <DetailSkeleton />
    </template>

    <EmptyState
      v-else-if="error && !competition"
      :icon="TriangleAlert"
      title="No se pudo cargar la competición"
      :description="error"
    >
      <template #actions>
        <BaseButton variant="outline" :to="{ name: 'competitions' }">Volver</BaseButton>
        <BaseButton @click="load">
          <RefreshCw />
          Reintentar
        </BaseButton>
      </template>
    </EmptyState>

    <template v-else-if="competition">
      <BaseAlert v-if="error" variant="destructive">{{ error }}</BaseAlert>

      <BaseCard>
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
          <CrestImage :src="competition.emblem" :name="competition.name" size="xl" />

          <div class="grid flex-1 gap-4">
            <div class="grid gap-1">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-2xl font-semibold tracking-tight">{{ competition.name }}</h2>
                <BaseBadge v-if="competitionTypeLabel(competition.type)" variant="secondary">
                  {{ competitionTypeLabel(competition.type) }}
                </BaseBadge>
              </div>
              <p class="text-sm text-muted-foreground">{{ competition.area_name ?? '—' }}</p>
            </div>

            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">
              <InfoItem label="Código">{{ competition.code ?? '—' }}</InfoItem>
              <InfoItem label="Equipos">{{ competition.teams_count ?? teams.length }}</InfoItem>
              <InfoItem label="Última sincronización">
                {{ formatDateTime(competition.teams_synced_at) }}
              </InfoItem>
            </dl>
          </div>
        </div>
      </BaseCard>

      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="text-lg font-semibold tracking-tight">Equipos</h3>
        <BaseInput
          v-if="competition.teams_synced_at"
          v-model="search"
          type="search"
          placeholder="Buscar equipo"
          aria-label="Buscar equipos de la competición"
          class="sm:w-72"
        >
          <template #leading><Search /></template>
        </BaseInput>
      </div>

      <BaseAlert v-if="!competition.teams_synced_at" title="Competición sin importar">
        Sus equipos y jugadores aún no se han importado desde football-data. Un usuario con permiso
        de importación debe abrir esta competición para traerlos.
      </BaseAlert>

      <BaseTable
        v-else
        :columns="columns"
        :rows="teams"
        row-key="id"
        :loading="loading"
        :empty-text="
          search
            ? 'No hay equipos que coincidan con la búsqueda.'
            : 'Esta competición no tiene equipos.'
        "
      >
        <template #cell-name="{ row }">
          <component
            :is="canViewTeams ? 'RouterLink' : 'div'"
            :to="canViewTeams ? { name: 'team-detail', params: { id: row.id } } : undefined"
            class="flex items-center gap-3 rounded-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
          >
            <CrestImage :src="row.crest" :name="row.name" />
            <div class="grid leading-tight">
              <span :class="['font-medium', canViewTeams && 'hover:underline']">
                {{ row.name }}
              </span>
              <span class="text-muted-foreground">{{ row.tla ?? row.short_name ?? '' }}</span>
            </div>
          </component>
        </template>

        <template #cell-venue="{ row }">
          <span class="text-muted-foreground">{{ row.venue ?? '—' }}</span>
        </template>

        <template #cell-founded="{ row }">
          <span class="text-muted-foreground tabular-nums">{{ row.founded ?? '—' }}</span>
        </template>

        <template #cell-players_count="{ row }">
          <span class="tabular-nums">{{ row.players_count ?? 0 }}</span>
        </template>
      </BaseTable>
    </template>
  </div>
</template>
