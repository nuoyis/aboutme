export interface SiteSection {
  slug: string
  title: string
  system?: boolean
  html: string
}

export interface SiteMeta {
  author?: string
  title?: string
  keywords?: string
  description?: string
}

export interface VisitorInfo {
  ip?: string
  froms?: string
  add_time?: string
  system?: string
  browser?: string
}

export interface SitePayload {
  ok: boolean
  source?: string
  generated_at?: string
  site?: SiteMeta
  visitor?: VisitorInfo
  sections?: SiteSection[]
  error?: string
}