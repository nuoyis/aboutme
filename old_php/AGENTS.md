# AGENTS.md · old_php

PHP 8.3 版个人介绍站。仓库级约定先读 `../AGENTS.md`。改数据库相关代码前务必读完本文件。

## 环境要求

- PHP 8.3+，启用 `pdo_mysql`、`mbstring`
- MySQL 5.7+ / 8.x / MariaDB
- 部署时 `old_php/` 就是站点根目录
- 无 Composer 依赖；数据库层用 vendored 的 Medoo（`vendor/medoo/`）
- 数据库配置字段：`dbhost`、`dbport`、`dbuser`、`dbpwd`、`dbname`；旧配置没有 `dbport` 时按 `3306` 处理

## 请求流程

```text
index.php
  └─ nuoyis_about/define.php
       ├─ 读 config.php、检查 install/install.lock
       ├─ require vendor/medoo/Medoo.php，建立 $db
       ├─ include function.php（IP/UA/错误处理）
       ├─ GetIpFrom() 查 xwipadress
       └─ include Parsedown / ParsedownToc
  ├─ nuoyis_about/nuo-settings.php
  │    ├─ 小时级 IP 限流（yuip）
  │    ├─ 写入访客记录（yuip）
  │    └─ 读 zdclose / yudb，判断维护模式
  └─ nuoyis_about/nuo-webtemplate.php
       ├─ 读 nuoyis-web-md/sections.json，按 sort 生成导航
       ├─ 渲染每个栏目的 Markdown（Parsedown）
       └─ heredoc 输出整页 HTML
```

## 目录地图

```text
old_php/
├── index.php                    入口
├── install/
│   ├── index.php                安装向导 do=0..6
│   └── install.sql              建表脚本（唯一结构来源）
├── api/site.php                 Vue 可选后端：栏目 HTML + 访客信息 JSON
├── nuoyis_about/
│   ├── define.php               配置/连接/全局初始化
│   ├── function.php             IP、UA、错误处理
│   ├── nuo-settings.php         限流、访客、维护开关
│   ├── nuo-webtemplate.php      页面模板
│   ├── nuo-weihu.php            维护页
│   ├── nuoyis-web-md/           Markdown 内容与 sections.json
│   └── Parsedown*.php           Markdown 渲染
├── login/                       登录入口（index.php 跳 login.php，未安装被拦截）
├── admin/                       后台：数据概览、栏目/Markdown 内容、改密码
├── static/                      PHP 版 CSS/JS
├── vendor/medoo/                Medoo v2.6.1（自动同步）
├── vendor/.htaccess             禁止直接访问 vendor
└── xwipadress.sql               IP 归属地库（约 34MB）
```

## 安装流程

安装器 `install/index.php`：

| `do` | 作用 |
| --- | --- |
| 0 | 说明页 |
| 1 | 环境检查 |
| 2 | 数据库表单 |
| 3 | 保存 `nuoyis_about/config.php`（含端口）、测试连接、检测是否已安装 |
| 4 | 流式导入 `install.sql` + `../xwipadress.sql`，建表并导入 IP 库 |
| 5 / 6 | 检查 `yuip`/`zdclose` 表，设置后台用户名与密码（bcrypt），写 `install/install.lock`，完成 |

关键点：

- 连接/建表检测用 `nuo_medoo()`、`nuo_table_exists()`、`nuo_db_error()`。
- 安装器 UI 是自包含的（内联 CSS，不依赖 Bootstrap/CDN）；`nuo_db_error()` 会从 Medoo 包装后的异常消息里解析 `[1045]` 这类数字错误码。
- `config.php` 用 `var_export()` 生成，避免密码中的引号破坏 PHP 语法。
- `do=5/6` 只有确认 `yuip` 与 `zdclose` 存在后才允许设置后台账号并写锁；后台账号写入 `yudb.user` / `yudb.password`，密码用 bcrypt。
- 未完成 `do=5`（没有 `install.lock`）时，`define.php` 会拦截首页、`/login/`、`/admin/`，只放行 `/install/`。
- `do=4` 按行读取 SQL，语句以行尾 `;` 结束，避免把 34MB 文件一次性读进内存。
- 安装器所有路径都用 `__DIR__`，不要改回 `../` 相对路径。
- `config.php` 与 `install.lock` 由安装器生成，均被 `.gitignore` 忽略。

## 数据库

表结构以 `install/install.sql` 为准：

- `yuip`：访客记录（`id` 自增、`system` 是字段名，MySQL 8 保留字）
- `yulogin-ip`：历史登录（`id` 自增）
- `yudb`：站点配置/账号（固定 `id=1`）
- `zdclose`：维护开关（固定 `id=1`）
- `xwipadress`：IP 归属地库（`ipstart`、`ipend`、`ipadress`）

数据库访问只用 Medoo，`$db` 在 `define.php` 中建立：

```php
$row   = $db->get('yudb', '*', ['id' => 1]);
$count = $db->count('yuip', ['ip' => $ip, 'add_time[>=' => $hour]);
$db->insert('yuip', $data);
$db->update('yuip', $data, ['id' => $id]);
$db->delete('yuip', ['id' => $id]);

// 复杂 SQL 用带参数的 query()
$stmt = $db->query(
    'SELECT * FROM xwipadress WHERE INET_ATON(:ip) BETWEEN ipstart AND ipend LIMIT 1',
    [':ip' => $ip]
);
```

规则：

1. 不要恢复 `yuDB` 或新增自写连接类；不要用 `mysql_*`。
2. 不要手拼用户输入到 SQL；用 Medoo 数组条件或 `query()` 的命名参数。
3. 必须拼原生 WHERE 时才用 `$db->quote()`，且只用于字符串值。
4. `vendor/medoo/Medoo.php` 由 `.github/workflows/sync-medoo.yml` 同步，**不要手改**；升级看 `vendor/medoo/UPSTREAM.md` / `VERSION`。
5. `Medoo` 连接参数在 `define.php`；安装器里在 `nuo_medoo()`，两边改配置时保持一致。
6. 首页、登录、后台、安装器、JSON API 所有入口都通过 Medoo；不要在任何地方 new PDO / mysqli / mysql_*。

## JSON API（给 Vue 用）

- 接口：`/api/site.php`，仅 GET；未安装时返回 `503 {"ok":false,"error":"not_installed"}`。
- 返回 `site`（标题/作者/关键词/描述）、`visitor`（IP/归属地/时间/系统/浏览器）和 `sections`（slug/title/system/html）。
- 栏目 HTML 由 `nuo_load_site_sections($ipInfo, false)` 生成，和 PHP 模板共用同一套 `sections.json` + Markdown 渲染；API 不输出广告代码。
- 访客记录由 `nuo_record_visit()` 写入 `yuip`，带小时级限流；写入失败不影响内容返回。
- CORS 目前是 `Access-Control-Allow-Origin: *`，只适合公开只读数据。

## 内容、栏目与后台

- 栏目与右侧内容的数据源是 `nuoyis_about/nuoyis-web-md/sections.json`：
  ```json
  {"slug":"experence","title":"个人简介","file":"experence.md","system":false,"visible":true,"sort":20}
  ```
  前台按 `sort` 生成左侧导航，`file` 指向同目录的 Markdown 文件；`system:true` 的栏目（`webconfig`）会先显示 IP/浏览器信息再渲染 Markdown。
- 平时不要手改导航模板；优先用 `/admin/` 增删栏目、排序、隐藏、编辑 Markdown。
- 后台地址 `/admin/`，账号密码由安装最后一步写入 `yudb.user` / `yudb.password`：
  - 登录需要用户名 + 密码；密码支持 bcrypt，也兼容旧 md5，登录成功后自动升级为 bcrypt；
  - 旧库如果仍是安装默认哈希、且没有 `yudb.user`，首次访问 `/admin/` 会要求补设账号，避免默认密码可用；
  - 会话登录 + CSRF，`login/login.php` 与后台共用校验。
- 后台页面：`index.php`（访问统计）、`sections.php`（列表/排序/显隐/删除）、`edit.php`（Markdown 编辑与预览）、`save.php`、`password.php`、`login.php`、`logout.php`；公共逻辑在 `_core.php`。
- 栏目标识与文件名必须匹配 `^[a-zA-Z0-9_-]+\.md$`；写入前检查 `nuoyis-web-md/` 可写，避免路径穿越。
- 后台只影响 PHP 版；Vue 静态回退在构建时读取同一批 Markdown，后端模式通过 `/api/site.php` 实时读取。
- 仓库不保留赞助/赞赏内容；不要重新加入赞赏码、银行卡号、赞助商链接。
- 页面主 HTML 是 heredoc，改模板时注意 `{$navHtml}` / `{$contentHtml}` 占位符与转义。

## 本地验证

```bash
# 1. 全量语法检查
find old_php -name '*.php' -print0 | xargs -0 -n1 php -l

# 2. 起环境（Docker 示例）
#    php:8.3-apache 需装 pdo_mysql mysqli；MySQL 8 建库
# 3. 访问 /install/，依次 do=3 → do=4 → do=5（do=5 设置后台账号并写锁）
# 4. 未完成 do=5 前访问 /、/login/、/admin/ 应被拦截
# 5. 安装完成后首页带 X-Forwarded-For 访问，检查 IP 归属地
# 6. 用安装时设置的后台账号登录 /admin/，验证统计与栏目增删改
# 7. 查库确认 yuip 有记录、system 字段正常
```

测试生成的 `config.php`、`install.lock` 不要提交。没有 Docker 时可用 PHP 内置服务器 + 本地 MySQL/MariaDB，但要确认 `mbstring` 已启用。

## 常见坑

- MySQL 8 的 `system` 是保留字：Medoo 会给字段加反引号，不要再手写裸 `system`。
- `yuip` / `yulogin-ip` 的 `id` 必须 `AUTO_INCREMENT` 且建表时声明主键，否则严格模式插入失败。
- 旧库升级要补自增并导入 `xwipadress.sql`；否则访客记录和归属地会失效。
- `HTTP_USER_AGENT`、`HTTP_HOST`、`REQUEST_URI` 可能不存在，取用前判空。
- `ParsedownToc` 依赖 `mb_convert_encoding`，没开 `mbstring` 会 500。
- `vendor/` 在 web 根目录：Apache 已用 `.htaccess` 拒绝；nginx 要自己加 `location ^~ /vendor/ { deny all; }`。
- 根 `.htaccess` 同时拒绝 `config.php`、`*.sql`、`*.lock` 的直接访问；nginx 需要等价的 `deny all` 规则，否则 34MB 的 `xwipadress.sql` 和数据库配置可能被直接下载。
- PHP 8 已移除 `$str{0}`、`${var}`、`mysql_*`，改代码时不要引入。
- `/admin/` 新安装会在 `do=5` 写入账号密码，不会出现首次设置页；只有旧库仍是安装默认哈希且没有 `yudb.user` 时，首次访问才会要求补设。
- 后台编辑需要 `nuoyis_about/nuoyis-web-md/` 可写；`sections.json` 损坏会让前台回落到默认 6 个栏目。
