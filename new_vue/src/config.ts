/**
 * 编译成静态站之前的配置。
 *
 * 不接 PHP 后端时保持 enabled=false 或 baseUrl 为空：
 * 页面只渲染 src/content/staticSections.ts 里的静态内容，不会发起任何后端请求。
 *
 * 接 PHP 后端时：
 *   enabled: true
 *   baseUrl: 'https://aboutme.nuoyis.net'          // PHP 站点根地址
 *   baseUrl: 'https://example.com/aboutme'         // 或子目录部署地址
 * 前端会请求 `${baseUrl}/api/site.php`。
 */
export interface PhpBackendConfig {
  enabled: boolean
  baseUrl: string
  /** 单次请求超时，毫秒 */
  timeoutMs: number
  /** 连续失败后，暂停请求后端的时间，毫秒 */
  retryCooldownMs: number
  /** 连续失败多少次后进入冷却 */
  failureThreshold: number
}

export const appConfig: { backend: PhpBackendConfig } = {
  backend: {
    enabled: false,
    baseUrl: '',
    timeoutMs: 4000,
    retryCooldownMs: 60_000,
    failureThreshold: 2,
  },
}
