## 关于项目

aboutme 是诺依阁的个人介绍网站，仓库同时保留 PHP 与 Vue 3 两套实现，内容与导航保持一致。

## 技术栈

- PHP 版：PHP 8.3 + Medoo + MySQL / MariaDB
- Vue 版：Vue 3 + Vite，静态资源全部自托管
- 运维：GitHub Actions 每周同步 Medoo 上游

## 项目结构

- `old_php/`：PHP 版站点、安装器与数据库脚本
- `new_vue/`：Vue 3 版站点
- `.github/workflows/`：Medoo 上游同步流水线

仓库地址：<https://github.com/nuoyis/aboutme>