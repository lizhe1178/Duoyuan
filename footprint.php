<?php

/**
 * 足迹
 *
 * @package custom
 *
 **/

/* ---------- 足迹：正文里手写「一块一个地方」----------
 * 每块之间用一行 --- 隔开，块里第一行 ## 地名，其余写「键: 值」：
 *   日期 / 坐标 / 图片 / 标签 / 链接
 * 认不出来的行当描述文字（可多行）。坐标写成「纬度, 经度」。
 * 有坐标才会画地图，没坐标只出时间轴。
 */
$fpText = trim((string) $this->text);
$fpText = preg_replace('/^\s*<!--\s*markdown\s*-->\s*/i', '', $fpText);
if ('' === $fpText) {
  $fpText = html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES, 'UTF-8');
}
$fpText = str_replace(array("\r\n", "\r"), "\n", $fpText);

/* 把一行拆成 键 / 值，键只认这几个前缀，免得把描述里的冒号当字段 */
$fpKeys = array(
  '日期' => 'date', '时间' => 'date', '年份' => 'date',
  '坐标' => 'coord', '经纬度' => 'coord', '位置' => 'coord',
  '图片' => 'image', '封面' => 'image', '图' => 'image', '照片' => 'image',
  '标签' => 'tags', '标签词' => 'tags',
  '链接' => 'link', '文章' => 'link',
  '地点' => 'name', '城市' => 'name', '地名' => 'name',
);

$fpPlaces = array();

foreach (preg_split('/\n\s*-{3,}\s*\n/', "\n" . $fpText . "\n") as $fpBlock) {
  $fpPlace = array('name' => '', 'date' => '', 'coord' => '', 'image' => '', 'tags' => array(), 'link' => '', 'desc' => array());

  foreach (preg_split('/\n/', $fpBlock) as $fpLine) {
    $fpLine = trim($fpLine);
    if ('' === $fpLine || 0 === strpos($fpLine, '<!--')) {
      continue;
    }

    /* 标题行：# 西安 / ## 西安 */
    if (preg_match('/^#{1,4}\s*(.+)$/u', $fpLine, $fpM)) {
      if ('' === $fpPlace['name']) {
        $fpPlace['name'] = trim($fpM[1]);
        continue;
      }
      $fpPlace['desc'][] = trim($fpM[1]);
      continue;
    }

    /* 键: 值 */
    $fpHit = false;
    if (preg_match('/^([^\s:：]{1,8})\s*[:：]\s*(.+)$/u', $fpLine, $fpM)) {
      $fpKey = trim($fpM[1]);
      if (isset($fpKeys[$fpKey])) {
        $fpField = $fpKeys[$fpKey];
        $fpVal   = trim($fpM[2]);
        if ('tags' === $fpField) {
          $fpTmp = preg_split('/[,，、|\/]+/u', $fpVal);
          foreach ($fpTmp as $fpT) {
            $fpT = trim($fpT);
            if ('' !== $fpT) {
              $fpPlace['tags'][] = $fpT;
            }
          }
        } elseif ('coord' === $fpField) {
          if (preg_match('/(-?\d+(?:\.\d+)?)\s*[,，\s]\s*(-?\d+(?:\.\d+)?)/u', $fpVal, $fpC)) {
            $fpPlace['coord'] = array((float) $fpC[1], (float) $fpC[2]);
          }
        } else {
          $fpPlace[$fpField] = $fpVal;
        }
        $fpHit = true;
      }
    }
    if ($fpHit) {
      continue;
    }

    $fpPlace['desc'][] = $fpLine;
  }

  if ('' === $fpPlace['name'] && empty($fpPlace['desc'])) {
    continue;
  }
  if ('' === $fpPlace['name']) {
    $fpPlace['name'] = $fpPlace['desc'][0];
    array_shift($fpPlace['desc']);
  }

  /* 日期只用来排序和显示：取出年月，没写就把年份留空
     （注意字符类里也要把定界符 / 转义，否则 preg 会把 [-.／年] 里的斜杠当结尾） */
  $fpSort = 0;
  if (preg_match('/(\d{4})\s*[-.\/年]?\s*(\d{0,2})/u', (string) $fpPlace['date'], $fpD)) {
    $fpY = (int) $fpD[1];
    $fpMon = isset($fpD[2]) && '' !== $fpD[2] ? (int) $fpD[2] : 0;
    $fpSort = $fpY * 100 + $fpMon;
  }
  $fpPlace['sort'] = $fpSort;
  $fpPlaces[] = $fpPlace;
}

/* 足迹按时间正序走一遍：早的在前，没写日期的垫底 */
usort($fpPlaces, function ($a, $b) {
  if ($a['sort'] === $b['sort']) {
    return 0;
  }
  if (0 === $a['sort']) {
    return 1;
  }
  if (0 === $b['sort']) {
    return -1;
  }
  return $a['sort'] < $b['sort'] ? -1 : 1;
});

$fpCount = count($fpPlaces);
$fpMapPoints = array();
$fpYears = array();
foreach ($fpPlaces as $fpI => $fpOne) {
  if ($fpOne['sort'] > 0) {
    $fpYears[] = (int) floor($fpOne['sort'] / 100);
  }
  if (is_array($fpOne['coord'])) {
    $fpMapPoints[] = array(
      'i'   => $fpI,
      'n'   => $fpOne['name'],
      'd'   => $fpOne['date'],
      'lat' => $fpOne['coord'][0],
      'lng' => $fpOne['coord'][1],
    );
  }
}
$fpYears = array_values(array_unique($fpYears));
sort($fpYears);
$fpFirstYear = $fpYears ? $fpYears[0] : 0;
$fpLastYear  = $fpYears ? $fpYears[count($fpYears) - 1] : 0;
$fpSpan = ($fpFirstYear && $fpLastYear) ? ($fpLastYear - $fpFirstYear + 1) : 0;
?><!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    .duy-fp {
      --fp-line: var(--classC, #ebeef5);
      --fp-card: var(--background, #fff);
    }

    .duy-fp__hd {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      gap: 10px;
      margin: 0 0 14px;
    }

    .duy-fp__title {
      font-size: 20px;
      font-weight: 600;
      color: var(--main, #303133);
      margin: 0;
      line-height: 1.4;
    }

    .duy-fp__sub {
      font-size: 12px;
      color: var(--minor, #909399);
    }

    /* 概览三块 */
    .duy-fp__stats {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 10px;
      margin-bottom: 14px;
    }

    .duy-fp__stat {
      background: var(--fp-card);
      border: 1px solid var(--fp-line);
      border-radius: var(--radius-wrap, 8px);
      padding: 14px 16px;
      box-shadow: var(--box-shadow, none);
    }

    .duy-fp__stat b {
      display: block;
      font-size: 22px;
      line-height: 1.2;
      color: var(--theme, #409eff);
      font-variant-numeric: tabular-nums;
    }

    .duy-fp__stat span {
      font-size: 12px;
      color: var(--minor, #909399);
    }

    /* 地图 */
    .duy-fp__map {
      position: relative;
      margin-bottom: 18px;
      border: 1px solid var(--fp-line);
      border-radius: var(--radius-wrap, 8px);
      overflow: hidden;
      background: var(--classD, #f2f6fc);
    }

    .duy-fp__map-canvas {
      height: 380px;
      width: 100%;
    }

    .duy-fp__map-tip {
      position: absolute;
      right: 8px;
      bottom: 6px;
      z-index: 500;
      font-size: 11px;
      color: var(--minor, #909399);
      background: rgba(255, 255, 255, .78);
      border-radius: 3px;
      padding: 2px 6px;
      pointer-events: none;
    }

    html[data-night='night'] .duy-fp__map-tip {
      background: rgba(0, 0, 0, .5);
    }

    /* 深色模式下把白天瓦片翻成暗色，地名文字提亮一点才看得清 */
    html[data-night='night'] .duy-fp__map .leaflet-tile-pane {
      filter: invert(.95) hue-rotate(180deg) brightness(1.22) saturate(.72) contrast(.92);
    }

    .duy-fp__map .leaflet-container {
      background: var(--classD, #f2f6fc);
      font: inherit;
    }

    /* 时间轴 */
    .duy-fp__line {
      position: relative;
      margin: 0;
      padding: 0 0 0 26px;
      list-style: none;
    }

    .duy-fp__line::before {
      content: '';
      position: absolute;
      left: 7px;
      top: 6px;
      bottom: 6px;
      width: 2px;
      background: var(--fp-line);
    }

    .duy-fp__item {
      position: relative;
      margin-bottom: 16px;
    }

    .duy-fp__item:last-child {
      margin-bottom: 0;
    }

    .duy-fp__item::before {
      content: '';
      position: absolute;
      left: -24px;
      top: 18px;
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: var(--fp-card);
      border: 2px solid var(--theme, #409eff);
      box-sizing: border-box;
    }

    .duy-fp__item.is-last::before {
      background: var(--theme, #409eff);
    }

    .duy-fp__card {
      background: var(--fp-card);
      border: 1px solid var(--fp-line);
      border-radius: var(--radius-wrap, 8px);
      box-shadow: var(--box-shadow, none);
      overflow: hidden;
      transition: border-color .16s;
    }

    .duy-fp__card:hover {
      border-color: var(--theme, #409eff);
    }

    .duy-fp__cover {
      display: block;
      width: 100%;
      max-height: 300px;
      object-fit: cover;
      background: var(--classD, #f2f6fc);
    }

    .duy-fp__body {
      padding: 14px 16px 16px;
    }

    .duy-fp__head {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      margin-bottom: 6px;
    }

    .duy-fp__name {
      font-size: 16px;
      font-weight: 600;
      color: var(--main, #303133);
      margin: 0;
    }

    .duy-fp__date {
      font-size: 12px;
      color: var(--minor, #909399);
      font-variant-numeric: tabular-nums;
    }

    .duy-fp__tags {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin: 8px 0 0;
    }

    .duy-fp__tag {
      font-size: 11px;
      line-height: 1;
      padding: 4px 8px;
      border-radius: 10px;
      color: var(--routine, #606266);
      background: var(--classD, #f2f6fc);
      border: 1px solid var(--fp-line);
    }

    .duy-fp__desc {
      margin: 10px 0 0;
      font-size: 13px;
      line-height: 1.9;
      color: var(--routine, #606266);
      white-space: pre-wrap;
      word-break: break-word;
    }

    .duy-fp__acts {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 10px;
    }

    .duy-fp__act {
      appearance: none;
      border: 1px solid var(--fp-line);
      background: transparent;
      color: var(--routine, #606266);
      font-size: 12px;
      line-height: 1;
      padding: 6px 10px;
      border-radius: 3px;
      cursor: pointer;
      text-decoration: none;
      transition: .16s;
    }

    .duy-fp__act:hover {
      color: var(--theme, #409eff);
      border-color: var(--theme, #409eff);
    }

    .duy-fp__empty {
      padding: 46px 20px;
      text-align: center;
      font-size: 13px;
      line-height: 2;
      color: var(--minor, #909399);
      background: var(--fp-card);
      border: 1px dashed var(--fp-line);
      border-radius: var(--radius-wrap, 8px);
    }

    .duy-fp__empty code {
      font-size: 12px;
      color: var(--routine, #606266);
      background: var(--classD, #f2f6fc);
      padding: 1px 5px;
      border-radius: 3px;
    }

    @media (max-width: 768px) {
      .duy-fp__stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
      }

      .duy-fp__stat {
        padding: 10px 12px;
      }

      .duy-fp__stat b {
        font-size: 18px;
      }

      .duy-fp__map-canvas {
        height: 280px;
      }

      .duy-fp__line {
        padding-left: 20px;
      }

      .duy-fp__item::before {
        left: -18px;
        width: 8px;
        height: 8px;
      }
    }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="joe_detail duy-fp" data-cid="<?php echo $this->cid ?>">
          <div class="duy-fp__hd">
            <h1 class="duy-fp__title"><?php $this->title() ?></h1>
            <?php if ($fpCount > 0) : ?>
              <span class="duy-fp__sub">一步一步走出来的地方</span>
            <?php endif; ?>
          </div>

          <?php if (0 === $fpCount) : ?>
            <div class="duy-fp__empty">
              还没有足迹。<br />
              在这一页的正文里，一个地方写一块，块之间用一行 <code>---</code> 隔开：
              <br /><br />
              <code>## 西安</code>　<code>日期: 2024-05-01</code>　<code>坐标: 34.3416, 108.9398</code><br />
              <code>图片: https://www.xs2012.cn/img/xian.jpg</code>　<code>标签: 城墙, 泡馍</code><br />
              下面随便写想到的话，写几行都行。
            </div>
          <?php else : ?>
            <div class="duy-fp__stats">
              <div class="duy-fp__stat"><b><?php echo $fpCount; ?></b><span>个地方</span></div>
              <div class="duy-fp__stat"><b><?php echo $fpSpan > 0 ? $fpSpan : '—'; ?></b><span>年跨度</span></div>
              <div class="duy-fp__stat"><b><?php echo count($fpMapPoints); ?></b><span>个可定位</span></div>
            </div>

            <?php if (!empty($fpMapPoints)) : ?>
              <div class="duy-fp__map" id="duyFpMapWrap">
                <div class="duy-fp__map-canvas" id="duyFpMap"></div>
                <span class="duy-fp__map-tip">地图仅示意</span>
              </div>
            <?php endif; ?>

            <ol class="duy-fp__line">
              <?php foreach ($fpPlaces as $fpI => $fpOne) : ?>
                <li class="duy-fp__item<?php echo $fpI === $fpCount - 1 ? ' is-last' : ''; ?>" data-i="<?php echo $fpI; ?>">
                  <div class="duy-fp__card">
                    <?php if ('' !== $fpOne['image']) : ?>
                      <img class="duy-fp__cover" src="<?php echo htmlspecialchars($fpOne['image'], ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($fpOne['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async" />
                    <?php endif; ?>
                    <div class="duy-fp__body">
                      <div class="duy-fp__head">
                        <h2 class="duy-fp__name"><?php echo htmlspecialchars($fpOne['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <?php if ('' !== $fpOne['date']) : ?>
                          <span class="duy-fp__date"><?php echo htmlspecialchars($fpOne['date'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                      </div>

                      <?php if (!empty($fpOne['desc'])) : ?>
                        <p class="duy-fp__desc"><?php echo htmlspecialchars(implode("\n", $fpOne['desc']), ENT_QUOTES, 'UTF-8'); ?></p>
                      <?php endif; ?>

                      <?php if (!empty($fpOne['tags'])) : ?>
                        <div class="duy-fp__tags">
                          <?php foreach ($fpOne['tags'] as $fpTag) : ?>
                            <span class="duy-fp__tag"><?php echo htmlspecialchars($fpTag, ENT_QUOTES, 'UTF-8'); ?></span>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>

                      <?php if (is_array($fpOne['coord']) || '' !== $fpOne['link']) : ?>
                        <div class="duy-fp__acts">
                          <?php if (is_array($fpOne['coord']) && !empty($fpMapPoints)) : ?>
                            <button type="button" class="duy-fp__act" data-locate="<?php echo $fpI; ?>">在地图上看看</button>
                          <?php endif; ?>
                          <?php if ('' !== $fpOne['link']) : ?>
                            <a class="duy-fp__act" href="<?php echo htmlspecialchars($fpOne['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">相关文章</a>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>

  <script>
    (function () {
      var points = <?php echo json_encode($fpMapPoints, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      var wrap = document.getElementById('duyFpMapWrap');
      var box = document.getElementById('duyFpMap');
      if (!wrap || !box || !points || !points.length) return;

      var map = null;
      var marks = {};

      function loadCss(href) {
        var l = document.createElement('link');
        l.rel = 'stylesheet';
        l.href = href;
        document.head.appendChild(l);
      }

      function loadJs(src, ok, fail) {
        var s = document.createElement('script');
        s.src = src;
        s.onload = ok;
        s.onerror = fail;
        document.head.appendChild(s);
      }

      function initMap() {
        if (!window.L) return fail();
        map = L.map(box, { scrollWheelZoom: false, attributionControl: false }).setView([34.2, 108.9], 4);

        L.tileLayer('https://webrd0{s}.is.autonavi.com/appmaptile?lang=zh_cn&size=1&scale=1&style=8&x={x}&y={y}&z={z}', {
          subdomains: ['1', '2', '3', '4'],
          maxZoom: 18,
          minZoom: 3
        }).addTo(map);

        var latlngs = [];
        points.forEach(function (p) {
          var ll = [p.lat, p.lng];
          latlngs.push(ll);
          var m = L.circleMarker(ll, {
            radius: 6,
            color: '#fff',
            weight: 2,
            fillColor: '#409eff',
            fillOpacity: 1
          }).addTo(map);
          m.bindPopup('<b>' + p.n + '</b>' + (p.d ? '<br />' + p.d : ''));
          marks[p.i] = { mark: m, ll: ll };
        });

        if (latlngs.length > 1) {
          L.polyline(latlngs, {
            color: '#409eff',
            weight: 2,
            opacity: .55,
            dashArray: '6 6'
          }).addTo(map);
          map.fitBounds(L.latLngBounds(latlngs).pad(0.25), { maxZoom: 9 });
        } else {
          map.setView(latlngs[0], 7);
        }

        map.on('click', function () { map.scrollWheelZoom.enable(); });
        map.on('mouseout', function () { map.scrollWheelZoom.disable(); });
      }

      function fail() {
        wrap.style.display = 'none';
      }

      loadCss('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
      loadJs('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', initMap, fail);

      /* 点卡片上的按钮，地图飞过去并把点开出来 */
      document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-locate]') : null;
        if (!btn || !map) return;
        var one = marks[btn.getAttribute('data-locate')];
        if (!one) return;
        map.setView(one.ll, 10, { animate: true });
        one.mark.openPopup();
        wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    })();
  </script>
</body>

</html>
