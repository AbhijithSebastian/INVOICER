declare module '*.vue' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent<
    Record<string, unknown>,
    Record<string, unknown>,
    unknown
  >
  export default component
}

declare module 'v-tooltip' {
  const vTooltip: any
  export default vTooltip
  export const VTooltip: any
}
