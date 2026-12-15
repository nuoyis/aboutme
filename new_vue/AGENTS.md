# AGENTS.md · new_vue

Vue 3 + Vite 版个人介绍页。仓库级约定先读 `../AGENTS.md`。

## 技术栈

- Vue `3.4.x`、Vite `5.2.x`、`@vitejs/plugin-vue`
- `vue-videobg`：背景视频组件
- 无 UI 框架、无路由、无状态管理；单页 + 左侧栏目切换

## 常用命令

```bash
npm install
npm run dev       # 开发服务器
npm run build     # 产物 dist/
npm run preview   # 预览 dist/
```

`node_modules/`、`dist/` 已被 `.gitignore` 忽略，不要提交。

## 文件地图

```text
index.html                      HTML 壳，只留 Vue 模块入口
vite.config.js                  base: './'，@ 指向 src
src/main.js                     挂载 Vue + 按顺序加载装饰脚本
src/App.vue                     header / body / footer 组合
src/assets/main.css             全局重置与主题变量
src/nuoyis_main/header.vue      顶部图标、移动端抽屉
src/nuoyis_main/body.vue        左侧栏目 + 右侧内容
src/nuoyis_main/footer.vue      备案信息、鱼群容器
public/favicon.ico
public/static/                  所有自托管静态资源
├── js/                         jquery.min.js、fish.js、hua.js
├── images/                     头像、图标、备案图标、bg.jpg
├── video/background.mp4
├── live2d/                     autoload.js、waifu.*、Pio 模型
└── fontawesome/                waifu.css 依赖的图标字体
```

## 内容与栏目

- 栏目列表在 `src/nuoyis_main/body.vue` 的 `dataList`，右侧内容用 `v-show="number === N"` 对应。
- 新增/删除栏目时，`dataList` 顺序、`v-show` 的 N、数组下标必须一致。
- 改文案时同步改 PHP 版；PHP 版内容可以通过 `/admin/` 管理（`nuoyis_about/nuoyis-web-md/`），Vue 版没有后台，仍需手改本组件并重新构建。
- 仓库不保留赞助/赞赏内容，不要重新加入收款码、银行卡号、赞助商链接。

## 静态资源规则

1. 所有资源放 `public/static/`，不引入外部 CDN、外链字体/图片/脚本。
2. 组件里用 `const base = import.meta.env.BASE_URL`，路径写成 `` `${base}static/...` ``。
3. `vite.config.js` 的 `base: './'` 用于支持子目录部署；不要单独改成 `/`，否则 `BASE_URL` 拼接会变。
4. `public/` 资源不会被打包哈希，更新同名文件即可；需要缓存失效时改名。
5. `index.html` 不要加回 `<script src="https://...">` 或 `dns-prefetch`。

## 装饰脚本加载顺序

`src/main.js` 在 Vue 挂载后按顺序加载：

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
npm run build
npm run preview
```

构建后打开预览页，确认：

- 视频自动播放（`video` 的 `currentSrc` 指向本地 `static/video/background.mp4`）
- 鱼群 canvas、樱花 canvas、`#live2d` canvas 都存在
- Network 面板没有外部域名请求
- 控制台无报错（Live2D 会打印自己的日志，属正常）

子目录部署验证：把 `dist/` 放到 `/aboutme/` 下用静态服务器打开，确认资源请求都带 `/aboutme/` 前缀。

## 常见坑

- `npm install` 会提示 `vue-videobg` 依赖 Vue 2 的 deprecation，这是其嵌套依赖，不影响 Vue 3 使用。
- npm 可能提示 esbuild 的 install script 未批准；如果构建报 esbuild 二进制缺失，执行 `node node_modules/esbuild/install.js`。
- `dist/` 不提交；部署时用 `npm run build` 产物。
- 不要在 `src/` 里 `import` `public/` 下的文件；public 资源只通过 URL 引用。
