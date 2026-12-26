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
    /* 深色模式的四种策略（多元设置 → 深色模式状态）：
         auto     跟随访客系统（默认）：prefers-color-scheme 深色就深色
         schedule 定时切换：06:00–19:59 白天，20:00–05:59 深色（时间固定，不可设置）
         light    自选白天
         night    自选夜间
       访客用右下角月亮按钮手动切换后，长期记忆（localStorage: data-night = night|light）；
       定时模式下手动切换只记到本次会话（sessionStorage），关掉浏览器后重新按时段走。 */
    var mode = <?php echo json_encode($dyNightMode); ?> || 'auto';
    window.DUY_NIGHT_MODE = mode;

    var store = null, session = null;
    try {
      store = localStorage.getItem('data-night');
      session = sessionStorage.getItem('duy-night-session');
    } catch (e) {}

    function systemPref() {
      try {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'night' : 'light';
      } catch (e) {
        return 'light';
      }
    }

    function byClock() {
      var h = new Date().getHours();
      /* 6:00 起算白天，20:00 转深色（19:59 仍是白天） */
      return (h >= 6 && h < 20) ? 'light' : 'night';
    }

    var want;
    if (mode === 'schedule') {
      want = (session === 'night' || session === 'light') ? session : byClock();
    } else if (store === 'night' || store === 'light') {
      want = store;                    /* 访客手动选过就听访客的 */
    } else if (mode === 'night') {
      want = 'night';
    } else if (mode === 'light') {
      want = 'light';
    } else {
      want = systemPref();             /* 跟随访客 */
    }

    if (want === 'night') html.setAttribute('data-night', 'night');

    /* 跟随访客时，系统在页面开着的时候改了配色也跟着变（访客手动选过就不再插手） */
    if (mode === 'auto' && store !== 'night' && store !== 'light') {
      try {
        var mq = window.matchMedia('(prefers-color-scheme: dark)');
        var follow = function () {
          var picked = null;
          try { picked = localStorage.getItem('data-night'); } catch (e) {}
          if (picked === 'night' || picked === 'light') return;
          if (mq.matches) html.setAttribute('data-night', 'night');
          else html.removeAttribute('data-night');
        };
        mq.addEventListener ? mq.addEventListener('change', follow) : mq.addListener(follow);
      } catch (e) {}
    }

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