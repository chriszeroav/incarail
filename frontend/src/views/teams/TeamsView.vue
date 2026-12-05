<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useAbility } from '@casl/vue'
import { Search } from '@lucide/vue'
import { teamsApi } from '@/services/teamsApi'
import { competitionsApi } from '@/services/competitionsApi'
import { usePaginatedList, watchDebounced } from '@/composables/usePaginatedList'
import type { AppAbility } from '@/plugins/casl'
import { BaseAlert, BaseInput, BasePagination, BaseSelect, BaseTable } from '@/components/ui'
import type { SelectOption, TableColumn } from '@/components/ui'
import CrestImage from '@/components/football/CrestImage.vue'
import type { Team } from '@/types/football'

const PER_PAGE = 15
const ALL = 'all'

const { can } = useAbility<AppAbility>()

const search = ref('')
const competition = ref(ALL)
const competitionOptions = ref<SelectOption[]>([])

const {
  items: teams,
  total,
  page,
  loading,
  error,
  load,
  reload,
} = usePaginatedList(
  (currentPage) =>
    teamsApi.list({
      search: search.value,
      competitionId: competition.value === ALL ? undefined : Number(competition.value),
      page: currentPage,
      perPage: PER_PAGE,
    }),
  'No se pudieron cargar los equipos.',
)

const columns: TableColumn<Team>[] = [
  { key: 'name', label: 'Equipo' },
  { key: 'venue', label: 'Estadio' },
  { key: 'founded', label: 'Fundación', align: 'right' },
  { key: 'players_count', label: 'Jugadores', align: 'right' },
]

const canFilterByCompetition = computed(() => can('view', 'competitions'))

async function loadCompetitions(): Promise<void> {
  try {
    const competitions = await competitionsApi.list()
    competitionOptions.value = [
      { value: ALL, label: 'Todas las competiciones' },
      ...competitions
        .filter((item) => item.teams_synced_at !== null)
        .map((item) => ({ value: String(item.id), label: item.name })),
    ]
  } catch {
    competitionOptions.value = []
  }
}

watchDebounced(search, reload)
watch(competition, reload)

onMounted(() => {
  load()
  if (canFilterByCompetition.value) loadCompetitions()
})
</script>

<template>
  <div class="grid gap-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
      <BaseInput
        v-model="search"
        type="search"
        placeholder="Buscar equipo"
        aria-label="Buscar equipos"
        class="sm:w-80"
      >
        <template #leading><Search /></template>
      </BaseInput>

      <div v-if="competitionOptions.length > 1" class="sm:w-64">
        <label for="teams-competition-filter" class="sr-only">Filtrar por competición</label>
        <BaseSelect
          id="teams-competition-filter"
          v-model="competition"
          :options="competitionOptions"
        />
      </div>
    </div>

    <BaseAlert v-if="error" variant="destructive">{{ error }}</BaseAlert>

    <BaseTable
      :columns="columns"
      :rows="teams"
      row-key="id"
      :loading="loading"
      :empty-text="
        search || competition !== ALL
          ? 'No hay equipos que coincidan con los filtros.'
          : 'Aún no hay equipos. Importa una competición para verlos aquí.'
      "
    >
      <template #cell-name="{ row }">
        <RouterLink
          :to="{ name: 'team-detail', params: { id: row.id } }"
          class="flex items-center gap-3 rounded-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
          <CrestImage :src="row.crest" :name="row.name" />
          <div class="grid leading-tight">
            <span class="font-medium hover:underline">{{ row.name }}</span>
            <span class="text-muted-foreground">{{ row.tla ?? row.short_name ?? '' }}</span>
          </div>
        </RouterLink>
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

    <BasePagination v-if="total > 0" v-model:page="page" :total="total" :per-page="PER_PAGE" />
  </div>
</template>
