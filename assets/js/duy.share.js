/*!
 * 多元主题 Duoyuan —— 文章分享增强（二维码 / 分享到手机）
 * 作者：李哲 · www.xs2012.cn
 * 依赖：assets/lib/qrcode@1.0.0/qrcode.min.js（本地二维码生成，不请求外部接口）
 */
(function () {
  var cfg = window.DUY_SHARE || {};
  var pageUrl = cfg.url || location.href;
  var pageTitle = cfg.title || document.title;

  function makeEl(html) {
    var box = document.createElement('div');
    box.innerHTML = html.trim();
    return box.firstElementChild;
  }

  function isMobile() {
    return /Android|iPhone|iPad|iPod|Windows Phone|HarmonyOS|Mobile/i.test(navigator.userAgent);
  }

  function tip(msg, type) {
    try {
      if (window.Qmsg && Qmsg[type || 'success']) return Qmsg[type || 'success'](msg);
    } catch (e) {}
    console.log('[Duoyuan] ' + msg);
  }

  function copyLink() {
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = pageUrl;
      ta.setAttribute('readonly', '');
      ta.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0;';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); tip('链接已复制'); }
      catch (e) { tip('复制失败，请手动选中链接复制', 'error'); }
      document.body.removeChild(ta);
    }
    if (navigator.clipboard && location.protocol === 'https:') {
      navigator.clipboard.writeText(pageUrl).then(function () { tip('链接已复制'); }, fallback);
    } else {
      fallback();
    }
  }

  var qrRendered = false;
  function renderQr() {
    var box = document.getElementById('duy-share-qr');
    if (!box || qrRendered) return;
    if (!window.QRCode) { box.innerHTML = '<span style="font-size:12px;color:#999">二维码组件未加载</span>'; return; }
    box.innerHTML = '';
    new QRCode(box, {
      text: pageUrl,
      width: 160,
      height: 160,
      colorDark: '#1f2329',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M
    });
    qrRendered = true;
  }

  function getMask() {
    var mask = document.getElementById('duy-share-mask');
    if (mask) return mask;
    mask = makeEl(
      '<div class="duy_share_mask" id="duy-share-mask" aria-hidden="true">' +
        '<div class="duy_share_box" role="dialog" aria-modal="true" aria-label="手机扫码分享">' +
          '<div class="duy_share_box__hd">手机扫码打开</div>' +
          '<div class="duy_share_box__sub">用微信扫一扫，在手机上继续阅读和分享</div>' +
          '<div class="duy_share_qr" id="duy-share-qr"></div>' +
          '<div class="duy_share_box__link">' +
            '<span class="duy_share_box__url" id="duy-share-url"></span>' +
            '<a href="javascript: void(0);" class="duy_share_box__copy" id="duy-share-copy">复制</a>' +
          '</div>' +
          '<button type="button" class="duy_share_box__close" id="duy-share-close">关闭</button>' +
        '</div>' +
      '</div>'
    );
    document.body.appendChild(mask);

    mask.addEventListener('click', function (e) { if (e.target === mask) closeMask(); });
    mask.querySelector('#duy-share-close').addEventListener('click', closeMask);
    mask.querySelector('#duy-share-copy').addEventListener('click', copyLink);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMask(); });
    return mask;
  }

  function openMask() {
    var mask = getMask();
    var urlEl = document.getElementById('duy-share-url');
    if (urlEl) urlEl.textContent = pageUrl;
    renderQr();
    mask.classList.add('is-open');
    mask.setAttribute('aria-hidden', 'false');
    document.body.classList.add('duy_share-lock');
  }

  function closeMask() {
    var mask = document.getElementById('duy-share-mask');
    if (!mask) return;
    mask.classList.remove('is-open');
    mask.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('duy_share-lock');
  }

  /* 分享到手机：移动端直接拉起系统分享面板，桌面端复制链接并给出二维码 */
  function shareMobile() {
    if (navigator.share && isMobile()) {
      navigator.share({ title: pageTitle, text: pageTitle, url: pageUrl }).catch(function (err) {
        if (err && err.name === 'AbortError') return;
        copyLink();
        openMask();
      });
      return;
    }
    copyLink();
    openMask();
  }

  document.addEventListener('click', function (e) {
    var target = e.target;
    if (!target || !target.closest) return;

    var qrBtn = target.closest('.duy_share_qr_btn');
    if (qrBtn) {
      e.preventDefault();
      openMask();
      return;
    }

    var mobBtn = target.closest('.duy_share_mobile_btn');
    if (mobBtn) {
      e.preventDefault();
      shareMobile();
    }
  });
})();
