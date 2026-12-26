/**
 * 多元主题 · 后台「最新公告」里的版本更新脚本（只读比对，不做安装）
 *
 * 位置：设置外观 → 最新公告
 *   ├── #duy-update        版本面板：当前版本（可点，跳仓库）+ 比对徽章（+ 有新版时才出现的一行提示）
 *   └── #duy-notice-body   公告正文：服务端按 CHANGELOG 渲染本版本改动，脚本不覆盖
 *
 * 行为：
 *   - 进后台静默调一次 update_check，后端会去 GitHub 仓库 main 分支的 index.php 读 @version
 *     （raw.githubusercontent.com → jsdelivr 各节点依次尝试，结果缓存 10 分钟）；
 *   - 有新版本 → 徽章「有新版本 vX」（红色）；已最新 → 徽章「已是最新版本」（绿色）；
 *   - 点版本号：先弹出「手动覆盖说明」对话框，不自动跳转；去仓库下载由对话框里的按钮触发；
 *   - 没有「立即升级」按钮，也没有自动下载覆盖：升级由用户下载 zip 手动完成。
 *
 * 接口：/index.php/joe/api?routeType=update_check（仅管理员）
 */

document.addEventListener('DOMContentLoaded', function () {
  var box = document.getElementById('duy-update');
  if (!box) return;

  var badge = document.getElementById('duy-update-badge');
  var hint = document.getElementById('duy-update-hint');
  var verLink = document.getElementById('duy-update-ver');
  var modal = document.getElementById('duy-modal');

  var api = box.getAttribute('data-api');
  var repoUrl = box.getAttribute('data-repo') || '';
  var zipUrl = box.getAttribute('data-zip') || '';
  var current = box.getAttribute('data-version') || '';

  /* 详情里的仓库 / zip 链接以后端给的为准，避免 JS 里写死两处 */
  var repoLink = document.getElementById('duy-modal-repo');
  var zipLink = document.getElementById('duy-modal-zip');
  if (repoUrl) {
    if (repoLink) repoLink.href = repoUrl;
    if (verLink) verLink.href = repoUrl;
  }
  if (zipUrl && zipLink) zipLink.href = zipUrl;

  /* 徽章：is-ing 比对中 / is-new 仓库有新版 / is-ok 已最新 / is-err 比对失败 */
  function setBadge(text, type) {
    if (!badge) return;
    badge.textContent = text;
    badge.className = 'duy-update__badge' + (type ? ' is-' + type : '');
  }

  function setHint(text, isNew) {
    if (!hint) return;
    if (!text) { hint.textContent = ''; hint.style.display = 'none'; return; }
    hint.textContent = text;
    hint.className = 'duy-update__hint' + (isNew ? ' is-new' : '');
    hint.style.display = '';
  }

  /* 对话框开关：遮罩、关闭按钮、Esc 都能关；显示靠 .is-open 类，
     不用依赖 [hidden]（老缓存/老浏览器里 [hidden] 可能被 display:flex 盖掉） */
  function openModal() {
    if (!modal) return;
    modal.hidden = false;
    modal.classList.add('is-open');
    document.documentElement.style.overflow = 'hidden';
    var first = modal.querySelector('.duy-modal__btn.is-primary');
    if (first) first.focus();
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.hidden = true;
    document.documentElement.style.overflow = '';
  }

  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target.hasAttribute('data-duy-close')) closeModal();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
  }

  /* 点版本号：只弹说明，不跳仓库——仓库链接放在对话框里，用户自己点才去 */
  verLink && verLink.addEventListener('click', function (e) {
    e.preventDefault();
    openModal();
  });

  /* 比对一次：拼接口地址带时间戳，避免命中浏览器缓存 */
  function check() {
    if (!api) { setBadge('未配置接口', 'err'); return; }
    setBadge('比对中', 'ing');
    var url = api + (api.indexOf('?') > -1 ? '&' : '?') + 'routeType=update_check&_=' + Date.now();
    fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (!res || !res.code) {
        setBadge('比对失败', 'err');
        setHint((res && res.msg) || '读不到仓库版本，稍后再试；不影响正常使用。', false);
        return;
      }
      current = res.current || current;
      if (res.needUpdate) {
        setBadge('有新版本 v' + res.latest, 'new');
        setHint('仓库已经是 v' + res.latest + '，本地还停在 v' + current + '：点上面的版本号看覆盖说明，再去仓库下载 zip。', true);
      } else {
        setBadge('已是最新版本', 'ok');
        setHint('');  /* 已是最新时不显示任何提示，只留徽章 */
      }
    }).catch(function () {
      setBadge('网络错误', 'err');
      setHint('读取仓库版本失败，稍后刷新后台再试。', false);
    });
  }

  check();
});
