<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { usersApi } from '@/services/usersApi'
import { getErrorMessage, getValidationErrors } from '@/services/errors'
import { BaseAlert, BaseButton, BaseInput, BaseModal, BaseSelect } from '@/components/ui'
import type { SelectOption } from '@/components/ui'
import type { User, UserPayload } from '@/types/user'

type Field = 'name' | 'email' | 'password' | 'role'

const open = defineModel<boolean>('open', { default: false })

const props = defineProps<{
  user: User | null
  roles: SelectOption[]
}>()

const emit = defineEmits<{ saved: [user: User] }>()

const auth = useAuthStore()

const form = reactive({ name: '', email: '', password: '', role: '' })
const errors = ref<Partial<Record<Field, string>>>({})
const formError = ref<string | null>(null)
const saving = ref(false)

const isEdit = computed(() => props.user !== null)
const isSelf = computed(() => isEdit.value && props.user?.id === auth.user?.id)

watch(open, (isOpen) => {
  if (!isOpen) return

  form.name = props.user?.name ?? ''
  form.email = props.user?.email ?? ''
  form.password = ''
  form.role = props.user?.roles[0] ?? ''
  errors.value = {}
  formError.value = null
})

function clearError(field: Field): void {
  if (errors.value[field]) errors.value = { ...errors.value, [field]: undefined }
}

function validate(): Partial<Record<Field, string>> {
  const result: Partial<Record<Field, string>> = {}

  if (!form.name.trim()) result.name = 'Este campo es obligatorio.'

  if (!form.email.trim()) result.email = 'Este campo es obligatorio.'
  else if (!/.+@.+\..+/.test(form.email)) result.email = 'Ingresa un correo válido.'

  if (!isEdit.value && !form.password) result.password = 'Este campo es obligatorio.'
  else if (form.password && form.password.length < 8)
    result.password = 'Debe tener al menos 8 caracteres.'

  if (!form.role) result.role = 'Selecciona un rol.'

  return result
}

async function submit(): Promise<void> {
  errors.value = validate()
  if (Object.keys(errors.value).length) return

  saving.value = true
  formError.value = null

  const payload: UserPayload = {
    name: form.name.trim(),
    email: form.email.trim(),
    role: form.role,
    ...(form.password ? { password: form.password } : {}),
  }

  try {
    const saved = props.user
      ? await usersApi.update(props.user.id, payload)
      : await usersApi.create(payload)

    emit('saved', saved)
    open.value = false
  } catch (e) {
    const validation = getValidationErrors(e)

    if (Object.keys(validation).length) {
      errors.value = validation
    } else {
      formError.value = getErrorMessage(e, 'No se pudo guardar el usuario.')
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal
    v-model:open="open"
    :title="isEdit ? 'Editar usuario' : 'Nuevo usuario'"
    :description="
      isEdit ? 'Actualiza los datos del usuario.' : 'Completa los datos para crear el usuario.'
    "
  >
    <form id="user-form" class="grid gap-5" novalidate @submit.prevent="submit">
      <BaseAlert v-if="formError" variant="destructive">{{ formError }}</BaseAlert>

      <BaseInput
        v-model="form.name"
        label="Nombre"
        autocomplete="off"
        :error="errors.name"
        @update:model-value="clearError('name')"
      />

      <BaseInput
        v-model="form.email"
        label="Correo"
        type="email"
        autocomplete="off"
        :error="errors.email"
        @update:model-value="clearError('email')"
      />

      <BaseInput
        v-model="form.password"
        label="Contraseña"
        type="password"
        autocomplete="new-password"
        :hint="isEdit ? 'Déjala vacía para mantener la actual.' : 'Mínimo 8 caracteres.'"
        :error="errors.password"
        @update:model-value="clearError('password')"
      />

      <BaseSelect
        v-model="form.role"
        label="Rol"
        placeholder="Selecciona un rol"
        :options="roles"
        :disabled="isSelf"
        :hint="isSelf ? 'No puedes cambiar tu propio rol.' : undefined"
        :error="errors.role"
        @update:model-value="clearError('role')"
      />
    </form>

    <template #footer>
      <BaseButton variant="outline" :disabled="saving" @click="open = false">Cancelar</BaseButton>
      <BaseButton type="submit" form="user-form" :loading="saving">
        {{ isEdit ? 'Guardar cambios' : 'Crear usuario' }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
