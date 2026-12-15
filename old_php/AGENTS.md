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
       ├─ 渲染 Markdown（experence.md / jianzhanlist.md）
       └─ heredoc 输出整页 HTML
```

## 目录地图

```text
old_php/
├── index.php                    入口
├── install/
│   ├── index.php                安装向导 do=0..6
│   ├── install.sql              建表脚本（唯一结构来源）
│   └── includes/                旧安装框架代码（当前主流程不依赖）
├── nuoyis_about/
│   ├── define.php               配置/连接/全局初始化
│   ├── function.php             IP、UA、错误处理
│   ├── nuo-settings.php         限流、访客、维护开关
│   ├── nuo-webtemplate.php      页面模板
│   ├── nuo-weihu.php            维护页
│   ├── nuoyis-web-md/           Markdown 内容
│   ├── Parsedown*.php           Markdown 渲染
│   └── old/                     历史备份代码，勿在新流程引用
├── login/                       登录页 + 旧后台页面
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
| 5 / 6 | 确认 `yuip`/`zdclose` 表存在后写 `install/install.lock`，完成 |

关键点：

- 连接/建表检测用 `nuo_medoo()`、`nuo_table_exists()`、`nuo_db_error()`。
- 安装器 UI 是自包含的（内联 CSS，不依赖 Bootstrap/CDN）；`nuo_db_error()` 会从 Medoo 包装后的异常消息里解析 `[1045]` 这类数字错误码。
- `config.php` 用 `var_export()` 生成，避免密码中的引号破坏 PHP 语法。
- `do=5/6` 只有确认 `yuip` 与 `zdclose` 存在时才写安装锁，不能跳过建表直接完成。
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

## 内容与模板

- 栏目在 `nuo-webtemplate.php`：左侧 `<li obj="xxx">` 与右侧 `<div class="xxx">` 必须一一对应。
- `experence.md`、`jianzhanlist.md` 经 Parsedown 渲染；新增 Markdown 文件要同时加 `file_get_contents` 与 `body()`。
- 修改栏目/文案时同步改 Vue 版 `new_vue/src/nuoyis_main/body.vue`。
- 仓库不保留赞助/赞赏内容；不要重新加入赞赏码、银行卡号、赞助商链接。
- 页面主 HTML 是 heredoc，新增动态输出注意转义，避免破坏 heredoc 或注入。

## 本地验证

```bash
# 1. 全量语法检查
find old_php -name '*.php' -print0 | xargs -0 -n1 php -l

# 2. 起环境（Docker 示例）
#    php:8.3-apache 需装 pdo_mysql mysqli；MySQL 8 建库
# 3. 访问 /install/，依次 do=3 → do=4 → do=5
# 4. 首页带 X-Forwarded-For 访问，检查 IP 归属地
# 5. 查库确认 yuip 有记录、system 字段正常
```

测试生成的 `config.php`、`install.lock` 不要提交。没有 Docker 时可用 PHP 内置服务器 + 本地 MySQL/MariaDB，但要确认 `mbstring` 已启用。

## 常见坑

- MySQL 8 的 `system` 是保留字：Medoo 会给字段加反引号，不要再手写裸 `system`。
- `yuip` / `yulogin-ip` 的 `id` 必须 `AUTO_INCREMENT` 且建表时声明主键，否则严格模式插入失败。
- 旧库升级要补自增并导入 `xwipadress.sql`；否则访客记录和归属地会失效。
- `HTTP_USER_AGENT`、`HTTP_HOST`、`REQUEST_URI` 可能不存在，取用前判空。
- `ParsedownToc` 依赖 `mb_convert_encoding`，没开 `mbstring` 会 500。
- `vendor/` 在 web 根目录：Apache 已用 `.htaccess` 拒绝；nginx 要自己加 `location ^~ /vendor/ { deny all; }`。
- PHP 8 已移除 `$str{0}`、`${var}`、`mysql_*`，改代码时不要引入。
