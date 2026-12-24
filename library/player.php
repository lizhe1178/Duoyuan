<?php
/* Joe 默认视频播放器（解析器）
 * 用法：library/player.php?url=<视频地址>
 * 支持：m3u8（hls.js，Safari 走原生）、mp4 / webm / ogg（浏览器原生）
 * 说明：不依赖 DPlayer，播放器本体由浏览器提供，只剩 hls.js 一个外部脚本，且多 CDN 依次回退
 */

$url = isset($_GET['url']) ? trim((string) $_GET['url']) : '';
$valid = '' !== $url && preg_match('#^(?:https?:)?//#i', $url);

if ($valid && 0 === strpos($url, '//')) {
  $url = 'https:' . $url;
}

if (!$valid) {
  header('Content-Type: text/html; charset=UTF-8', true, 400);
  echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>参数错误</title></head>'
    . '<body style="margin:0;height:100vh;display:flex;align-items:center;justify-content:center;'
    . 'background:#000;color:#bbb;font:13px/1.8 -apple-system,BlinkMacSystemFont,\'Microsoft YaHei\',sans-serif">'
    . '<div style="text-align:center">缺少视频地址，播放器无法播放<br><span style="color:#666;font-size:12px">'
    . '正确用法：player.php?url=https://example.com/video.m3u8</span></div></body></html>';
  exit;
}

$isM3u8 = (bool) preg_match('~\.m3u8([?#]|$)~i', $url);
$isFlv = (bool) preg_match('~\.flv([?#]|$)~i', $url);
$json = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="zh-CN">

<head>
  <meta charset="UTF-8" />
  <meta name="renderer" content="webkit" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="referrer" content="no-referrer" />
  <title>视频播放</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html,
    body {
      width: 100%;
      height: 100%;
      background: #000;
      overflow: hidden;
    }

    #v {
      width: 100%;
      height: 100%;
      display: block;
      background: #000;
      object-fit: contain;
    }

    .tip {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      text-align: center;
      color: #c9c9c9;
      font: 13px/1.9 -apple-system, BlinkMacSystemFont, "Segoe UI", "Microsoft YaHei", sans-serif;
      background: #000;
    }

    .tip[hidden] {
      display: none;
    }

    .tip b {
      color: #f56c6c;
      font-weight: 600;
    }
  </style>
</head>

<body>
  <video id="v" controls playsinline webkit-playsinline x5-playsinline preload="metadata"></video>
  <div class="tip" id="tip" hidden></div>
  <script>
    (function () {
      var video = document.getElementById('v');
      var tip = document.getElementById('tip');
      var url = <?php echo $json; ?>;
      var isM3u8 = <?php echo $isM3u8 ? 'true' : 'false'; ?>;
      var isFlv = <?php echo $isFlv ? 'true' : 'false'; ?>;
      /* 依次尝试的 hls.js 地址，哪个通用哪个 */
      var HLS_CDN = [
        'https://cdn.staticfile.net/hls.js/1.5.13/hls.min.js',
        'https://cdn.jsdelivr.net/npm/hls.js@1.5.13/dist/hls.min.js',
        'https://lib.baomitu.com/hls.js/1.5.13/hls.min.js',
        'https://unpkg.com/hls.js@1.5.13/dist/hls.min.js'
      ];
      var failed = false;

      function fail(msg) {
        failed = true;
        tip.hidden = false;
        tip.innerHTML = '<div>' + msg + '</div>';
      }

      function watchError() {
        video.addEventListener('error', function () {
          if (failed) return;
          var code = video.error ? video.error.code : 0;
          var text = {
            1: '播放被中断',
            2: '网络错误，视频地址打不开',
            3: '视频解码失败，格式不支持',
            4: '视频格式不支持或地址失效'
          }[code] || '未知错误';
          fail('<b>' + text + '</b><br>可能是链接已过期、被防盗链拦截，或服务器不允许跨域播放。<br>可刷新重试，或在后台「自定义播放器」里换一个解析接口。');
        });
        video.addEventListener('stalled', function () {
          if (!failed && video.readyState < 2) {
            tip.hidden = false;
            tip.innerHTML = '视频加载缓慢…<br>若长时间无画面，请刷新重试';
          }
        });
      }

      function playNative() {
        video.src = url;
        video.load();
      }

      /* 原生播放 m3u8 只有 iOS Safari 靠谱，给它加个兜底：10 秒没拿到元数据就提示 */
      function nativeWatchdog() {
        setTimeout(function () {
          if (failed || video.readyState >= 1) return;
          fail('<b>这个浏览器没能直接播放该 m3u8</b><br>若一直停在加载中，请在后台「自定义播放器」里填一个解析接口，或换成 mp4 直链。');
        }, 10000);
      }

      function startHls() {
        if (failed) return;
        if (!window.Hls || !window.Hls.isSupported()) {
          /* 组件在但不支持 MSE，退回原生试试 */
          playNative();
          nativeWatchdog();
          return;
        }
        var hls = new window.Hls({ maxBufferLength: 30 });
        hls.loadSource(url);
        hls.attachMedia(video);
        hls.on(window.Hls.Events.ERROR, function (e, data) {
          if (data && data.fatal) {
            fail('<b>视频加载失败：' + (data.details || '未知错误') + '</b><br>可能是链接过期、防盗链限制或分片地址不可用。<br>可刷新重试，或在后台「自定义播放器」里换一个解析接口。');
          }
        });
      }

      function loadScript(i) {
        if (failed) return;
        if (i >= HLS_CDN.length) {
          fail('<b>播放组件加载失败</b><br>hls.js 的 CDN 都没连上（网络被墙或 CDN 故障）。<br>可刷新重试，或在后台「自定义播放器」里填一个解析接口。');
          return;
        }
        var s = document.createElement('script');
        s.src = HLS_CDN[i];
        s.onload = startHls;
        s.onerror = function () {
          loadScript(i + 1);
        };
        document.head.appendChild(s);
      }

      if (isFlv) {
        fail('<b>该地址是 flv 流</b><br>浏览器无法直接播放 flv，请在后台「自定义播放器」里填一个支持 flv 的解析接口。');
        return;
      }

      watchError();

      /* 判断依据用 MSE 是否可用，比 canPlayType 靠谱：
         iOS Safari 没有 MediaSource，只能原生播；桌面 Chromium/Firefox 有 MSE，交给 hls.js */
      var canMSE = typeof window.MediaSource !== 'undefined' || typeof window.ManagedMediaSource !== 'undefined';

      if (!isM3u8) {
        playNative();
      } else if (canMSE) {
        loadScript(0);
      } else {
        playNative();
        nativeWatchdog();
      }
    })();
  </script>
</body>

</html>
