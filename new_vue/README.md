# new_vue

This template should help get you started developing with Vue 3 in Vite.

## 静态资源（自托管）

站点原先依赖 `static.nuoyis.net`、`app.nuoyis.net`、`q.qlogo.cn`、网易云、B 站等外部地址的图片、脚本、视频和 Live2D 模型，现已全部放入 `public/static/`，构建后随站点一起发布，不再发起外部静态资源请求。

```text
public/static/
├── js/            jquery.min.js、fish.js、hua.js
├── video/         background.mp4（背景视频）
├── images/        头像、图标、赞赏码、备案图标、视频封面 bg.jpg
├── live2d/        看板娘脚本、样式、字体图标以及 Pio 模型
└── fontawesome/   waifu.css 用到的图标字体
```

- 入口脚本在 `src/main.js` 中按 `import.meta.env.BASE_URL` 依次加载（jQuery → fish → hua → live2d），支持部署在任意子目录。
- 组件内的图片、视频统一用 `` `${base}static/...` `` 引用，`base` 即 `import.meta.env.BASE_URL`。
- `public/static/live2d/autoload.js` 已改为按脚本自身地址定位资源；`model_list.json` 只保留内置的 `Potion-Maker/Pio`，如需增加模型，把模型目录放进 `public/static/live2d/model/` 并补进 `model_list.json` 即可。

## Recommended IDE Setup

[VSCode](https://code.visualstudio.com/) + [Volar](https://marketplace.visualstudio.com/items?itemName=Vue.volar) (and disable Vetur).

## Customize configuration

See [Vite Configuration Reference](https://vitejs.dev/config/).

## Project Setup

```sh
npm install
```

### Compile and Hot-Reload for Development

```sh
npm run dev
```

### Compile and Minify for Production

```sh
npm run build
```
