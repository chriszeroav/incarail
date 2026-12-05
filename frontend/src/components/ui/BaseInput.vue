<script setup lang="ts">
import { computed, useAttrs, useId, useSlots } from 'vue'

defineOptions({ inheritAttrs: false })

const model = defineModel<string>({ default: '' })

const props = defineProps<{
  label?: string
  hint?: string
  error?: string | null
  id?: string
}>()

const attrs = useAttrs()
const slots = useSlots()
const generatedId = useId()

const inputId = computed(() => props.id ?? generatedId)
const messageId = computed(() => `${inputId.value}-message`)
const message = computed(() => props.error || props.hint)

const inputAttrs = computed(() => {
  const rest = { ...attrs }
  delete rest.class
  delete rest.style
  return rest
})
</script>

<template>
  <div :class="['grid gap-2', attrs.class]" :style="attrs.style">
    <label v-if="label" :for="inputId" class="text-sm leading-none font-medium select-none">
      {{ label }}
    </label>

    <div class="relative">
      <span
        v-if="slots.leading"
        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-muted-foreground [&_svg]:size-4"
      >
        <slot name="leading" />
      </span>

      <input
        :id="inputId"
        v-model="model"
        v-bind="inputAttrs"
        :aria-invalid="!!error || undefined"
        :aria-describedby="message ? messageId : undefined"
        :class="[
          'flex h-9 w-full min-w-0 rounded-md border border-input bg-transparent py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none',
          'placeholder:text-muted-foreground disabled:cursor-not-allowed disabled:opacity-50',
          'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
          'aria-invalid:border-destructive aria-invalid:ring-destructive/20',
          slots.leading ? 'pl-9' : 'pl-3',
          slots.trailing ? 'pr-10' : 'pr-3',
        ]"
      />

      <span
        v-if="slots.trailing"
        class="absolute inset-y-0 right-0 flex items-center pr-0.5 text-muted-foreground"
      >
        <slot name="trailing" />
      </span>
    </div>

    <p
      v-if="message"
      :id="messageId"
      :class="['text-sm', error ? 'text-destructive' : 'text-muted-foreground']"
    >
      {{ message }}
    </p>
  </div>
</template>
