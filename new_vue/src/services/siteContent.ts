import { appConfig } from '@/config'
import type { SitePayload, SiteSection } from '@/types/site'

const CIRCUIT_STORAGE_KEY = 'aboutme:php-backend-open-until'
const FAILURE_STORAGE_KEY = 'aboutme:php-backend-failures'

function readFailures(): number {
  try {
    const value = Number(window.localStorage.getItem(FAILURE_STORAGE_KEY))
    return Number.isFinite(value) && value > 0 ? value : 0
  } catch {
    return 0
  }
}

function writeFailures(value: number): void {
  try {
    if (value > 0) {
      window.localStorage.setItem(FAILURE_STORAGE_KEY, String(value))
    } else {
      window.localStorage.removeItem(FAILURE_STORAGE_KEY)
    }
  } catch {
    // localStorage 不可用时只使用内存计数
  }
}

let failureCount = readFailures()
let memoryOpenUntil = 0

function readOpenUntil(): number {
  try {
    const value = Number(window.localStorage.getItem(CIRCUIT_STORAGE_KEY))
    return Number.isFinite(value) ? value : 0
  } catch {
    return 0
  }
}

function writeOpenUntil(value: number): void {
  try {
    if (value > Date.now()) {
      window.localStorage.setItem(CIRCUIT_STORAGE_KEY, String(value))
    } else {
      window.localStorage.removeItem(CIRCUIT_STORAGE_KEY)
    }
  } catch {
    // localStorage 不可用时只使用内存熔断
  }
}

function normalizeBaseUrl(value: string): string {
  return value.trim().replace(/\/+$/, '')
}

export function isBackendConfigured(): boolean {
  return appConfig.backend.enabled && normalizeBaseUrl(appConfig.backend.baseUrl) !== ''
}

function toSection(value: unknown): SiteSection | null {
  if (typeof value !== 'object' || value === null) {
    return null
  }
  const record = value as Record<string, unknown>
  if (
    typeof record.slug !== 'string' ||
    typeof record.title !== 'string' ||
    typeof record.html !== 'string'
  ) {
    return null
  }
  return {
    slug: record.slug,
    title: record.title,
    system: Boolean(record.system),
    html: record.html,
  }
}

/**
 * 请求 PHP API。
 * - 未配置 enabled / baseUrl：直接返回 null，不发起请求
 * - 超时或失败：返回 null，调用方继续使用静态内容
 * - 连续失败达到阈值：进入冷却期，期间不再请求后端
 */
export async function fetchSiteSections(): Promise<SiteSection[] | null> {
  const { timeoutMs, retryCooldownMs, failureThreshold } = appConfig.backend
  const baseUrl = normalizeBaseUrl(appConfig.backend.baseUrl)

  if (!isBackendConfigured()) {
    return null
  }

  const openUntil = Math.max(memoryOpenUntil, readOpenUntil())
  if (Date.now() < openUntil) {
    return null
  }

  const page = `${window.location.pathname}${window.location.search}`
  const endpoint = `${baseUrl}/api/site.php?page=${encodeURIComponent(page)}`
  const controller = new AbortController()
  const timer = window.setTimeout(() => controller.abort(), timeoutMs)

  try {
    const response = await fetch(endpoint, {
      method: 'GET',
      headers: { Accept: 'application/json' },
      cache: 'no-store',
      mode: 'cors',
      signal: controller.signal,
    })
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`)
    }

    const payload = (await response.json()) as SitePayload
    if (!payload || payload.ok !== true || !Array.isArray(payload.sections)) {
      throw new Error('invalid payload')
    }

    const sections = payload.sections
      .map(toSection)
      .filter((section): section is SiteSection => section !== null)

    if (sections.length === 0) {
      throw new Error('empty sections')
    }

    failureCount = 0
    writeFailures(0)
    memoryOpenUntil = 0
    writeOpenUntil(0)
    return sections
  } catch (error) {
    failureCount += 1
    writeFailures(failureCount)
    if (failureCount >= failureThreshold) {
      const until = Date.now() + retryCooldownMs
      memoryOpenUntil = until
      writeOpenUntil(until)
      failureCount = 0
      writeFailures(0)
      console.info('[aboutme] PHP 后端连续失败，暂时使用静态内容。', error)
    } else {
      console.info('[aboutme] PHP 后端不可用，使用静态内容。', error)
    }
    return null
  } finally {
    window.clearTimeout(timer)
  }
}
