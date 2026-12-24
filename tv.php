<?php

/**
 * 电视台
 *
 * @package custom
 *
 **/

/* ---------- 解析页面正文里的频道 / 节目单 ----------
 * 频道：名称 | 播放地址 | 类型(iframe/video/hls，可省，默认 iframe) | 副标题(可省)
 * 节目单：@20:00 新闻联播  或  @20:00|新闻联播
 * 空行、以 // 或 # 开头的行忽略
 */
$tvText = trim((string) $this->text);
/* 去掉 Typecho 的 Markdown 标记 */
$tvText = preg_replace('/^\s*<!--\s*markdown\s*-->\s*/i', '', $tvText);
if ('' === $tvText) {
  $tvText = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES, 'UTF-8');
}

$tvChannels = array();
$tvGuide    = array();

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

  /* 频道 */
  $tvParts = array_map('trim', preg_split('/[\|\x{FF5C}]/u', $tvLine));
  $tvName  = isset($tvParts[0]) ? $tvParts[0] : '';
  $tvUrl   = isset($tvParts[1]) ? $tvParts[1] : '';
  if ('' === $tvName) {
    continue;
  }

  $tvType = isset($tvParts[2]) ? strtolower($tvParts[2]) : '';
  if (!in_array($tvType, array('iframe', 'video', 'hls'), true)) {
    $tvType = preg_match('/\.(mp4|webm|ogv|ogg|mov)(\?|$)/i', $tvUrl) ? 'video' : (preg_match('/\.m3u8(\?|$)/i', $tvUrl) ? 'hls' : 'iframe');
  }

  $tvChannels[] = array(
    'name' => $tvName,
    'url'  => $tvUrl,
    'type' => $tvType,
    'sub'  => isset($tvParts[3]) ? $tvParts[3] : '',
  );
}

/* 节目单按时间排序 */
usort($tvGuide, function ($a, $b) {
  return strcmp($a['time'], $b['time']);
});

$tvStation = trim((string) $this->title);
if ('' === $tvStation) {
  $tvStation = $this->options->title;
}
$tvLogo = (string) $this->options->JLogo;
$tvInitial = '';
if (preg_match('/^./u', $tvStation, $tvM1)) {
  $tvInitial = $tvM1[0];
}
$tvSite = $this->options->siteUrl;
$tvNow  = date('H:i');
?>
<!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    /* ===== 多元主题：电视台模板 ===== */
    .duy-tv {
      --tv-radius: 14px;
      display: flex;
      flex-direction: column;
      gap: 16px;
      padding-bottom: 10px;
    }

    /* 台标条 */
    .duy-tv__bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 16px 20px;
      background: var(--background, #fff);
      border-radius: var(--tv-radius);
      box-shadow: 0 2px 12px rgba(15, 23, 42, .05);
    }

    .duy-tv__brand {
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 0;
    }

    .duy-tv__logo {
      width: 42px;
      height: 42px;
      flex: 0 0 42px;
      border-radius: 12px;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, var(--theme, #409eff), rgba(64, 158, 255, .45));
      color: #fff;
      font-size: 20px;
      font-weight: 700;
      letter-spacing: 1px;
    }

    .duy-tv__logo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    /* 有站点 Logo 时，按真实比例展示，不塞进方块裁切 */
    .duy-tv__logo.is-img {
      width: auto;
      min-width: 42px;
      max-width: 132px;
      padding: 0;
      background: none;
      border-radius: 0;
      flex: 0 0 auto;
    }

    .duy-tv__logo.is-img .duy-tv__logo-img {
      width: auto;
      height: 38px;
      max-width: 132px;
      object-fit: contain;
      object-position: left center;
    }

    .duy-tv__names {
      min-width: 0;
    }

    .duy-tv__name {
      display: block;
      font-size: 18px;
      font-weight: 700;
      color: var(--main, #303133);
      line-height: 1.3;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .duy-tv__slogan {
      display: block;
      font-size: 12px;
      color: var(--minor, #909399);
      margin-top: 2px;
    }

    .duy-tv__live {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      height: 20px;
      padding: 0 8px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .5px;
      color: #fff;
      background: #f43f5e;
      flex: 0 0 auto;
    }

    .duy-tv__live i {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: #fff;
      animation: duyTvBlink 1.4s ease-in-out infinite;
    }

    @keyframes duyTvBlink {
      0%, 100% { opacity: 1; }
      50% { opacity: .25; }
    }

    .duy-tv__clock {
      text-align: right;
      line-height: 1.25;
      flex: 0 0 auto;
    }

    .duy-tv__time {
      display: block;
      font-size: 24px;
      font-weight: 700;
      color: var(--main, #303133);
      font-variant-numeric: tabular-nums;
      letter-spacing: 1px;
    }

    .duy-tv__date {
      display: block;
      font-size: 12px;
      color: var(--minor, #909399);
      margin-top: 2px;
    }

    /* 舞台：播放器 + 频道 */
    .duy-tv__stage {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 232px;
      gap: 16px;
      align-items: start;
    }

    .duy-tv__screen {
      background: var(--background, #fff);
      border-radius: var(--tv-radius);
      padding: 12px;
      box-shadow: 0 2px 12px rgba(15, 23, 42, .05);
      min-width: 0;
    }

    .duy-tv__frame {
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;
      border-radius: 10px;
      overflow: hidden;
      background: #0b1020;
    }

    .duy-tv__frame iframe,
    .duy-tv__frame video {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      border: 0;
      display: block;
      background: #000;
    }

    /* 待机画面：彩条 */
    .duy-tv__standby {
      position: absolute;
      inset: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 10px;
      color: #fff;
      text-align: center;
      padding: 20px;
      background: repeating-linear-gradient(
        90deg,
        #c0c0c0 0 14.28%,
        #c8c832 14.28% 28.56%,
        #28c8c8 28.56% 42.84%,
        #28c832 42.84% 57.12%,
        #c828c8 57.12% 71.4%,
        #c82828 71.4% 85.68%,
        #2828c8 85.68% 100%
      );
      filter: saturate(.85);
    }

    .duy-tv__standby::after {
      content: '';
      position: absolute;
      inset: 0;
      background: rgba(6, 10, 22, .62);
    }

    .duy-tv__standby > * {
      position: relative;
      z-index: 1;
    }

    .duy-tv__standby-ico {
      width: 46px;
      height: 46px;
      border-radius: 50%;
      border: 2px solid rgba(255, 255, 255, .8);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .duy-tv__standby-txt {
      font-size: 15px;
      letter-spacing: 2px;
      font-weight: 600;
    }

    .duy-tv__standby-sub {
      font-size: 12px;
      color: rgba(255, 255, 255, .75);
      line-height: 1.7;
      max-width: 380px;
    }

    /* 正在播放条 */
    .duy-tv__now {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 12px 4px 2px;
      flex-wrap: wrap;
    }

    .duy-tv__now-label {
      font-size: 11px;
      color: #fff;
      background: var(--theme, #409eff);
      border-radius: 4px;
      padding: 2px 6px;
      flex: 0 0 auto;
    }

    .duy-tv__now-name {
      font-size: 15px;
      font-weight: 700;
      color: var(--main, #303133);
    }

    .duy-tv__now-sub {
      font-size: 12px;
      color: var(--minor, #909399);
    }

    .duy-tv__ops {
      display: flex;
      gap: 8px;
      padding: 10px 4px 2px;
      flex-wrap: wrap;
    }

    .duy-tv__ops button {
      height: 30px;
      padding: 0 12px;
      font-size: 12px;
      color: var(--minor, #909399);
      background: var(--classD, #f2f6fc);
      border: 1px solid var(--classC, #e4e7ed);
      border-radius: 8px;
      cursor: pointer;
      transition: .2s;
      font-family: inherit;
    }

    .duy-tv__ops button:hover {
      color: var(--theme, #409eff);
      border-color: var(--theme, #409eff);
    }

    /* 频道列表 */
    .duy-tv__channels {
      background: var(--background, #fff);
      border-radius: var(--tv-radius);
      padding: 12px;
      box-shadow: 0 2px 12px rgba(15, 23, 42, .05);
      max-height: 520px;
      overflow-y: auto;
    }

    .duy-tv__ch-title {
      font-size: 13px;
      font-weight: 700;
      color: var(--main, #303133);
      padding: 2px 4px 10px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .duy-tv__ch-count {
      font-weight: 400;
      font-size: 11px;
      color: var(--minor, #909399);
    }

    .duy-tv__ch-item {
      display: flex;
      align-items: center;
      gap: 8px;
      width: 100%;
      text-align: left;
      padding: 9px 10px;
      border: 1px solid transparent;
      border-radius: 10px;
      background: transparent;
      cursor: pointer;
      transition: .18s;
      color: var(--main, #303133);
      font-size: 13px;
      font-family: inherit;
      line-height: 1.4;
    }

    .duy-tv__ch-item + .duy-tv__ch-item {
      margin-top: 4px;
    }

    .duy-tv__ch-item:hover {
      background: var(--classD, #f2f6fc);
    }

    .duy-tv__ch-item.is-active {
      background: color-mix(in srgb, var(--theme, #409eff) 12%, transparent);
      border-color: color-mix(in srgb, var(--theme, #409eff) 40%, transparent);
      color: var(--theme, #409eff);
      font-weight: 700;
    }

    .duy-tv__ch-no {
      flex: 0 0 26px;
      font-size: 11px;
      color: var(--minor, #909399);
      font-variant-numeric: tabular-nums;
    }

    .duy-tv__ch-item.is-active .duy-tv__ch-no {
      color: var(--theme, #409eff);
    }

    .duy-tv__ch-name {
      flex: 1 1 auto;
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .duy-tv__ch-type {
      flex: 0 0 auto;
      font-size: 10px;
      color: var(--minor, #909399);
      background: var(--classD, #f2f6fc);
      border-radius: 4px;
      padding: 1px 4px;
      text-transform: uppercase;
    }

    .duy-tv__ch-item.is-active .duy-tv__ch-type {
      color: var(--theme, #409eff);
      background: transparent;
    }

    /* 节目单 */
    .duy-tv__guide {
      background: var(--background, #fff);
      border-radius: var(--tv-radius);
      padding: 14px 16px 16px;
      box-shadow: 0 2px 12px rgba(15, 23, 42, .05);
    }

    .duy-tv__guide-title {
      font-size: 13px;
      font-weight: 700;
      color: var(--main, #303133);
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .duy-tv__guide-title span {
      font-weight: 400;
      font-size: 11px;
      color: var(--minor, #909399);
    }

    .duy-tv__guide-list {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
      gap: 8px;
    }

    .duy-tv__guide-item {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 10px;
      border-radius: 8px;
      background: var(--classD, #f2f6fc);
      font-size: 12px;
      color: var(--main, #303133);
    }

    .duy-tv__guide-item.is-now {
      background: color-mix(in srgb, var(--theme, #409eff) 14%, transparent);
      color: var(--theme, #409eff);
      font-weight: 700;
    }

    .duy-tv__guide-time {
      flex: 0 0 auto;
      font-variant-numeric: tabular-nums;
      color: var(--minor, #909399);
    }

    .duy-tv__guide-item.is-now .duy-tv__guide-time {
      color: var(--theme, #409eff);
    }

    .duy-tv__guide-name {
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .duy-tv__empty {
      padding: 8px 4px;
      font-size: 12px;
      color: var(--minor, #909399);
      line-height: 1.8;
    }

    .duy-tv__empty code {
      background: var(--classD, #f2f6fc);
      border-radius: 4px;
      padding: 1px 5px;
      font-size: 11px;
    }

    /* 正文补充内容 */
    .duy-tv__article {
      background: var(--background, #fff);
      border-radius: var(--tv-radius);
      padding: 16px 20px;
      box-shadow: 0 2px 12px rgba(15, 23, 42, .05);
      font-size: 14px;
      color: var(--main, #303133);
      line-height: 1.8;
    }

    /* 夜间模式 */
    html[data-night='night'] .duy-tv__bar,
    html[data-night='night'] .duy-tv__screen,
    html[data-night='night'] .duy-tv__channels,
    html[data-night='night'] .duy-tv__guide,
    html[data-night='night'] .duy-tv__article {
      box-shadow: none;
    }

    /* 移动端 */
    @media (max-width: 768px) {
      .duy-tv__bar {
        padding: 12px 14px;
        align-items: center;
        gap: 10px;
      }

      .duy-tv__name {
        font-size: 16px;
      }

      .duy-tv__slogan {
        display: none;
      }

      .duy-tv__logo.is-img .duy-tv__logo-img {
        height: 30px;
        max-width: 92px;
      }

      .duy-tv__live {
        padding: 0 6px;
        font-size: 10px;
        height: 18px;
      }

      .duy-tv__time {
        font-size: 18px;
      }

      .duy-tv__date {
        font-size: 10px;
        white-space: nowrap;
      }

      .duy-tv__stage {
        grid-template-columns: minmax(0, 1fr);
      }

      .duy-tv__channels {
        max-height: none;
        display: flex;
        flex-direction: column;
      }

      .duy-tv__ch-list {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 4px;
        -webkit-overflow-scrolling: touch;
      }

      .duy-tv__ch-item {
        width: auto;
        flex: 0 0 auto;
        border: 1px solid var(--classC, #e4e7ed);
        margin-top: 0 !important;
      }

      .duy-tv__ch-name {
        max-width: 120px;
      }

      .duy-tv__ch-type,
      .duy-tv__ch-no {
        display: none;
      }

      .duy-tv__guide-list {
        grid-template-columns: minmax(0, 1fr);
      }
    }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="duy-tv" data-cid="<?php echo $this->cid ?>">

          <!-- 台标条 -->
          <div class="duy-tv__bar">
            <div class="duy-tv__brand">
              <div class="duy-tv__logo<?php echo '' !== $tvLogo ? ' is-img' : ''; ?>">
                <?php if ('' !== $tvLogo) : ?>
                  <img class="duy-tv__logo-img" src="<?php echo htmlspecialchars($tvLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($tvStation, ENT_QUOTES, 'UTF-8'); ?>">
                <?php else : ?>
                  <?php echo htmlspecialchars($tvInitial, ENT_QUOTES, 'UTF-8'); ?>
                <?php endif; ?>
              </div>
              <div class="duy-tv__names">
                <span class="duy-tv__name"><?php $this->title() ?></span>
                <span class="duy-tv__slogan">多元电视台 · <?php echo count($tvChannels); ?> 个频道在播</span>
              </div>
              <span class="duy-tv__live"><i></i>LIVE</span>
            </div>
            <div class="duy-tv__clock">
              <span class="duy-tv__time" id="duyTvTime"><?php echo date('H:i:s'); ?></span>
              <span class="duy-tv__date" id="duyTvDate"><?php echo date('Y年n月j日') . ' 星期' . array('日', '一', '二', '三', '四', '五', '六')[date('w')]; ?></span>
            </div>
          </div>

          <!-- 播放区 -->
          <div class="duy-tv__stage">
            <div class="duy-tv__screen">
              <div class="duy-tv__frame" id="duyTvFrame">
                <div class="duy-tv__standby">
                  <div class="duy-tv__standby-ico">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="#fff">
                      <path d="M21 6H8.83l2.58-2.59L10 2 6 6 2 2 0.59 3.41 3.17 6H3a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h18a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2zm0 13H3V8h18v11z" />
                    </svg>
                  </div>
                  <div class="duy-tv__standby-txt">NO SIGNAL</div>
                  <div class="duy-tv__standby-sub">
                    <?php if (empty($tvChannels)) : ?>
                      还没有频道。在本文正文里每行写一条即可：<br>
                      频道名 | 播放地址 | 类型(iframe/video/hls，可省)
                    <?php else : ?>
                      从右侧频道列表里选一个开始收看
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="duy-tv__now">
                <span class="duy-tv__now-label">正在播放</span>
                <span class="duy-tv__now-name" id="duyTvNow">待机中</span>
                <span class="duy-tv__now-sub" id="duyTvSub"></span>
              </div>

              <div class="duy-tv__ops">
                <button type="button" data-act="next">换一个频道</button>
                <button type="button" data-act="reload">重载画面</button>
                <button type="button" data-act="full">全屏</button>
                <button type="button" data-act="copy">复制当前地址</button>
              </div>
            </div>

            <aside class="duy-tv__channels">
              <div class="duy-tv__ch-title">
                <span>频道列表</span>
                <span class="duy-tv__ch-count">共 <?php echo count($tvChannels); ?> 个</span>
              </div>
              <div class="duy-tv__ch-list" id="duyTvChannels">
                <?php if (empty($tvChannels)) : ?>
                  <div class="duy-tv__empty">
                    示例：<br>
                    <code>新闻综合 | https://example.com/live/1</code><br>
                    <code>纪录频道 | https://cdn.example.com/a.mp4 | video</code><br>
                    <code>音乐台 | https://cdn.example.com/b.m3u8 | hls</code>
                  </div>
                <?php else : ?>
                  <?php foreach ($tvChannels as $tvI => $tvCh) : ?>
                    <button type="button"
                      class="duy-tv__ch-item<?php echo 0 === $tvI ? ' is-active' : ''; ?>"
                      data-index="<?php echo $tvI; ?>"
                      data-name="<?php echo htmlspecialchars($tvCh['name'], ENT_QUOTES, 'UTF-8'); ?>"
                      data-url="<?php echo htmlspecialchars($tvCh['url'], ENT_QUOTES, 'UTF-8'); ?>"
                      data-type="<?php echo htmlspecialchars($tvCh['type'], ENT_QUOTES, 'UTF-8'); ?>"
                      data-sub="<?php echo htmlspecialchars($tvCh['sub'], ENT_QUOTES, 'UTF-8'); ?>">
                      <span class="duy-tv__ch-no"><?php echo str_pad($tvI + 1, 2, '0', STR_PAD_LEFT); ?></span>
                      <span class="duy-tv__ch-name"><?php echo htmlspecialchars($tvCh['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                      <span class="duy-tv__ch-type"><?php echo htmlspecialchars($tvCh['type'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </button>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </aside>
          </div>

          <!-- 节目单 -->
          <?php if (!empty($tvGuide)) : ?>
            <div class="duy-tv__guide">
              <div class="duy-tv__guide-title">今日节目单 <span>当前 <?php echo $tvNow; ?></span></div>
              <div class="duy-tv__guide-list">
                <?php
                /* 找出「正在播出」：最后一个时间 <= 当前时间的节目 */
                $tvNowIdx = -1;
                foreach ($tvGuide as $tvGi => $tvG) {
                  if (strcmp($tvG['time'], $tvNow) <= 0) {
                    $tvNowIdx = $tvGi;
                  }
                }
                ?>
                <?php foreach ($tvGuide as $tvGi => $tvG) : ?>
                  <div class="duy-tv__guide-item<?php echo $tvGi === $tvNowIdx ? ' is-now' : ''; ?>">
                    <span class="duy-tv__guide-time"><?php echo htmlspecialchars($tvG['time'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="duy-tv__guide-name"><?php echo htmlspecialchars($tvG['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <?php
          /* 正文若还写了其它说明文字（去掉频道行之后），显示在末尾 */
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
            <div class="duy-tv__article">
              <?php foreach ($tvExtra as $tvLine) : ?>
                <p><?php echo htmlspecialchars($tvLine, ENT_QUOTES, 'UTF-8'); ?></p>
              <?php endforeach; ?>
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
      var subEl = document.getElementById('duyTvSub');
      var list = document.getElementById('duyTvChannels');
      if (!frame || !list) return;

      var standbyHTML = frame.innerHTML;
      var current = null;

      /* 时钟 */
      var tEl = document.getElementById('duyTvTime');
      var dEl = document.getElementById('duyTvDate');
      var week = ['日', '一', '二', '三', '四', '五', '六'];
      function pad(n) { return n < 10 ? '0' + n : '' + n; }
      function tick() {
        var d = new Date();
        if (tEl) tEl.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        if (dEl) dEl.textContent = d.getFullYear() + '年' + (d.getMonth() + 1) + '月' + d.getDate() + '日 星期' + week[d.getDay()];
      }
      tick();
      setInterval(tick, 1000);

      /* 播放 */
      function play(btn) {
        if (!btn) return;
        var url = (btn.getAttribute('data-url') || '').trim();
        var type = (btn.getAttribute('data-type') || 'iframe').toLowerCase();
        var name = btn.getAttribute('data-name') || '';
        var sub = btn.getAttribute('data-sub') || '';

        /* 高亮 */
        var items = list.querySelectorAll('.duy-tv__ch-item');
        for (var i = 0; i < items.length; i++) items[i].classList.remove('is-active');
        btn.classList.add('is-active');

        if (nowEl) nowEl.textContent = name || '待机中';
        if (subEl) subEl.textContent = sub;
        current = { url: url, type: type, name: name, sub: sub };

        frame.innerHTML = '';
        if (!url) {
          frame.innerHTML = standbyHTML;
          if (nowEl) nowEl.textContent = '待机中';
          if (subEl) subEl.textContent = '这个频道还没填播放地址';
          return;
        }

        if (type === 'video' || type === 'hls') {
          var v = document.createElement('video');
          v.src = url;
          v.controls = true;
          v.autoplay = true;
          v.playsInline = true;
          v.setAttribute('webkit-playsinline', 'true');
          v.setAttribute('x5-playsinline', 'true');
          frame.appendChild(v);
          if (type === 'hls' && !v.canPlayType('application/vnd.apple.mpegurl')) {
            if (subEl) subEl.textContent = (sub ? sub + ' · ' : '') + '当前浏览器不支持 m3u8，Safari / 微信可直接播，其它请换 iframe 源';
          }
        } else {
          var f = document.createElement('iframe');
          f.src = url;
          f.setAttribute('allowfullscreen', 'true');
          f.setAttribute('allow', 'autoplay; fullscreen; encrypted-media; picture-in-picture');
          f.setAttribute('referrerpolicy', 'no-referrer');
          frame.appendChild(f);
        }
      }

      list.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.duy-tv__ch-item') : null;
        if (btn) play(btn);
      });

      /* 默认播第一个频道 */
      var first = list.querySelector('.duy-tv__ch-item');
      if (first) play(first);

      /* 工具栏 */
      var ops = document.querySelector('.duy-tv__ops');
      if (ops) {
        ops.addEventListener('click', function (e) {
          var b = e.target.closest ? e.target.closest('button') : null;
          if (!b) return;
          var act = b.getAttribute('data-act');
          var items = list.querySelectorAll('.duy-tv__ch-item');

          if (act === 'reload') {
            var el = frame.querySelector('iframe, video');
            if (el && current) {
              if (el.tagName === 'IFRAME') el.src = current.url;
              else { el.load(); el.play && el.play(); }
            }
          } else if (act === 'full') {
            var target = frame.querySelector('iframe, video') || frame;
            if (target.requestFullscreen) target.requestFullscreen();
            else if (target.webkitRequestFullscreen) target.webkitRequestFullscreen();
          } else if (act === 'next' && items.length) {
            var idx = 0;
            for (var i = 0; i < items.length; i++) {
              if (items[i].classList.contains('is-active')) { idx = i; break; }
            }
            play(items[(idx + 1) % items.length]);
          } else if (act === 'copy' && current && current.url) {
            var done = function () {
              var old = b.textContent;
              b.textContent = '已复制';
              setTimeout(function () { b.textContent = old; }, 1400);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
              navigator.clipboard.writeText(current.url).then(done, done);
            } else {
              var ta = document.createElement('textarea');
              ta.value = current.url;
              ta.style.position = 'fixed';
              ta.style.opacity = '0';
              document.body.appendChild(ta);
              ta.select();
              try { document.execCommand('copy'); done(); } catch (err) {}
              document.body.removeChild(ta);
            }
          }
        });
      }
    })();
  </script>
</body>

</html>
