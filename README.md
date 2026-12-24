# 多元主题（Duoyuan）

> 一款基于 Typecho 的多功能博客主题 —— 完整继承 Joe 的能力，并加入可自由搭配的「多元外观系统」。

- 主题目录名：`Duoyuan`（后台设置存储键为 `theme:Duoyuan`，上线后请勿改名）
- 版本：1.0.0
- 环境：PHP ≥ 7.4（Typecho 1.2 / 1.3 均可）
- 内核来源：Joe 7.7.1（功能与数据结构保持一致，便于日后同步上游修复）

## 一、继承自 Joe 的能力（全部保留，未做删减）

| 模块 | 说明 |
| --- | --- |
| 自定义编辑器 | 后台文章/页面编辑器整体替换为 CodeMirror 6 的 Markdown 编辑器：实时预览、工具栏短代码、粘贴图片直传、每 5 秒自动存草稿、全屏、撤销重做、表格/代码块/任务列表、网易云音乐、B 站、DPlayer 等 |
| 编辑器二次开发 | 改 `assets/typecho/write/` 下的源码后执行 `npm i && npm run serve` 重新打包 `dist/index.bundle.js` |
| 短代码 | 提示条、按钮、卡片、折叠、时间线、标签页、进度条、隐藏内容（回复可见）、消息块、云标签等 |
| 视频 / 直播 / 影视 | `video.php`、`live.php`、文章内视频字段、自定义播放器解析接口 |
| 图库 | `[joe-gallery]` 短代码与带随机钥匙的图库管理页（存储于 `usr/uploads/joe-gallery`） |
| 页面模板 | 友链、留言板、壁纸、统计（census）、404 |
| SEO 与运维 | SiteMap、百度推送、文章过期提示、关键词/描述字段 |
| 互动 | 评论敏感词、字数限制、评论邮件通知（SMTP）、点赞、阅读量、打赏 |
| 主题色与夜间模式 | CSS 变量驱动，右下角月亮按钮切换并记忆 |

## 二、多元主题新增：多元外观系统

后台「外观 → 设置外观 → 多元设置」：

| 选项 | 作用 |
| --- | --- |
| 多元配色方案 | 6 套预设主色（天青 / 竹绿 / 落日橙 / 绯樱 / 星紫 / 石墨灰），默认保持 Joe 原版蓝 |
| 自定义主色 | 填写 `#ff6800` 之类色值，直接覆盖配色方案，白天与夜间同时生效 |
| 深色模式默认状态 | 「跟随访客」或「首次访问即深色」 |
| 卡片圆角风格 | 4px / 8px / 14px / 20px 四档，统一卡片、图片、按钮、输入框 |
| 内容区最大宽度 | 1140 / 1280 / 1440，手机端不受影响 |
| 文章正文字号 | 15 / 16 / 17px |
| 列表版式 | 原版图文列表 / 杂志网格卡片 / 极简无图列表（首页 + 分类 + 搜索 + 归档） |
| 毛玻璃卡片 | 半透明卡片 + 背景模糊，适合搭配壁纸或动态背景 |
| 多元编辑器字号 | 13–16px，只改后台编辑器观感，不动任何编辑能力 |

实现方式：全部通过 **CSS 变量 + `<html>` 上的 `duy-*` 类** 生效（`public/multi.php` 输出变量、`assets/css/duoyuan.css` 输出版式），不修改 Joe 的任何模板结构与脚本，因此关掉选项即等于原版效果，也便于日后跟进上游更新。

## 三、目录结构

```
Duoyuan/
├── assets/
│   ├── css/            Joe 原样式 + duoyuan.css（多元版式扩展）
│   ├── js/             Joe 原脚本
│   ├── typecho/
│   │   ├── config/     后台设置面板样式与脚本
│   │   └── write/      多元自定义编辑器（源码 + dist 打包产物）
│   ├── lib/            第三方库（jQuery、Swiper、Prism、APlayer 等）
│   └── thumb/          默认缩略图
├── core/               核心：路由/API、短代码解析、图库、SMTP、设置备份
├── library/            sitemap、播放器解析
├── public/             公共片段：header / footer / aside / include / config / multi
├── functions.php       设置表单（多元设置在此）
├── index.php           首页（同时是主题信息声明处）
├── archive.php         分类 / 标签 / 搜索 / 归档
├── post.php page.php   文章 / 独立页面
├── 404.php friends.php leaving.php wallpaper.php video.php live.php census.php gallery-page.php
└── screenshot.png      后台主题缩略图
```

## 四、二次开发约定

1. CSS：Joe 原样式为 `*.min.css`（由同名 `.min.scss` 编译），多元部分请写在 `assets/css/duoyuan.css`，不要直接改 `min.css`。
2. JS：前台脚本为 `joe.*.min.js`（源文件 `joe.*.js`）；编辑器脚本改动后必须重新 rollup 打包。
3. 设置项：Joe 原有设置沿用 `J` 前缀，多元新增设置统一使用 `JDY_` 前缀，避免与站点设置重名被覆盖。
4. 版本号：`core/function.php` 的 `_getVersion()` 是唯一来源，后台面板与页脚控制台签名都读它。

## 五、致谢

主题内核与编辑器来自 [Joe](https://github.com/HaoOuBa/Joe)（原作者 Joe），在此之上完成品牌化与多元外观扩展。本项目主页：https://www.xs2012.cn
