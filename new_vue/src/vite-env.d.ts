/// <reference types="vite/client" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent
  export default component
}

declare module 'vue-videobg' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent<{ sources?: string[]; img?: string }>
  export default component
}