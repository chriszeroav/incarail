<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RefreshCw, Search, Trophy } from '@lucide/vue'
import { competitionsApi } from '@/services/competitionsApi'
import { getErrorMessage } from '@/services/errors'
import { BaseAlert, BaseBadge, BaseButton, BaseInput, EmptyState } from '@/components/ui'
import CrestImage from '@/components/football/CrestImage.vue'
import { competitionIdentifier, competitionTypeLabel } from '@/utils/football'
import type { Competition } from '@/types/football'

const competitions = ref<Competition[]>([])
const search = ref('')
const loading = ref(false)
const error = ref<string | null>(null)

const filtered = computed(() => {
  const term = search.value.trim().toLowerCase()
  if (!term) return competitions.value

  return competitions.value.filter((competition) =>
    [competition.name, competition.code, competition.area_name].some((value) =>
      value?.toLowerCase().includes(term),
    ),
  )
})

function isImported(competition: Competition): boolean {
  return competition.teams_synced_at !== null
}

async function load(): Promise<void> {
  loading.value = true
  error.value = null

  try {
    competitions.value = await competitionsApi.list()
  } catch (e) {
    error.value = getErrorMessage(e, 'No se pudieron cargar las competiciones.')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="grid gap-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <BaseInput
        v-model="search"
        type="search"
        placeholder="Buscar por nombre, código o país"
        aria-label="Buscar competiciones"
        class="sm:w-80"
      >
        <template #leading><Search /></template>
      </BaseInput>

      <BaseButton variant="outline" :loading="loading" @click="load">
        <RefreshCw v-if="!loading" />
        Actualizar
      </BaseButton>
    </div>

    <BaseAlert v-if="error" variant="destructive">{{ error }}</BaseAlert>

    <div
      v-if="loading && !competitions.length"
      class="grid animate-pulse gap-3 sm:grid-cols-2 xl:grid-cols-3"
      aria-hidden="true"
    >
      <div v-for="index in 6" :key="index" class="h-24 rounded-xl border bg-muted/50" />
    </div>

    <EmptyState
      v-else-if="!filtered.length && !error"
      :icon="Trophy"
      :title="search ? 'Sin resultados' : 'No hay competiciones'"
      :description="
        search
          ? 'No hay competiciones que coincidan con la búsqueda.'
          : 'Aún no se han sincronizado competiciones desde football-data.'
      "
    />

    <ul
      v-else
      :class="[
        'grid gap-3 transition-opacity sm:grid-cols-2 xl:grid-cols-3',
        loading && 'opacity-50',
      ]"
    >
      <li v-for="competition in filtered" :key="competition.id">
        <RouterLink
          :to="{
            name: 'competition-detail',
            params: { identifier: competitionIdentifier(competition) },
          }"
          class="flex h-full items-center gap-4 rounded-xl border bg-card p-4 text-card-foreground shadow-sm transition-colors outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50"
        >
          <CrestImage :src="competition.emblem" :name="competition.name" size="lg" />

          <div class="grid min-w-0 flex-1 gap-1">
            <span class="truncate font-medium">{{ competition.name }}</span>
            <span class="truncate text-sm text-muted-foreground">
              {{ competition.area_name ?? '—' }}
              <template v-if="competition.code"> · {{ competition.code }}</template>
            </span>
            <div class="flex flex-wrap gap-1">
              <BaseBadge v-if="competitionTypeLabel(competition.type)" variant="secondary">
                {{ competitionTypeLabel(competition.type) }}
              </BaseBadge>
              <BaseBadge v-if="isImported(competition)" variant="success">
                {{ competition.teams_count ?? 0 }} equipos
              </BaseBadge>
              <BaseBadge v-else variant="outline">Sin importar</BaseBadge>
            </div>
          </div>
        </RouterLink>
      </li>
    </ul>
  </div>
</template>
