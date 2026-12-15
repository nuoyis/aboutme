# AGENTS.md · new_vue

Vue 3 + TypeScript + Vite 版个人介绍页。仓库级约定先读 `../AGENTS.md`。

## 技术栈

- Vue `3.4.x`、Vite `5.2.x`、`@vitejs/plugin-vue`、TypeScript `6.x`、`vue-tsc`
- `vue-videobg`：背景视频组件
- `marked`：把 PHP 版 Markdown 渲染成静态回退 HTML
- 无 UI 框架、无路由、无状态管理；单页 + 左侧栏目切换

## 常用命令

```bash
npm install
npm run dev         # 开发服务器
npm run type-check  # vue-tsc --noEmit
npm run build       # vue-tsc + vite build，产物 dist/
npm run preview     # 预览 dist/
```

`node_modules/`、`dist/` 已被 `.gitignore` 忽略，不要提交。

## 文件地图

```text
index.html                      HTML 壳，只留 Vue 模块入口（/src/main.ts）
vite.config.ts                  base: './'，@ 指向 src，允许读取仓库内 old_php 的 Markdown
tsconfig.json                   TypeScript 配置
src/main.ts                     挂载 Vue + 按顺序加载装饰脚本
src/config.ts                   构建前的 PHP 后端配置（enabled/baseUrl/超时/熔断）
src/App.vue                     header / body / footer 组合
src/assets/main.css             全局重置与主题变量
src/nuoyis_main/header.vue      顶部图标、移动端抽屉
src/nuoyis_main/body.vue        左侧栏目 + 右侧 v-html 内容
src/nuoyis_main/footer.vue      备案、又拍云、鱼群容器
src/content/staticSections.ts   静态回退栏目（读取 old_php 的 sections.json + Markdown）
src/services/siteContent.ts     可选 PHP API 请求、超时与熔断
src/types/site.ts               SiteSection / SitePayload 类型
public/favicon.ico
public/static/                  所有自托管静态资源
├── js/                         jquery.min.js、fish.js、hua.js
├── images/                     头像、图标、备案图标、bg.jpg
├── video/background.mp4
├── live2d/                     autoload.js、waifu.*、Pio 模型
└── fontawesome/                waifu.css 依赖的图标字体
```

## 内容与栏目

- 栏目不再写死在 `body.vue`：`sections` 来自 `staticSections`，后端可用时替换为 PHP API 返回的栏目。
- 静态回退直接读取 `old_php/nuoyis_about/nuoyis-web-md/sections.json` 和同目录 `.md`，用 `marked` 在构建时渲染；这样 PHP 版原有文案会进入 Vue。
- PHP 版后台 `/admin/` 改的是 `old_php` 的 `sections.json` 和 Markdown；Vue 静态回退需要重新 `npm run build` 才更新，后端模式无需重新构建。
- 新增栏目：后台新增后，若希望静态模式也有内容，需要在 `src/content/staticSections.ts` 的 `markdownBySlug` 里补对应 `?raw` 导入。
- 仓库不保留赞助/赞赏内容，不要重新加入收款码、银行卡号、赞助商链接。

## PHP 后端（可选）

- 配置文件：`src/config.ts`。`enabled: false` 或 `baseUrl` 为空时**完全不请求后端**。
- 开启后请求 `${baseUrl}/api/site.php?page=...`，PHP 接口在 `old_php/api/site.php`。
- 页面先渲染静态内容，后端成功后再替换；超时/失败保持静态内容。
- 连续失败达到 `failureThreshold` 后进入 `retryCooldownMs` 冷却，记录在 localStorage，冷却期间不再请求。
- 不要把后端地址、密钥等敏感信息写进前端；这里只适合公开只读 API。

## TypeScript 规则

1. 入口是 `src/main.ts`，`index.html` 引用 `/src/main.ts`。
2. 组件使用 `<script setup lang="ts">`；新增类型放到 `src/types/`。
3. `npm run build` 会先跑 `vue-tsc --noEmit`，类型不过不能构建。
4. 避免 `any`；API 返回值先按 `unknown` 校验，再转 `SiteSection`（见 `services/siteContent.ts`）。
5. 不要改回 `.js` 入口或 `jsconfig.json`。

## 静态资源规则

1. 所有资源放 `public/static/`，不引入外部 CDN、外链字体/图片/脚本。
2. 组件里用 `const base: string = import.meta.env.BASE_URL`，路径写成 `` `${base}static/...` ``。
3. `vite.config.ts` 的 `base: './'` 用于支持子目录部署；不要单独改成 `/`，否则 `BASE_URL` 拼接会变。
4. `public/` 资源不会被打包哈希，更新同名文件即可；需要缓存失效时改名。
5. `index.html` 不要加回 `<script src="https://...">` 或 `dns-prefetch`。

## 装饰脚本加载顺序

`src/main.ts` 在 Vue 挂载后按顺序加载：

```text
jquery.min.js → fish.js → hua.js → live2d/autoload.js
```

- `fish.js` 依赖全局 jQuery，顺序不能乱。
- 用 `document.createElement('script')` 动态加载，路径基于 `BASE_URL`，因此根路径和子目录都能跑。
- 不要把这些脚本挪回 `index.html` 的静态标签，除非同时处理 Vite 对 public 资源的解析。

## Live2D

- `public/static/live2d/autoload.js` 会按脚本自身 `src` 推导目录，再加载 `waifu.css`、`fontawesome/css/all.css`、`live2d.min.js`、`waifu-tips.js`。
- `model_list.json` 只保留了内置的 `Potion-Maker/Pio`；`waifu-tips.js` 首次加载的默认索引是 `0 / 0`。
- 新增模型：把模型目录放到 `public/static/live2d/model/<group>/<name>/`（含 `index.json`、`model.moc`、`textures/`、`motions/`），再把路径加进 `model_list.json` 的 `models`，并保持 `messages` 下标对应。
- 桌面宽度 < 768px 时 `autoload.js` 不加载看板娘，这是上游逻辑。

## 验证

```bash
npm run type-check
npm run build
npm run preview
```

构建后打开预览页，确认：

- 视频自动播放（`video` 的 `currentSrc` 指向本地 `static/video/background.mp4`）
- 鱼群 canvas、樱花 canvas、`#live2d` canvas 都存在
- 静态模式（默认配置）：Network 没有 `/api/site.php` 请求，栏目来自 PHP Markdown 的静态回退
- 后端模式：配置 `enabled: true` + `baseUrl` 后重新构建，Network 有 `/api/site.php`，第一栏显示 IP/归属地/系统/浏览器
- 后端关闭/不可达：页面仍显示静态内容；连续失败后冷却期不再请求
- 控制台除浏览器网络错误/Live2D 日志外无异常

子目录部署验证：把 `dist/` 放到 `/aboutme/` 下用静态服务器打开，确认资源请求都带 `/aboutme/` 前缀。

## 常见坑

- `npm install` 会提示 `vue-videobg` 依赖 Vue 2 的 deprecation，这是其嵌套依赖，不影响 Vue 3 使用。
- npm 可能提示 esbuild 的 install script 未批准；如果构建报 esbuild 二进制缺失，执行 `node node_modules/esbuild/install.js`。
- 静态回退从 `new_vue` 外部的 `old_php/...` 导入 Markdown；`vite.config.ts` 的 `server.fs.allow` 已放行仓库根，不要删。
- `src/config.ts` 是构建期配置，改了必须重新 `npm run build`；运行中的 dist 不会读新值。
- 后端熔断状态存在 localStorage；测试时如果一直跳过请求，清掉 `aboutme:php-backend-open-until` 和 `aboutme:php-backend-failures`。
- `dist/` 不提交；部署时用 `npm run build` 产物。
- 不要在 `src/` 里 `import` `public/` 下的文件；public 资源只通过 URL 引用。