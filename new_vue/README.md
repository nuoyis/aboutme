# new_vue

Vue 3 + TypeScript + Vite 版个人介绍页。入口脚本是 `src/main.ts`，构建前会先跑 `vue-tsc --noEmit` 类型检查。

## 开发与构建

```bash
npm install
npm run dev         # 开发服务器
npm run type-check  # 只做 TypeScript 检查
npm run build       # vue-tsc + vite build，产物在 dist/
npm run preview     # 预览 dist/
```

## 目录

```text
src/
├── main.ts                     挂载 Vue + 按顺序加载装饰脚本
├── config.ts                   构建前的 PHP 后端配置（见下）
├── App.vue
├── assets/main.css
├── nuoyis_main/
│   ├── header.vue
│   ├── body.vue                左侧栏目 + 右侧 v-html 内容
│   └── footer.vue
├── content/staticSections.ts   静态回退内容（读取 old_php 的 Markdown）
├── services/siteContent.ts     可选 PHP API 请求、超时与熔断
└── types/site.ts               SiteSection / SitePayload 等类型
```

## PHP 后端配置（可选）

编辑 `src/config.ts`，在 **构建成静态文件之前** 设置：

```ts
backend: {
  enabled: true,
  baseUrl: 'https://aboutme.nuoyis.net', // PHP 站点根地址，可带子目录
  timeoutMs: 4000,
  retryCooldownMs: 60_000,
  failureThreshold: 2,
}
```

规则：

- `enabled: false` 或 `baseUrl` 为空：**完全不请求后端**，只显示静态内容。
- 开启后请求 `${baseUrl}/api/site.php?page=...`；PHP 端返回栏目、Markdown 渲染结果和访客信息。
- 页面先渲染静态内容，后端成功返回后再替换；请求超时/失败则保持静态内容。
- 连续失败达到 `failureThreshold` 后进入 `retryCooldownMs` 冷却期，冷却期间不再请求后端（记录在 localStorage）。

对应的 PHP 接口是 `old_php/api/site.php`，需要 PHP 版已安装；未安装返回 503 JSON。接口返回：

```json
{
  "ok": true,
  "source": "php",
  "site": { "author": "...", "title": "...", "keywords": "...", "description": "..." },
  "visitor": { "ip": "...", "froms": "...", "add_time": "...", "system": "...", "browser": "..." },
  "sections": [{ "slug": "webconfig", "title": "站点资讯", "system": true, "html": "..." }]
}
```

## 内容来源

- 静态回退：`src/content/staticSections.ts` 直接读取 `old_php/nuoyis_about/nuoyis-web-md/` 下的 `sections.json` 和 Markdown 文件（`?raw`），用 `marked` 在构建时渲染。这样 PHP 版原有文案会进入 Vue，不需要手抄。
- 后端模式：内容以 PHP 后台 `sections.json` + Markdown 为准，API 返回已渲染 HTML。
- 修改 PHP 后台内容后，静态回退需要重新 `npm run build` 才会更新；后端模式无需重新构建。

## 静态资源（自托管）

站点原先依赖 `static.nuoyis.net`、`app.nuoyis.net`、`q.qlogo.cn`、网易云、B 站等外部地址的图片、脚本、视频和 Live2D 模型，现已全部放入 `public/static/`，构建后随站点一起发布，不再发起外部静态资源请求。

```text
public/static/
├── js/            jquery.min.js、fish.js、hua.js
├── video/         background.mp4（背景视频）
├── images/        头像、图标、备案图标、视频封面 bg.jpg
├── live2d/        看板娘脚本、样式、字体图标以及 Pio 模型
└── fontawesome/   waifu.css 用到的图标字体
```

- 入口脚本在 `src/main.ts` 中按 `import.meta.env.BASE_URL` 依次加载（jQuery → fish → hua → live2d），支持部署在任意子目录。
- 组件内的图片、视频统一用 `` `${base}static/...` `` 引用，`base` 即 `import.meta.env.BASE_URL`。
- `public/static/live2d/autoload.js` 已改为按脚本自身地址定位资源；`model_list.json` 只保留内置的 `Potion-Maker/Pio`，如需增加模型，把模型目录放进 `public/static/live2d/model/` 并补进 `model_list.json` 即可。

## IDE

[VSCode](https://code.visualstudio.com/) + [Volar](https://marketplace.visualstudio.com/items?itemName=Vue.volar)（关闭 Vetur）。