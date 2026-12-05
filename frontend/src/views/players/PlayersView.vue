<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useAbility } from '@casl/vue'
import { Search } from '@lucide/vue'
import { playersApi } from '@/services/playersApi'
import { usePaginatedList, watchDebounced } from '@/composables/usePaginatedList'
import type { AppAbility } from '@/plugins/casl'
import {
  BaseAlert,
  BaseBadge,
  BaseInput,
  BasePagination,
  BaseSelect,
  BaseTable,
} from '@/components/ui'
import type { SelectOption, TableColumn } from '@/components/ui'
import CrestImage from '@/components/football/CrestImage.vue'
import { POSITIONS, ageFrom, formatDate, positionLabel } from '@/utils/football'
import type { Player } from '@/types/football'

const PER_PAGE = 20
const ALL = 'all'

const { can } = useAbility<AppAbility>()

const search = ref('')
const position = ref(ALL)

const positionOptions: SelectOption[] = [
  { value: ALL, label: 'Todas las posiciones' },
  ...POSITIONS.map((value) => ({ value, label: positionLabel(value) })),
]

const {
  items: players,
  total,
  page,
  loading,
  error,
  load,
  reload,
} = usePaginatedList(
  (currentPage) =>
    playersApi.list({
      search: search.value,
      position: position.value === ALL ? undefined : position.value,
      page: currentPage,
      perPage: PER_PAGE,
    }),
  'No se pudieron cargar los jugadores.',
)

const columns: TableColumn<Player>[] = [
  { key: 'name', label: 'Jugador' },
  { key: 'team', label: 'Equipo' },
  { key: 'position', label: 'Posición' },
  { key: 'nationality', label: 'Nacionalidad' },
  { key: 'date_of_birth', label: 'Nacimiento' },
]

const canViewTeams = computed(() => can('view', 'teams'))

watchDebounced(search, reload)
watch(position, reload)

onMounted(load)
</script>

<template>
  <div class="grid gap-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
      <BaseInput
        v-model="search"
        type="search"
        placeholder="Buscar jugador"
        aria-label="Buscar jugadores"
        class="sm:w-80"
      >
        <template #leading><Search /></template>
      </BaseInput>

      <div class="sm:w-56">
        <label for="players-position-filter" class="sr-only">Filtrar por posición</label>
        <BaseSelect id="players-position-filter" v-model="position" :options="positionOptions" />
      </div>
    </div>

    <BaseAlert v-if="error" variant="destructive">{{ error }}</BaseAlert>

    <BaseTable
      :columns="columns"
      :rows="players"
      row-key="id"
      :loading="loading"
      :empty-text="
        search || position !== ALL
          ? 'No hay jugadores que coincidan con los filtros.'
          : 'Aún no hay jugadores. Importa una competición para verlos aquí.'
      "
    >
      <template #cell-name="{ row }">
        <div class="grid leading-tight">
          <span class="font-medium">{{ row.name }}</span>
          <span v-if="row.shirt_number !== null" class="text-muted-foreground">
            Dorsal {{ row.shirt_number }}
          </span>
        </div>
      </template>

      <template #cell-team="{ row }">
        <component
          :is="canViewTeams && row.team ? 'RouterLink' : 'div'"
          v-if="row.team"
          :to="canViewTeams ? { name: 'team-detail', params: { id: row.team.id } } : undefined"
          class="flex items-center gap-2 rounded-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
          <CrestImage :src="row.team.crest" :name="row.team.name" size="xs" />
          <span :class="canViewTeams && 'hover:underline'">
            {{ row.team.short_name ?? row.team.name }}
          </span>
        </component>
        <span v-else class="text-muted-foreground">—</span>
      </template>

      <template #cell-position="{ row }">
        <BaseBadge v-if="row.position" variant="secondary">
          {{ positionLabel(row.position) }}
        </BaseBadge>
        <span v-else class="text-muted-foreground">—</span>
      </template>

      <template #cell-nationality="{ row }">
        <span class="text-muted-foreground">{{ row.nationality ?? '—' }}</span>
      </template>

      <template #cell-date_of_birth="{ row }">
        <span class="text-muted-foreground">
          {{ formatDate(row.date_of_birth) }}
          <template v-if="ageFrom(row.date_of_birth) !== null">
            · {{ ageFrom(row.date_of_birth) }} años
          </template>
        </span>
      </template>
    </BaseTable>

    <BasePagination v-if="total > 0" v-model:page="page" :total="total" :per-page="PER_PAGE" />
  </div>
</template>
