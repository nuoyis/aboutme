# AGENTS.md · aboutme

本文件面向后续接手本仓库的 AI 助手/开发者。先读本文件，再按改动范围读子项目说明：

- `new_vue/AGENTS.md`：Vue 3 版前端
- `old_php/AGENTS.md`：PHP 版站点、安装器与数据库

## 项目是什么

`aboutme` 是诺依阁的个人介绍网站，仓库同时保留两套实现，栏目与文案保持一致：

- `old_php/`：PHP 8.3 + Medoo 2 + MySQL/MariaDB，自带安装器与 `/admin/` 后台，可直接部署
- `new_vue/`：Vue 3 + TypeScript + Vite 重写版，所有静态资源自托管；可选调用 PHP API，未配置/不可达时只显示静态内容

PHP 版后台提供访问统计、栏目与右侧 Markdown 内容管理；后台账号密码在安装最后一步（`do=5`）设置，写入 `yudb.user/password`。栏目配置在 `old_php/nuoyis_about/nuoyis-web-md/sections.json`，每个栏目对应同目录的 `.md` 文件。Vue 版静态回退在构建时读取同一批 Markdown，也可通过 `old_php/api/site.php` 实时读取。

两套版本不是同一个应用的编译产物，而是各自独立的实现。改文案/栏目时默认两边都要改。

## 仓库结构

```text
aboutme/
├── old_php/                  PHP 版站点根目录（含 admin/ 后台）
├── new_vue/                  Vue 3 版
├── .github/workflows/        sync-medoo.yml（每周同步 Medoo 上游）
├── README.md                 项目介绍与部署说明
├── AGENTS.md                 本文件
├── old_php/AGENTS.md         PHP 版细则
└── new_vue/AGENTS.md         Vue 版细则
```

## 常用命令

```bash
# Vue：安装、开发、类型检查、构建
cd new_vue && npm install
npm run dev
npm run type-check
npm run build

# PHP：全量语法检查（需要 PHP 8.3+）
find old_php -name '*.php' -print0 | xargs -0 -n1 php -l

# 查看 Medoo 当前内置版本
cat old_php/vendor/medoo/VERSION
```

## 硬性约定

1. **不要手改 `old_php/vendor/medoo/Medoo.php`**。它由 `.github/workflows/sync-medoo.yml` 从 `catfan/Medoo` 自动同步；需要新版本时触发 workflow，而不是本地改文件。
2. **PHP 数据库只用 Medoo**。首页、登录、后台、安装器都不例外；不要再新增自写连接类、`mysql_*`、手拼 SQL。查询用 `select/get/count/insert/update/delete` 或带参数的 `query()`。
3. **Vue 静态资源全部自托管**。放在 `new_vue/public/static/`，用 `${base}static/...`（`base = import.meta.env.BASE_URL`）引用；不要重新引入外部 CDN、dns-prefetch 或第三方脚本地址。
4. **Vue 后端开关**：`new_vue/src/config.ts` 的 `backend.enabled` 与 `baseUrl` 决定是否请求 PHP API；未配置或关闭时不能发起后端请求，失败时必须保留静态内容。
5. **不提交生成文件**：`old_php/nuoyis_about/config.php`、`old_php/install/install.lock`、`new_vue/node_modules/`、`new_vue/dist/` 都不进版本库。
6. **PHP 8.3+ 兼容**：禁止 `mysql_*`、`${var}` 字符串插值、`$str{0}` 花括号取址等已移除语法；路径用 `__DIR__`，不要依赖启动目录。
7. **栏目/文案两边同步**：Vue 的内容来自 `new_vue/src/content/staticSections.ts`（读取 PHP Markdown）和可选 API；PHP 优先用 `/admin/` 改 `nuoyis-web-md/sections.json` 和 Markdown 文件，不要手改模板里的导航/内容块。
8. **敏感内容**：仓库不保留赞助/收款信息；不要重新加入赞赏码、银行卡号、赞助商链接。
9. **后台与内容**：后台只改 PHP 版的 `sections.json` 与 Markdown 文件；栏目文件必须匹配 `^[a-zA-Z0-9_-]+\.md$`，写入前校验权限。不要把后台会话、密码哈希、CSRF 令牌写进日志或仓库。
10. **未安装拦截**：`nuoyis_about/define.php` 依赖 `install/install.lock` 与 `config.php`；未完成安装时首页、`/login/`、`/admin/` 都应被拦截，只允许访问 `/install/`。不要为静态页面绕过这道检查。

## 验证清单

改完至少跑：

- Vue：`npm run type-check` / `npm run build` 通过；`npm run preview` 打开页面，确认视频、鱼群、樱花、Live2D 正常，Network 里没有外部静态资源请求；默认配置下没有 `/api/site.php` 请求。
- Vue 后端：`src/config.ts` 开启并填 `baseUrl` 后重新构建，页面能拿到 API 栏目；关掉后端或让 API 不可达时仍显示静态内容。
- PHP：全量 `php -l` 通过；能跑起环境时走一遍安装（`/install/` 的 `do=3 → do=4 → do=5`），首页 200，`yuip` 有访客记录，IP 归属地正常。
- 后台：安装 `do=5` 设置后台账号密码并写锁；登录 → 概览有统计 → 新增/编辑/删除栏目 → 前台导航与 Markdown 内容立即变化。
- 安装门禁：未完成 `do=5` 时访问 `/`、`/login/`、`/admin/` 都应被 define.php 拦截，只允许 `/install/`。
- 改了 workflow：用 `workflow_dispatch` 手动触发一次，确认 `php -l` 全量检查通过、无变化时跳过提交。

## 已知坑

- PHP 版安装需要 `pdo_mysql` 与 `mbstring`；精简镜像/便携 PHP 默认可能没开。
- 安装会导入约 34MB 的 `old_php/xwipadress.sql`，网页端要放开执行时间。
- `vendor/` 在站点根目录下：Apache 已用 `.htaccess` 拒绝访问；nginx 部署需自行加 `location ^~ /vendor/ { deny all; }`。
- GitHub 对长期无提交的仓库会自动停用定时 workflow，需要时到 Actions 页面重新启用。
- 本机如果用 `gh` 的 OAuth token 通过 HTTPS 推送 workflow 文件，会因缺少 `workflow` scope 被拒；改用 SSH，或先 `gh auth refresh -h github.com -s workflow`。
- 新安装会在 `do=5` 写入后台账号密码；只有旧库仍是安装默认哈希且没有 `yudb.user` 时，`/admin/` 才会要求补设。
- `new_vue/src/config.ts` 是构建期配置，改了必须重新构建；后端熔断状态在 localStorage，测试时清掉 `aboutme:php-backend-*`。
