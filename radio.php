<?php

/**
 * 电台
 *
 * @package custom
 *
 **/

/* ---------- 电台：正文只写「歌单: ID」「单曲: ID」，界面与功能照 MKOnlinePlayer 复刻 ----------
 * 每个块用一行 --- 隔开；块里可写：
 *   歌单: 3778678        歌单 ID（可逗号写多个）
 *   单曲: 3472139655     单曲 ID（可逗号写多个）
 *   名称: 自定义标题      不写就用歌单原名
 *   说明: 一句话介绍      （显示在歌单墙上，鼠标悬停可见）
 * 也认直接贴链接：playlist?id=3778678 / song?id=3472139655
 * 曲目、直链、封面、歌词、搜索都由 core/music-lib.php 走 meting 取。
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

$rdAsset = rtrim((string) $this->options->themeUrl, '/') . '/assets/img/radio/';
$rdApi   = rtrim((string) $this->options->siteUrl, '/') . '/usr/themes/Duoyuan/core/music-api.php';

/* ---------- 解析正文 ---------- */
$rdGroups = array();
$rdBlocks = preg_split('/^\s*-{3,}\s*$/m', $rdText);

foreach ($rdBlocks as $rdBlock) {
  $rdBlock = trim((string) $rdBlock);
  if ('' === $rdBlock) {
    continue;
  }

  $rdSongs = array();
  $rdLists = array();
  $rdName  = '';
  $rdDesc  = '';

  foreach (preg_split('/\r\n|\r|\n/', $rdBlock) as $rdLine) {
    $rdLine = trim($rdLine);
    if ('' === $rdLine || 0 === strpos($rdLine, '//')) {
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
      if ('ID' === $rdKey && preg_match('/^\d+$/', $rdVal)) {
        $rdSongs[] = $rdVal;
        continue;
      }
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

    if ('' === $rdName) {
      $rdName = $rdLine;
    } elseif ('' === $rdDesc) {
      $rdDesc = $rdLine;
    }
  }

  $rdLists = array_values(array_unique($rdLists));
  $rdSongs = array_values(array_unique($rdSongs));

  if (empty($rdLists) && empty($rdSongs)) {
    continue;
  }

  /* 单曲块：一个块一首就单独成一张，多首合成「单曲精选」 */
  if (!empty($rdSongs)) {
    $rdTracks = array();
    $rdCover = '';
    foreach ($rdSongs as $rdSid) {
      $rdSong = duy_music_song($rdSid);
      if ($rdSong) {
        $rdPic = duy_music_pic($rdSid) ?: (string) $rdSong['cover'];
        $rdTracks[] = array(
          'id' => $rdSong['id'],
          'name' => $rdSong['name'],
          'artist' => $rdSong['artist'],
          'album' => $rdSong['album'],
          'dt' => (int) $rdSong['dt'],
          'source' => 'netease',
          'pic' => $rdPic,
        );
        if ('' === $rdCover) {
          $rdCover = $rdPic;
        }
      }
    }
    if (!empty($rdTracks)) {
      $rdGroups[] = array(
        'name' => '' !== $rdName ? $rdName : (1 === count($rdTracks) ? $rdTracks[0]['name'] : '单曲精选'),
        'cover' => $rdCover,
        'desc' => $rdDesc,
        'tracks' => $rdTracks,
      );
    }
  }

  foreach ($rdLists as $rdIndex => $rdLid) {
    $rdPl = duy_music_playlist($rdLid);
    if (!$rdPl) {
      continue;
    }
    $rdTracks = array();
    foreach ($rdPl['tracks'] as $rdT) {
      $rdTracks[] = array(
        'id' => $rdT['id'],
        'name' => $rdT['name'],
        'artist' => $rdT['artist'],
        'album' => $rdT['album'],
        'dt' => (int) $rdT['dt'],
        'source' => 'netease',
        'pic' => isset($rdT['pic']) ? (string) $rdT['pic'] : '',
      );
    }
    $rdGroups[] = array(
      'name' => (0 === $rdIndex && '' !== $rdName) ? $rdName : $rdPl['name'],
      'cover' => $rdPl['cover'],
      'desc' => 0 === $rdIndex ? $rdDesc : '',
      'tracks' => $rdTracks,
    );
  }
}
?>
<!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    /* ===== 电台：MKOnlinePlayer 布局复刻（全部收在 .mk 里，不碰主题其它样式） ===== */
    .mk * {
      box-sizing: border-box;
    }

    .mk {
      position: relative;
      height: calc(100vh - 150px);
      min-height: 560px;
      max-height: 820px;
      border-radius: 16px;
      overflow: hidden;
      background: linear-gradient(200deg, #7f7280, #000);
      color: #fff;
      font-size: 14px;
      line-height: 1.5;
      font-family: 'PingFang SC', Tahoma, Arial, 'Microsoft YaHei', sans-serif;
      user-select: none;
    }

    .mk ul {
      margin: 0;
      padding: 0;
      list-style: none;
    }

    /* 背景模糊层 */
    .mk-bg {
      position: absolute;
      left: -10%;
      top: -10%;
      width: 120%;
      height: 120%;
      background-size: cover;
      background-position: center;
      filter: blur(50px);
      transform: scale(1.15);
      opacity: .45;
      transition: opacity .8s;
    }

    .mk-mask {
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(0, 0, 0, .45), rgba(0, 0, 0, .62));
    }

    .mk-logo {
      position: absolute;
      top: 10px;
      left: 20px;
      z-index: 3;
      font-size: 22px;
      color: #829194;
      cursor: default;
      transition: color .25s;
    }

    .mk-logo:hover {
      color: #fff;
    }

    /* 中部 */
    .mk-center {
      position: absolute;
      left: 0;
      right: 0;
      top: 10px;
      bottom: 100px;
    }

    .mk-btns {
      position: absolute;
      left: 150px;
      right: 400px;
      height: 55px;
      padding: 10px;
      z-index: 4;
    }

    .mk-btn {
      display: inline-block;
      padding: 6px 25px;
      margin: 0 2px;
      border: 1px solid rgba(150, 150, 150, .5);
      border-radius: 2px;
      color: #fff;
      opacity: .8;
      cursor: pointer;
      transition: .25s;
    }

    .mk-btn:hover,
    .mk-btn.is-on {
      border-color: #fff;
      opacity: 1;
    }

    .mk-btn[data-act='player'] {
      display: none;
    }

    /* 数据区 */
    .mk-data {
      position: absolute;
      left: 0;
      right: 400px;
      top: 60px;
      bottom: 0;
      overflow: hidden;
    }

    .mk-box {
      position: absolute;
      left: 10px;
      right: 10px;
      top: 10px;
      bottom: 10px;
      overflow-y: auto;
      scrollbar-width: thin;
    }

    .mk-box::-webkit-scrollbar {
      width: 0;
    }

    .mk-box[hidden] {
      display: none !important;
    }

    /* 列表 */
    .mk-item {
      position: relative;
      height: 50px;
      line-height: 50px;
      color: rgba(225, 225, 225, .8);
      border-bottom: 1px solid rgba(150, 150, 150, .1);
      overflow: hidden;
      cursor: default;
    }

    .mk-item-head {
      height: 40px;
      line-height: 40px;
    }

    .mk-playing {
      color: #fff;
    }

    .mk-num {
      float: left;
      width: 30px;
      text-align: center;
      overflow: hidden;
    }

    .mk-playing .mk-num {
      background: url(<?php echo $rdAsset; ?>wave.gif) 10px 20px no-repeat;
      text-indent: -99px;
    }

    .mk-name {
      position: relative;
      display: block;
      height: 100%;
      margin-left: 40px;
      margin-right: 300px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .mk-item:hover .mk-name {
      padding-right: 130px;
    }

    .mk-auth,
    .mk-album {
      float: right;
      width: 150px;
      height: 100%;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .mk-menu {
      display: none;
      position: absolute;
      right: 10px;
      top: 7px;
      font-size: 0;
    }

    .mk-item:hover .mk-menu {
      display: block;
    }

    .mk-item-head:hover .mk-menu {
      display: none;
    }

    .mk-icon {
      display: inline-block;
      width: 36px;
      height: 36px;
      margin-left: 10px;
      background-image: url(<?php echo $rdAsset; ?>icon_list_menu.png);
      cursor: pointer;
    }

    .mk-icon-play {
      background-position: -80px 0;
    }

    .mk-icon-play:hover {
      background-position: -120px 0;
    }

    .mk-icon-download {
      background-position: -80px -120px;
    }

    .mk-icon-download:hover {
      background-position: -120px -120px;
    }

    .mk-icon-share {
      background-position: -80px -40px;
    }

    .mk-icon-share:hover {
      background-position: -120px -40px;
    }

    .mk-playing .mk-icon-play {
      display: none;
    }

    .mk-mmenu {
      display: none;
    }

    .mk-tipbar {
      text-align: center;
      color: rgba(225, 225, 225, .6);
    }

    .mk-tipbar.is-click {
      cursor: pointer;
    }

    .mk-tipbar.is-click:hover {
      color: #fff;
    }

    /* 歌单墙 */
    .mk-sheet-item {
      position: relative;
      float: left;
      width: 25%;
      text-align: center;
    }

    .mk-sheet-cover {
      display: block;
      width: 100px;
      height: 100px;
      margin: 10px auto;
      cursor: pointer;
      border-radius: 4px;
      object-fit: cover;
    }

    .mk-sheet-name {
      display: inline-block;
      max-width: 120px;
      margin-bottom: 10px;
      color: #fff;
      font-size: 12px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      cursor: pointer;
    }

    .mk-sheet-playing:before {
      content: '';
      position: absolute;
      top: 92px;
      left: 50%;
      margin-left: -30px;
      width: 60px;
      height: 20px;
      background: url(<?php echo $rdAsset; ?>wave.gif) center no-repeat;
    }

    .mk-sheet-bar {
      clear: both;
      margin: 20px 0;
      height: 40px;
      line-height: 40px;
      text-align: center;
      color: #C5C5C5;
      border-radius: 2px;
      background: rgba(0, 0, 0, .12);
    }

    /* 右侧封面 + 歌词 */
    .mk-player {
      position: absolute;
      right: 0;
      top: 0;
      bottom: 0;
      width: 400px;
    }

    .mk-cover {
      position: relative;
      display: block;
      width: 186px;
      height: 186px;
      margin: 24px auto 0;
    }

    .mk-cover img {
      width: 186px;
      height: 186px;
      vertical-align: middle;
      border-radius: 3px;
      object-fit: cover;
    }

    .mk-cover:after {
      content: '';
      position: absolute;
      left: -8px;
      top: -3px;
      width: 201px;
      height: 192px;
      background: url(<?php echo $rdAsset; ?>album_cover_player.png) 0 0 no-repeat;
      background-size: 100% 100%;
      pointer-events: none;
    }

    .mk-lyric {
      position: absolute;
      left: 10px;
      right: 10px;
      top: 225px;
      bottom: 10px;
      overflow: hidden;
      padding: 20px 0;
      text-align: center;
      color: rgba(225, 225, 225, .8);
      line-height: 28px;
    }

    .mk-lyric ul {
      max-height: 100%;
      overflow-y: auto;
      scrollbar-width: none;
      scroll-behavior: smooth;
    }

    .mk-lyric ul::-webkit-scrollbar {
      width: 0;
    }

    .mk .mk-lyric li {
      color: rgba(232, 232, 232, .86);
      text-shadow: 0 1px 2px rgba(0, 0, 0, .5);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .mk .mk-lyric li.lplaying {
      color: #31c27c;
    }

    .mk-lyric .mk-lyric-tip {
      position: absolute;
      width: 100%;
      top: 45%;
      left: 0;
      text-align: center;
    }

    .mk-info {
      position: absolute;
      right: 10px;
      bottom: 10px;
      width: 27px;
      height: 26px;
      border-radius: 13px;
      background: #353535 url(<?php echo $rdAsset; ?>player.png) -28px -367px no-repeat;
      opacity: .35;
      cursor: pointer;
      transition: .25s;
    }

    .mk-info:hover {
      opacity: 1;
    }

    /* 底部 */
    .mk-foot {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      height: 100px;
    }

    .mk-conbtn {
      position: relative;
      float: left;
      width: 130px;
      height: 100%;
      margin: 0 10px;
    }

    .mk-pbtn {
      position: absolute;
      top: 50%;
      display: inline-block;
      background-image: url(<?php echo $rdAsset; ?>player.png);
      opacity: .8;
      cursor: pointer;
    }

    .mk-pbtn:hover {
      opacity: 1;
    }

    .mk-prev {
      left: 0;
      width: 19px;
      height: 20px;
      margin-top: -10px;
      background-position: 0 -30px;
    }

    .mk-play {
      left: 36%;
      margin-left: -10.5px;
      width: 19px;
      height: 29px;
      margin-top: -14.5px;
      background-position: 0 0;
    }

    .mk-play.mk-paused {
      background-position: -30px 0;
    }

    .mk-next {
      right: 30%;
      width: 19px;
      height: 20px;
      margin-top: -10px;
      background-position: 0 -52px;
    }

    .mk-order {
      right: 0;
      width: 25px;
      height: 25px;
      margin-top: -12px;
      background-position: 0 -173px;
      background-size: 450%;
    }

    .mk-order.mk-order-single {
      background-position: 0 -196px;
    }

    .mk-order.mk-order-random {
      background-position: 0 -62px;
      height: 18px;
      margin-top: -9px;
    }

    .mk-quiet {
      position: absolute;
      right: 0;
      top: 50%;
      width: 26px;
      height: 21px;
      margin-top: -10px;
      background-position: 0 -144px;
    }

    .mk-quiet.mk-quiet-on {
      background-position: 0 -182px;
    }

    .mk-vol {
      float: right;
      position: relative;
      width: 200px;
      height: 100%;
    }

    .mk-vol-inner {
      position: relative;
      float: left;
      width: 60px;
      height: 100%;
    }

    .mk-volume {
      position: relative;
      margin-left: 60px;
      height: 100%;
      overflow: hidden;
    }

    .mk-progress {
      position: relative;
      height: 100%;
      margin-left: 150px;
      margin-right: 200px;
    }

    .mk-pbox,
    .mk-vbox {
      position: absolute;
      left: 10px;
      right: 10px;
      top: 50%;
      height: 20px;
      margin-top: -10px;
    }

    /* 进度条（mkpgb） */
    .mkpgb {
      position: relative;
      height: 100%;
      cursor: pointer;
    }

    .mkpgb-bar {
      position: absolute;
      left: 0;
      right: 0;
      top: 50%;
      height: 2px;
      margin-top: -1px;
      border-radius: 2px;
      background: #808284;
      overflow: hidden;
    }

    .mkpgb-cur {
      position: absolute;
      left: 0;
      top: 50%;
      width: 0;
      height: 2px;
      margin-top: -1px;
      border-radius: 2px;
      background: #D8D8D8;
      transition: width .25s;
    }

    .mkpgb-dot {
      position: absolute;
      left: 0;
      top: 50%;
      width: 10px;
      height: 10px;
      margin-left: -5px;
      margin-top: -5px;
      border-radius: 50%;
      background: #fff;
      transition: left .25s;
    }

    .mkpgb.mk-dot-shine .mkpgb-dot {
      animation: mk-dot-move 3s linear 2s infinite;
    }

    .mkpgb.mk-locked {
      cursor: default;
    }

    .mkpgb.mk-locked .mkpgb-dot {
      display: none;
    }

    @keyframes mk-dot-move {
      0% { box-shadow: 0 0 20px #fff; }
      50% { box-shadow: 0 0 0 #fff; }
      100% { box-shadow: 0 0 20px #fff; }
    }

    /* 搜索面板 */
    .mk-search {
      padding: 20px 10px;
    }

    .mk-search input[type=text] {
      width: 78%;
      height: 35px;
      padding: 5px 8px;
      border: 1px solid #a7a1a1;
      background: #fff;
      color: #333;
      vertical-align: middle;
    }

    .mk-search button {
      width: 21%;
      height: 35px;
      margin-left: -1px;
      border: 1px solid #a7a1a1;
      background: #eee;
      color: #333;
      vertical-align: middle;
      cursor: pointer;
    }

    .mk-radios {
      margin-top: 10px;
      color: rgba(225, 225, 225, .8);
      font-size: 13px;
    }

    .mk-radios label {
      margin-right: 12px;
      cursor: pointer;
    }

    /* 弹层 / 提示 */
    .mk-modal {
      position: absolute;
      inset: 0;
      z-index: 9;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(0, 0, 0, .5);
    }

    .mk-modal[hidden] {
      display: none !important;
    }

    .mk-modal-box {
      width: min(420px, 88%);
      padding: 18px 20px;
      border-radius: 6px;
      background: #fff;
      color: #333;
      font-size: 13.5px;
      line-height: 1.9;
      box-shadow: 0 10px 30px rgba(0, 0, 0, .4);
    }

    .mk-modal-box h4 {
      margin: 0 0 8px;
      font-size: 15px;
      color: #222;
    }

    .mk-modal-box .mk-t {
      color: #999;
    }

    .mk-modal-box .mk-btn2 {
      color: #31c27c;
      cursor: pointer;
    }

    .mk-modal-box input {
      width: 100%;
      height: 32px;
      margin: 8px 0;
      padding: 0 6px;
      border: 1px solid #ccc;
      color: #333;
      box-shadow: inset 1px 1px 5px rgba(0, 0, 0, .1);
    }

    .mk-modal-box .mk-tips {
      color: #a9a9a9;
      font-size: 12px;
    }

    .mk-modal-box .mk-close {
      float: right;
      color: #999;
      cursor: pointer;
    }

    .mk-toast {
      position: absolute;
      left: 50%;
      top: 46%;
      z-index: 12;
      transform: translate(-50%, -50%);
      padding: 9px 18px;
      border-radius: 4px;
      background: rgba(0, 0, 0, .72);
      color: #fff;
      font-size: 13px;
      opacity: 0;
      pointer-events: none;
      transition: opacity .2s;
    }

    .mk-toast.is-on {
      opacity: 1;
    }

    /* ===== 平板／手机 ===== */
    @media (max-width: 900px) {
      .mk {
        height: calc(100vh - 130px);
        min-height: 520px;
      }

      .mk-logo {
        display: none;
      }

      .mk-center {
        top: 0;
      }

      .mk-btn[data-act='player'] {
        display: inline-block;
      }

      .mk-btns {
        left: 0;
        right: 0;
        height: 35px;
        padding: 0;
        background: rgba(0, 0, 0, .22);
      }

      .mk-btn {
        float: left;
        width: 25%;
        height: 35px;
        margin: 0;
        padding: 0;
        border: 0;
        line-height: 35px;
        text-align: center;
        color: #C5C5C5;
      }

      .mk-btn.is-on:after {
        content: '';
        display: block;
        margin-top: -3px;
        border-bottom: 3px solid #A2A0A0;
      }

      .mk-data {
        right: 0;
        top: 40px;
      }

      .mk-player {
        display: none;
        width: 100%;
        top: 40px;
        background: rgba(0, 0, 0, .25);
      }

      .mk-player.is-on {
        display: block;
      }

      .mk-menu {
        display: none !important;
      }

      .mk-item:hover .mk-name {
        padding-right: 0;
      }

      .mk-mmenu {
        display: block;
        position: absolute;
        right: 0;
        top: 50%;
        width: 30px;
        height: 30px;
        transform: translateY(-50%);
        background: url(<?php echo $rdAsset; ?>player.png) -30px -365px no-repeat;
        cursor: pointer;
      }

      .mk-album {
        margin-right: 30px;
      }

      .mk-conbtn {
        width: 120px;
      }

      .mk-progress {
        margin-left: 130px;
        margin-right: 10px;
      }

      .mk-vol {
        display: none;
      }
    }

    @media (max-width: 620px) {
      .mk-album {
        display: none;
      }

      .mk-auth {
        width: 35%;
        padding-right: 30px;
      }

      .mk-name {
        margin-right: 35%;
      }
    }

    @media (max-width: 500px) {
      .mk {
        min-height: 480px;
      }

      .mk-sheet-item {
        width: 33.33%;
      }

      .mk-sheet-name {
        max-width: 96px;
      }

      .mk-foot {
        height: 60px;
      }
    }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="mk" id="mk"
          data-api="<?php echo htmlspecialchars($rdApi, ENT_QUOTES, 'UTF-8'); ?>"
          data-cover="<?php echo htmlspecialchars($rdAsset . 'player_cover.png', ENT_QUOTES, 'UTF-8'); ?>"
          data-history="<?php echo htmlspecialchars($rdAsset . 'history.png', ENT_QUOTES, 'UTF-8'); ?>">

          <div class="mk-bg" id="mkBg"></div>
          <div class="mk-mask"></div>

          <div class="mk-logo">♫ <?php echo htmlspecialchars($rdTitle, ENT_QUOTES, 'UTF-8'); ?></div>

          <div class="mk-center">
            <div class="mk-btns" id="mkBtns">
              <span class="mk-btn" data-act="player">播放器</span>
              <span class="mk-btn" data-act="playing" title="正在播放列表">正在播放</span>
              <span class="mk-btn" data-act="sheet" title="音乐播放列表">播放列表</span>
              <span class="mk-btn" data-act="search" title="点击搜索音乐">歌曲搜索</span>
            </div>

            <div class="mk-data">
              <div class="mk-box" id="mkSheet" hidden></div>
              <div class="mk-box" id="mkList"></div>
              <div class="mk-box mk-search" id="mkSearch" hidden>
                <div>
                  <input type="text" id="mkWd" placeholder="搜索歌手、歌名、专辑">
                  <button type="button" id="mkSearchBtn">搜 索</button>
                </div>
                <div class="mk-radios">
                  <label><input type="radio" name="mkSource" value="netease" checked> 网易云</label>
                  <label><input type="radio" name="mkSource" value="tencent"> QQ</label>
                  <label><input type="radio" name="mkSource" value="kugou"> 酷狗</label>
                  <label><input type="radio" name="mkSource" value="baidu"> 百度</label>
                </div>
              </div>
            </div>

            <div class="mk-player" id="mkPlayer">
              <div class="mk-cover">
                <img id="mkCover" src="<?php echo $rdAsset; ?>player_cover.png" alt="">
              </div>
              <div class="mk-lyric" id="mkLyricBox">
                <ul id="mkLyric"></ul>
                <div class="mk-lyric-tip" id="mkLyricTip"></div>
              </div>
              <div class="mk-info" id="mkInfo" title="点击查看歌曲信息"></div>
            </div>
          </div>

          <div class="mk-foot">
            <div class="mk-conbtn">
              <a class="mk-pbtn mk-prev" title="上一首"></a>
              <a class="mk-pbtn mk-play" id="mkPlay" title="暂停/继续"></a>
              <a class="mk-pbtn mk-next" title="下一首"></a>
              <a class="mk-pbtn mk-order mk-order-list" id="mkOrder" title="列表循环"></a>
            </div>
            <div class="mk-vol">
              <div class="mk-vol-inner">
                <a class="mk-pbtn mk-quiet" id="mkQuiet" title="静音"></a>
              </div>
              <div class="mk-volume">
                <div class="mk-vbox">
                  <div class="mkpgb" id="mkVolBar"></div>
                </div>
              </div>
            </div>
            <div class="mk-progress">
              <div class="mk-pbox">
                <div class="mkpgb mk-locked" id="mkProgBar"></div>
              </div>
            </div>
          </div>

          <div class="mk-modal" id="mkModal" hidden>
            <div class="mk-modal-box" id="mkModalBox"></div>
          </div>
          <div class="mk-toast" id="mkToast"></div>

          <audio id="mkAudio" preload="none"></audio>
        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>

  <script>
    (function () {
      var root = document.getElementById('mk');
      if (!root) return;

      var API = root.getAttribute('data-api');
      var COVER_DEF = root.getAttribute('data-cover');
      var HISTORY_COVER = root.getAttribute('data-history');
      /* 封面兜底：外链封面挂了也不留破图 */
      var FALLBACK_COVER = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><rect width="200" height="200" fill="#2b2b33"/><text x="100" y="122" font-size="64" text-anchor="middle" fill="#7f7f8a" font-family="sans-serif">♫</text></svg>');
      var PAGE_LISTS = <?php echo json_encode($rdGroups, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

      var audio = document.getElementById('mkAudio');
      var bgEl = document.getElementById('mkBg');
      var coverEl = document.getElementById('mkCover');
      var listEl = document.getElementById('mkList');
      var sheetEl = document.getElementById('mkSheet');
      var searchEl = document.getElementById('mkSearch');
      var playerEl = document.getElementById('mkPlayer');
      var lyricEl = document.getElementById('mkLyric');
      var lyricBox = document.getElementById('mkLyricBox');
      var lyricTip = document.getElementById('mkLyricTip');
      var progEl = document.getElementById('mkProgBar');
      var volEl = document.getElementById('mkVolBar');
      var playBtn = document.getElementById('mkPlay');
      var orderBtn = document.getElementById('mkOrder');
      var quietBtn = document.getElementById('mkQuiet');
      var toastEl = document.getElementById('mkToast');
      var modalEl = document.getElementById('mkModal');
      var modalBox = document.getElementById('mkModalBox');

      var st = {
        dislist: 1,
        playlist: undefined,
        playid: -1,
        order: 2,
        paused: true,
        wd: '',
        source: 'netease',
        loadPage: 1,
        lyric: {},
        lastLyric: -1,
        errCount: 0,
        webTitle: document.title
      };

      /* 0 搜索结果 / 1 正在播放 / 2 播放历史 / 后面是页面里的歌单 */
      var LISTS = [
        { name: '搜索结果', cover: '', item: [] },
        { name: '正在播放', cover: '', item: [] },
        { name: '播放历史', cover: HISTORY_COVER, item: [] }
      ];
      (PAGE_LISTS || []).forEach(function (one) {
        LISTS.push({ name: one.name || '未命名', cover: one.cover || COVER_DEF, desc: one.desc || '', item: one.tracks || [] });
      });

      function save(key, val) {
        try { localStorage.setItem('duyRadio_' + key, JSON.stringify(val)); } catch (e) {}
      }

      function read(key) {
        try {
          var v = localStorage.getItem('duyRadio_' + key);
          return v === null ? null : JSON.parse(v);
        } catch (e) { return null; }
      }

      var savedPlaying = read('playing');
      if (savedPlaying && savedPlaying.length) LISTS[1].item = savedPlaying;
      var savedHis = read('his');
      if (savedHis && savedHis.length) LISTS[2].item = savedHis;

      function toast(msg, ms) {
        toastEl.textContent = msg;
        toastEl.classList.add('is-on');
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { toastEl.classList.remove('is-on'); }, ms || 1600);
      }

      function openModal(html) {
        modalBox.innerHTML = html;
        modalEl.hidden = false;
      }

      function closeModal() {
        modalEl.hidden = true;
        modalBox.innerHTML = '';
      }

      modalEl.addEventListener('click', function (e) {
        if (e.target === modalEl) closeModal();
        var close = e.target.closest('.mk-close');
        if (close) closeModal();
      });

      function api(query) {
        var qs = [];
        for (var k in query) {
          if (query[k] === undefined || query[k] === null) continue;
          qs.push(encodeURIComponent(k) + '=' + encodeURIComponent(query[k]));
        }
        return fetch(API + '?' + qs.join('&'), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
      }

      function esc(s) {
        return String(s === undefined || s === null ? '' : s).replace(/[&<>"']/g, function (c) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
      }

      function formatTime(t) {
        if (!isFinite(t) || t < 0) t = 0;
        t = Math.floor(t);
        var m = Math.floor(t / 60), s = t % 60;
        return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
      }

      /* ---------- 进度条组件（照 mkpgb 写） ---------- */
      function Bar(el, percent, cb) {
        this.el = el;
        this.percent = percent || 0;
        this.cb = cb;
        this.locked = false;
        el.innerHTML = '<div class="mkpgb-bar"></div><div class="mkpgb-cur"></div><div class="mkpgb-dot"></div>';
        this.dot = el.querySelector('.mkpgb-dot');
        this.cur = el.querySelector('.mkpgb-cur');
        var self = this, down = false;

        function move(e) {
          if (!down || self.locked) return;
          var r = el.getBoundingClientRect();
          var p = (e.clientX - r.left) / r.width;
          p = Math.max(0, Math.min(1, p));
          self.cb && self.cb(p);
          self.goto(p);
        }

        el.addEventListener('mousedown', function (e) {
          if (self.locked) return;
          down = true;
          move(e);
          e.preventDefault();
        });
        document.addEventListener('mousemove', move);
        document.addEventListener('mouseup', function () { down = false; });
        this.goto(this.percent);
      }

      Bar.prototype.goto = function (p) {
        p = Math.max(0, Math.min(1, p));
        this.percent = p;
        this.dot.style.left = (p * 100) + '%';
        this.cur.style.width = (p * 100) + '%';
      };

      Bar.prototype.lock = function (on) {
        this.locked = !!on;
        this.el.classList.toggle('mk-locked', !!on);
      };

      var progBar, volBar;

      /* ---------- 列表渲染 ---------- */
      function rowHtml(no, m) {
        var cls = 'mk-item' + (st.playlist === st.dislist && st.playid === no - 1 && st.paused === false ? ' mk-playing' : '');
        return '<div class="' + cls + '" data-no="' + (no - 1) + '">' +
          '<span class="mk-num">' + no + '</span>' +
          '<span class="mk-mmenu"></span>' +
          '<span class="mk-album">' + esc(m.album || '') + '</span>' +
          '<span class="mk-auth">' + esc(m.artist || '') + '</span>' +
          '<span class="mk-name">' + esc(m.name || '') +
          '<span class="mk-menu" data-no="' + (no - 1) + '">' +
          '<span class="mk-icon mk-icon-play" data-fn="play" title="点击播放这首歌"></span>' +
          '<span class="mk-icon mk-icon-download" data-fn="download" title="点击下载这首歌"></span>' +
          '<span class="mk-icon mk-icon-share" data-fn="share" title="点击分享这首歌"></span>' +
          '</span></span></div>';
      }

      function renderList() {
        var list = LISTS[st.dislist] || { item: [] };
        var html = '<div class="mk-item mk-item-head">' +
          '<span class="mk-album">专辑</span><span class="mk-auth">歌手</span><span class="mk-name">歌曲</span></div>';

        if (!list.item.length) {
          html += '<div class="mk-item mk-tipbar">' +
            (st.dislist === 0 ? '还没有搜索，点上面的「歌曲搜索」试试' : '可能是个假列表，什么也没有') + '</div>';
        } else {
          list.item.forEach(function (m, i) { html += rowHtml(i + 1, m); });
          if (st.dislist === 0) {
            html += '<div class="mk-item mk-tipbar is-click" id="mkMore">点击加载更多...</div>';
          } else if (st.dislist === 1 || st.dislist === 2) {
            html += '<div class="mk-item mk-tipbar is-click" id="mkClear">清空列表</div>';
          }
        }
        listEl.innerHTML = html;
        listEl.scrollTop = 0;
      }

      /* 播放中的行加波浪（只在没暂停时） */
      function refreshRows() {
        var rows = listEl.querySelectorAll('.mk-item[data-no]');
        var playing = (st.paused === false && st.playlist === st.dislist) ? st.playid : -1;
        for (var i = 0; i < rows.length; i++) {
          rows[i].classList.toggle('mk-playing', parseInt(rows[i].getAttribute('data-no'), 10) === playing);
        }
      }

      /* ---------- 歌单墙 ---------- */
      function renderSheet() {
        var html = '';
        LISTS.forEach(function (one, i) {
          var cover = one.cover || COVER_DEF;
          html += '<div class="mk-sheet-item' + (st.playlist === i ? ' mk-sheet-playing' : '') + '" data-no="' + i + '">' +
            '<img class="mk-sheet-cover" src="' + esc(cover) + '" title="' + esc(one.desc || '') + '">' +
            '<p class="mk-sheet-name" title="' + esc(one.desc || '') + '">' + esc(one.name) + '</p></div>';
        });
        html += '<div class="mk-sheet-bar">共 ' + LISTS.length + ' 个列表 · 歌单和单曲在页面正文里填 ID 就行</div>';
        sheetEl.innerHTML = html;
        bindCoverFallback(sheetEl);
      }

      function bindCoverFallback(box) {
        var imgs = box.querySelectorAll('img');
        for (var i = 0; i < imgs.length; i++) {
          imgs[i].onerror = function () {
            this.onerror = null;
            this.src = FALLBACK_COVER;
          };
        }
      }

      function refreshSheetPlaying() {
        var items = sheetEl.querySelectorAll('.mk-sheet-item');
        for (var i = 0; i < items.length; i++) {
          items[i].classList.toggle('mk-sheet-playing', parseInt(items[i].getAttribute('data-no'), 10) === st.playlist);
        }
      }

      /* ---------- 面板切换 ---------- */
      function panel(name) {
        var btns = root.querySelectorAll('.mk-btn');
        for (var i = 0; i < btns.length; i++) {
          var act = btns[i].getAttribute('data-act');
          var on = act === name || (name === 'list' && (act === 'playing' || act === 'search'));
          btns[i].classList.toggle('is-on', on && act !== 'player');
        }
        if (name === 'sheet') {
          sheetEl.hidden = false;
          listEl.hidden = true;
          searchEl.hidden = true;
          if (window.innerWidth <= 900) playerEl.classList.remove('is-on');
        } else if (name === 'search') {
          sheetEl.hidden = true;
          listEl.hidden = true;
          searchEl.hidden = false;
          if (window.innerWidth <= 900) playerEl.classList.remove('is-on');
        } else if (name === 'player') {
          playerEl.classList.add('is-on');
          sheetEl.hidden = true;
          listEl.hidden = true;
          searchEl.hidden = true;
        } else {
          sheetEl.hidden = true;
          listEl.hidden = false;
          searchEl.hidden = true;
          if (window.innerWidth <= 900) playerEl.classList.remove('is-on');
        }
      }

      function loadList(i) {
        st.dislist = i;
        renderList();
        panel('list');
        var btns = root.querySelectorAll('.mk-btn');
        for (var k = 0; k < btns.length; k++) {
          var act = btns[k].getAttribute('data-act');
          btns[k].classList.toggle('is-on', (i === 1 && act === 'playing') || (i === 0 && act === 'search'));
        }
      }

      /* ---------- 封面 / 歌词 ---------- */
      function setBg(url) {
        if (!url) return;
        bgEl.style.opacity = '0.2';
        var img = new Image();
        img.onload = function () {
          bgEl.style.backgroundImage = 'url("' + url + '")';
          bgEl.style.opacity = '0.45';
        };
        img.src = url;
      }

      function setCover(url) {
        coverEl.src = url || COVER_DEF;
        setBg(url || COVER_DEF);
      }

      function parseLrc(text) {
        var out = [], map = {};
        if (!text) return out;
        String(text).split(/\r\n|\r|\n/).forEach(function (line) {
          var tags = line.match(/\[\d{1,3}:\d{1,2}(?:[.:]\d{1,3})?\]/g);
          if (!tags) return;
          var content = line.replace(/\[[^\]]*\]/g, '').trim();
          tags.forEach(function (tag) {
            var p = tag.match(/\[(\d{1,3}):(\d{1,2})(?:[.:](\d{1,3}))?\]/);
            if (!p) return;
            var sec = parseInt(p[1], 10) * 60 + parseInt(p[2], 10);
            if (!map[sec]) {
              map[sec] = content;
              out.push(sec);
            }
          });
        });
        out.sort(function (a, b) { return a - b; });
        return { times: out, map: map };
      }

      function showLyric(text) {
        var lrc = parseLrc(text);
        st.lyric = lrc.map;
        st.times = lrc.times;
        st.lastLyric = -1;
        if (!lrc.times.length) {
          lyricEl.innerHTML = '';
          lyricTip.textContent = '没有歌词';
          lyricTip.style.display = 'block';
          return;
        }
        lyricTip.style.display = 'none';
        lyricEl.innerHTML = lrc.times.map(function (t, i) {
          var txt = lrc.map[t] || '&nbsp;';
          return '<li data-no="' + i + '">' + esc(txt) + '</li>';
        }).join('');
        lyricEl.parentNode.scrollTop = 0;
      }

      function loadLyric(m) {
        lyricTip.style.display = 'block';
        lyricTip.textContent = '歌词加载中…';
        lyricEl.innerHTML = '';
        api({ types: 'lyric', id: m.lyric_id || m.id, source: m.source || 'netease' }).then(function (j) {
          if (!j || !j.data) return showLyric('');
          if ((m.lyric_id || m.id) !== st.lyricId) return;
          showLyric(j.data.lyric || j.data.tlyric || '');
        }).catch(function () { showLyric(''); });
        st.lyricId = m.lyric_id || m.id;
      }

      function scrollLyric(cur) {
        var times = st.times || [];
        if (!times.length) return;
        var idx = -1;
        for (var i = 0; i < times.length; i++) {
          if (times[i] <= cur) idx = i; else break;
        }
        if (idx < 0 || idx === st.lastLyric) return;
        st.lastLyric = idx;
        var lis = lyricEl.children;
        for (var k = 0; k < lis.length; k++) lis[k].classList.toggle('lplaying', k === idx);
        var li = lis[idx];
        if (li) {
          var top = li.offsetTop - lyricBox.clientHeight / 2 + li.offsetHeight / 2;
          lyricEl.parentNode.scrollTop = Math.max(0, top);
        }
      }

      /* ---------- 播放 ---------- */
      function earlyNext() {
        if (st.errCount > 10) {
          toast('似乎出了点问题，播放已停止');
          st.errCount = 0;
          return;
        }
        st.errCount++;
        toast('当前歌曲播放失败，自动播放下一首');
        nextMusic();
      }

      function addHis(m) {
        if (st.playlist === 2 || !m.id) return;
        var his = LISTS[2].item;
        for (var i = 0; i < his.length; i++) {
          if (his[i].id == m.id && his[i].source == m.source) { his.splice(i, 1); break; }
        }
        his.unshift(m);
        if (his.length > 300) his.length = 300;
        save('his', his);
      }

      function play(music) {
        addHis(music);
        try {
          audio.pause();
          audio.src = music.url;
          audio.play().catch(function () {});
        } catch (e) {
          earlyNext();
          return;
        }
        st.errCount = 0;
        progBar.lock(false);
        progBar.goto(0);
        setCover(music.pic || COVER_DEF);
        if (!music.pic) {
          api({ types: 'pic', id: music.pic_id || music.id, source: music.source || 'netease' }).then(function (j) {
            if (j && j.data && j.data.url) {
              music.pic = j.data.url;
              if (LISTS[st.playlist].item[st.playid] === music) setCover(music.pic);
            }
          }).catch(function () {});
        }
        loadLyric(music);
        if (st.dislist === 2 && st.playlist !== 2) renderList();
        refreshRows();
        refreshSheetPlaying();
      }

      function playList(id) {
        if (st.playlist === undefined) {
          st.playlist = st.dislist;
          LISTS[1].item = LISTS[st.playlist].item;
          save('playing', LISTS[1].item);
        }
        var list = LISTS[1].item;
        if (!list.length) return;
        if (id >= list.length) id = 0;
        if (id < 0) id = list.length - 1;
        st.playid = id;
        var m = list[id];
        if (m.url) {
          play(m);
          return;
        }
        api({ types: 'url', id: m.url_id || m.id, source: m.source || 'netease' }).then(function (j) {
          var url = j && j.data ? j.data.url : '';
          if (!url) {
            m.url = 'err';
            earlyNext();
            return;
          }
          m.url = url;
          play(m);
        }).catch(function () { earlyNext(); });
      }

      function listClick(no) {
        var tmpid = no;
        if (st.dislist === 0) {
          if (st.playlist === undefined) {
            st.playlist = 1;
            st.playid = LISTS[1].item.length - 1;
          }
          var tmp = LISTS[0].item[no];
          var found = -1;
          for (var i = 0; i < LISTS[1].item.length; i++) {
            if (LISTS[1].item[i].id == tmp.id && LISTS[1].item[i].source == tmp.source) { found = i; break; }
          }
          if (found > -1) {
            playList(found);
            return;
          }
          LISTS[1].item.splice(st.playid + 1, 0, tmp);
          tmpid = st.playid + 1;
          save('playing', LISTS[1].item);
        } else if (st.dislist !== st.playlist || st.playlist === undefined) {
          st.playlist = st.dislist;
          LISTS[1].item = LISTS[st.playlist].item;
          save('playing', LISTS[1].item);
          refreshSheetPlaying();
        }
        playList(tmpid);
      }

      function nextMusic() {
        if (st.order === 3) {
          var arr = LISTS[1].item;
          if (!arr.length) return;
          if (arr.length === 1) return playList(0);
          var r = st.playid;
          while (r === st.playid) r = Math.floor(Math.random() * arr.length);
          return playList(r);
        }
        playList(st.playid + 1);
      }

      function prevMusic() {
        playList(st.playid - 1);
      }

      /* ---------- 播放/暂停 ---------- */
      function pauseToggle() {
        if (!st.paused) {
          audio.pause();
          return;
        }
        if (st.playlist === undefined) {
          if (!LISTS[1].item.length) {
            var first = LISTS[3] || LISTS[1];
            if (!first.item.length) { toast('正文里还没有填歌单 ID'); return; }
            st.dislist = LISTS.indexOf(first);
            listClick(0);
            return;
          }
          st.playlist = 1;
          playList(0);
          return;
        }
        if (!audio.src) { playList(st.playid >= 0 ? st.playid : 0); return; }
        audio.play().catch(function () {});
      }

      audio.addEventListener('play', function () {
        st.paused = false;
        playBtn.classList.add('mk-paused');
        progEl.classList.add('mk-dot-shine');
        refreshRows();
        var m = LISTS[1].item[st.playid];
        if (m) document.title = ' 正在播放: ' + m.name + ' - ' + m.artist;
      });

      audio.addEventListener('pause', function () {
        st.paused = true;
        playBtn.classList.remove('mk-paused');
        progEl.classList.remove('mk-dot-shine');
        refreshRows();
        document.title = st.webTitle;
      });

      audio.addEventListener('timeupdate', function () {
        var d = audio.duration;
        if (isFinite(d) && d > 0) progBar.goto(audio.currentTime / d);
        scrollLyric(audio.currentTime);
      });

      audio.addEventListener('ended', function () {
        if (st.order === 1) playList(st.playid);
        else nextMusic();
      });

      audio.addEventListener('error', function () {
        if (st.playlist === undefined) return;
        earlyNext();
      });

      /* ---------- 循环模式 ---------- */
      function orderChange() {
        orderBtn.classList.remove('mk-order-single', 'mk-order-random', 'mk-order-list');
        if (st.order === 2) {
          st.order = 3;
          orderBtn.classList.add('mk-order-random');
          orderBtn.title = '随机播放';
          toast('随机播放');
        } else if (st.order === 3) {
          st.order = 1;
          orderBtn.classList.add('mk-order-single');
          orderBtn.title = '单曲循环';
          toast('单曲循环');
        } else {
          st.order = 2;
          orderBtn.classList.add('mk-order-list');
          orderBtn.title = '列表循环';
          toast('列表循环');
        }
      }

      /* ---------- 音量 ---------- */
      function setVolume(v, remember) {
        v = Math.max(0, Math.min(1, v));
        audio.volume = v;
        volBar.goto(v);
        quietBtn.classList.toggle('mk-quiet-on', v === 0);
        if (remember !== false) save('volume', v);
      }

      /* ---------- 搜索 ---------- */
      function doSearch(more) {
        var wd = document.getElementById('mkWd').value.trim();
        if (!wd) { toast('搜索内容不能为空'); return; }
        var src = searchEl.querySelector('input[name=mkSource]:checked');
        st.wd = wd;
        st.source = src ? src.value : 'netease';
        if (!more) st.loadPage = 1;
        st.loadPage = st.loadPage || 1;
        panel('search');
        panel('list');
        if (!more) {
          listEl.innerHTML = '<div class="mk-item mk-item-head"><span class="mk-album">专辑</span><span class="mk-auth">歌手</span><span class="mk-name">歌曲</span></div><div class="mk-item mk-tipbar">搜索中…</div>';
        }
        api({ types: 'search', name: st.wd, source: st.source, page: st.loadPage, count: 20 }).then(function (j) {
          var rows = j && j.data ? j.data.tracks : [];
          st.dislist = 0;
          if (!more) LISTS[0].item = [];
          rows.forEach(function (t) {
            LISTS[0].item.push({
              id: t.id, name: t.name, artist: t.artist, album: t.album,
              dt: 0, source: t.source, pic_id: t.pic_id, url: ''
            });
          });
          renderList();
          panel('list');
          var btns = root.querySelectorAll('.mk-btn');
          for (var k = 0; k < btns.length; k++) {
            btns[k].classList.toggle('is-on', btns[k].getAttribute('data-act') === 'search');
          }
          if (!rows.length) toast('没搜到东西');
        }).catch(function () { toast('搜索失败，稍后再试'); });
      }

      /* ---------- 事件绑定 ---------- */
      root.addEventListener('click', function (e) {
        var t = e.target;

        var btn = t.closest('.mk-btn');
        if (btn) {
          var act = btn.getAttribute('data-act');
          if (act === 'playing') loadList(1);
          else if (act === 'sheet') { st.dislist = st.dislist; renderSheet(); refreshSheetPlaying(); panel('sheet'); }
          else if (act === 'search') panel('search');
          else if (act === 'player') panel('player');
          return;
        }

        /* 歌单墙点击 */
        var si = t.closest('.mk-sheet-item');
        if (si) {
          var n = parseInt(si.getAttribute('data-no'), 10);
          if (n === 1 && !LISTS[1].item.length) { toast('还没有播放过歌'); return; }
          loadList(n);
          return;
        }

        /* 列表操作图标 */
        var icon = t.closest('.mk-icon');
        if (icon) {
          var wrap = icon.closest('.mk-menu');
          var no = parseInt(wrap.getAttribute('data-no'), 10);
          var fn = icon.getAttribute('data-fn');
          var m = LISTS[st.dislist].item[no];
          if (!m) return;
          if (fn === 'play') { listClick(no); return; }
          api({ types: 'url', id: m.url_id || m.id, source: m.source || 'netease' }).then(function (j) {
            var url = j && j.data ? j.data.url : '';
            if (!url) { toast('这首歌拿不到直链'); return; }
            m.url = m.url;
            if (fn === 'download') {
              window.open(url, '_blank');
            } else {
              openModal('<h4>歌曲外链分享</h4><div>' + esc(m.artist) + ' - ' + esc(m.name) + ' 的外链地址为：</div>' +
                '<input class="mk-url" readonly value="' + esc(url) + '">' +
                '<div class="mk-tips">* 获取到的音乐外链有效期较短，请按需使用。</div>');
              var inp = modalBox.querySelector('.mk-url');
              if (inp) { inp.focus(); inp.select(); }
            }
          }).catch(function () { toast('拿不到外链'); });
          return;
        }

        /* 手机端右侧信息点 */
        if (t.closest('.mk-mmenu')) {
          var row = t.closest('.mk-item');
          showInfo(parseInt(row.getAttribute('data-no'), 10));
          return;
        }

        if (t.id === 'mkMore') { st.loadPage++; doSearch(true); return; }
        if (t.id === 'mkClear') {
          LISTS[st.dislist].item.length = 0;
          if (st.dislist === 1) save('playing', []);
          if (st.dislist === 2) save('his', []);
          toast('列表已被清空');
          renderList();
          return;
        }
      });

      /* 双击播放（桌面）/ 单击播放（手机） */
      listEl.addEventListener('dblclick', function (e) {
        var row = e.target.closest('.mk-item[data-no]');
        if (!row) return;
        listClick(parseInt(row.getAttribute('data-no'), 10));
      });

      listEl.addEventListener('click', function (e) {
        if (!window.matchMedia('(max-width: 900px)').matches) return;
        var row = e.target.closest('.mk-item[data-no]');
        if (!row || e.target.closest('.mk-mmenu')) return;
        listClick(parseInt(row.getAttribute('data-no'), 10));
      });

      function showInfo(no) {
        var m = LISTS[st.dislist].item[no];
        if (!m) return;
        var html = '<h4>歌曲信息</h4><div><span class="mk-t">歌名：</span>' + esc(m.name) + '</div>' +
          '<div><span class="mk-t">歌手：</span>' + esc(m.artist) + '</div>' +
          '<div><span class="mk-t">专辑：</span>' + esc(m.album) + '</div>';
        var cur = LISTS[1].item[st.playid];
        if (cur && cur.id === m.id && isFinite(audio.duration)) {
          html += '<div><span class="mk-t">时长：</span>' + formatTime(audio.duration) + '</div>';
        }
        html += '<div><span class="mk-t">操作：</span><span class="mk-btn2" id="mkInfoDl">下载</span>' +
          '<span class="mk-btn2" id="mkInfoShare" style="margin-left:10px">外链</span></div>';
        openModal(html);
        var dl = document.getElementById('mkInfoDl');
        var sh = document.getElementById('mkInfoShare');
        if (dl) dl.onclick = function () { closeModal(); clickIconFn(no, 'download'); };
        if (sh) sh.onclick = function () { closeModal(); clickIconFn(no, 'share'); };
      }

      function clickIconFn(no, fn) {
        var m = LISTS[st.dislist].item[no];
        if (!m) return;
        api({ types: 'url', id: m.url_id || m.id, source: m.source || 'netease' }).then(function (j) {
          var url = j && j.data ? j.data.url : '';
          if (!url) { toast('这首歌拿不到直链'); return; }
          if (fn === 'download') window.open(url, '_blank');
          else openModal('<h4>歌曲外链分享</h4><div>' + esc(m.artist) + ' - ' + esc(m.name) + ' 的外链地址为：</div><input class="mk-url" readonly value="' + esc(url) + '"><div class="mk-tips">* 外链有效期较短，请按需使用。</div>');
        });
      }

      playBtn.addEventListener('click', pauseToggle);
      document.querySelector('.mk-prev').addEventListener('click', prevMusic);
      document.querySelector('.mk-next').addEventListener('click', nextMusic);
      orderBtn.addEventListener('click', orderChange);
      quietBtn.addEventListener('click', function () {
        if (quietBtn.classList.contains('mk-quiet-on')) {
          var old = read('volume');
          setVolume(old === null ? 0.6 : old);
        } else {
          quietBtn.dataset.old = String(audio.volume);
          setVolume(0);
        }
      });
      document.getElementById('mkInfo').addEventListener('click', function () {
        if (st.playid < 0) { toast('请先播放歌曲'); return; }
        st.dislist = st.playlist;
        showInfo(st.playid);
      });
      document.getElementById('mkSearchBtn').addEventListener('click', function () { doSearch(false); });
      document.getElementById('mkWd').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') doSearch(false);
      });

      /* ---------- 启动 ---------- */
      progBar = new Bar(progEl, 0, function (p) {
        if (isFinite(audio.duration)) audio.currentTime = audio.duration * p;
      });
      progBar.lock(true);
      progBar.el.classList.add('mk-dot-shine');

      var savedVol = read('volume');
      volBar = new Bar(volEl, savedVol === null ? 0.6 : savedVol, function (p) { setVolume(p); });
      setVolume(savedVol === null ? 0.6 : savedVol, false);

      renderSheet();
      refreshSheetPlaying();
      coverEl.onerror = function () {
        this.onerror = null;
        this.src = FALLBACK_COVER;
      };
      lyricTip.style.display = 'none';
      lyricTip.textContent = '';
      var startList = LISTS[1].item.length ? 1 : (LISTS.length > 3 ? 3 : 1);
      loadList(startList);
      setCover(COVER_DEF);

      window.addEventListener('beforeunload', function () {
        try { audio.pause(); } catch (e) {}
      });
    })();
  </script>
</body>

</html>
