# aboutme
一个关于个人介绍的主页

# 展示站点
[https://aboutme.nuoyis.net](https://aboutme.nuoyis.net)  
https://nuoyis.cn

# 免责声明与使用条款
在下载前应遵守以下规则，先下载的遵循当前下载md规则，后下载接受最新规则。  
下载则代表你已经阅读并同意。对于二创修改内容，可同样获取署名权和相应著作权  
1.开源不等同于免费，对于下载本设计网站程序保留设计署名权和著作权，对于反指本站整体相似而导致本开源库和站点下架，将追究相应法律责任  
2.不得使用本设计网站程序用于灰产或除学习外其他方面，一经发现取消开源授权  
3.本站没有义务为你更新，不要搭建就说本站做的东西差，本站差你可以选择不用  
4.下载后不懂搭建的，麻烦你先百度，百度没有可以问我简单内容，深度内容可以付费解决

# 赞助个人和企业
首先感谢[二蛋云](https://idc.yeyuing.cn/aff/PBGQAEYZ)和[雨云](https://www.rainyun.com/nuoyis_)对本站的赞助

# 本站引用相应站点资源
本站为了安全稳定且加速开发周期，将部分深度优化和适配本站而使用原作者代码的进行公示，如果你的部分代码作者名称未贡献出来，请发送邮件至wkkjonlykang@vip.qq.com进行添加
下面是公示名单:

# 开发与维护

## PHP 数据库层

- PHP 版的数据库连接与 CRUD 使用 [Medoo](https://github.com/catfan/Medoo)（MIT），副本在 `old_php/vendor/medoo/Medoo.php`，不再维护自写的 `yuDB` 类。
- 版本、SHA-256 与同步时间见 `old_php/vendor/medoo/UPSTREAM.md`。
- 上游由 `.github/workflows/sync-medoo.yml` 每周一 UTC 04:00 自动检查，有新版本时自动提交；也可以在 GitHub Actions 页面手动触发。
- `old_php/vendor/.htaccess` 已禁止 Apache 直接访问该目录；如果使用 nginx，请自行加：

  ```nginx
  location ^~ /vendor/ {
      deny all;
  }
  ```

## 前端静态资源

Vue 版所有脚本、图片、视频、Live2D 模型与图标字体都在 `new_vue/public/static/`，不再依赖外部 CDN，详见 `new_vue/README.md`。
