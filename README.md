# 多元主题 Duoyuan

基于 [Joe](https://github.com/HaoOuBa/Joe) 全功能内核二次开发的 Typecho 博客 / 影视主题。保留 Joe 的全部能力，在此基础上做品牌化改造，并新增多元外观系统、视频设置与播放器内核切换、微信/QQ 防洪拦截、仓库卡片，以及后台一键升级。

| 项目 | 值 |
| --- | --- |
| 当前版本 | **1.3.2**（唯一来源：`index.php` 头部注释的 `@version`） |
| 主题目录名 | `Duoyuan`（后台存储键 `theme:Duoyuan`，上线后请勿改名） |
| 运行环境 | PHP ≥ 7.4（推荐 8.x）、Typecho 1.2 / 1.3 |
| 内核来源 | Joe 7.7.1（功能与数据结构保持一致，便于跟进上游修复） |
| 文件规模 | 约 350 个文件 |

> 一键升级需要 `ZipArchive`（php-zip）。缺这个扩展时后台会明确提示，手工覆盖升级照常可用。

---

## 一、功能总览

### 1.1 继承自 Joe（全部保留）

| 模块 | 说明 |
| --- | --- |
| 自定义编辑器 | 后台文章/页面替换为 CodeMirror 6 的 Markdown 编辑器：实时预览、短代码工具栏、粘贴图片直传、5 秒自动存草稿、全屏、表格/代码块/任务列表、网易云 / B 站 / DPlayer 插入 |
| 编辑器二次开发 | 改 `assets/typecho/write/` 源码后 `npm i && npm run serve` 重新打包 `dist/index.bundle.js` |
| 短代码 | 提示条、按钮、卡片、折叠、时间线、标签页、进度条、回复可见、消息块、云标签等 |
| 视频 / 直播 / 影视 | `video.php`、`live.php`、文章视频字段、自定义解析接口 |
| 图库 | `[joe-gallery]` 短代码与带随机钥匙的图库管理页（存 `usr/uploads/joe-gallery`） |
| 页面模板 | 友链、留言板、壁纸、统计（census）、404 |
| SEO 与运维 | SiteMap、百度推送、文章过期提示、关键词/描述字段 |
| 互动 | 评论敏感词、字数限制、SMTP 评论通知、点赞、阅读量、打赏 |
| 主题色 / 夜间模式 | CSS 变量驱动，右下角月亮按钮切换并记忆 |

### 1.2 多元主题新增

| 模块 | 说明 |
| --- | --- |
| 多元外观系统 | 6 套配色 + 自定义主色、深色模式默认态、四档圆角、三档内容宽度、正文字号、三种列表版式、毛玻璃卡片、编辑器字号；全部走 CSS 变量 + `<html>` 上的 `duy-*` 类，关掉即等于原版 |
| 图库相册 | 图库支持自由命名相册（如「李哲的相册」「老婆的相册」）：新建 / 改名 / 删除，上传时选相册或现场新建，单张照片可移动；前台 `[joe-gallery albums]` 出相册封面墙，`[joe-gallery album="相册名"]` 单相册；删相册只解归档、不删文件 |
| 视频设置 | 两套播放器内核可切：`Joe 播放器`（最稳默认）/ `ArtPlayPro 播放器`（内置 ArtPlayPro 皮肤，不依赖外部服务器）；另含苹果CMS 开放 API、自定义解析接口 |
| 全站无弹幕 | 两套内核只保留播放能力；ArtPlayPro 的发弹幕入口已注释，需要弹幕请另行接入 |
| 防洪拦截 | 微信 / QQ 内置浏览器打开前台时拦到提示页（可自定义跳转地址），正常浏览器、管理员、`/joe/api` 不受影响 |
| 仓库卡片 | 侧边栏展示 GitHub / Gitee 仓库卡：简介、语言、Star / Fork（缓存 6 小时，可填备用数字） |
| 电视台模板 | `tv.php` 自定义页面：正文按「频道：名称 \| 播放地址 \| 类型」+ 节目单解析 |
| 版本更新 | 后台「最新公告」里内置版本面板：进后台自动比对清单，有新版本点亮「立即升级」，升级前自动备份整目录、失败回滚、只留最近 3 份备份 |

---

## 二、目录结构

```
Duoyuan/
├── index.php                 首页 / 列表页；头部 @version 是唯一版本来源
├── post.php / page.php / archive.php   详情页 / 独立页面 / 归档
├── functions.php             后台「设置外观」全部页签、设置项、最新公告卡片
├── core/
│   ├── core.php              装配入口：加载模块、themeInit 挂路由、文章自定义字段
│   ├── function.php          公共函数：_getVersion、防洪、仓库卡片、缩略图等
│   ├── update.php            更新升级：读清单、比对、下载、备份、覆盖、回滚
│   ├── route.php             /joe/api 各接口实现（前端接口都在这）
│   ├── short.php             短代码解析 + _getPlayerBase() 播放地址拼接
│   ├── backup.php            后台左下角「备份设置 / 还原 / 删除」
│   └── parse.php / widget.php / factory.php / gallery.php / phpmailer.php / smtp.php
├── public/                   公共片段：header / footer / aside / comment / multi / config …
├── library/                  player.php（Joe 原版播放页，默认内核）、sitemap.php
├── player/artplaypro/        内置 ArtPlayPro 播放页（artplayer.html + 皮肤资源）
├── assets/
│   ├── css/duoyuan.css       多元外观（配色 / 版式 / 圆角 / 毛玻璃）
│   ├── typecho/config/       后台设置页脚本与样式（含 duy.update.admin.*）
│   ├── typecho/write/        后台 Markdown 编辑器源码与打包产物
│   └── lib/ owo/ thumb/ …    第三方库、表情、默认缩略图
├── tv.php / video.php / live.php / wallpaper.php / gallery-page.php / leaving.php / census.php / friends.php
└── screenshot.png
```

---

## 三、安装

1. 下载本仓库，把整个目录放进 `usr/themes/Duoyuan`（**目录名必须是 `Duoyuan`**）；
2. 后台 → 控制台 → 外观 → 启用「多元主题」；
3. 后台 → 设置外观，按需配置后「保存设置」；
4. 前台 `Ctrl+F5` 强刷。

文章、评论、主题设置在数据库里，换主题目录不会丢。首次运行会自动补齐 Joe 体系依赖的 `views` / `agree` 字段。

---

## 四、后台页签（设置外观）

顺序即日常使用顺序，共 9 个：

| # | 页签 | 主要内容 |
| --- | --- | --- |
| 1 | 最新公告 | 版本更新面板（当前版本 + 状态徽章 + 立即升级）+ 更新内容 |
| 2 | 全局设置 | 静态资源 CDN、评论开关、微信/QQ 防洪拦截、防洪跳转地址等 |
| 3 | 首页设置 | 轮播、置顶、首页模块开关 |
| 4 | 多元设置 | 多元外观系统（配色 / 深色 / 圆角 / 宽度 / 字号 / 版式 / 毛玻璃 / 编辑器字号） |
| 5 | 图片设置 | Favicon、Logo、默认缩略图、懒加载图、背景壁纸 |
| 6 | 文章设置 | 文章页排版、版权、分享、目录、代码高亮 |
| 7 | 视频设置 | 播放器内核、ArtPlayPro 播放页地址、苹果CMS API、自定义解析接口 |
| 8 | 侧栏设置 | 作者信息、公告、仓库卡片、那年今日、舔狗日记等模块 |
| 9 | 其他设置 | 友链、统计代码、备案号、自定义 CSS / JS |

左下角另有「备份设置 / 还原备份 / 删除备份」，改配置前建议先留档。

> 新增设置项的写法：在 `functions.php` 里 `new Typecho_Widget_Helper_Form_Element_*`，再用 `setAttribute('class', 'joe_content joe_xxx')` 指定归属页签；页签显隐由 `joe.config.min.js` 负责。

---

## 五、播放器

| 内核 | 地址 | 说明 |
| --- | --- | --- |
| `joe`（默认） | `library/player.php?url=` | Joe 原版 iframe，最稳、最省资源 |
| `artplaypro` | `player/artplaypro/artplayer.html?url=` | 内置 ArtPlayPro 皮肤（ArtPlayer 内核）：清晰度、倍速、画中画、网页全屏、网络状态 |

- 拼接逻辑在 `core/short.php` 的 `_getPlayerBase()`：自定义解析接口 → 选中的内核 → 主题自带播放器；
- 「ArtPlayPro 播放页地址」留空用内置那份，填了就用你指定的（末尾带不带 `?url=` 都行）；
- 内置那份属第三方文件，对方更新后覆盖 `player/artplaypro/` 即可；
- 两套内核都不含弹幕。

---

## 六、图库与相册

管理入口：后台「设置外观 → 多元设置 → 图库」下方那个「进入图库管理」按钮（地址带随机钥匙，不写进任何文档，别人猜不到）。数据都在 `usr/uploads/joe-gallery`：照片文件 + `gallery.json` 索引（`albums` 相册列表 + `items` 照片列表），不写数据库、不占文章附件。

| 操作 | 说明 |
| --- | --- |
| 新建相册 | 填名字点「新建相册」，1–30 字，重名会被拒绝 |
| 改名 / 删除相册 | 每条相册右侧「改名」「删除相册」；删除只是把照片退回「未分类」，照片文件不删 |
| 上传 | 选文件 → 选相册（或填新相册名现场建）→ 上传，一次可多选，单张 ≤ 8MB |
| 移动 | 每张照片下方的下拉框换相册，点「移动」 |
| 筛选 | 顶部「全部 / 各相册 / 未分类」带张数，点即筛选 |

前台短代码（写在文章或页面正文里）：

```
[joe-gallery albums]                   相册封面墙，点相册进入（封面取该相册最新一张）
[joe-gallery album="李哲的相册"]        只显示这个相册，写相册名或相册 id 都行
[joe-gallery]                          全部照片
[joe-gallery limit="6" columns="4"]     只取最新 6 张、一行 4 张
[joe-gallery ids="abc123,def456"]       指定几张并按顺序排列
```

- 相册专题模板 `gallery-page.php`（新建页面时选「图库」模板）默认**只输出相册**，点进相册再看该册照片，不用写短代码；一个相册都没建时自动兜底显示全部照片；
- 进入相册走当前页 `?album=相册id`，顶部有「← 返回相册」，相册内照片用独立 fancybox 分组；
- 老版本只有照片、没有相册时，读取时自动补空相册列表，历史照片归入「未分类」，不需要手动迁移。

---

## 七、常见问题

**怎么没有「检查更新」按钮？** 已取消，进后台自动比对，徽章就是结果。
**清单地址在哪改？** 界面不展示，改 `core/update.php` 的 `_duyUpdateManifestUrl()` 默认值，或写 `theme:Duoyuan` 配置里的 `JDY_UpdateUrl`。
**微信里打开被拦？** 那是防洪拦截在生效，全局设置里可以关。
**为什么不带弹幕？** 按需求全站去除，需要弹幕请自行接入第三方播放器。

---

## 八、致谢与说明

- 内核与大量模板能力来自 **Joe**（HaoOuBa/Joe），本仓库在其 7.7.1 基础上做二次开发；
- 内置播放器皮肤来自苹果CMS 生态的 **ArtPlayPro**（ArtPlayer 内核），版权归原作者；
- 其余第三方库见 `assets/lib/`，各自遵循其原始许可；
- 本仓库的多元改造部分（外观系统、视频设置、防洪、仓库卡、更新升级）为本项目自研，二次分发请保留出处说明。
