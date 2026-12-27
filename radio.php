<?php

/**
 * 电台
 *
 * @package custom
 *
 **/

/* ---------- 电台：正文里手写「一块一条」----------
 * 每块之间用一行 --- 隔开，块里第一行 ## 名字，其余写「键: 值」：
 *   类型（歌单 / 单曲 / 专辑 / 电台）、ID、图片、说明、标签、链接
 * ID 也可以直接贴网易云地址：playlist?id=123 判成歌单，song?id=123 判成单曲。
 * 歌单会去网易云拉一次曲目表（服务端缓存 6 小时），按「序号 / 歌曲 / 歌手」列出来，点行就放那一首。
 */

if (!function_exists('_duyRadioFetch')) {
  /* 拉曲目表用：拿不到就空字符串，绝不抛错 */
  function _duyRadioFetch($url)
  {
    if (!function_exists('curl_init')) {
      return '';
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 12,
      CURLOPT_CONNECTTIMEOUT => 8,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_SSL_VERIFYHOST => false,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_ENCODING => '',
      CURLOPT_HTTPHEADER => array(
        'Referer: https://music.163.com/',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
      ),
    ));
    $body = curl_exec($ch);
    curl_close($ch);
    return is_string($body) ? $body : '';
  }
}

if (!function_exists('_duyRadioCache')) {
  function _duyRadioCache($key, $ttl, $build)
  {
    $dir = __DIR__ . '/cache';
    $file = $dir . '/radio-' . md5($key) . '.json';
    if (is_file($file) && (time() - (int) filemtime($file)) < $ttl) {
      $hit = json_decode((string) file_get_contents($file), true);
      if (is_array($hit) && !empty($hit['tracks'])) {
        return $hit;
      }
    }
    $data = $build();
    if (is_array($data) && !empty($data['tracks'])) {
      if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
      }
      @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    return $data;
  }
}

if (!function_exists('_duyRadioTracks')) {
  function _duyRadioTracks($type, $id)
  {
    $id = preg_replace('/\D/', '', (string) $id);
    if ('' === $id) {
      return array('name' => '', 'cover' => '', 'tracks' => array());
    }

    return _duyRadioCache($type . ':' . $id, 6 * 3600, function () use ($type, $id) {
      $out = array('name' => '', 'cover' => '', 'tracks' => array());

      if ('song' === $type) {
        $json = json_decode(_duyRadioFetch('https://music.163.com/api/song/detail?ids=%5B' . $id . '%5D'), true);
        $songs = isset($json['songs']) && is_array($json['songs']) ? $json['songs'] : array();
      } else {
        $paths = array('list' => 'playlist', 'album' => 'album', 'radio' => 'djradio');
        $path = isset($paths[$type]) ? $paths[$type] : 'playlist';
        $json = json_decode(_duyRadioFetch('https://music.163.com/api/' . $path . '/detail?id=' . $id), true);
        $songs = array();
        if (isset($json['result']['tracks']) && is_array($json['result']['tracks'])) {
          $songs = $json['result']['tracks'];
        } elseif (isset($json['playlist']['tracks']) && is_array($json['playlist']['tracks'])) {
          $songs = $json['playlist']['tracks'];
        } elseif (isset($json['songs']) && is_array($json['songs'])) {
          $songs = $json['songs'];
        }
        if (isset($json['result']['name'])) {
          $out['name'] = (string) $json['result']['name'];
        } elseif (isset($json['playlist']['name'])) {
          $out['name'] = (string) $json['playlist']['name'];
        }
        if (isset($json['result']['coverImgUrl'])) {
          $out['cover'] = (string) $json['result']['coverImgUrl'];
        } elseif (isset($json['playlist']['coverImgUrl'])) {
          $out['cover'] = (string) $json['playlist']['coverImgUrl'];
        }
      }

      foreach ($songs as $song) {
        if (empty($song['id']) || empty($song['name'])) {
          continue;
        }
        $artist = '';
        $artists = array();
        if (!empty($song['artists']) && is_array($song['artists'])) {
          $artists = $song['artists'];
        } elseif (!empty($song['ar']) && is_array($song['ar'])) {
          $artists = $song['ar'];
        }
        $names = array();
        foreach ($artists as $one) {
          if (!empty($one['name'])) {
            $names[] = $one['name'];
          }
        }
        $artist = implode(' / ', $names);

        $album = '';
        if (!empty($song['album']['name'])) {
          $album = (string) $song['album']['name'];
        } elseif (!empty($song['al']['name'])) {
          $album = (string) $song['al']['name'];
        }

        $out['tracks'][] = array(
          'id' => (string) $song['id'],
          'name' => (string) $song['name'],
          'artist' => $artist,
          'album' => $album,
        );
      }

      return $out;
    });
  }
}

$rdText = trim((string) $this->text);
$rdText = preg_replace('/^\s*<!--\s*markdown\s*-->\s*/i', '', $rdText);
if ('' === $rdText) {
  $rdText = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES, 'UTF-8');
}
$rdText = str_replace(array("\r\n", "\r"), "\n", $rdText);

/* 网易云链接里的类型：playlist=0 歌单 / album=1 专辑 / song=2 单曲 / djradio=3 电台节目 */
$rdTypeMap = array(
  'playlist' => 'list',
  'album' => 'album',
  'song' => 'song',
  'djradio' => 'radio',
  'program' => 'radio',
);

$rdTypes = array(
  'list' => array('label' => '歌单', 'out' => 0, 'h' => 430, 'path' => 'playlist'),
  'album' => array('label' => '专辑', 'out' => 1, 'h' => 430, 'path' => 'album'),
  'song' => array('label' => '单曲', 'out' => 2, 'h' => 66, 'path' => 'song'),
  'radio' => array('label' => '电台', 'out' => 3, 'h' => 430, 'path' => 'djradio'),
);

/* 从任意一段文字里扒出 类型 + 数字 ID */
$rdPick = function ($raw) use ($rdTypeMap) {
  $raw = trim((string) $raw);
  if ('' === $raw) {
    return array('', '');
  }
  $type = '';
  $id = '';

  if (preg_match('/(playlist|album|song|djradio|program)\s*[?&]?\s*id\s*=\s*(\d+)/i', $raw, $m)) {
    $type = $rdTypeMap[strtolower($m[1])];
    $id = $m[2];
  } elseif (preg_match('/music\.163\.com\/(?:#\/)?(playlist|album|song|djradio|program)\b/i', $raw, $m)) {
    $type = $rdTypeMap[strtolower($m[1])];
    if (preg_match('/(\d{4,})/', $raw, $m2)) {
      $id = $m2[1];
    }
  } elseif (preg_match('/^\d{4,}$/', $raw)) {
    $id = $raw;
  } elseif (preg_match('/(\d{4,})/', $raw, $m)) {
    $id = $m[1];
  }

  return array($type, $id);
};

$rdItems = array();

foreach (preg_split('/\n\s*-{3,}\s*\n/', "\n" . $rdText . "\n") as $rdBlock) {
  $rd = array('name' => '', 'type' => '', 'id' => '', 'image' => '', 'desc' => array(), 'tags' => array(), 'link' => '');

  foreach (preg_split('/\n/', $rdBlock) as $rdLine) {
    $rdLine = trim($rdLine);
    if ('' === $rdLine || 0 === strpos($rdLine, '<!--')) {
      continue;
    }

    if (preg_match('/^#{1,4}\s*(.+)$/u', $rdLine, $rdM)) {
      if ('' === $rd['name']) {
        $rd['name'] = trim($rdM[1]);
      } else {
        $rd['desc'][] = trim($rdM[1]);
      }
      continue;
    }

    /* 键: 值 */
    if (preg_match('/^([^\s:：]{1,8})\s*[:：]\s*(.+)$/u', $rdLine, $rdM)) {
      $rdKey = trim($rdM[1]);
      $rdVal = trim($rdM[2]);

      if (in_array($rdKey, array('类型', '种类', 'type'), true)) {
        if (preg_match('/歌单|playlist/iu', $rdVal)) {
          $rd['type'] = 'list';
        } elseif (preg_match('/专辑|album/iu', $rdVal)) {
          $rd['type'] = 'album';
        } elseif (preg_match('/单曲|歌曲|song/iu', $rdVal)) {
          $rd['type'] = 'song';
        } elseif (preg_match('/电台|节目|radio|dj/iu', $rdVal)) {
          $rd['type'] = 'radio';
        }
        continue;
      }

      if (in_array($rdKey, array('ID', 'id', 'Id', '编号'), true)) {
        list($rdT, $rdI) = $rdPick($rdVal);
        if ('' !== $rdI) {
          $rd['id'] = $rdI;
        }
        if ('' !== $rdT && '' === $rd['type']) {
          $rd['type'] = $rdT;
        }
        continue;
      }

      if (preg_match('/^(歌单|专辑|单曲|歌曲|电台|节目)\s*(id|ID)?$/', $rdKey, $rdK)) {
        list($rdT, $rdI) = $rdPick($rdVal);
        if ('' !== $rdI) {
          $rd['id'] = $rdI;
        }
        $rdKind = array('歌单' => 'list', '专辑' => 'album', '单曲' => 'song', '歌曲' => 'song', '电台' => 'radio', '节目' => 'radio');
        $rd['type'] = '' !== $rdT ? $rdT : $rdKind[$rdK[1]];
        continue;
      }

      if (in_array($rdKey, array('链接', '地址', 'url', 'URL'), true)) {
        list($rdT, $rdI) = $rdPick($rdVal);
        if ('' !== $rdI) {
          $rd['id'] = $rdI;
          if ('' !== $rdT && '' === $rd['type']) {
            $rd['type'] = $rdT;
          }
        } else {
          $rd['link'] = $rdVal;
        }
        continue;
      }

      if (in_array($rdKey, array('图片', '封面', '图', '照片'), true)) {
        $rd['image'] = $rdVal;
        continue;
      }

      if (in_array($rdKey, array('标签',), true)) {
        foreach (preg_split('/[,，、|\/]+/u', $rdVal) as $rdTag) {
          $rdTag = trim($rdTag);
          if ('' !== $rdTag) {
            $rd['tags'][] = $rdTag;
          }
        }
        continue;
      }

      if (in_array($rdKey, array('说明', '描述', '介绍'), true)) {
        $rd['desc'][] = $rdVal;
        continue;
      }
    }

    /* 没写键的裸行：整行丢给解析器找 id */
    list($rdT, $rdI) = $rdPick($rdLine);
    if ('' !== $rdI && '' === $rd['id']) {
      $rd['id'] = $rdI;
      if ('' !== $rdT && '' === $rd['type']) {
        $rd['type'] = $rdT;
      }
      continue;
    }

    $rd['desc'][] = $rdLine;
  }

  if ('' === $rd['id']) {
    continue;
  }
  if ('' === $rd['type'] || !isset($rdTypes[$rd['type']])) {
    $rd['type'] = 'list';
  }
  if ('' === $rd['name']) {
    $rd['name'] = $rdTypes[$rd['type']]['label'] . ' ' . $rd['id'];
  }
  if ('' === $rd['link']) {
    $rd['link'] = 'https://music.163.com/#/' . $rdTypes[$rd['type']]['path'] . '?id=' . $rd['id'];
  }
  $rdItems[] = $rd;
}

/* 拆成「面板」：每个歌单 / 专辑 / 电台各一块，所有单曲合成最后一块 */
$rdPanels = array();
$rdSingles = array();

foreach ($rdItems as $rdI => $rdOne) {
  if ('song' === $rdOne['type']) {
    $rdSingles[] = $rdOne;
    continue;
  }

  $rdDetail = _duyRadioTracks($rdOne['type'], $rdOne['id']);
  $rdDefaultName = $rdTypes[$rdOne['type']]['label'] . ' ' . $rdOne['id'];
  if ($rdOne['name'] === $rdDefaultName && '' !== $rdDetail['name']) {
    $rdOne['name'] = $rdDetail['name'];
  }
  if ('' === $rdOne['image'] && '' !== $rdDetail['cover']) {
    $rdOne['image'] = $rdDetail['cover'];
  }

  $rdPanels[] = array('item' => $rdOne, 'tracks' => $rdDetail['tracks']);
}

if (!empty($rdSingles)) {
  $rdTracks = array();
  foreach ($rdSingles as $rdOne) {
    $rdDetail = _duyRadioTracks('song', $rdOne['id']);
    if (!empty($rdDetail['tracks'])) {
      foreach ($rdDetail['tracks'] as $rdT) {
        $rdTracks[] = $rdT;
      }
    } else {
      $rdTracks[] = array('id' => $rdOne['id'], 'name' => $rdOne['name'], 'artist' => '', 'album' => '');
    }
  }
  $rdPanels[] = array(
    'item' => array(
      'name' => 1 === count($rdSingles) ? $rdSingles[0]['name'] : '单曲',
      'type' => 'song',
      'id' => $rdSingles[0]['id'],
      'image' => '',
      'link' => $rdSingles[0]['link'],
    ),
    'tracks' => $rdTracks,
  );
}

$rdPanelCount = count($rdPanels);
$rdTrackCount = 0;
foreach ($rdPanels as $rdP) {
  $rdTrackCount += count($rdP['tracks']);
}
$rdFirst = $rdPanelCount > 0 ? $rdPanels[0] : null;

$rdJson = array();
foreach ($rdPanels as $rdPi => $rdP) {
  $rdKind = $rdTypes[$rdP['item']['type']];
  $rdJson[] = array(
    'i' => $rdPi,
    'name' => $rdP['item']['name'],
    'type' => $rdP['item']['type'],
    'label' => $rdKind['label'],
    'id' => $rdP['item']['id'],
    'out' => $rdKind['out'],
    'h' => $rdKind['h'],
    'link' => $rdP['item']['link'],
  );
}
?><!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    .duy-rd {
      --rd-line: var(--classC, #ebeef5);
      --rd-card: var(--background, #fff);
      --rd-soft: var(--classD, #f2f6fc);
    }

    .duy-rd__hd {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      gap: 10px;
      margin: 0 0 14px;
    }

    .duy-rd__title {
      font-size: 20px;
      font-weight: 600;
      color: var(--main, #303133);
      margin: 0;
      line-height: 1.4;
    }

    .duy-rd__sub {
      font-size: 12px;
      color: var(--minor, #909399);
    }

    .duy-rd__stage {
      background: var(--rd-card);
      border: 1px solid var(--rd-line);
      border-radius: var(--radius-wrap, 8px);
      box-shadow: var(--box-shadow, none);
      overflow: hidden;
      margin-bottom: 10px;
    }

    .duy-rd__player {
      width: 100%;
      border: 0;
      display: block;
      background: var(--rd-soft);
    }

    .duy-rd__now {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      font-size: 12px;
      color: var(--minor, #909399);
      margin: 0 0 14px;
      padding-left: 2px;
    }

    .duy-rd__now b {
      color: var(--main, #303133);
      font-weight: 600;
    }

    .duy-rd__badge {
      font-size: 11px;
      line-height: 1;
      padding: 3px 6px;
      border-radius: 3px;
      color: var(--theme, #409eff);
      border: 1px solid currentColor;
    }

    .duy-rd__now a {
      font-size: 11px;
      color: var(--minor, #909399);
      border-bottom: 1px dashed currentColor;
      text-decoration: none;
    }

    /* 歌单选择 */
    .duy-rd__tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin: 0 0 12px;
    }

    .duy-rd__tab {
      appearance: none;
      cursor: pointer;
      font-size: 12px;
      line-height: 1;
      padding: 7px 12px;
      border-radius: 999px;
      border: 1px solid var(--rd-line);
      background: var(--rd-card);
      color: var(--routine, #606266);
      transition: color .16s, background-color .16s, border-color .16s;
    }

    .duy-rd__tab:hover {
      color: var(--theme, #409eff);
      border-color: var(--theme, #409eff);
    }

    .duy-rd__tab.is-on {
      color: #fff !important;
      background: var(--theme, #409eff) !important;
      border-color: var(--theme, #409eff) !important;
    }

    /* 曲目列表：序号 / 歌曲 / 歌手 / 打开 */
    .duy-rd__list {
      background: var(--rd-card);
      border: 1px solid var(--rd-line);
      border-radius: var(--radius-wrap, 8px);
      box-shadow: var(--box-shadow, none);
      overflow: hidden;
    }

    .duy-rd__panel[hidden] {
      display: none;
    }

    .duy-rd__thead,
    .duy-rd__row {
      display: grid;
      grid-template-columns: 52px minmax(0, 1fr) 168px 34px;
      align-items: center;
      gap: 8px;
    }

    .duy-rd__thead {
      padding: 11px 12px;
      font-size: 12px;
      color: var(--minor, #909399);
      border-bottom: 1px solid var(--rd-line);
      background: var(--rd-soft);
    }

    .duy-rd__row {
      padding: 11px 12px;
      border-bottom: 1px solid var(--rd-line);
      cursor: pointer;
      transition: background-color .14s;
    }

    .duy-rd__row:last-child {
      border-bottom: 0;
    }

    .duy-rd__row:hover {
      background: var(--rd-soft);
    }

    .duy-rd__row.is-on {
      background: var(--rd-soft);
    }

    .duy-rd__no {
      font-size: 12px;
      color: var(--minor, #909399);
      font-variant-numeric: tabular-nums;
    }

    .duy-rd__song {
      font-size: 14px;
      color: var(--main, #303133);
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    .duy-rd__row.is-on .duy-rd__song {
      color: var(--theme, #409eff);
      font-weight: 600;
    }

    .duy-rd__artist {
      font-size: 12px;
      color: var(--routine, #606266);
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    .duy-rd__opt {
      font-size: 14px;
      line-height: 1;
      text-align: center;
      color: var(--minor, #909399);
      text-decoration: none;
    }

    .duy-rd__opt:hover {
      color: var(--theme, #409eff);
    }

    .duy-rd__empty {
      padding: 40px 16px;
      text-align: center;
      font-size: 13px;
      line-height: 2;
      color: var(--minor, #909399);
    }

    .duy-rd__empty code,
    .duy-rd__hint code {
      font-size: 12px;
      color: var(--routine, #606266);
      background: var(--rd-soft);
      padding: 1px 5px;
      border-radius: 3px;
    }

    .duy-rd__hint {
      font-size: 12px;
      line-height: 1.9;
      color: var(--minor, #909399);
      margin: 12px 2px 0;
    }

    @media (max-width: 768px) {

      .duy-rd__thead,
      .duy-rd__row {
        grid-template-columns: 34px minmax(0, 1fr) 92px 20px;
        gap: 6px;
        padding-left: 10px;
        padding-right: 10px;
      }

      .duy-rd__artist {
        text-align: right;
      }
    }

    /* 深色模式：主题的 --classD 在夜里仍是浅色，这里单独压一层 */
    html[data-night='night'] .duy-rd {
      --rd-line: rgba(255, 255, 255, .1);
      --rd-card: #232323;
      --rd-soft: rgba(255, 255, 255, .07);
    }

    html[data-night='night'] .duy-rd__tab {
      color: #b6b6b6;
      background: transparent;
    }

    html[data-night='night'] .duy-rd__tab.is-on {
      color: #fff !important;
      background: var(--theme, #409eff) !important;
    }

    html[data-night='night'] .duy-rd__row.is-on .duy-rd__song {
      color: #78b4ff;
    }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="joe_detail duy-rd" data-cid="<?php echo $this->cid ?>">
          <div class="duy-rd__hd">
            <h1 class="duy-rd__title"><?php $this->title() ?></h1>
            <?php if ($rdPanelCount > 0) : ?>
              <span class="duy-rd__sub"><?php echo $rdPanelCount; ?> 个列表 · <?php echo $rdTrackCount; ?> 首歌</span>
            <?php endif; ?>
          </div>

          <?php if (0 === $rdPanelCount) : ?>
            <div class="duy-rd__empty">
              还没有歌。<br />
              在这一页的正文里写一块，块之间用一行 <code>---</code> 隔开：
              <br /><br />
              <code>## 深夜写代码</code>　<code>歌单: 3778678</code><br />
              <code>## 想听一首</code>　<code>单曲: 3472139655</code><br />
              也可以直接贴网易云的地址：<code>链接: https://music.163.com/#/playlist?id=3778678</code>
            </div>
          <?php else : ?>
            <?php
            $rdFirstOut = 'song' === $rdFirst['item']['type'] ? 2 : $rdTypes[$rdFirst['item']['type']]['out'];
            $rdFirstH = 'song' === $rdFirst['item']['type'] ? 66 : $rdTypes[$rdFirst['item']['type']]['h'];
            ?>
            <div class="duy-rd__stage">
              <iframe class="duy-rd__player" id="duyRdPlayer"
                src="https://music.163.com/outchain/player?type=<?php echo $rdFirstOut; ?>&id=<?php echo htmlspecialchars($rdFirst['item']['id'], ENT_QUOTES, 'UTF-8'); ?>&auto=0&height=<?php echo $rdFirstH; ?>"
                height="<?php echo $rdFirstH; ?>" frameborder="no" allow="autoplay; encrypted-media"
                referrerpolicy="no-referrer" loading="lazy"></iframe>
            </div>
            <p class="duy-rd__now">
              正在听：<b id="duyRdNow"><?php echo htmlspecialchars($rdFirst['item']['name'], ENT_QUOTES, 'UTF-8'); ?></b>
              <span class="duy-rd__badge" id="duyRdKind"><?php echo $rdTypes[$rdFirst['item']['type']]['label']; ?></span>
              <a id="duyRdOpen" href="<?php echo htmlspecialchars($rdFirst['item']['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">在网易云打开</a>
            </p>

            <?php if ($rdPanelCount > 1) : ?>
              <div class="duy-rd__tabs" id="duyRdTabs">
                <?php foreach ($rdPanels as $rdPi => $rdP) : ?>
                  <button type="button" class="duy-rd__tab<?php echo 0 === $rdPi ? ' is-on' : ''; ?>" data-p="<?php echo $rdPi; ?>"><?php echo htmlspecialchars($rdP['item']['name'], ENT_QUOTES, 'UTF-8'); ?></button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="duy-rd__list" id="duyRdList">
              <?php foreach ($rdPanels as $rdPi => $rdP) : ?>
                <div class="duy-rd__panel" data-p="<?php echo $rdPi; ?>"<?php echo 0 === $rdPi ? '' : ' hidden'; ?>>
                  <div class="duy-rd__thead">
                    <span>序号</span>
                    <span>歌曲</span>
                    <span>歌手</span>
                    <span></span>
                  </div>
                  <?php if (empty($rdP['tracks'])) : ?>
                    <div class="duy-rd__empty">
                      没拉到曲目（这会儿连不上网易云），上面播放器还能直接放这一整个<?php echo $rdTypes[$rdP['item']['type']]['label']; ?>。
                    </div>
                  <?php else : ?>
                    <?php foreach ($rdP['tracks'] as $rdTi => $rdT) : ?>
                      <div class="duy-rd__row<?php echo (0 === $rdPi && 0 === $rdTi) ? ' is-on' : ''; ?>"
                        data-song="<?php echo htmlspecialchars($rdT['id'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-name="<?php echo htmlspecialchars($rdT['name'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-artist="<?php echo htmlspecialchars($rdT['artist'], ENT_QUOTES, 'UTF-8'); ?>"
                        title="<?php echo htmlspecialchars($rdT['name'] . ('' !== $rdT['artist'] ? ' - ' . $rdT['artist'] : ''), ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="duy-rd__no"><?php echo $rdTi + 1; ?></span>
                        <span class="duy-rd__song"><?php echo htmlspecialchars($rdT['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="duy-rd__artist"><?php echo htmlspecialchars($rdT['artist'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <a class="duy-rd__opt" href="https://music.163.com/#/song?id=<?php echo htmlspecialchars($rdT['id'], ENT_QUOTES, 'UTF-8'); ?>"
                          target="_blank" rel="noopener" title="在网易云打开">↗</a>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <p class="duy-rd__hint">点任意一行就放那一首；曲目表在服务端缓存 6 小时，刚改完歌单第一次打开会稍慢一点。</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>

  <script>
    (function () {
      var panels = <?php echo json_encode($rdJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      var player = document.getElementById('duyRdPlayer');
      var list = document.getElementById('duyRdList');
      var tabs = document.getElementById('duyRdTabs');
      if (!player || !list || !panels || !panels.length) return;

      var nowEl = document.getElementById('duyRdNow');
      var kindEl = document.getElementById('duyRdKind');
      var openEl = document.getElementById('duyRdOpen');

      function playOutchain(type, id, height) {
        player.height = height;
        player.src = 'https://music.163.com/outchain/player?type=' + type + '&id=' + id + '&auto=0&height=' + height;
      }

      function clearOn() {
        var rows = list.querySelectorAll('.duy-rd__row.is-on');
        for (var i = 0; i < rows.length; i++) {
          rows[i].classList.remove('is-on');
        }
      }

      function scrollStage() {
        var stage = document.querySelector('.duy-rd__stage');
        if (stage && stage.getBoundingClientRect().top < 0) {
          stage.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }

      /* 换整张歌单 */
      function showPanel(idx, scroll) {
        var p = panels[idx];
        if (!p) return;

        var nodes = list.querySelectorAll('.duy-rd__panel');
        for (var i = 0; i < nodes.length; i++) {
          nodes[i].hidden = nodes[i].getAttribute('data-p') !== String(idx);
        }
        if (tabs) {
          var ts = tabs.querySelectorAll('.duy-rd__tab');
          for (var j = 0; j < ts.length; j++) {
            ts[j].classList.toggle('is-on', ts[j].getAttribute('data-p') === String(idx));
          }
        }

        clearOn();
        var firstRow = list.querySelector('.duy-rd__panel[data-p="' + idx + '"] .duy-rd__row');
        if (firstRow) {
          firstRow.classList.add('is-on');
        }

        playOutchain(p.out, p.id, p.h);
        if (nowEl) {
          nowEl.textContent = p.name;
        }
        if (kindEl) {
          kindEl.textContent = p.label;
        }
        if (openEl) {
          openEl.href = p.link;
        }
        if (scroll) {
          scrollStage();
        }
      }

      if (tabs) {
        tabs.addEventListener('click', function (e) {
          var btn = e.target.closest ? e.target.closest('.duy-rd__tab') : null;
          if (!btn) return;
          showPanel(btn.getAttribute('data-p'), true);
        });
      }

      /* 点行放单曲 */
      list.addEventListener('click', function (e) {
        var opt = e.target.closest ? e.target.closest('.duy-rd__opt') : null;
        if (opt) return;

        var row = e.target.closest ? e.target.closest('.duy-rd__row') : null;
        if (!row) return;

        var sid = row.getAttribute('data-song');
        if (!sid) return;

        var name = row.getAttribute('data-name') || '';
        var artist = row.getAttribute('data-artist') || '';

        clearOn();
        row.classList.add('is-on');

        playOutchain(2, sid, 66);
        if (nowEl) {
          nowEl.textContent = artist ? (name + ' - ' + artist) : name;
        }
        if (kindEl) {
          kindEl.textContent = '单曲';
        }
        if (openEl) {
          openEl.href = 'https://music.163.com/#/song?id=' + sid;
        }
        scrollStage();
      });
    })();
  </script>
</body>

</html>
