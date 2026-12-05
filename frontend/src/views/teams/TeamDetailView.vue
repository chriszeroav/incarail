<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useAbility } from '@casl/vue'
import { ArrowLeft, ExternalLink, RefreshCw, TriangleAlert } from '@lucide/vue'
import { teamsApi } from '@/services/teamsApi'
import { getErrorMessage } from '@/services/errors'
import type { AppAbility } from '@/plugins/casl'
import { BaseBadge, BaseButton, BaseCard, BaseTable, EmptyState } from '@/components/ui'
import type { TableColumn } from '@/components/ui'
import CrestImage from '@/components/football/CrestImage.vue'
import DetailSkeleton from '@/components/football/DetailSkeleton.vue'
import InfoItem from '@/components/football/InfoItem.vue'
import { ageFrom, competitionIdentifier, formatDate, positionLabel } from '@/utils/football'
import type { Player, Team } from '@/types/football'

const props = defineProps<{ id: number }>()

const { can } = useAbility<AppAbility>()

const team = ref<Team | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)

const columns: TableColumn<Player>[] = [
  { key: 'shirt_number', label: '#', align: 'right', class: 'w-12' },
  { key: 'name', label: 'Jugador' },
  { key: 'position', label: 'Posición' },
  { key: 'nationality', label: 'Nacionalidad' },
  { key: 'date_of_birth', label: 'Nacimiento' },
]

const canViewCompetitions = computed(() => can('view', 'competitions'))

const websiteLabel = computed(() => team.value?.website?.replace(/^https?:\/\/(www\.)?/, '') ?? '')

let requestId = 0

async function load(): Promise<void> {
  const current = ++requestId
  loading.value = true
  error.value = null

  try {
    const result = await teamsApi.get(props.id)
    if (current === requestId) team.value = result
  } catch (e) {
    if (current === requestId) {
      team.value = null
      error.value = getErrorMessage(e, 'No se pudo cargar el equipo.')
    }
  } finally {
    if (current === requestId) loading.value = false
  }
}

watch(() => props.id, load, { immediate: true })
</script>

<template>
  <div class="grid gap-4">
    <div>
      <BaseButton variant="ghost" size="sm" class="-ml-2" :to="{ name: 'teams' }">
        <ArrowLeft />
        Equipos
      </BaseButton>
    </div>

    <DetailSkeleton v-if="loading && !team" />

    <EmptyState
      v-else-if="error && !team"
      :icon="TriangleAlert"
      title="No se pudo cargar el equipo"
      :description="error"
    >
      <template #actions>
        <BaseButton variant="outline" :to="{ name: 'teams' }">Volver</BaseButton>
        <BaseButton @click="load">
          <RefreshCw />
          Reintentar
        </BaseButton>
      </template>
    </EmptyState>

    <template v-else-if="team">
      <BaseCard>
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
          <CrestImage :src="team.crest" :name="team.name" size="xl" />

          <div class="grid flex-1 gap-4">
            <div class="grid gap-1">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-2xl font-semibold tracking-tight">{{ team.name }}</h2>
                <BaseBadge v-if="team.tla" variant="secondary">{{ team.tla }}</BaseBadge>
              </div>
              <p v-if="team.short_name" class="text-sm text-muted-foreground">
                {{ team.short_name }}
              </p>
            </div>

            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
              <InfoItem label="Estadio">{{ team.venue ?? '—' }}</InfoItem>
              <InfoItem label="Fundación">{{ team.founded ?? '—' }}</InfoItem>
              <InfoItem label="Colores">{{ team.club_colors ?? '—' }}</InfoItem>
              <InfoItem label="Sitio web">
                <a
                  v-if="team.website"
                  :href="team.website"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center gap-1 hover:underline"
                >
                  <span class="truncate">{{ websiteLabel }}</span>
                  <ExternalLink class="size-3 shrink-0" aria-hidden="true" />
                </a>
                <template v-else>—</template>
              </InfoItem>
            </dl>

            <div v-if="team.competitions?.length" class="flex flex-wrap gap-1.5">
              <template v-for="item in team.competitions" :key="item.id">
                <RouterLink
                  v-if="canViewCompetitions"
                  :to="{
                    name: 'competition-detail',
                    params: { identifier: competitionIdentifier(item) },
                  }"
                  class="rounded-md outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                  <BaseBadge variant="outline" class="hover:bg-muted">
                    <CrestImage :src="item.emblem" :name="item.name" size="xs" />
                    {{ item.name }}
                  </BaseBadge>
                </RouterLink>
                <BaseBadge v-else variant="outline">
                  <CrestImage :src="item.emblem" :name="item.name" size="xs" />
                  {{ item.name }}
                </BaseBadge>
              </template>
            </div>
          </div>
        </div>
      </BaseCard>

      <div class="flex items-baseline justify-between gap-3">
        <h3 class="text-lg font-semibold tracking-tight">Plantilla</h3>
        <span class="text-sm text-muted-foreground">
          {{ team.players_count ?? team.players?.length ?? 0 }} jugadores
        </span>
      </div>

      <BaseTable
        :columns="columns"
        :rows="team.players ?? []"
        row-key="id"
        empty-text="Este equipo no tiene jugadores registrados."
      >
        <template #cell-shirt_number="{ row }">
          <span class="text-muted-foreground tabular-nums">{{ row.shirt_number ?? '—' }}</span>
        </template>

        <template #cell-name="{ row }">
          <span class="font-medium">{{ row.name }}</span>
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
    </template>
  </div>
</template>
