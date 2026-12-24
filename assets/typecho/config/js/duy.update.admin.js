/**
 * 多元主题 · 后台「最新公告」里的版本更新脚本
 *
 * 它在页面上的位置：设置外观 → 最新公告（.joe_config__notice）
 *   ├── #duy-update       版本面板：当前版本 + 状态徽章 + 立即升级
 *   └── #duy-notice-body  公告正文：由发布台 update.json 渲染的更新内容
 *
 * 行为：
 *   - 没有「检查更新」按钮：进入后台就静默调一次 update_check，比对结果直接体现在徽章上；
 *   - 有新版本 → 徽章「有新版本 vX」+ 点亮「立即升级」；已最新 → 按钮置灰；
 *   - 点「立即升级」→ 二次确认 → POST update_run（后端下载、备份、覆盖、回滚）→ 成功后刷新；
 *   - 清单地址 / 自动升级两个设置项在这里被隐藏（值照常保存，默认值内置在 core/update.php）。
 *
 * 接口：/index.php/joe/api?routeType=update_check | update_run（仅管理员）
 * 版本号来自主题根 index.php 的 @version，由 PHP 渲染进 data-version，JS 不自己做版本比较。
 */

document.addEventListener('DOMContentLoaded', function () {
  var box = document.getElementById('duy-update');
  if (!box) return;

  /* 清单地址 / 自动升级两个设置项不在界面上展示：值仍然正常保存，默认值内置 */
  ['JDY_UpdateUrl', 'JDY_AutoUpdate'].forEach(function (name) {
    var el = document.querySelector('[name="' + name + '"]');
    var li = el && el.closest ? el.closest('li') : null;
    if (li) li.style.display = 'none';
  });

  var badge = document.getElementById('duy-update-badge');
  var btnRun = document.getElementById('duy-update-run');
  var noticeBody = document.getElementById('duy-notice-body');
  var noticeMeta = document.getElementById('duy-notice-meta');
  var api = box.getAttribute('data-api');
  var current = box.getAttribute('data-version') || '';

  /* 最小化的 HTML 转义：公告内容来自远端 JSON，必须当纯文本处理 */
  function esc(s) {
    return String(s).replace(/[<>&]/g, function (c) {
      return { '<': '&lt;', '>': '&gt;', '&': '&amp;' }[c];
    });
  }

  /* 徽章状态：is-ing 进行中 / is-new 有新版本 / is-ok 正常 / is-err 失败（配色见 CSS） */
  function setBadge(text, type) {
    if (!badge) return;
    badge.textContent = text;
    badge.className = 'duy-update__badge' + (type ? ' is-' + type : '');
  }

  /* 统一拼接口地址；带时间戳避免浏览器缓存 GET 结果 */
  function request(route, method) {
    var url = api + (api.indexOf('?') > -1 ? '&' : '?') + 'routeType=' + route + '&_=' + Date.now();
    return fetch(url, {
      method: method || 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); });
  }

  /* 按钮忙碌态：文字替换 + 禁点，结束时还原原文案 */
  function busy(btn, on, text) {
    if (!btn) return;
    if (on) {
      btn.dataset.text = btn.textContent;
      btn.textContent = text || '处理中…';
      btn.disabled = true;
    } else {
      btn.textContent = btn.dataset.text || btn.textContent;
      btn.disabled = false;
    }
  }

  /* —— 公告正文：发布台清单里的版本号 / 日期 / 更新内容 —— */
  function renderNotice(res) {
    if (!noticeBody) return;
    var ver = res.latest || res.current || '';
    if (noticeMeta) noticeMeta.textContent = ver ? ('v' + ver + (res.date ? ' · ' + res.date : '')) : '';
    var list = res.changelog || [];
    var head = res.needUpdate
      ? '<p class="duy-notice__tip is-new">发现新版本 v' + esc(res.latest) + '，点上方「立即升级」即可更新。</p>'
      : '';
    if (!list.length) {
      noticeBody.innerHTML = head + '<p class="duy-notice__tip">发布台还没有发布更新内容。</p>';
      return;
    }
    var html = head + '<ul class="duy-notice__list">';
    list.forEach(function (line) { html += '<li>' + esc(line) + '</li>'; });
    noticeBody.innerHTML = html + '</ul>';
  }

  /* —— 进后台自动比对一次：改徽章 + 决定「立即升级」能不能点 —— */
  function check() {
    setBadge('检查中', 'ing');
    return request('update_check').then(function (res) {
      if (!res || !res.code) {
        setBadge('检查失败', 'err');
        if (noticeBody) {
          noticeBody.innerHTML = '<p class="duy-notice__tip">暂时读不到发布台公告：'
            + esc((res && res.msg) || '接口无响应') + '</p>';
        }
        return;
      }
      current = res.current || current;
      renderNotice(res);
      /* installed: 自动升级开启时后端已经装完了 */
      if (res.installed) {
        setBadge('已升级到 v' + current, 'ok');
        if (btnRun) btnRun.disabled = true;
        return;
      }
      if (res.needUpdate) {
        setBadge('有新版本 v' + res.latest, 'new');
        if (btnRun) btnRun.disabled = false;
      } else {
        setBadge('已是最新 v' + current, 'ok');
        if (btnRun) btnRun.disabled = true;
      }
    }).catch(function () {
      setBadge('网络错误', 'err');
      if (noticeBody) {
        noticeBody.innerHTML = '<p class="duy-notice__tip">读取公告失败，检查清单地址或稍后重试。</p>';
      }
    });
  }

  /* —— 立即升级：后端负责下载 / 备份 / 覆盖 / 回滚，前端只等结果 —— */
  btnRun && btnRun.addEventListener('click', function () {
    if (!window.confirm('升级会覆盖主题目录下的全部文件（会先自动备份），确定继续？')) return;
    busy(btnRun, true, '升级中…');
    setBadge('升级中', 'ing');
    request('update_run', 'POST').then(function (res) {
      busy(btnRun, false);
      if (res && res.code) {
        setBadge('已升级到 v' + res.to, 'ok');
        btnRun.disabled = true;
        setTimeout(function () { location.reload(); }, 1500);
      } else {
        setBadge('升级失败', 'err');
        window.alert((res && res.msg) || '升级失败，稍后再试');
      }
    }).catch(function () {
      busy(btnRun, false);
      setBadge('升级失败', 'err');
    });
  });

  check();
});
