<script setup lang="ts">
import { computed, useId } from 'vue'
import {
  SelectContent,
  SelectIcon,
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
  SelectPortal,
  SelectRoot,
  SelectTrigger,
  SelectValue,
  SelectViewport,
} from 'reka-ui'
import { Check, ChevronDown } from '@lucide/vue'
import type { SelectOption } from './types'

const model = defineModel<string>({ default: '' })

const props = withDefaults(
  defineProps<{
    options: SelectOption[]
    label?: string
    placeholder?: string
    hint?: string
    error?: string | null
    disabled?: boolean
    name?: string
    id?: string
  }>(),
  { placeholder: 'Selecciona una opción' },
)

const generatedId = useId()

const selectId = computed(() => props.id ?? generatedId)
const messageId = computed(() => `${selectId.value}-message`)
const message = computed(() => props.error || props.hint)
</script>

<template>
  <div class="grid gap-2">
    <label v-if="label" :for="selectId" class="text-sm leading-none font-medium select-none">
      {{ label }}
    </label>

    <SelectRoot v-model="model" :disabled="disabled" :name="name">
      <SelectTrigger
        :id="selectId"
        :aria-invalid="!!error || undefined"
        :aria-describedby="message ? messageId : undefined"
        :class="[
          'flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 text-sm whitespace-nowrap shadow-xs transition-[color,box-shadow] outline-none',
          'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
          'disabled:cursor-not-allowed disabled:opacity-50 data-placeholder:text-muted-foreground',
          'aria-invalid:border-destructive aria-invalid:ring-destructive/20',
        ]"
      >
        <SelectValue :placeholder="placeholder" class="truncate" />
        <SelectIcon as-child>
          <ChevronDown class="size-4 shrink-0 opacity-50" />
        </SelectIcon>
      </SelectTrigger>

      <SelectPortal>
        <SelectContent
          position="popper"
          :side-offset="4"
          class="z-50 max-h-(--reka-select-content-available-height) min-w-(--reka-select-trigger-width) overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md"
        >
          <SelectViewport class="p-1">
            <SelectItem
              v-for="option in options"
              :key="option.value"
              :value="option.value"
              :disabled="option.disabled"
              class="relative flex w-full cursor-default items-center rounded-sm py-1.5 pr-8 pl-2 text-sm outline-none select-none data-disabled:pointer-events-none data-disabled:opacity-50 data-highlighted:bg-accent data-highlighted:text-accent-foreground"
            >
              <SelectItemText>{{ option.label }}</SelectItemText>
              <SelectItemIndicator
                class="absolute right-2 flex size-3.5 items-center justify-center"
              >
                <Check class="size-4" />
              </SelectItemIndicator>
            </SelectItem>
          </SelectViewport>
        </SelectContent>
      </SelectPortal>
    </SelectRoot>

    <p
      v-if="message"
      :id="messageId"
      :class="['text-sm', error ? 'text-destructive' : 'text-muted-foreground']"
    >
      {{ message }}
    </p>
  </div>
</template>
