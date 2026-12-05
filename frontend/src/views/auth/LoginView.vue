<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Eye, EyeOff } from '@lucide/vue'
import { useAuthStore } from '@/stores/auth'
import { getErrorMessage } from '@/services/errors'
import { BaseAlert, BaseButton, BaseCard, BaseInput } from '@/components/ui'

type Field = 'email' | 'password'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const touched = reactive<Record<Field, boolean>>({ email: false, password: false })
const submitted = ref(false)
const showPassword = ref(false)
const loading = ref(false)
const error = ref<string | null>(null)

const sessionExpired = computed(() => route.query.reason === 'expired')

const errors = computed<Record<Field, string | null>>(() => ({
  email: !form.email
    ? 'Este campo es obligatorio.'
    : !/.+@.+\..+/.test(form.email)
      ? 'Ingresa un correo válido.'
      : null,
  password: !form.password ? 'Este campo es obligatorio.' : null,
}))

const isValid = computed(() => !errors.value.email && !errors.value.password)

function fieldError(field: Field): string | null {
  return submitted.value || touched[field] ? errors.value[field] : null
}

function safeRedirect(): string {
  const redirect = route.query.redirect
  return typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
    ? redirect
    : '/'
}

async function submit(): Promise<void> {
  submitted.value = true
  if (!isValid.value) return

  loading.value = true
  error.value = null

  try {
    await auth.login(form.email, form.password)
    await router.replace(safeRedirect())
  } catch (e) {
    error.value = getErrorMessage(e, 'No se pudo iniciar sesión.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex min-h-dvh items-center justify-center bg-muted p-6">
    <BaseCard class="w-full max-w-sm">
      <div class="grid gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">Inicia sesión</h1>
        <p class="text-sm text-muted-foreground">Ingresa tu correo y contraseña para continuar.</p>
      </div>

      <div v-if="error || sessionExpired" class="mt-6">
        <BaseAlert v-if="error" variant="destructive">{{ error }}</BaseAlert>
        <BaseAlert v-else>Tu sesión expiró. Vuelve a iniciar sesión.</BaseAlert>
      </div>

      <form class="mt-6 grid gap-5" novalidate @submit.prevent="submit">
        <BaseInput
          v-model="form.email"
          label="Correo"
          type="email"
          autocomplete="email"
          placeholder="tu@correo.com"
          :error="fieldError('email')"
          @blur="touched.email = true"
        />

        <BaseInput
          v-model="form.password"
          label="Contraseña"
          :type="showPassword ? 'text' : 'password'"
          autocomplete="current-password"
          :error="fieldError('password')"
          @blur="touched.password = true"
        >
          <template #trailing>
            <BaseButton
              variant="ghost"
              size="sm"
              square
              :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
              @click="showPassword = !showPassword"
            >
              <EyeOff v-if="showPassword" />
              <Eye v-else />
            </BaseButton>
          </template>
        </BaseInput>

        <BaseButton type="submit" block :loading="loading">Ingresar</BaseButton>
      </form>
    </BaseCard>
  </div>
</template>
