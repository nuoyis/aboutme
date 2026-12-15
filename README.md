# aboutme

诺依阁的个人介绍网站，展示站点：<https://aboutme.nuoyis.net> ｜ <https://nuoyis.cn>

仓库同时保留两套实现：`old_php/` 是可直接部署的 PHP 版，`new_vue/` 是 Vue 3 + TypeScript + Vite 重写版。两套版本的栏目与文案保持一致，可按服务器条件二选一部署。

## 功能

- 个人介绍：站点资讯、个人简介、会的方向、建站历史、开源项目、合作企业
- 访问统计：记录 IP、归属地、系统、浏览器、来源页面，并按 IP 做小时级限流
- 站点维护开关与安装向导（数据库配置、建表、导入 IP 归属地库）
- Markdown 内容渲染（PHP 版）与移动端抽屉导航（Vue 版）
- 所有前端静态资源自托管，不依赖外部 CDN（Vue 版）
- Vue 可选调用 PHP API；未配置/关闭或后端不可达时自动只显示静态内容

## 技术栈

| 部分 | 技术 |
| --- | --- |
| PHP 版 | PHP 8.3+、Medoo 2、PDO MySQL、Parsedown |
| Vue 版 | Vue 3、TypeScript、Vite 5、marked、vue-videobg |
| 数据库 | MySQL 5.7+ / 8.x / MariaDB |
| 运维 | GitHub Actions（同步 Medoo 上游） |

## 项目结构

```text
aboutme/
├── old_php/                     PHP 版，部署时作为站点根目录
│   ├── index.php                入口：define → 设置 → 模板
│   ├── install/                 安装向导 + install.sql
│   ├── nuoyis_about/            配置、函数、模板、Markdown 内容、Medoo 连接
│   ├── login/                   登录入口（未安装时同样被拦截）
│   ├── admin/                   后台：访问统计、栏目与 Markdown 内容管理
│   ├── static/                  PHP 版 CSS / JS
│   ├── vendor/medoo/            Medoo v2.6.1（由流水线同步，勿手改）
│   └── xwipadress.sql           IP 归属地库（约 34MB）
├── new_vue/                     Vue 3 + TypeScript 版
│   ├── src/
│   │   ├── main.ts              挂载 Vue，并按 BASE_URL 加载装饰脚本
│   │   ├── config.ts            构建前 PHP 后端开关/地址
│   │   ├── content/staticSections.ts  静态回退（读取 PHP Markdown）
│   │   ├── services/siteContent.ts    可选 PHP API 请求与熔断
│   │   ├── App.vue
│   │   ├── assets/main.css
│   │   └── nuoyis_main/         header / body / footer 组件
│   ├── public/static/           脚本、图片、视频、Live2D、图标字体
│   └── vite.config.ts
├── .github/workflows/           sync-medoo.yml：每周同步 Medoo 上游
├── AGENTS.md                    仓库级 AI 协作说明
├── old_php/AGENTS.md            PHP 版 AI 协作说明
└── new_vue/AGENTS.md            Vue 版 AI 协作说明
```

## 快速开始

### Vue 版

```bash
cd new_vue
npm install
npm run dev         # 本地开发
npm run type-check  # vue-tsc 类型检查
npm run build       # vue-tsc + vite build，产物在 new_vue/dist/
```

#### Vue 可选 PHP 后端

编辑 `new_vue/src/config.ts` 后再构建：

- `backend.enabled: false` 或 `baseUrl` 为空：完全不请求后端，只显示静态内容。
- 开启并填写 `baseUrl`：请求 `${baseUrl}/api/site.php`，用 PHP 后台的栏目和访问信息替换静态内容。
- 页面先显示静态内容，后端超时/失败时保持静态；连续失败达到阈值后会冷却一段时间再重试。
- 静态内容在构建时读取 `old_php/nuoyis_about/nuoyis-web-md/` 的 Markdown；后台改完内容后，静态模式需要重新构建，后端模式无需重新构建。

### PHP 版

1. 要求 PHP 8.3+，启用 `pdo_mysql`、`mbstring`；准备一个 MySQL/MariaDB 数据库。
2. 把 `old_php/` 作为站点根目录部署，确保 `nuoyis_about/`、`nuoyis_about/nuoyis-web-md/`、`install/` 可写。
3. 浏览器访问 `/install/`，按向导填写数据库并安装。安装会导入 `install.sql` 和 34MB 的 `xwipadress.sql`，需要几十秒。
4. 安装最后一步必须设置后台用户名与密码；不设置就不会写入 `install.lock`，首页、登录页、后台都会保持「未安装」状态。
5. 安装完成后会生成 `nuoyis_about/config.php` 与 `install/install.lock`，两者都不进版本库。
6. 访问 `/admin/`，用刚才设置的后台账号登录，查看访问数据和管理栏目内容。
7. 如果使用旧版数据库升级，需要给 `yuip` / `yulogin-ip` 的 `id` 补自增，并导入 `xwipadress.sql`；嫌麻烦可直接全新安装（访客数据会被清空）。

## 后台管理

- 地址：`/admin/`（仅 PHP 版），用户名和密码在 **安装最后一步** 设置。
- 功能：访问统计（总访问、独立 IP、今日/7 日/30 日、24 小时分布、最近访问、热门页面）、栏目与右侧 Markdown 内容管理、修改密码。
- 栏目配置在 `old_php/nuoyis_about/nuoyis-web-md/sections.json`；每个栏目对应同目录下的 `.md` 文件，后台保存后前台立即生效。
- 密码使用 bcrypt 保存；旧版 md5 密码在登录成功后自动升级。
- 旧数据库如果仍是安装默认哈希，首次访问 `/admin/` 会要求补设后台账号；新安装不会出现这一步，因为安装器已经写入。
- 后台改的是 PHP 版内容；Vue 静态回退在构建时读取同一批 Markdown，后端模式则实时读取。需要静态模式同步时重新构建 Vue。
- 部署后建议删除或重命名 `install/` 目录。
- Apache 的 `.htaccess` 已禁止直接访问 `config.php`、`*.sql`、`vendor/`；nginx 需自行加 `location ~* \.(sql|lock)$ { deny all; }`、`location = /nuoyis_about/config.php { deny all; }`、`location ^~ /vendor/ { deny all; }`。

## 维护说明

- **Medoo 上游同步**：`old_php/vendor/medoo/` 是 vendored 副本，由 `.github/workflows/sync-medoo.yml` 每周一 UTC 04:00 检查上游 release；有新版本时自动提交。也可以手动触发 workflow。版本与 SHA-256 记录在 `old_php/vendor/medoo/UPSTREAM.md`。
- **数据库访问**：PHP 版首页、登录、后台、安装器全部通过 Medoo（`$db` / `nuo_medoo()`）；旧的 `install/includes` DB 类和自写 `yuDB` 都已删除。
- **静态资源**：Vue 版资源全部在 `new_vue/public/static/`，新增资源继续放这里；不要在模板里重新引入外部 CDN。
- **内容管理**：PHP 版的栏目顺序、标题、显示状态与右侧 Markdown 内容在 `old_php/nuoyis_about/nuoyis-web-md/`（`sections.json` + 各 `.md` 文件），可全部通过 `/admin/` 维护；Vue 静态回退在构建时读取同一批文件，后端模式通过 API 读取。
- **AI 协作**：根目录与两个子项目各有一份 `AGENTS.md`，换 AI 助手时先读对应文件即可快速了解结构、命令和禁区。

## 第三方资源

感谢以下项目与作者：

- [Medoo](https://github.com/catfan/Medoo)（MIT）：PHP 数据库层
- [Vue 3](https://vuejs.org/) / [Vite](https://vitejs.dev/) / [marked](https://marked.js.org/)：Vue 版框架、构建工具与 Markdown 渲染
- [vue-videobg](https://github.com/renoguyon/vue-videobg)：背景视频组件
- [Parsedown](https://github.com/erusev/parsedown) / [ParsedownToc](https://github.com/Rebilly/parsedown-toc)：Markdown 渲染
- [Live2D Widget](https://github.com/stevenjoezhang/live2d-widget) 与 Pio 模型：看板娘
- [Font Awesome](https://fontawesome.com/)（CC BY 4.0 / SIL OFL / MIT）：图标字体
- [jQuery](https://jquery.com/)（MIT）：PHP/Vue 版装饰脚本依赖

如果其中有你的代码但未署名，请发邮件到 <wkkjonlykang@vip.qq.com> 补充。

## 免责声明与使用条款

在下载前应遵守以下规则，先下载的遵循当前下载 md 规则，后下载接受最新规则。下载则代表你已经阅读并同意。对于二创修改内容，可同样获取署名权和相应著作权。

1. 开源不等同于免费，对于下载本设计网站程序保留设计署名权和著作权；对于反指本站整体相似而导致本开源库和站点下架，将追究相应法律责任。
2. 不得使用本设计网站程序用于灰产或除学习外其他方面，一经发现取消开源授权。
3. 本站没有义务为你更新，不要搭建就说本站做的东西差，本站差你可以选择不用。
4. 下载后不懂搭建的，麻烦你先百度，百度没有可以问我简单内容，深度内容可以付费解决。
