<?php

/**
 * 电台
 *
 * @package custom
 *
 **/

/* ---------- 电台：正文写「歌单: ID」「单曲: ID」，播放走站内 meting 内核 ----------
 * 每个块用一行 --- 隔开；块里可写：
 *   歌单: 3778678        歌单 ID（可逗号写多个）
 *   单曲: 3472139655     单曲 ID（可逗号写多个）
 *   名称: 自定义标题      不写就用歌单原名
 *   说明: 一句话介绍
 * 也认直接贴链接：playlist?id=3778678 / song?id=3472139655
 * 曲目列表、直链、封面、歌词都由 core/music-lib.php 走 meting 取，缓存 6 小时。
 */

require_once __DIR__ . '/core/music-lib.php';

$rdText = trim((string) $this->text);
$rdText = preg_replace('/^\s*<!--\s*markdown\s*-->\s*/i', '', $rdText);
/* 正文里的 HTML 注释（编辑器留的提示）整段丢掉 */
$rdText = preg_replace('/<!--.*?-->/s', '', (string) $rdText);
$rdText = trim((string) $rdText);
if ('' === $rdText) {
  $rdText = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES, 'UTF-8');
}

$rdTitle = trim((string) $this->title);
if ('' === $rdTitle) {
  $rdTitle = '电台';
}

/* ---------- 解析正文 ---------- */
$rdGroups = array();
$rdIntro  = array();
$rdBlocks = preg_split('/^\s*-{3,}\s*$/m', $rdText);

foreach ($rdBlocks as $rdBlock) {
  $rdBlock = trim((string) $rdBlock);
  if ('' === $rdBlock) {
    continue;
  }

  $rdSongs  = array();
  $rdLists  = array();
  $rdName   = '';
  $rdDesc   = '';

  foreach (preg_split('/\r\n|\r|\n/', $rdBlock) as $rdLine) {
    $rdLine = trim($rdLine);
    if ('' === $rdLine) {
      continue;
    }
    if (0 === strpos($rdLine, '//')) {
      continue;
    }

    /* Markdown 标题行当列表名（## 云音乐热歌榜） */
    if (preg_match('/^#{1,6}\s*(.+)$/u', $rdLine, $rdM)) {
      if ('' === $rdName) {
        $rdName = trim($rdM[1]);
      }
      continue;
    }

    /* 标签行只做展示用不着，跳过 */
    if (preg_match('/^(标签|分类)\s*[:：]/u', $rdLine)) {
      continue;
    }

    /* 关键词写法 */
    if (preg_match('/^(歌单|单曲|歌曲|专辑|名称|标题|名字|说明|简介|ID|链接)\s*[:：]\s*(.+)$/u', $rdLine, $rdM)) {
      $rdKey = $rdM[1];
      $rdVal = trim($rdM[2]);
      if ('歌单' === $rdKey || '专辑' === $rdKey) {
        foreach (preg_split('/[,，\s]+/', $rdVal) as $rdOne) {
          if (preg_match('/^\d+$/', $rdOne)) {
            $rdLists[] = $rdOne;
          }
        }
        continue;
      }
      if ('单曲' === $rdKey || '歌曲' === $rdKey) {
        foreach (preg_split('/[,，\s]+/', $rdVal) as $rdOne) {
          if (preg_match('/^\d+$/', $rdOne)) {
            $rdSongs[] = $rdOne;
          }
        }
        continue;
      }
      if ('名称' === $rdKey || '标题' === $rdKey || '名字' === $rdKey) {
        $rdName = $rdVal;
        continue;
      }
      if ('说明' === $rdKey || '简介' === $rdKey) {
        $rdDesc = $rdVal;
        continue;
      }
      /* ID: 后面跟什么就按已有类型追加 */
      if ('ID' === $rdKey && preg_match('/^\d+$/', $rdVal)) {
        $rdSongs[] = $rdVal;
        continue;
      }
      /* 链接: 里面带 playlist?id= / song?id= 时按链接解析 */
      $rdLine = $rdVal;
    }

    /* 直接贴链接 */
    if (preg_match('/playlist\?id=(\d+)/', $rdLine, $rdM)) {
      $rdLists[] = $rdM[1];
      continue;
    }
    if (preg_match('/song\?id=(\d+)/', $rdLine, $rdM)) {
      $rdSongs[] = $rdM[1];
      continue;
    }

    /* 其它行当说明文字 */
    if ('' === $rdName) {
      $rdName = $rdLine;
    } elseif ('' === $rdDesc) {
      $rdDesc = $rdLine;
    } else {
      $rdIntro[] = $rdLine;
    }
  }

  $rdLists = array_values(array_unique($rdLists));
  $rdSongs = array_values(array_unique($rdSongs));

  if (empty($rdLists) && empty($rdSongs)) {
    continue;
  }

  /* 单曲块：一个块一首就单独成组，多首合成「单曲精选」 */
  if (!empty($rdSongs)) {
    $rdTracks = array();
    foreach ($rdSongs as $rdSid) {
      $rdSong = duy_music_song($rdSid);
      if ($rdSong) {
        $rdTracks[] = array(
          'id' => $rdSong['id'],
          'name' => $rdSong['name'],
          'artist' => $rdSong['artist'],
          'dt' => $rdSong['dt'],
        );
      }
    }
    if (!empty($rdTracks)) {
      $rdGroups[] = array(
        'title' => '' !== $rdName ? $rdName : (1 === count($rdTracks) ? $rdTracks[0]['name'] : '单曲精选'),
        'desc' => $rdDesc,
        'cover' => duy_music_pic($rdTracks[0]['id']),
        'tracks' => $rdTracks,
      );
    }
  }

  foreach ($rdLists as $rdIndex => $rdLid) {
    $rdPl = duy_music_playlist($rdLid);
    if (!$rdPl) {
      continue;
    }
    $rdGroups[] = array(
      'title' => (0 === $rdIndex && '' !== $rdName) ? $rdName : $rdPl['name'],
      'desc' => 0 === $rdIndex ? $rdDesc : '',
      'cover' => $rdPl['cover'],
      'tracks' => $rdPl['tracks'],
    );
  }
}

$rdTotal = 0;
foreach ($rdGroups as $rdG) {
  $rdTotal += count($rdG['tracks']);
}

/* 前台要用的数据：编号 + 曲目 */
$rdData = array();
foreach ($rdGroups as $rdGIndex => $rdG) {
  $rdItem = array(
    'title' => $rdG['title'],
    'cover' => $rdG['cover'],
    'tracks' => array(),
  );
  foreach ($rdG['tracks'] as $rdT) {
    $rdItem['tracks'][] = array(
      'id' => $rdT['id'],
      'name' => $rdT['name'],
      'artist' => $rdT['artist'],
      'dt' => (int) $rdT['dt'],
    );
  }
  $rdData[] = $rdItem;
}

$rdApi = $this->options->siteUrl . 'usr/themes/Duoyuan/core/music-api.php';

function duy_rd_time($ms)
{
  $ms = (int) $ms;
  if ($ms <= 0) {
    return '--:--';
  }
  $sec = (int) round($ms / 1000);
  return sprintf('%02d:%02d', intdiv($sec, 60), $sec % 60);
}
?>
<!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    /* ===== 电台：上播放器、下曲目表 ===== */
    .rd {
      --rd-bg: transparent;
      --rd-card: #fff;
      --rd-soft: #f5f6f8;
      --rd-line: #e8eaee;
      --rd-text: #22242a;
      --rd-dim: #8b909a;
      --rd-main: var(--themeColor, #5c7cfa);
      --rd-play: #1f2229;
      --rd-hover: #f2f4f8;
    }

    .rd__hd {
      display: flex;
      align-items: baseline;
      flex-wrap: wrap;
      gap: 10px;
      margin: 0 0 14px;
    }

    .rd__hd h1 {
      margin: 0;
      font-size: 20px;
      line-height: 1.3;
      color: var(--rd-text);
    }

    .rd__hd span {
      font-size: 12px;
      color: var(--rd-dim);
    }

    .rd__intro {
      margin: 0 0 14px;
      font-size: 14px;
      line-height: 1.8;
      color: var(--rd-dim);
    }

    /* ---- 播放器 ---- */
    .rd__pl {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px 18px;
      margin: 0 0 14px;
      border: 1px solid var(--rd-line);
      border-radius: 16px;
      background: var(--rd-card);
      box-shadow: 0 6px 22px rgba(20, 24, 40, .05);
    }

    .rd__cov {
      position: relative;
      flex: 0 0 auto;
      width: 84px;
      height: 84px;
      border-radius: 50%;
      overflow: hidden;
      background: var(--rd-soft);
      border: 4px solid var(--rd-soft);
      transition: transform .3s;
    }

    .rd__cov img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .rd__cov::after {
      content: '';
      position: absolute;
      inset: 0;
      margin: auto;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      background: var(--rd-card);
      box-shadow: inset 0 0 0 3px rgba(0, 0, 0, .08);
      opacity: .9;
    }

    .rd__cov.is-on {
      animation: rd-spin 18s linear infinite;
    }

    @keyframes rd-spin {
      to {
        transform: rotate(360deg);
      }
    }

    .rd__now {
      flex: 1 1 auto;
      min-width: 0;
    }

    .rd__t {
      font-size: 15px;
      font-weight: 600;
      color: var(--rd-text);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .rd__a {
      margin-top: 4px;
      font-size: 12.5px;
      color: var(--rd-dim);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .rd__bar {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-top: 10px;
    }

    .rd__bar b {
      flex: 0 0 auto;
      font-size: 11.5px;
      font-weight: 400;
      color: var(--rd-dim);
      font-variant-numeric: tabular-nums;
    }

    .rd__track {
      position: relative;
      flex: 1 1 auto;
      height: 4px;
      border-radius: 99px;
      background: var(--rd-line);
      cursor: pointer;
    }

    .rd__track i {
      position: absolute;
      inset: 0 auto 0 0;
      width: 0;
      border-radius: 99px;
      background: var(--rd-main);
    }

    .rd__track::before {
      content: '';
      position: absolute;
      inset: -8px 0;
    }

    .rd__ops {
      flex: 0 0 auto;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .rd__btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 34px;
      height: 34px;
      padding: 0;
      border: 1px solid var(--rd-line);
      border-radius: 50%;
      background: var(--rd-card);
      color: var(--rd-text);
      cursor: pointer;
      transition: .18s;
    }

    .rd__btn:hover {
      border-color: var(--rd-main);
      color: var(--rd-main);
    }

    .rd__btn svg {
      width: 15px;
      height: 15px;
      fill: currentColor;
    }

    .rd__btn--play {
      width: 44px;
      height: 44px;
      border-color: var(--rd-play);
      background: var(--rd-play);
      color: #fff;
    }

    .rd__btn--play:hover {
      border-color: var(--rd-play);
      color: #fff;
      opacity: .88;
    }

    .rd__btn--play svg {
      width: 17px;
      height: 17px;
    }

    .rd__sw {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      height: 28px;
      padding: 0 9px;
      border: 1px solid var(--rd-line);
      border-radius: 99px;
      background: var(--rd-card);
      color: var(--rd-dim);
      font-size: 12px;
      cursor: pointer;
      transition: .18s;
    }

    .rd__sw:hover {
      color: var(--rd-text);
    }

    .rd__sw.is-on {
      border-color: var(--rd-main);
      background: rgba(92, 124, 250, .1);
      color: var(--rd-main);
    }

    .rd__vol {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .rd__vol input {
      width: 72px;
      height: 4px;
      appearance: none;
      border-radius: 99px;
      background: var(--rd-line);
      outline: none;
      cursor: pointer;
    }

    .rd__vol input::-webkit-slider-thumb {
      appearance: none;
      width: 11px;
      height: 11px;
      border-radius: 50%;
      background: var(--rd-main);
    }

    /* ---- 歌词 ---- */
    .rd__lyric {
      margin: 0 0 14px;
      padding: 14px 18px;
      border: 1px solid var(--rd-line);
      border-radius: 14px;
      background: var(--rd-soft);
      height: 190px;
      overflow: auto;
      scrollbar-width: thin;
    }

    .rd__lyric[hidden] {
      display: none !important;
    }

    .rd__lyric p {
      margin: 0;
      padding: 6px 0;
      font-size: 13px;
      line-height: 1.6;
      color: var(--rd-dim);
      text-align: center;
      transition: .2s;
    }

    .rd__lyric p.is-on {
      color: var(--rd-main);
      font-weight: 600;
      transform: scale(1.04);
    }

    .rd__lyric--empty {
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--rd-dim);
      font-size: 13px;
    }

    /* ---- 页签 ---- */
    .rd__tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin: 0 0 12px;
    }

    .rd__tabs[hidden] {
      display: none !important;
    }

    .rd__tab {
      max-width: 100%;
      padding: 6px 13px;
      border: 1px solid var(--rd-line);
      border-radius: 99px;
      background: var(--rd-card);
      color: var(--rd-dim);
      font-size: 13px;
      cursor: pointer;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .rd__tab.is-on {
      border-color: var(--rd-main);
      background: rgba(92, 124, 250, .1);
      color: var(--rd-main);
      font-weight: 600;
    }

    /* ---- 曲目表 ---- */
    .rd__list {
      border: 1px solid var(--rd-line);
      border-radius: 14px;
      overflow: hidden;
      background: var(--rd-card);
    }

    .rd__row {
      display: grid;
      grid-template-columns: 58px minmax(0, 1fr) 170px 62px;
      align-items: center;
      gap: 10px;
      width: 100%;
      padding: 11px 16px;
      border: 0;
      border-top: 1px solid var(--rd-line);
      background: transparent;
      color: var(--rd-text);
      font-size: 13.5px;
      text-align: left;
      cursor: pointer;
      transition: background .15s;
    }

    .rd__row:first-child {
      border-top: 0;
    }

    .rd__row:hover {
      background: var(--rd-hover);
    }

    .rd__row--head {
      position: sticky;
      top: 0;
      z-index: 2;
      background: var(--rd-soft);
      color: var(--rd-dim);
      font-size: 12px;
      cursor: default;
      padding-top: 9px;
      padding-bottom: 9px;
    }

    .rd__row--head:hover {
      background: var(--rd-soft);
    }

    .rd__no {
      color: var(--rd-dim);
      font-variant-numeric: tabular-nums;
    }

    .rd__name {
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .rd__artist {
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      color: var(--rd-dim);
      font-size: 12.5px;
    }

    .rd__dt {
      color: var(--rd-dim);
      font-size: 12px;
      text-align: right;
      font-variant-numeric: tabular-nums;
    }

    .rd__row.is-on {
      background: rgba(92, 124, 250, .1);
    }

    .rd__row.is-on .rd__name,
    .rd__row.is-on .rd__no {
      color: var(--rd-main);
      font-weight: 600;
    }

    .rd__row.is-dead .rd__name {
      color: var(--rd-dim);
      text-decoration: line-through;
    }

    .rd__none {
      padding: 40px 20px;
      text-align: center;
      color: var(--rd-dim);
      font-size: 13.5px;
      line-height: 2;
      border: 1px dashed var(--rd-line);
      border-radius: 14px;
    }

    /* ---- 深色 ---- */
    html[data-night='night'] .rd,
    html[data-night='night'] .rd__pl,
    html[data-night='night'] .rd__list {
      --rd-card: #1b1d22;
      --rd-soft: #23262c;
      --rd-line: #2e3138;
      --rd-text: #e6e8ec;
      --rd-dim: #8d939e;
      --rd-hover: #24272d;
      --rd-play: #3a3f4a;
    }

    /* ---- 手机 ---- */
    @media (max-width: 768px) {
      .rd__pl {
        flex-wrap: wrap;
        gap: 12px;
        padding: 14px;
      }

      .rd__cov {
        width: 60px;
        height: 60px;
      }

      .rd__now {
        flex: 1 1 auto;
      }

      .rd__ops {
        width: 100%;
        justify-content: space-between;
      }

      .rd__vol {
        display: none;
      }

      .rd__row {
        grid-template-columns: 34px minmax(0, 1fr) 88px 46px;
        gap: 6px;
        padding: 10px 12px;
        font-size: 13px;
      }

      .rd__artist {
        font-size: 12px;
      }
    }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="rd" id="duyRadio" data-api="<?php echo htmlspecialchars($rdApi, ENT_QUOTES, 'UTF-8'); ?>">

          <div class="rd__hd">
            <h1><?php echo htmlspecialchars($rdTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
            <span>共 <?php echo (int) count($rdGroups); ?> 个列表 / <?php echo (int) $rdTotal; ?> 首</span>
          </div>

          <?php if (!empty($rdIntro)) : ?>
            <div class="rd__intro">
              <?php foreach ($rdIntro as $rdLine) : ?>
                <p style="margin:0"><?php echo htmlspecialchars($rdLine, ENT_QUOTES, 'UTF-8'); ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (empty($rdGroups)) : ?>
            <div class="rd__none">
              还没有可播的列表。<br>
              在页面正文里写一行 <b>歌单: 3778678</b> 或 <b>单曲: 3472139655</b> 就行。
            </div>
          <?php else : ?>

            <!-- 播放器 -->
            <div class="rd__pl">
              <div class="rd__cov" id="rdCov">
                <img src="<?php echo htmlspecialchars($rdGroups[0]['cover'], ENT_QUOTES, 'UTF-8'); ?>" alt="" referrerpolicy="no-referrer">
              </div>
              <div class="rd__now">
                <div class="rd__t" id="rdT">未在播放</div>
                <div class="rd__a" id="rdA">点下面任意一首开始</div>
                <div class="rd__bar">
                  <b id="rdCur">00:00</b>
                  <div class="rd__track" id="rdTrack"><i id="rdFill"></i></div>
                  <b id="rdDur">00:00</b>
                </div>
              </div>
              <div class="rd__ops">
                <button type="button" class="rd__btn" id="rdPrev" title="上一首">
                  <svg viewBox="0 0 24 24"><path d="M7 6h2v12H7zM19 6v12l-9-6z"/></svg>
                </button>
                <button type="button" class="rd__btn rd__btn--play" id="rdPlay" title="播放/暂停">
                  <svg viewBox="0 0 24 24" id="rdPlayIcon"><path d="M8 5v14l11-7z"/></svg>
                </button>
                <button type="button" class="rd__btn" id="rdNext" title="下一首">
                  <svg viewBox="0 0 24 24"><path d="M15 6h2v12h-2zM5 6l9 6-9 6z"/></svg>
                </button>
                <button type="button" class="rd__sw" id="rdShuffle" title="随机播放">随机</button>
                <button type="button" class="rd__sw is-on" id="rdLoop" title="列表循环">循环</button>
                <button type="button" class="rd__sw" id="rdLyricBtn" title="歌词">词</button>
                <span class="rd__vol">
                  <input type="range" id="rdVol" min="0" max="100" step="1" value="70" title="音量">
                </span>
              </div>
            </div>

            <!-- 歌词 -->
            <div class="rd__lyric" id="rdLyric" hidden></div>

            <!-- 页签 -->
            <div class="rd__tabs" id="rdTabs" <?php echo count($rdGroups) > 1 ? '' : 'hidden'; ?>>
              <?php foreach ($rdGroups as $rdGIndex => $rdG) : ?>
                <button type="button" class="rd__tab<?php echo 0 === $rdGIndex ? ' is-on' : ''; ?>" data-g="<?php echo (int) $rdGIndex; ?>"><?php echo htmlspecialchars($rdG['title'], ENT_QUOTES, 'UTF-8'); ?></button>
              <?php endforeach; ?>
            </div>

            <!-- 曲目表 -->
            <div class="rd__list" id="rdList"></div>

            <audio id="rdAudio" preload="none" crossorigin="anonymous"></audio>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>

  <?php if (!empty($rdGroups)) : ?>
    <script>
      (function () {
        var DATA = <?php echo json_encode($rdData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        var root = document.getElementById('duyRadio');
        if (!root || !DATA.length) return;

        var API = root.getAttribute('data-api') || '';
        var audio = document.getElementById('rdAudio');
        var cov = document.getElementById('rdCov');
        var covImg = cov ? cov.querySelector('img') : null;
        var elT = document.getElementById('rdT');
        var elA = document.getElementById('rdA');
        var elCur = document.getElementById('rdCur');
        var elDur = document.getElementById('rdDur');
        var elFill = document.getElementById('rdFill');
        var elTrack = document.getElementById('rdTrack');
        var btnPlay = document.getElementById('rdPlay');
        var playIcon = document.getElementById('rdPlayIcon');
        var btnPrev = document.getElementById('rdPrev');
        var btnNext = document.getElementById('rdNext');
        var btnShuffle = document.getElementById('rdShuffle');
        var btnLoop = document.getElementById('rdLoop');
        var btnLyric = document.getElementById('rdLyricBtn');
        var elLyric = document.getElementById('rdLyric');
        var elVol = document.getElementById('rdVol');
        var listBox = document.getElementById('rdList');
        var tabsBox = document.getElementById('rdTabs');
        if (!audio || !listBox) return;

        var ICON_PLAY = 'M8 5v14l11-7z';
        var ICON_PAUSE = 'M7 5h4v14H7zM13 5h4v14h-4z';

        var state = {
          group: 0,
          index: -1,
          shuffle: false,
          loop: true,
          playing: false,
          lyricOn: false,
          lyric: [],
          lyricId: '',
          dead: {}
        };

        /* ---------- 音量记忆 ---------- */
        try {
          var savedVol = localStorage.getItem('duy-radio-vol');
          if (savedVol !== null) elVol.value = savedVol;
        } catch (e) {}
        audio.volume = Math.min(1, Math.max(0, parseInt(elVol.value, 10) / 100));
        elVol.addEventListener('input', function () {
          audio.volume = Math.min(1, Math.max(0, parseInt(elVol.value, 10) / 100));
          try { localStorage.setItem('duy-radio-vol', elVol.value); } catch (e) {}
        });

        /* ---------- 工具 ---------- */
        function fmt(sec) {
          if (!isFinite(sec) || sec < 0) sec = 0;
          sec = Math.floor(sec);
          var m = Math.floor(sec / 60), s = sec % 60;
          return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        }

        function tracks() {
          return DATA[state.group] ? DATA[state.group].tracks : [];
        }

        /* ---------- 渲染列表 ---------- */
        function renderList() {
          var arr = tracks();
          var html = '<div class="rd__row rd__row--head">' +
            '<span>序号</span><span>歌曲</span><span>歌手</span><span class="rd__dt">时长</span></div>';
          arr.forEach(function (t, i) {
            var cls = 'rd__row' + (state.group === state.group && i === state.index ? ' is-on' : '') + (state.dead[t.id] ? ' is-dead' : '');
            html += '<button type="button" class="' + cls + '" data-i="' + i + '" data-id="' + t.id + '">' +
              '<span class="rd__no">' + (i + 1) + '</span>' +
              '<span class="rd__name">' + esc(t.name) + '</span>' +
              '<span class="rd__artist">' + esc(t.artist || '未知歌手') + '</span>' +
              '<span class="rd__dt">' + fmt(t.dt / 1000) + '</span></button>';
          });
          listBox.innerHTML = html;
          var on = listBox.querySelector('.rd__row.is-on');
          if (on && on.scrollIntoView && state.justJumped) {
            state.justJumped = false;
          }
        }

        function esc(s) {
          return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
          });
        }

        function paintRows() {
          var rows = listBox.querySelectorAll('.rd__row[data-i]');
          for (var i = 0; i < rows.length; i++) {
            rows[i].classList.toggle('is-on', parseInt(rows[i].getAttribute('data-i'), 10) === state.index);
          }
        }

        /* ---------- 歌词 ---------- */
        function parseLrc(text) {
          var out = [];
          if (!text) return out;
          String(text).split(/\r\n|\r|\n/).forEach(function (line) {
            var m = line.match(/\[(\d{1,2}):(\d{1,2})(?:[.:](\d{1,3}))?\]/g);
            if (!m) return;
            var content = line.replace(/\[[^\]]*\]/g, '').trim();
            if (!content) return;
            m.forEach(function (tag) {
              var p = tag.match(/\[(\d{1,2}):(\d{1,2})(?:[.:](\d{1,3}))?\]/);
              if (!p) return;
              var ms = parseInt(p[1], 10) * 60 + parseInt(p[2], 10);
              if (p[3]) ms += parseInt(p[3], 10) / (p[3].length === 3 ? 1000 : 100);
              out.push({ t: ms, text: content });
            });
          });
          out.sort(function (a, b) { return a.t - b.t; });
          return out;
        }

        function showLyric(lyric) {
          elLyric.innerHTML = '';
          state.lyric = parseLrc(lyric);
          if (!state.lyric.length) {
            elLyric.classList.add('rd__lyric--empty');
            elLyric.textContent = '这首歌没有歌词';
            return;
          }
          elLyric.classList.remove('rd__lyric--empty');
          state.lyric.forEach(function (one, i) {
            var p = document.createElement('p');
            p.textContent = one.text;
            p.setAttribute('data-i', i);
            elLyric.appendChild(p);
          });
        }

        function syncLyric(cur) {
          if (!state.lyricOn || !state.lyric.length) return;
          var idx = -1;
          for (var i = 0; i < state.lyric.length; i++) {
            if (state.lyric[i].t <= cur + 0.15) idx = i; else break;
          }
          var ps = elLyric.children;
          for (var j = 0; j < ps.length; j++) {
            ps[j].classList.toggle('is-on', j === idx);
          }
          if (idx > -1 && ps[idx] && elLyric.scrollTo) {
            var target = ps[idx].offsetTop - elLyric.clientHeight / 2 + ps[idx].offsetHeight / 2;
            elLyric.scrollTo({ top: Math.max(0, target), behavior: 'smooth' });
          }
        }

        function loadLyric(id) {
          if (state.lyricId === id) return;
          state.lyricId = id;
          state.lyric = [];
          elLyric.classList.remove('rd__lyric--empty');
          elLyric.innerHTML = '<p>歌词加载中…</p>';
          fetch(API + '?types=lyric&id=' + id).then(function (r) { return r.json(); }).then(function (j) {
            if (state.lyricId !== id) return;
            var data = j && j.data ? j.data : {};
            showLyric(data.lyric || '');
          }).catch(function () {
            showLyric('');
          });
        }

        /* ---------- 播放 ---------- */
        function setCover(url) {
          if (!covImg) return;
          if (url) {
            covImg.src = url;
          }
        }

        function markOn() {
          var arr = tracks();
          var t = arr[state.index];
          if (!t) return;
          elT.textContent = t.name;
          elA.textContent = (t.artist || '未知歌手') + ' - ' + DATA[state.group].title;
          document.title = t.name + ' - ' + (DATA[state.group].title || '电台');
          paintRows();
          setCover(DATA[state.group].cover);
        }

        function playIndex(i, byUser) {
          var arr = tracks();
          if (!arr.length) return;
          if (i < 0) i = arr.length - 1;
          if (i >= arr.length) i = 0;
          var t = arr[i];
          state.index = i;
          state.justJumped = true;
          markOn();
          elCur.textContent = '00:00';
          elDur.textContent = fmt(t.dt / 1000);
          elFill.style.width = '0%';

          if (state.dead[t.id]) {
            nextAuto();
            return;
          }

          fetch(API + '?types=url&id=' + t.id).then(function (r) { return r.json(); }).then(function (j) {
            if (!j || !j.data || !j.data.url) {
              state.dead[t.id] = 1;
              paintRows();
              nextAuto();
              return;
            }
            audio.src = j.data.url;
            audio.play().catch(function () {});
            /* 封面用单曲自带封面，取不到就留歌单封面 */
            fetch(API + '?types=pic&id=' + t.id).then(function (r) { return r.json(); }).then(function (p) {
              if (p && p.data && p.data.url && state.index === i) setCover(p.data.url);
            }).catch(function () {});
            if (state.lyricOn) loadLyric(t.id);
          }).catch(function () {
            nextAuto();
          });
        }

        function nextAuto() {
          var arr = tracks();
          if (!arr.length) return;
          if (state.shuffle) {
            if (arr.length === 1) return playIndex(0);
            var r = state.index;
            while (r === state.index) r = Math.floor(Math.random() * arr.length);
            return playIndex(r);
          }
          if (state.index + 1 >= arr.length) {
            if (state.loop) return playIndex(0);
            state.playing = false;
            paintIcon();
            return;
          }
          playIndex(state.index + 1);
        }

        function prev() {
          if (audio.currentTime > 4) {
            audio.currentTime = 0;
            return;
          }
          playIndex(state.index - 1);
        }

        function next() {
          if (state.shuffle) {
            var arr = tracks();
            if (arr.length < 2) return playIndex(0);
            var r = state.index;
            while (r === state.index) r = Math.floor(Math.random() * arr.length);
            return playIndex(r);
          }
          playIndex(state.index + 1);
        }

        function paintIcon() {
          playIcon.innerHTML = '<path d="' + (state.playing ? ICON_PAUSE : ICON_PLAY) + '"/>';
          if (cov) cov.classList.toggle('is-on', state.playing);
        }

        function togglePlay() {
          if (!audio.src) {
            playIndex(state.index < 0 ? 0 : state.index);
            return;
          }
          if (audio.paused) audio.play().catch(function () {}); else audio.pause();
        }

        audio.addEventListener('play', function () { state.playing = true; paintIcon(); });
        audio.addEventListener('pause', function () { state.playing = false; paintIcon(); });
        audio.addEventListener('loadedmetadata', function () {
          if (isFinite(audio.duration) && audio.duration > 0) elDur.textContent = fmt(audio.duration);
          /* 会员曲只给 30 秒试听：实际时长明显短于曲目时长时在副标题里说明，别让人以为是文件坏了 */
          var arr = tracks();
          var t = arr[state.index];
          if (t && t.dt && audio.duration > 0 && audio.duration * 1000 < t.dt * 0.8) {
            elA.textContent = (t.artist || '未知歌手') + ' - ' + DATA[state.group].title + ' · 试听 ' + Math.round(audio.duration) + ' 秒';
          }
        });
        audio.addEventListener('timeupdate', function () {
          elCur.textContent = fmt(audio.currentTime);
          var d = audio.duration;
          elFill.style.width = (isFinite(d) && d > 0 ? (audio.currentTime / d * 100) : 0) + '%';
          syncLyric(audio.currentTime);
        });
        audio.addEventListener('ended', nextAuto);
        audio.addEventListener('error', function () {
          var arr = tracks();
          if (state.index > -1 && arr[state.index]) {
            state.dead[arr[state.index].id] = 1;
            paintRows();
          }
          nextAuto();
        });

        /* ---------- 交互 ---------- */
        listBox.addEventListener('click', function (e) {
          var row = e.target.closest ? e.target.closest('.rd__row[data-i]') : null;
          if (!row) return;
          playIndex(parseInt(row.getAttribute('data-i'), 10));
        });

        if (tabsBox) {
          tabsBox.addEventListener('click', function (e) {
            var tab = e.target.closest ? e.target.closest('.rd__tab') : null;
            if (!tab) return;
            var g = parseInt(tab.getAttribute('data-g'), 10);
            if (g === state.group) return;
            state.group = g;
            state.index = -1;
            /* 换列表就停掉上一条，免得标题显示「未在播放」而声音还在响 */
            try {
              audio.pause();
              audio.removeAttribute('src');
              audio.load();
            } catch (e) {}
            state.playing = false;
            paintIcon();
            elCur.textContent = '00:00';
            elDur.textContent = '00:00';
            elFill.style.width = '0%';
            state.lyric = [];
            state.lyricId = '';
            if (state.lyricOn) elLyric.innerHTML = '<p>先点一首歌</p>';
            var all = tabsBox.querySelectorAll('.rd__tab');
            for (var i = 0; i < all.length; i++) all[i].classList.toggle('is-on', all[i] === tab);
            renderList();
            setCover(DATA[g].cover);
            elT.textContent = '未在播放';
            elA.textContent = '点下面任意一首开始';
          });
        }

        btnPlay.addEventListener('click', togglePlay);
        btnPrev.addEventListener('click', prev);
        btnNext.addEventListener('click', next);
        btnShuffle.addEventListener('click', function () {
          state.shuffle = !state.shuffle;
          btnShuffle.classList.toggle('is-on', state.shuffle);
        });
        btnLoop.addEventListener('click', function () {
          state.loop = !state.loop;
          btnLoop.classList.toggle('is-on', state.loop);
        });
        btnLyric.addEventListener('click', function () {
          state.lyricOn = !state.lyricOn;
          btnLyric.classList.toggle('is-on', state.lyricOn);
          elLyric.hidden = !state.lyricOn;
          if (state.lyricOn) {
            var arr = tracks();
            var t = arr[state.index];
            if (t) loadLyric(t.id); else elLyric.innerHTML = '<p>先点一首歌</p>';
          }
        });

        elTrack.addEventListener('click', function (e) {
          var d = audio.duration;
          if (!isFinite(d) || d <= 0) return;
          var r = elTrack.getBoundingClientRect();
          var p = (e.clientX - r.left) / r.width;
          audio.currentTime = Math.max(0, Math.min(d, d * p));
        });

        /* ---------- 启动 ---------- */
        renderList();
        paintIcon();
        window.addEventListener('beforeunload', function () {
          try { audio.pause(); } catch (e) {}
        });
      })();
    </script>
  <?php endif; ?>
</body>

</html>
