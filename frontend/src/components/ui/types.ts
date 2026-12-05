export interface TableColumn<T> {
  key: (keyof T & string) | (string & {})
  label: string
  align?: 'left' | 'right'
  class?: string
}

export interface SelectOption {
  value: string
  label: string
  disabled?: boolean
}
