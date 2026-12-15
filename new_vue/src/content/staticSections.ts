import { marked } from 'marked'
import sectionsJson from '../../../old_php/nuoyis_about/nuoyis-web-md/sections.json?raw'
import type { SiteSection } from '@/types/site'

interface RawSection {
  slug: string
  title: string
  file?: string
  system?: boolean
  visible?: boolean
  sort?: number
}

const defaultSections: RawSection[] = [
  { slug: 'webconfig', title: '站点资讯', system: true, visible: true, sort: 10 },
  { slug: 'experence', title: '个人简介', visible: true, sort: 20 },
  { slug: 'skill', title: '会的方向', visible: true, sort: 30 },
  { slug: 'jianzhanlist', title: '建站历史', visible: true, sort: 40 },
  { slug: 'project', title: '开源项目', visible: true, sort: 50 },
  { slug: 'friend', title: '合作企业', visible: true, sort: 60 },
]

// 构建时把 PHP 后台同目录下的所有 Markdown 一起打包，新增栏目只要放 .md 即可
const markdownModules = import.meta.glob(
  '../../../old_php/nuoyis_about/nuoyis-web-md/*.md',
  { query: '?raw', import: 'default', eager: true },
) as Record<string, string>

const markdownBySlug: Record<string, string> = Object.fromEntries(
  Object.entries(markdownModules).map(([path, source]) => {
    const name = path.split('/').pop() ?? ''
    return [name.replace(/\.md$/, ''), source]
  }),
)

const staticWebconfig = [
  '<p id="musicdg"></p>',
  '<p>欢迎访问诺依阁的个人介绍。</p>',
  '<p>当前为静态模式：访问统计、IP 归属地与浏览器信息未启用。</p>',
  '<p>上次访问时间:维护中</p>',
].join('')

marked.setOptions({ gfm: true, breaks: true })

function renderMarkdown(source: string): string {
  return marked.parse(source, { async: false }) as string
}

let meta: RawSection[] = defaultSections
try {
  const parsed = JSON.parse(sectionsJson) as RawSection[]
  if (Array.isArray(parsed) && parsed.length > 0) {
    meta = parsed
  }
} catch {
  meta = defaultSections
}

export const staticSections: SiteSection[] = meta
  .filter((section) => section.visible !== false && section.slug && section.title)
  .sort((a, b) => (a.sort ?? 0) - (b.sort ?? 0))
  .map((section) => {
    if (section.system) {
      return {
        slug: section.slug,
        title: section.title,
        system: true,
        html: staticWebconfig,
      }
    }
    const markdown = markdownBySlug[section.slug]
    return {
      slug: section.slug,
      title: section.title,
      system: false,
      html: markdown
        ? renderMarkdown(markdown)
        : '<p>静态模式未包含此栏目内容，请在后端管理或重新构建。</p>',
    }
  })
