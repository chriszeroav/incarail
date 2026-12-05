<script setup lang="ts" generic="T">
import type { TableColumn } from './types'

const props = withDefaults(
  defineProps<{
    columns: TableColumn<T>[]
    rows: T[]
    rowKey?: keyof T
    loading?: boolean
    emptyText?: string
  }>(),
  { emptyText: 'Sin resultados.' },
)

defineSlots<
  {
    [K in `cell-${string}`]?: (props: { row: T; value: unknown }) => unknown
  } & {
    empty?: () => unknown
  }
>()

function cellValue(row: T, key: string): unknown {
  return (row as Record<string, unknown>)[key]
}

function rowId(row: T, index: number): PropertyKey {
  return props.rowKey ? (row[props.rowKey] as PropertyKey) : index
}
</script>

<template>
  <div class="relative w-full overflow-x-auto rounded-md border">
    <table class="w-full text-sm">
      <thead>
        <tr class="border-b">
          <th
            v-for="column in columns"
            :key="column.key"
            scope="col"
            :class="[
              'h-10 px-3 align-middle font-medium whitespace-nowrap text-muted-foreground',
              column.align === 'right' ? 'text-right' : 'text-left',
              column.class,
            ]"
          >
            {{ column.label }}
          </th>
        </tr>
      </thead>

      <tbody :class="['transition-opacity', loading && rows.length && 'opacity-50']">
        <tr v-if="!rows.length">
          <td :colspan="columns.length" class="h-24 px-3 text-center text-muted-foreground">
            <template v-if="loading">Cargando…</template>
            <slot v-else name="empty">{{ emptyText }}</slot>
          </td>
        </tr>

        <tr
          v-for="(row, index) in rows"
          :key="rowId(row, index)"
          class="border-b transition-colors last:border-0 hover:bg-muted/50"
        >
          <td
            v-for="column in columns"
            :key="column.key"
            :class="[
              'p-3 align-middle whitespace-nowrap',
              column.align === 'right' && 'text-right',
              column.class,
            ]"
          >
            <slot :name="`cell-${column.key}`" :row="row" :value="cellValue(row, column.key)">
              {{ cellValue(row, column.key) }}
            </slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
