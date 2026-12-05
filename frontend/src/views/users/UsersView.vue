<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useAbility } from '@casl/vue'
import { Pencil, Plus, Search, UserCheck, UserX } from '@lucide/vue'
import { useAuthStore } from '@/stores/auth'
import { usersApi } from '@/services/usersApi'
import { rolesApi } from '@/services/rolesApi'
import { getErrorMessage } from '@/services/errors'
import type { AppAbility } from '@/plugins/casl'
import {
  BaseAlert,
  BaseBadge,
  BaseButton,
  BaseInput,
  BaseModal,
  BasePagination,
  BaseTable,
} from '@/components/ui'
import type { SelectOption, TableColumn } from '@/components/ui'
import type { User } from '@/types/user'
import UserFormModal from './components/UserFormModal.vue'

const PER_PAGE = 15

const auth = useAuthStore()
const { can } = useAbility<AppAbility>()

const users = ref<User[]>([])
const total = ref(0)
const page = ref(1)
const search = ref('')
const loading = ref(false)
const error = ref<string | null>(null)

const roleOptions = ref<SelectOption[]>([])

const formOpen = ref(false)
const editingUser = ref<User | null>(null)

const statusTarget = ref<User | null>(null)
const statusSaving = ref(false)
const busyUserId = ref<number | null>(null)

const canManage = computed(() => can('manage', 'users'))

const columns = computed<TableColumn<User>[]>(() => [
  { key: 'name', label: 'Usuario' },
  { key: 'roles', label: 'Rol' },
  { key: 'is_active', label: 'Estado' },
  { key: 'created_at', label: 'Creado' },
  ...(canManage.value ? [{ key: 'actions', label: '', align: 'right' as const }] : []),
])

const confirmOpen = computed({
  get: () => statusTarget.value !== null,
  set: (value) => {
    if (!value) statusTarget.value = null
  },
})

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'medium' })

function formatDate(value: string | null): string {
  return value ? dateFormatter.format(new Date(value)) : '—'
}

let requestId = 0

async function loadUsers(): Promise<void> {
  const current = ++requestId
  loading.value = true
  error.value = null

  try {
    const result = await usersApi.list({
      search: search.value,
      page: page.value,
      perPage: PER_PAGE,
    })
    if (current !== requestId) return

    users.value = result.data
    total.value = result.meta.total
  } catch (e) {
    if (current === requestId)
      error.value = getErrorMessage(e, 'No se pudieron cargar los usuarios.')
  } finally {
    if (current === requestId) loading.value = false
  }
}

async function loadRoles(): Promise<void> {
  try {
    const roles = await rolesApi.list()
    roleOptions.value = roles.map((role) => ({ value: role.name, label: role.name }))
  } catch (e) {
    error.value = getErrorMessage(e, 'No se pudieron cargar los roles.')
  }
}

let searchTimer: ReturnType<typeof setTimeout> | undefined

watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    if (page.value === 1) loadUsers()
    else page.value = 1
  }, 300)
})

watch(page, loadUsers)

onMounted(() => {
  loadUsers()
  if (canManage.value) loadRoles()
})

onBeforeUnmount(() => clearTimeout(searchTimer))

function openCreate(): void {
  editingUser.value = null
  formOpen.value = true
}

function openEdit(user: User): void {
  editingUser.value = user
  formOpen.value = true
}

function replaceUser(updated: User): void {
  users.value = users.value.map((user) => (user.id === updated.id ? updated : user))
}

function onSaved(saved: User): void {
  if (editingUser.value) replaceUser(saved)
  else loadUsers()
}

async function setStatus(user: User, isActive: boolean): Promise<void> {
  error.value = null

  try {
    replaceUser(await usersApi.updateStatus(user.id, isActive))
  } catch (e) {
    error.value = getErrorMessage(e, 'No se pudo cambiar el estado del usuario.')
  }
}

async function activate(user: User): Promise<void> {
  busyUserId.value = user.id
  await setStatus(user, true)
  busyUserId.value = null
}

async function confirmDeactivate(): Promise<void> {
  if (!statusTarget.value) return

  statusSaving.value = true
  await setStatus(statusTarget.value, false)
  statusSaving.value = false
  statusTarget.value = null
}
</script>

<template>
  <div class="grid gap-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <BaseInput
        v-model="search"
        type="search"
        placeholder="Buscar por nombre o correo"
        aria-label="Buscar usuarios"
        class="sm:w-80"
      >
        <template #leading><Search /></template>
      </BaseInput>

      <BaseButton v-if="canManage" @click="openCreate">
        <Plus />
        Nuevo usuario
      </BaseButton>
    </div>

    <BaseAlert v-if="error" variant="destructive">{{ error }}</BaseAlert>

    <BaseTable
      :columns="columns"
      :rows="users"
      row-key="id"
      :loading="loading"
      :empty-text="
        search ? 'No hay usuarios que coincidan con la búsqueda.' : 'Aún no hay usuarios.'
      "
    >
      <template #cell-name="{ row }">
        <div class="grid leading-tight">
          <span class="font-medium">{{ row.name }}</span>
          <span class="text-muted-foreground">{{ row.email }}</span>
        </div>
      </template>

      <template #cell-roles="{ row }">
        <span class="capitalize">{{ row.roles.join(', ') || '—' }}</span>
      </template>

      <template #cell-is_active="{ row }">
        <BaseBadge :variant="row.is_active ? 'success' : 'secondary'">
          {{ row.is_active ? 'Activo' : 'Inactivo' }}
        </BaseBadge>
      </template>

      <template #cell-created_at="{ row }">
        <span class="text-muted-foreground">{{ formatDate(row.created_at) }}</span>
      </template>

      <template #cell-actions="{ row }">
        <div class="flex justify-end gap-1">
          <BaseButton
            variant="ghost"
            size="sm"
            square
            title="Editar"
            :aria-label="`Editar a ${row.name}`"
            @click="openEdit(row)"
          >
            <Pencil />
          </BaseButton>

          <BaseButton
            v-if="row.is_active"
            variant="ghost"
            size="sm"
            square
            :disabled="row.id === auth.user?.id"
            :title="
              row.id === auth.user?.id ? 'No puedes desactivar tu propia cuenta' : 'Desactivar'
            "
            :aria-label="`Desactivar a ${row.name}`"
            @click="statusTarget = row"
          >
            <UserX />
          </BaseButton>

          <BaseButton
            v-else
            variant="ghost"
            size="sm"
            square
            title="Activar"
            :aria-label="`Activar a ${row.name}`"
            :loading="busyUserId === row.id"
            @click="activate(row)"
          >
            <UserCheck v-if="busyUserId !== row.id" />
          </BaseButton>
        </div>
      </template>
    </BaseTable>

    <BasePagination v-if="total > 0" v-model:page="page" :total="total" :per-page="PER_PAGE" />

    <UserFormModal
      v-model:open="formOpen"
      :user="editingUser"
      :roles="roleOptions"
      @saved="onSaved"
    />

    <BaseModal
      v-model:open="confirmOpen"
      size="sm"
      title="Desactivar usuario"
      :description="`${statusTarget?.name ?? ''} ya no podrá iniciar sesión y se cerrarán sus sesiones activas.`"
    >
      <template #footer>
        <BaseButton variant="outline" :disabled="statusSaving" @click="confirmOpen = false">
          Cancelar
        </BaseButton>
        <BaseButton variant="destructive" :loading="statusSaving" @click="confirmDeactivate">
          Desactivar
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>
