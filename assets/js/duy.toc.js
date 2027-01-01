/* 多元主题 1.4.0 · 文章页左侧章节导航
 * 做三件事：
 *   1. 从正文 .joe_detail__article 里抓 H2/H3/H4，给没 id 的标题补一个稳定 id
 *   2. 生成左侧目录（#duy-toc 是 post.php 输出好的外壳）
 *   3. 点条目平滑滚到对应章节；滚动正文时用滚动位置反查当前章节并高亮
 * 开关与显示条件（宽屏、标题最少几个）在后台「文章设置」里，这里只负责交互。
 */
(function () {
  'use strict';

  var nav = document.getElementById('duy-toc');
  if (!nav) return;

  var article = document.querySelector('.joe_detail__article');
  var list = document.getElementById('duy-toc-list');
  if (!article || !list) {
    if (nav.parentNode) nav.parentNode.removeChild(nav);
    return;
  }

  var depth = String(nav.getAttribute('data-depth') || '23');
  var minCount = parseInt(nav.getAttribute('data-min') || '2', 10);
  if (isNaN(minCount) || minCount < 1) minCount = 1;

  var selectors = [];
  if (depth.indexOf('2') > -1) selectors.push('h2');
  if (depth.indexOf('3') > -1) selectors.push('h3');
  if (depth.indexOf('4') > -1) selectors.push('h4');
  if (!selectors.length) selectors.push('h2');

  var heads = Array.prototype.slice.call(article.querySelectorAll(selectors.join(','))).filter(function (h) {
    /* 空标题、以及隐藏标题（比如本文的视频块标题）不进目录 */
    if (!h.textContent || !h.textContent.trim()) return false;
    return h.offsetParent !== null || h.getClientRects().length > 0;
  });

  if (heads.length < minCount) {
    if (nav.parentNode) nav.parentNode.removeChild(nav);
    return;
  }

  var used = {};
  var items = [];

  function makeId(text, index) {
    var base = String(text).trim().toLowerCase().replace(/[\s\u00a0]+/g, '-').replace(/[^\w\u4e00-\u9fa5-]/g, '');
    if (!base) base = 'section-' + (index + 1);
    base = 'duy-' + base;
    if (used[base]) {
      used[base] += 1;
      base = base + '-' + used[base];
    } else {
      used[base] = 1;
    }
    return base;
  }

  heads.forEach(function (head, index) {
    var id = head.getAttribute('id');
    if (!id) {
      id = makeId(head.textContent, index);
      head.setAttribute('id', id);
    }
    head.classList.add('duy_toc-target');

    var text = head.textContent.trim().replace(/\s+/g, ' ');
    var li = document.createElement('li');
    li.className = 'duy_toc__item duy_toc__item--' + head.tagName.toLowerCase();

    var link = document.createElement('a');
    link.href = '#' + id;
    link.title = text;
    link.textContent = text;
    li.appendChild(link);
    list.appendChild(li);

    items.push({ li: li, link: link, head: head, id: id });
  });

  var header = document.querySelector('.joe_header');

  function offsetTop() {
    var h = header ? header.getBoundingClientRect().height : 60;
    if (!h || h < 10) h = 60;
    return h + 12;
  }

  function jump(id) {
    var target = document.getElementById(id);
    if (!target) return;
    var y = target.getBoundingClientRect().top + window.pageYOffset - offsetTop();
    if ('scrollBehavior' in document.documentElement.style) {
      window.scrollTo({ top: y < 0 ? 0 : y, behavior: 'smooth' });
    } else {
      window.scrollTo(0, y < 0 ? 0 : y);
    }
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#' + id);
    }
  }

  items.forEach(function (item) {
    item.link.addEventListener('click', function (event) {
      event.preventDefault();
      jump(item.id);
    });
  });

  var current = null;

  function paint(target) {
    if (current === target) return;
    if (current) current.li.classList.remove('is-active');
    target.li.classList.add('is-active');
    current = target;

    /* 目录太长时，让高亮项自己留在可视区里（只滚目录，不动页面） */
    var box = nav;
    if (box.scrollHeight > box.clientHeight + 4) {
      var top = target.li.offsetTop;
      var bottom = top + target.li.offsetHeight;
      if (top < box.scrollTop + 8) box.scrollTop = top - 8;
      else if (bottom > box.scrollTop + box.clientHeight - 8) box.scrollTop = bottom - box.clientHeight + 8;
    }
  }

  function spy() {
    var line = offsetTop() + 6;
    var pick = items[0];
    for (var i = 0; i < items.length; i++) {
      if (items[i].head.getBoundingClientRect().top <= line) pick = items[i];
      else break;
    }
    /* 正文还没滚到位时，第一个标题在上面，也先把第一项点亮 */
    paint(pick);
  }

  var ticking = false;
  function onScroll() {
    if (ticking) return;
    ticking = true;
    var raf = window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); };
    raf(function () {
      ticking = false;
      spy();
    });
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  spy();

  /* 带 #hash 打开文章时，直接定位到对应章节 */
  if (window.location.hash && window.location.hash.length > 1) {
    var hash = decodeURIComponent(window.location.hash.slice(1));
    var hit = document.getElementById(hash);
    if (hit && article.contains(hit)) {
      setTimeout(function () { jump(hash); }, 60);
    }
  }
})();
