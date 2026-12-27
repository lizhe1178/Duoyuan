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
 * 播放走网易云官方外链播放器（outchain），歌单 430 高、单曲 66 高。
 */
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
  'list' => array('label' => '歌单', 'out' => 0, 'h' => 430),
  'album' => array('label' => '专辑', 'out' => 1, 'h' => 430),
  'song' => array('label' => '单曲', 'out' => 2, 'h' => 66),
  'radio' => array('label' => '电台', 'out' => 3, 'h' => 430),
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
    if (preg_match('/^([^\s:：]{1,6})\s*[:：]\s*(.+)$/u', $rdLine, $rdM)) {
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
  if ('' === $rd['type']) {
    $rd['type'] = 'list';
  }
  if (!isset($rdTypes[$rd['type']])) {
    $rd['type'] = 'list';
  }
  if ('' === $rd['name']) {
    $rd['name'] = $rdTypes[$rd['type']]['label'] . ' ' . $rd['id'];
  }
  if ('' === $rd['link']) {
    $rdLinkMap = array('list' => 'playlist', 'album' => 'album', 'song' => 'song', 'radio' => 'djradio');
    $rd['link'] = 'https://music.163.com/#/' . $rdLinkMap[$rd['type']] . '?id=' . $rd['id'];
  }
  $rdItems[] = $rd;
}

$rdCount = count($rdItems);
$rdListCount = 0;
$rdSongCount = 0;
foreach ($rdItems as $rdOne) {
  if ('song' === $rdOne['type']) {
    $rdSongCount++;
  } else {
    $rdListCount++;
  }
}

/* 给前端用的简化数据 */
$rdJson = array();
foreach ($rdItems as $rdI => $rdOne) {
  $rdJson[] = array(
    'i'      => $rdI,
    'name'   => $rdOne['name'],
    'type'   => $rdOne['type'],
    'label'  => $rdTypes[$rdOne['type']]['label'],
    'id'     => $rdOne['id'],
    'out'    => $rdTypes[$rdOne['type']]['out'],
    'h'      => $rdTypes[$rdOne['type']]['h'],
    'cover'  => $rdOne['image'],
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

    /* 主播放区 */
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
      background: var(--classD, #f2f6fc);
    }

    .duy-rd__now {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      font-size: 12px;
      color: var(--minor, #909399);
      margin: 0 0 16px;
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

    /* 列表 */
    .duy-rd__grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .duy-rd__card {
      appearance: none;
      display: flex;
      align-items: stretch;
      gap: 0;
      text-align: left;
      padding: 0;
      background: var(--rd-card);
      border: 1px solid var(--rd-line);
      border-radius: var(--radius-wrap, 8px);
      box-shadow: var(--box-shadow, none);
      overflow: hidden;
      cursor: pointer;
      transition: background-color .16s, transform .16s;
    }

    .duy-rd__card:hover {
      background: var(--classD, #f2f6fc);
      transform: translateY(-1px);
    }

    .duy-rd__card.is-on {
      border-color: var(--theme, #409eff) !important;
      box-shadow: inset 3px 0 0 var(--theme, #409eff);
      background: var(--classD, #f2f6fc);
    }

    .duy-rd__card.is-on .duy-rd__name {
      color: var(--theme, #409eff);
    }

    .duy-rd__cover {
      flex: 0 0 84px;
      width: 84px;
      height: 84px;
      object-fit: cover;
      display: block;
      background: var(--classD, #f2f6fc);
    }

    .duy-rd__cover-ph {
      flex: 0 0 84px;
      width: 84px;
      height: 84px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      color: #fff;
      background: linear-gradient(135deg, #c62f2f, #7a1f1f);
      letter-spacing: 1px;
    }

    .duy-rd__meta {
      flex: 1 1 auto;
      min-width: 0;
      padding: 12px 14px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 6px;
    }

    .duy-rd__name {
      font-size: 14px;
      font-weight: 600;
      color: var(--main, #303133);
      margin: 0;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }

    .duy-rd__desc {
      font-size: 12px;
      line-height: 1.7;
      color: var(--routine, #606266);
      margin: 0;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    .duy-rd__foot {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      font-size: 11px;
      color: var(--minor, #909399);
    }

    .duy-rd__tag {
      padding: 2px 6px;
      border-radius: 3px;
      background: var(--classD, #f2f6fc);
      border: 1px solid var(--rd-line);
      color: var(--routine, #606266);
    }

    .duy-rd__empty {
      padding: 46px 20px;
      text-align: center;
      font-size: 13px;
      line-height: 2;
      color: var(--minor, #909399);
      background: var(--rd-card);
      border: 1px dashed var(--rd-line);
      border-radius: var(--radius-wrap, 8px);
    }

    .duy-rd__empty code {
      font-size: 12px;
      color: var(--routine, #606266);
      background: var(--classD, #f2f6fc);
      padding: 1px 5px;
      border-radius: 3px;
    }

    @media (max-width: 768px) {
      .duy-rd__grid {
        grid-template-columns: minmax(0, 1fr);
      }

      .duy-rd__cover,
      .duy-rd__cover-ph {
        flex-basis: 72px;
        width: 72px;
        height: 72px;
      }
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
            <?php if ($rdCount > 0) : ?>
              <span class="duy-rd__sub"><?php echo $rdListCount; ?> 个歌单 · <?php echo $rdSongCount; ?> 首单曲</span>
            <?php endif; ?>
          </div>

          <?php if (0 === $rdCount) : ?>
            <div class="duy-rd__empty">
              还没有歌。<br />
              在这一页的正文里，一个歌单一首单曲写一块，块之间用一行 <code>---</code> 隔开：
              <br /><br />
              <code>## 深夜写代码</code>　<code>歌单: 3778678</code>　<code>说明: 下雨天配这个</code><br />
              <code>## 想听一首</code>　<code>单曲: 186016</code><br />
              也可以直接贴网易云的地址：<code>链接: https://music.163.com/#/playlist?id=3778678</code>
            </div>
          <?php else : ?>
            <div class="duy-rd__stage">
              <iframe class="duy-rd__player" id="duyRdPlayer"
                src="https://music.163.com/outchain/player?type=<?php echo $rdJson[0]['out']; ?>&id=<?php echo htmlspecialchars($rdJson[0]['id'], ENT_QUOTES, 'UTF-8'); ?>&auto=0&height=<?php echo $rdJson[0]['h']; ?>"
                height="<?php echo $rdJson[0]['h']; ?>" frameborder="no" allow="autoplay; encrypted-media"
                referrerpolicy="no-referrer" loading="lazy"></iframe>
            </div>
            <p class="duy-rd__now">
              正在听：<b id="duyRdNow"><?php echo htmlspecialchars($rdJson[0]['name'], ENT_QUOTES, 'UTF-8'); ?></b>
              <span class="duy-rd__badge" id="duyRdKind"><?php echo $rdJson[0]['label']; ?></span>
              <span id="duyRdHint">点下面的卡片换一个</span>
            </p>

            <div class="duy-rd__grid" id="duyRdList">
              <?php foreach ($rdItems as $rdI => $rdOne) : ?>
                <button type="button"
                  class="duy-rd__card<?php echo 0 === $rdI ? ' is-on' : ''; ?>"
                  data-i="<?php echo $rdI; ?>">
                  <?php if ('' !== $rdOne['image']) : ?>
                    <img class="duy-rd__cover" src="<?php echo htmlspecialchars($rdOne['image'], ENT_QUOTES, 'UTF-8'); ?>"
                      alt="<?php echo htmlspecialchars($rdOne['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async" />
                  <?php else : ?>
                    <span class="duy-rd__cover-ph">♪</span>
                  <?php endif; ?>
                  <span class="duy-rd__meta">
                    <span class="duy-rd__name"><?php echo htmlspecialchars($rdOne['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php if (!empty($rdOne['desc'])) : ?>
                      <span class="duy-rd__desc"><?php echo htmlspecialchars(implode(' ', $rdOne['desc']), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <span class="duy-rd__foot">
                      <span class="duy-rd__tag"><?php echo $rdTypes[$rdOne['type']]['label']; ?></span>
                      <?php foreach ($rdOne['tags'] as $rdTag) : ?>
                        <span class="duy-rd__tag"><?php echo htmlspecialchars($rdTag, ENT_QUOTES, 'UTF-8'); ?></span>
                      <?php endforeach; ?>
                      <span>ID <?php echo htmlspecialchars($rdOne['id'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </span>
                  </span>
                </button>
              <?php endforeach; ?>
            </div>
            <p class="duy-rd__now" style="margin-top:12px">
              想收藏的话：
              <a class="duy-rd__tag" id="duyRdOpen" href="<?php echo htmlspecialchars($rdItems[0]['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">在网易云打开这条</a>
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>

  <script>
    (function () {
      var items = <?php echo json_encode($rdJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      var player = document.getElementById('duyRdPlayer');
      var list = document.getElementById('duyRdList');
      if (!player || !list || !items || !items.length) return;

      var nowEl = document.getElementById('duyRdNow');
      var kindEl = document.getElementById('duyRdKind');
      var openEl = document.getElementById('duyRdOpen');
      var hintEl = document.getElementById('duyRdHint');

      function linkOf(it) {
        var map = { list: 'playlist', album: 'album', song: 'song', radio: 'djradio' };
        return 'https://music.163.com/#/' + (map[it.type] || 'playlist') + '?id=' + it.id;
      }

      function pick(idx) {
        var it = items[idx];
        if (!it) return;
        player.height = it.h;
        player.src = 'https://music.163.com/outchain/player?type=' + it.out + '&id=' + it.id + '&auto=0&height=' + it.h;
        if (nowEl) nowEl.textContent = it.name;
        if (kindEl) kindEl.textContent = it.label;
        if (openEl) openEl.href = linkOf(it);
        if (hintEl) hintEl.textContent = it.id;

        var cards = list.querySelectorAll('.duy-rd__card');
        for (var i = 0; i < cards.length; i++) {
          cards[i].classList.toggle('is-on', cards[i].getAttribute('data-i') === String(idx));
        }
      }

      list.addEventListener('click', function (e) {
        var card = e.target.closest ? e.target.closest('.duy-rd__card') : null;
        if (!card) return;
        pick(card.getAttribute('data-i'));
        var stage = document.querySelector('.duy-rd__stage');
        if (stage && stage.getBoundingClientRect().top < 0) {
          stage.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    })();
  </script>
</body>

</html>
