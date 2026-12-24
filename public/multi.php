<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
/**
 * 多元外观变量输出
 * 位置：public/include.php 末尾引入，保证在 Joe 原有 CSS 之后生效（同优先级靠后覆盖）
 * 说明：这里只输出 CSS 变量与少量覆盖规则，不改动 Joe 的任何结构和脚本
 */
$dy = _getMultiVars();
?>
<style id="duoyuan-multi">
  html {
    --duy-width: <?php echo $dy['width']; ?>px;
    --duy-font: <?php echo $dy['font']; ?>px;
    --radius-wrap: <?php echo $dy['radiusWrap']; ?>;
    --radius-inner: <?php echo $dy['radiusInner']; ?>;
    <?php if ($dy['theme']) : ?>--theme: <?php echo $dy['theme']; ?>;
    <?php endif; ?>
  }
  <?php if ($dy['theme']) : ?>
  /* 夜间模式使用同一主色，避免自定义配色在深色下失效 */
  html[data-night='night'] body {
    --theme: <?php echo $dy['theme']; ?>;
  }
  <?php endif; ?>

  /* 内容区宽度 */
  html .joe_container {
    max-width: var(--duy-width);
  }

  /* 正文字号 */
  html .joe_detail__article,
  html .joe_detail__article p,
  html .joe_detail__article li {
    font-size: var(--duy-font);
  }

  /* 多元列表版式：隐藏 Joe 原版分隔线（具体排布见 duoyuan.css） */
  html.duy-layout-grid .joe_list__item > .line,
  html.duy-layout-min .joe_list__item > .line,
  html.duy-layout-forum .joe_list__item > .line,
  html.duy-layout-store .joe_list__item > .line {
    display: none;
  }

  <?php if ($dy['glass']) : ?>
  /* 毛玻璃卡片 */
  html body {
    --background: rgba(255, 255, 255, 0.72);
    --box-shadow: 0 8px 28px -14px rgba(15, 23, 42, 0.35);
  }
  html[data-night='night'] body {
    --background: rgba(35, 35, 35, 0.72);
  }
  html.duy-glass .joe_list__item,
  html.duy-glass .joe_detail__article-wrap,
  html.duy-glass .joe_aside__item {
    -webkit-backdrop-filter: blur(8px);
    backdrop-filter: blur(8px);
  }
  <?php endif; ?>
</style>
