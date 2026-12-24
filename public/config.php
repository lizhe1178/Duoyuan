<?php
/* 多元外观：站点级变量（颜色、圆角、宽度、字号、版式、深色策略） */
$dy = _getMultiVars();
$dyTheme = $dy['theme'];
$dyBodyClass = $dy['classes'];
$dyNightMode = $dy['night'];
?>
<script>
  (function () {
    var html = document.documentElement;
    /* 访客上次的选择优先 */
    if (localStorage.getItem("data-night")) html.setAttribute("data-night", "night");
    <?php if ($dyNightMode === 'night') : ?>
    /* 多元设置：首次访问即深色，切换后仍以访客选择为准 */
    if (!localStorage.getItem("data-night")) {
      html.setAttribute("data-night", "night");
      localStorage.setItem("data-night", "night");
    }
    <?php endif; ?>
    <?php if ($dyBodyClass !== '') : ?>
    html.className += " <?php echo $dyBodyClass ?>";
    <?php endif; ?>
  })();
  window.Joe = {
    THEME_URL: `<?php Helper::options()->themeUrl() ?>`,
    BASE_API: `<?php echo $this->options->rewrite == 0 ? Helper::options()->rootUrl . '/index.php/joe/api' : Helper::options()->rootUrl . '/joe/api' ?>`,
    DYNAMIC_BACKGROUND: `<?php $this->options->JDynamic_Background() ?>`,
    WALLPAPER_BACKGROUND_PC: `<?php $this->options->JWallpaper_Background_PC() ?>`,
    IS_MOBILE: /windows phone|iphone|android/gi.test(window.navigator.userAgent),
    BAIDU_PUSH: <?php echo $this->options->JBaiduToken ? 'true' : 'false' ?>,
    DOCUMENT_TITLE: `<?php $this->options->JDocumentTitle() ?>`,
    LAZY_LOAD: `<?php _getLazyload() ?>`,
    BIRTHDAY: `<?php $this->options->JBirthDay() ?>`,
    MOTTO: `<?php _getAsideAuthorMotto() ?>`,
    PAGE_SIZE: `<?php $this->parameter->pageSize() ?>`
  }
</script>
<?php
$fontUrl = $this->options->JCustomFont;
$fontFormat = 'woff2';
if (strpos($fontUrl, 'woff2') !== false) $fontFormat = 'woff2';
elseif (strpos($fontUrl, 'woff') !== false) $fontFormat = 'woff';
elseif (strpos($fontUrl, 'ttf') !== false) $fontFormat = 'truetype';
elseif (strpos($fontUrl, 'eot') !== false) $fontFormat = 'embedded-opentype';
elseif (strpos($fontUrl, 'svg') !== false) $fontFormat = 'svg';
?>
<style>
  @font-face {
    font-family: 'Joe Font';
    font-weight: 400;
    font-style: normal;
    font-display: swap;
    src: url('<?php echo $fontUrl ?>');
    <?php if ($fontFormat) : ?>src: url('<?php echo $fontUrl ?>') format('<?php echo $fontFormat ?>');
    <?php endif; ?>
  }

  body {
    <?php if ($fontUrl) : ?>font-family: 'Joe Font';
    <?php else : ?>font-family: 'Helvetica Neue', Helvetica, 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', '微软雅黑', Arial, sans-serif;
    <?php endif; ?>
  }

  body::before {
    background: <?php if (_isMobile()) {
                  echo $this->options->JWallpaper_Background_WAP ? "url(" . $this->options->JWallpaper_Background_WAP . ")" : "#f5f5f5";
                } else {
                  echo $this->options->JWallpaper_Background_PC ? "url(" . $this->options->JWallpaper_Background_PC . ")" : "#f5f5f5";
                } ?>;
    background-position: center 0;
    background-repeat: no-repeat;
    background-size: cover;
  }

  <?php $this->options->JCustomCSS() ?>
</style>