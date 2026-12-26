<?php

/**
 * 电视台
 *
 * @package custom
 *
 **/

/* ---------- 直播源：固定来自 autom3u.com（央视内置 + vbskycn/iptv 备用） ----------
 * 频道不再从正文里填：主源 autom3u 的中国订阅每 6 小时刷新一次，备用源 vbskycn/iptv 每 12 小时刷新，
 * 央视各台随主题内置（源目录页抓取并验活），过期先给旧内容、响应结束后再后台刷新，访客不用等。
 * 页面正文只用来写可选的节目单（@20:00 新闻联播）和说明文字。
 */
$tvIptv       = _duyIptvChannels();
$tvChannels   = $tvIptv['channels'];
$tvGroups     = $tvIptv['groups'];
$tvSourceTime = (int) $tvIptv['updated'];
$tvStale      = !empty($tvIptv['stale']);

$tvText = trim((string) $this->text);
/* 去掉 Typecho 的 Markdown 标记 */
$tvText = preg_replace('/^\s*<!--\s*markdown\s*-->\s*/i', '', $tvText);
if ('' === $tvText) {
  $tvText = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES, 'UTF-8');
}

/* 正文里只认节目单，其它行当说明文字 */
$tvGuide = array();

foreach (preg_split('/\r\n|\r|\n/', $tvText) as $tvLine) {
  $tvLine = trim($tvLine);
  if ('' === $tvLine || 0 === strpos($tvLine, '//') || 0 === strpos($tvLine, '#')) {
    continue;
  }

  /* 节目单 */
  if (0 === strpos($tvLine, '@')) {
    $tvRest = trim(substr($tvLine, 1));
    if ('' === $tvRest) {
      continue;
    }
    if (preg_match('/^(\d{1,2}[:：]\d{1,2})\s*[|｜\s]\s*(.+)$/u', $tvRest, $tvM)) {
      $tvGuide[] = array(
        'time' => str_replace('：', ':', $tvM[1]),
        'name' => trim($tvM[2]),
      );
    }
    continue;
  }
}

/* 节目单按时间排序 */
usort($tvGuide, function ($a, $b) {
  return strcmp($a['time'], $b['time']);
});

$tvStation = trim((string) $this->title);
if ('' === $tvStation) {
  $tvStation = $this->options->title;
}
/* 老页面标题写的是「多元电视台」，显示时统一收成「电视台」（导航名去后台改页面标题即可） */
$tvStation = preg_replace('/^多元(?=电视台)/u', '', $tvStation);
if ('' === $tvStation) {
  $tvStation = '电视台';
}
$tvNow  = date('H:i');
$tvHls  = _getAssets('player/artplaypro/hls.min.js', false);
$tvLinesTotal = 0;
foreach ($tvChannels as $tvC) {
  $tvLinesTotal += count($tvC['urls']);
}

/* 顶部这两个页签固定在前，其余分组按数量接着排 */
$tvTabOrder = array('央视' => 'CCTV', '卫视' => '卫视');
$tvTabs = array();
foreach ($tvTabOrder as $tvGkey => $tvGlabel) {
  if (!empty($tvGroups[$tvGkey])) {
    $tvTabs[$tvGkey] = array('label' => $tvGlabel, 'count' => $tvGroups[$tvGkey]);
  }
}
foreach ($tvGroups as $tvGkey => $tvGcount) {
  if ('' === $tvGkey || empty($tvGcount) || isset($tvTabs[$tvGkey])) continue;
  $tvTabs[$tvGkey] = array('label' => $tvGkey, 'count' => $tvGcount);
}
$tvFirstTab = '';
foreach ($tvTabs as $tvGkey => $tvG) {
  $tvFirstTab = $tvGkey;
  break;
}
?>
<!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    /* ===== 电视台：黑底 + 右侧频道栏 ===== */
    body {
      background: #0a0a0b;
    }

    .yspv {
      --yspv-bg: #0a0a0b;
      --yspv-rail: #141416;
      --yspv-rail-2: #1b1b1e;
      --yspv-line: #232327;
      --yspv-text: #d7d7db;
      --yspv-dim: #8b8b91;
      --yspv-hot: #e23b3b;
      background: var(--yspv-bg);
      margin: 0;
      padding: 16px 18px 24px;
      border-radius: 0;
    }

    /* 单列：页签 + 频道条在上，播放器在下 */
    .yspv__grid {
      display: flex;
      flex-direction: column;
      gap: 12px;
      align-items: stretch;
      max-width: 1600px;
      margin: 0 auto;
    }

    /* 左：画面 */
    .yspv__stage {
      position: relative;
      background: #000;
      border-radius: 4px;
      overflow: hidden;
      width: 100%;
      aspect-ratio: 16 / 9;
    }

    .yspv__frame {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #000;
    }

    .yspv__frame iframe,
    .yspv__frame video {
      width: 100%;
      height: 100%;
      border: 0;
      display: block;
      background: #000;
      object-fit: contain;
    }

    .yspv__standby {
      text-align: center;
      color: #6f6f75;
      padding: 20px;
    }

    .yspv__standby b {
      display: block;
      font-size: 15px;
      font-weight: 600;
      letter-spacing: 3px;
      color: #93939a;
      margin-bottom: 8px;
    }

    .yspv__standby span {
      font-size: 12px;
      line-height: 1.9;
      color: #6f6f75;
    }

    /* 画面顶部的「正在播放 / 时间」条 */
    .yspv__left {
      flex: 1 1 auto;
      min-width: 0;
    }

    .yspv__hd {
      display: flex;
      align-items: center;
      gap: 10px;
      height: 38px;
      padding: 0 12px;
      margin-bottom: 8px;
      border-radius: 4px;
      background: #131316;
      border-bottom: 1px solid var(--yspv-line);
      color: var(--yspv-dim);
      font-size: 12px;
      overflow: hidden;
    }

    .yspv__hd-live {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      flex: 0 0 auto;
      color: #9c9ca3;
    }

    .yspv__hd-live i {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: var(--yspv-hot);
      box-shadow: 0 0 0 3px rgba(226, 59, 59, .18);
    }

    .yspv__hd-name {
      color: #fff;
      font-size: 13px;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .yspv__hd-line {
      flex: 0 0 auto;
      padding: 1px 6px;
      border: 1px solid var(--yspv-line);
      border-radius: 2px;
      font-size: 11px;
      color: #8d8d95;
    }

    .yspv__hd-clock {
      margin-left: auto;
      flex: 0 0 auto;
      color: #8d8d95;
      font-variant-numeric: tabular-nums;
    }

    .yspv__hd-clock b {
      color: #cfcfd4;
      font-weight: 500;
    }

    /* 静音自动播放时的开声小按钮 */
    .yspv__sound {
      position: absolute;
      right: 12px;
      bottom: 12px;
      z-index: 4;
      appearance: none;
      border: 1px solid rgba(255, 255, 255, .28);
      background: rgba(0, 0, 0, .6);
      color: #fff;
      font-size: 12px;
      padding: 6px 11px;
      border-radius: 3px;
      cursor: pointer;
      backdrop-filter: blur(4px);
      transition: .18s;
    }

    .yspv__sound:hover {
      background: rgba(226, 59, 59, .9);
      border-color: transparent;
    }

    .yspv__sound[hidden] {
      display: none;
    }

    /* 画面下方的细工具条 */
    .yspv__ops {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      margin-top: 10px;
    }

    .yspv__ops button {
      appearance: none;
      border: 1px solid var(--yspv-line);
      background: transparent;
      color: var(--yspv-dim);
      font-size: 12px;
      line-height: 1;
      padding: 7px 11px;
      border-radius: 3px;
      cursor: pointer;
      transition: .18s;
    }

    .yspv__ops button:hover {
      color: #fff;
      border-color: #3a3a40;
      background: #1a1a1d;
    }

    .yspv__sub {
      margin-left: auto;
      font-size: 12px;
      color: var(--yspv-dim);
      min-height: 16px;
    }

    /* 下半区：播放器在左、频道列表拆到右侧 */
    .yspv__body {
      display: flex;
      align-items: stretch;
      gap: 16px;
      min-width: 0;
    }

    /* 右侧频道列表：靠父行（左列 16:9 画面）撑出确定高度，
       列表自身 flex:1 1 0 + min-height:0 才能内部滚动 */
    .yspv__rail {
      flex: 0 0 300px;
      width: 300px;
      min-height: 0;
      max-height: 720px;
      background: var(--yspv-rail);
      border: 1px solid var(--yspv-line);
      border-radius: 4px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    /* 页签行：整幅放在最上面，不随频道列表移动 */
    .yspv__tabs {
      display: flex;
      align-items: stretch;
      flex: 0 0 auto;
      overflow-x: auto;
      background: #101013;
      border: 1px solid var(--yspv-line);
      border-radius: 4px;
      scrollbar-width: none;
    }

    .yspv__tabs::-webkit-scrollbar {
      display: none;
    }

    .yspv__tab {
      appearance: none;
      border: 0;
      background: transparent;
      color: var(--yspv-dim);
      font-size: 15px;
      font-weight: 700;
      letter-spacing: 1px;
      padding: 14px 20px;
      cursor: pointer;
      white-space: nowrap;
      position: relative;
      transition: color .18s;
    }

    .yspv__tab:hover {
      color: #fff;
    }

    .yspv__tab.is-on {
      color: #fff;
    }

    .yspv__tab.is-on::after {
      content: '';
      position: absolute;
      left: 20px;
      right: 20px;
      bottom: 0;
      height: 2px;
      background: var(--yspv-hot);
    }

    /* 频道列表：右侧竖排、内部自己滚 */
    .yspv__list {
      flex: 1 1 0;
      min-height: 0;
      overflow-y: auto;
      overflow-x: hidden;
      overscroll-behavior: contain;
      scrollbar-width: thin;
      scroll-behavior: smooth;
    }

    .yspv__list::-webkit-scrollbar {
      width: 6px;
    }

    .yspv__list::-webkit-scrollbar-thumb {
      background: #2e2e33;
      border-radius: 3px;
    }

    .yspv__ch {
      appearance: none;
      display: flex;
      align-items: center;
      gap: 8px;
      width: 100%;
      text-align: left;
      border: 0;
      border-bottom: 1px solid var(--yspv-line);
      background: transparent;
      color: var(--yspv-text);
      font-size: 13px;
      line-height: 1.2;
      padding: 13px 14px;
      cursor: pointer;
      transition: background .15s, color .15s;
    }

    .yspv__ch:hover {
      background: var(--yspv-rail-2);
      color: #fff;
    }

    .yspv__ch.is-active {
      background: #2b2b31;
      color: #fff;
    }

    .yspv__ch.is-active::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      bottom: 0;
      width: 2px;
      background: var(--yspv-hot);
    }

    .yspv__ch {
      position: relative;
    }

    /* 关键：.yspv__ch 自身有 display:flex，会盖掉 [hidden] 的 UA display:none，
       必须显式声明，否则页签切换后频道列表不分央视/卫视/地方 */
    .yspv__ch[hidden] {
      display: none;
    }

    .yspv__ch-name {
      flex: 1 1 auto;
      min-width: 0;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    .yspv__ch-line {
      font-size: 11px;
      color: #6c6c73;
      flex: 0 0 auto;
    }

    .yspv__ch.is-active .yspv__ch-line {
      color: #a9a9b0;
    }

    .yspv__empty {
      padding: 22px 18px;
      font-size: 12px;
      line-height: 1.9;
      color: var(--yspv-dim);
    }

    /* 节目单 / 说明：黑底上的低调小块 */
    .yspv__extra {
      max-width: 1600px;
      margin: 18px auto 0;
      color: var(--yspv-dim);
      font-size: 12px;
      line-height: 1.9;
    }

    .yspv__guide {
      background: var(--yspv-rail);
      border-radius: 4px;
      padding: 14px 18px;
      margin-top: 12px;
    }

    .yspv__guide-hd {
      color: #fff;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 8px;
    }

    .yspv__guide-hd em {
      font-style: normal;
      color: var(--yspv-hot);
      margin-left: 8px;
      font-size: 12px;
    }

    .yspv__guide-item {
      display: flex;
      gap: 12px;
      padding: 3px 0;
    }

    .yspv__guide-item.is-now {
      color: #fff;
    }

    .yspv__guide-time {
      color: #7d7d85;
      flex: 0 0 48px;
    }

    .yspv__article p {
      margin: 4px 0;
    }

    @media (max-width: 900px) {
      .yspv {
        padding: 12px 10px 18px;
      }

      .yspv__body {
        flex-direction: column;
      }

      .yspv__rail {
        flex: 0 0 auto;
        width: 100%;
        height: 44vh;
        max-height: 44vh;
      }

      .yspv__ch {
        padding: 11px 12px;
      }
    }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="yspv" data-cid="<?php echo $this->cid ?>" data-station="<?php echo htmlspecialchars($tvStation, ENT_QUOTES, 'UTF-8'); ?>">

          <div class="yspv__grid">
            <!-- 页签行：整幅固定在最上面，不跟频道列表挪位置 -->
            <div class="yspv__tabs" id="duyTvFilters">
              <?php foreach ($tvTabs as $tvGkey => $tvG) : ?>
                <button type="button"
                  class="yspv__tab<?php echo $tvGkey === $tvFirstTab ? ' is-on' : ''; ?>"
                  data-group="<?php echo htmlspecialchars($tvGkey, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($tvG['label'], ENT_QUOTES, 'UTF-8'); ?></button>
              <?php endforeach; ?>
            </div>

            <div class="yspv__body">
              <!-- 播放器（左） -->
              <div class="yspv__left">
                <div class="yspv__hd">
                  <span class="yspv__hd-live"><i></i>正在播放</span>
                  <span class="yspv__hd-name" id="duyTvNow">待机中</span>
                  <span class="yspv__hd-line" id="duyTvLine"></span>
                  <span class="yspv__hd-clock">时间：<b id="duyTvClock"><?php echo date('H:i:s'); ?></b></span>
                </div>
                <div class="yspv__stage">
                  <div class="yspv__frame" id="duyTvFrame">
                    <div class="yspv__standby">
                      <b>NO SIGNAL</b>
                      <span>
                        <?php if (empty($tvChannels)) : ?>
                          直播源这次没取到，稍后刷新本页会自动重试。
                        <?php else : ?>
                          从右侧频道列表里选一个台开始收看
                        <?php endif; ?>
                      </span>
                    </div>
                  </div>
                  <button type="button" class="yspv__sound" id="yspvSound" hidden>🔇 点击开声</button>
                </div>
              </div>

              <!-- 频道列表（右） -->
              <div class="yspv__rail">
                <div class="yspv__list" id="duyTvChannels">
                  <?php if (empty($tvChannels)) : ?>
                    <div class="yspv__empty">
                      频道来自公开订阅（央视各台随主题内置，GitHub 上的 vbskycn/iptv 只做备用），
                      服务器这边网络通的时候刷新页面就会自动补上。
                    </div>
                  <?php else : ?>
                    <?php foreach ($tvChannels as $tvI => $tvCh) : ?>
                      <?php
                      $tvAlt = array_slice($tvCh['urls'], 1);
                      $tvShow = (string) $tvCh['group'] === (string) $tvFirstTab;
                      ?>
                      <button type="button"
                        class="yspv__ch"
                        data-index="<?php echo $tvI; ?>"
                        data-group="<?php echo htmlspecialchars($tvCh['group'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-name="<?php echo htmlspecialchars($tvCh['name'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-url="<?php echo htmlspecialchars($tvCh['urls'][0], ENT_QUOTES, 'UTF-8'); ?>"
                        data-alts="<?php echo htmlspecialchars(implode('|', $tvAlt), ENT_QUOTES, 'UTF-8'); ?>"
                        <?php echo $tvShow ? '' : ' hidden'; ?>>
                        <span class="yspv__ch-name"><?php echo htmlspecialchars($tvCh['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="yspv__ch-line"><?php echo count($tvCh['urls']); ?> 线</span>
                      </button>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- 细工具条 -->
          <div class="yspv__ops">
            <button type="button" data-act="next">换台</button>
            <button type="button" data-act="line">换线路</button>
            <button type="button" data-act="reload">重载</button>
            <span class="yspv__sub" id="duyTvSub">
              <?php echo count($tvChannels); ?> 个频道 / <?php echo $tvLinesTotal; ?> 条线路<?php if ($tvSourceTime > 0) : ?> · 源更新 <?php echo date('m-d H:i', $tvSourceTime); ?><?php echo $tvStale ? '（后台刷新中）' : ''; ?><?php endif; ?>
            </span>
          </div>

          <?php if (!empty($tvGuide) || !empty($tvText)) : ?>
            <div class="yspv__extra">
              <?php if (!empty($tvGuide)) : ?>
                <div class="yspv__guide">
                  <div class="yspv__guide-hd">今日节目单 <em>当前 <?php echo $tvNow; ?></em></div>
                  <?php
                  $tvNowIdx = -1;
                  foreach ($tvGuide as $tvGi => $tvG) {
                    if (strcmp($tvG['time'], $tvNow) <= 0) {
                      $tvNowIdx = $tvGi;
                    }
                  }
                  ?>
                  <?php foreach ($tvGuide as $tvGi => $tvG) : ?>
                    <div class="yspv__guide-item<?php echo $tvGi === $tvNowIdx ? ' is-now' : ''; ?>">
                      <span class="yspv__guide-time"><?php echo htmlspecialchars($tvG['time'], ENT_QUOTES, 'UTF-8'); ?></span>
                      <span><?php echo htmlspecialchars($tvG['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php
              $tvExtra = array();
              foreach (preg_split('/\r\n|\r|\n/', $tvText) as $tvLine) {
                $tvLine = trim($tvLine);
                if ('' === $tvLine || 0 === strpos($tvLine, '//') || 0 === strpos($tvLine, '#') || 0 === strpos($tvLine, '@') || false !== strpos($tvLine, '|') || false !== strpos($tvLine, '｜')) {
                  continue;
                }
                $tvExtra[] = $tvLine;
              }
              ?>
              <?php if (!empty($tvExtra)) : ?>
                <div class="yspv__article">
                  <?php foreach ($tvExtra as $tvLine) : ?>
                    <p><?php echo htmlspecialchars($tvLine, ENT_QUOTES, 'UTF-8'); ?></p>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>

  <script>
    (function () {
      var frame = document.getElementById('duyTvFrame');
      var nowEl = document.getElementById('duyTvNow');
      var lineEl = document.getElementById('duyTvLine');
      var subEl = document.getElementById('duyTvSub');
      var clockEl = document.getElementById('duyTvClock');
      var list = document.getElementById('duyTvChannels');
      var filters = document.getElementById('duyTvFilters');
      if (!frame || !list) return;

      /* 顶部条上的走秒 */
      if (clockEl) {
        var tickClock = function () {
          var d = new Date(), p = function (n) { return (n < 10 ? '0' : '') + n; };
          clockEl.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
        };
        tickClock();
        setInterval(tickClock, 1000);
      }

      var standbyHTML = frame.innerHTML;
      var current = null;
      var hlsObj = null;
      var soundBtn = document.getElementById('yspvSound');
      var curVideo = null;
      var watchTimer = null;

      /* 声音默认开：点台/换台本身就是用户手势，浏览器允许带声播放；
         只有「刚进页面就自动起播」这种没有手势的场景会被拦，先静音播起来，
         随后任意一次点击 / 播放开始都会自动再解除静音，实在不行还有右下角按钮兜底 */
      var soundOn = true;      /* 用户要声音 */
      var unmuteTries = 0;

      function syncSound() {
        if (!soundBtn) return;
        if (curVideo && curVideo.muted && !curVideo.paused) soundBtn.removeAttribute('hidden');
        else soundBtn.setAttribute('hidden', '');
      }

      function rememberSound(on) {
        try { localStorage.setItem('duyTvMuted', on ? '0' : '1'); } catch (e) {}
      }

      function tryUnmute(v) {
        v = v || curVideo;
        if (!v || !soundOn || unmuteTries > 6) return;
        if (!v.muted) { syncSound(); return; }
        /* 没有用户手势就硬解静音，Chrome 会直接「Unmuting failed and the element was paused」，
           画面反而被暂停，所以必须先确认页面拿到过真实交互 */
        if (!hasGesture()) return;
        unmuteTries++;
        v.muted = false;
        v.volume = 1;
        var p = v.play();
        if (p && p.catch) {
          p.catch(function () {
            if (v) {
              v.muted = true;
              var p2 = v.play();
              if (p2 && p2.catch) p2.catch(function () {});
            }
            syncSound();
          });
        }
        syncSound();
      }

      function hasGesture() {
        try {
          if (navigator.userActivation) return !!navigator.userActivation.hasBeenActive;
        } catch (e) {}
        return false;
      }

      function unmute() {
        if (!curVideo) return;
        soundOn = true;
        rememberSound(true);
        unmuteTries = 0;
        curVideo.muted = false;
        curVideo.volume = 1;
        var p = curVideo.play();
        if (p && p.catch) p.catch(function () {});
        syncSound();
      }

      /* 页面上任何一次真实点击 / 按键（点台、点页签、点工具条）都顺手把声音放出来 */
      document.addEventListener('pointerup', function () { tryUnmute(curVideo); }, true);
      document.addEventListener('keydown', function () { tryUnmute(curVideo); }, true);

      /* 静音先保证有画面：Chrome 的自动播放策略会拦掉没手势的带声起播，
         所以用「起播静音 + 一有手势立刻开声」的组合 */
      function kickPlay(v) {
        var tries = 0;
        var tick = function () {
          if (!v || !v.isConnected || tries > 14) return;
          tries++;
          if (!v.paused) return;
          var p = v.play();
          if (p && p.catch) {
            p.catch(function () {
              v.muted = true;
              var p2 = v.play();
              if (p2 && p2.catch) p2.catch(function () {});
            });
          }
          setTimeout(tick, 900);
        };
        setTimeout(tick, 600);
      }

      function bindSound(v) {
        curVideo = v;
        v.volume = 1;
        /* 点台是在手势里调进来的，可以直接带声起播；首屏自动起播没有手势，只能静音 */
        v.muted = !hasGesture();
        v.addEventListener('volumechange', syncSound);
        v.addEventListener('pause', syncSound);
        v.addEventListener('playing', function () {
          if (v.muted && hasGesture()) tryUnmute(v);
          syncSound();
        });
        var p = v.play();
        if (p && p.catch) p.catch(function () {});
        kickPlay(v);
        syncSound();
      }

      if (soundBtn) soundBtn.addEventListener('click', unmute);

      function setSub(t) { if (subEl) subEl.textContent = t || ''; }

      /* 直播代理：源地址编码成 ?duy_hls=… 交给本站转发，跨域 / Referer / http-https 混用都不再挡 */
      var proxyBase = location.origin + location.pathname + '?duy_hls=';
      function proxyUrl(u) {
        try {
          var s = window.btoa(unescape(encodeURIComponent(u)));
          return proxyBase + s.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        } catch (e) {
          return u;
        }
      }

      /* hls.js：Safari / iOS 用系统自带，其余浏览器懒加载主题自带的那份 */
      var hlsSrc = <?php echo json_encode($tvHls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
      var hlsState = 0;
      function ensureHls(cb) {
        if (window.Hls) return cb(true);
        if (!hlsSrc) return cb(false);
        if (hlsState === 3) return cb(false);
        if (hlsState === 1) { setTimeout(function () { ensureHls(cb); }, 150); return; }
        hlsState = 1;
        var s = document.createElement('script');
        s.src = hlsSrc;
        s.onload = function () { hlsState = 2; cb(!!window.Hls); };
        s.onerror = function () { hlsState = 3; cb(false); };
        document.head.appendChild(s);
      }

      function linesOf(btn) {
        var arr = [];
        var first = btn.getAttribute('data-url') || '';
        if (first) arr.push(first);
        var alts = btn.getAttribute('data-alts') || '';
        if (alts) {
          var parts = alts.split('|');
          for (var i = 0; i < parts.length; i++) {
            var v = parts[i].trim();
            if (v) arr.push(v);
          }
        }
        return arr;
      }

      function killPlayer() {
        if (watchTimer) { clearTimeout(watchTimer); watchTimer = null; }
        if (hlsObj) { try { hlsObj.destroy(); } catch (e) {} hlsObj = null; }
        frame.innerHTML = '';
      }

      function tryNext() {
        if (!current) return;
        if (current.idx + 1 < current.urls.length) {
          play(current.btn, current.idx + 1);
        } else {
          setSub('这个台的线路都没通，换一个台试试');
        }
      }

      function play(btn, lineIdx) {
        if (!btn) return;
        lineIdx = lineIdx || 0;
        var urls = linesOf(btn);
        var name = btn.getAttribute('data-name') || '';

        var items = list.querySelectorAll('.yspv__ch');
        for (var i = 0; i < items.length; i++) items[i].classList.remove('is-active');
        btn.classList.add('is-active');

        if (nowEl) nowEl.textContent = name || '待机中';
        if (lineEl) lineEl.textContent = urls.length > 1 ? '线路 ' + (lineIdx + 1) + '/' + urls.length : '';
        current = { btn: btn, urls: urls, idx: lineIdx, name: name };

        killPlayer();
        if (!urls.length) {
          frame.innerHTML = standbyHTML;
          setSub('这个台暂时没有可用线路');
          return;
        }

        var url = urls[lineIdx];
        var playUrl = proxyUrl(url);
        setSub(urls.length > 1 ? '线路 ' + (lineIdx + 1) + '/' + urls.length : '');

        if (!/\.m3u8(\?|$)/i.test(url)) {
          if (/\.(mp4|webm|ogv|ogg|mov)(\?|$)/i.test(url)) {
            var mv = document.createElement('video');
            mv.src = playUrl; mv.controls = true; mv.autoplay = true; mv.playsInline = true;
            mv.onerror = tryNext;
            frame.appendChild(mv);
            bindSound(mv);
          } else {
            var f = document.createElement('iframe');
            f.src = playUrl;
            f.setAttribute('allowfullscreen', 'true');
            f.setAttribute('allow', 'autoplay; fullscreen; encrypted-media; picture-in-picture');
            f.setAttribute('referrerpolicy', 'no-referrer');
            frame.appendChild(f);
          }
          return;
        }

        var v = document.createElement('video');
        v.controls = true;
        v.autoplay = true;
        v.muted = false;
        v.volume = 1;
        v.playsInline = true;
        v.setAttribute('webkit-playsinline', 'true');
        v.setAttribute('x5-playsinline', 'true');
        frame.appendChild(v);
        bindSound(v);

        /* 18 秒还是连元数据都没拿到，就当这条线路是死的，自动换下一条 */
        if (watchTimer) clearTimeout(watchTimer);
        watchTimer = setTimeout(function () {
          if (v.videoWidth === 0 && v.readyState === 0) tryNext();
        }, 18000);
        v.addEventListener('loadedmetadata', function () {
          if (v.videoWidth > 0 && watchTimer) { clearTimeout(watchTimer); watchTimer = null; }
        });

        if (v.canPlayType('application/vnd.apple.mpegurl') && !window.MediaSource) {
          v.src = playUrl;
          v.onerror = tryNext;
          return;
        }

        ensureHls(function (ok) {
          if (!ok) {
            v.src = playUrl;
            v.onerror = tryNext;
            setSub('浏览器缺 HLS 组件，已改用系统播放');
            return;
          }
          try {
            hlsObj = new window.Hls({ maxBufferLength: 30, manifestLoadingTimeOut: 12000 });
            hlsObj.loadSource(playUrl);
            hlsObj.attachMedia(v);
            hlsObj.on(window.Hls.Events.ERROR, function (e, data) {
              if (!data || !data.fatal) return;
              tryNext();
            });
          } catch (err) {
            tryNext();
          }
        });
      }

      /* 点台 */
      list.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.yspv__ch') : null;
        if (btn) play(btn, 0);
      });

      /* 页签筛选 */
      function applyGroup(g) {
        var items = list.querySelectorAll('.yspv__ch');
        for (var i = 0; i < items.length; i++) {
          var hit = (g === 'all' || items[i].getAttribute('data-group') === g);
          if (hit) items[i].removeAttribute('hidden');
          else items[i].setAttribute('hidden', '');
        }
        list.scrollTop = 0;
      }

      if (filters) {
        filters.addEventListener('click', function (e) {
          var tab = e.target.closest ? e.target.closest('.yspv__tab') : null;
          if (!tab) return;
          var tabs = filters.querySelectorAll('.yspv__tab');
          for (var i = 0; i < tabs.length; i++) tabs[i].classList.remove('is-on');
          tab.classList.add('is-on');
          applyGroup(tab.getAttribute('data-group') || 'all');
        });
      }

      /* 默认播第一个可见台 */
      var first = list.querySelector('.yspv__ch:not([hidden])');
      if (first) play(first, 0);

      /* 工具条 */
      var ops = document.querySelector('.yspv__ops');
      if (ops) {
        ops.addEventListener('click', function (e) {
          var b = e.target.closest ? e.target.closest('button') : null;
          if (!b) return;
          var act = b.getAttribute('data-act');
          var items = list.querySelectorAll('.yspv__ch:not([hidden])');

          if (act === 'reload') {
            if (current && current.btn) play(current.btn, current.idx);
          } else if (act === 'line') {
            if (current && current.urls.length > 1) {
              play(current.btn, (current.idx + 1) % current.urls.length);
            } else {
              setSub('这个台只有一条线路');
            }
          } else if (act === 'next' && items.length) {
            var idx = 0;
            for (var i = 0; i < items.length; i++) {
              if (items[i].classList.contains('is-active')) { idx = i; break; }
            }
            var cand = items[(idx + 1) % items.length];
            if (cand) play(cand, 0);
          }
        });
      }
    })();
  </script>
</body>

</html>
