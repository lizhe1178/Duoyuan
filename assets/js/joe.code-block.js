/*!
 * Joe 代码块行号 —— 二开新增（自包含：样式由脚本注入，无需改任何 CSS 文件）
 * 用法：在你主题的 post.php / page.php 里，紧跟 joe.post_page.min.js 之后加一行
 *       <script src="<?php _getAssets('assets/js/joe.code-block.js'); ?>"></script>
 * 说明：依赖 Prism（这两个模板已引入），用于给文章内代码块加左侧行号
 */
(function () {
	'use strict';

	var STYLE_ID = 'joe-code-block-style';
	var CSS = [
		// 给行号列留出位置：代码区从 3.2em 之后开始，横向滚动也不会盖住行号
		'.joe_detail__article pre.line-numbers{padding-left:3.2em}',
		'.joe_detail__article pre.line-numbers .line-numbers-rows{position:absolute;top:0;left:0;width:3.2em;padding:0 10px 0 0;box-sizing:border-box;text-align:right;overflow:hidden;pointer-events:none;user-select:none;color:#7f8c8d;opacity:.7;border-right:1px solid rgba(127,140,141,.2)}',
		'.joe_detail__article pre.line-numbers .line-numbers-rows>span{display:block;white-space:nowrap}'
	].join('');

	function injectStyle() {
		if (document.getElementById(STYLE_ID)) return;
		var style = document.createElement('style');
		style.id = STYLE_ID;
		style.textContent = CSS;
		(document.head || document.documentElement).appendChild(style);
	}

	/* 取语言名：兼容 language-php / lang-php / php 三种写法 */
	function langOf(code) {
		var cls = code.className || '';
		var m = /\b(?:language|lang)-([\w+#.\-]+)/i.exec(cls);
		if (m) return m[1];
		var bare = cls.replace(/\s+/g, ' ').trim().split(' ')[0] || '';
		if (!bare || bare === 'line-numbers') return '';
		return bare;
	}

	/* 保证 pre 与 code 都带 language-xxx，Prism 与 Joe 的样式才能稳定命中 */
	function normalize(code) {
		var lang = langOf(code);
		if (!lang) return '';
		var pre = code.parentNode;
		if (!/\b(?:language|lang)-/i.test(code.className)) {
			code.className = (code.className ? code.className + ' ' : '') + 'language-' + lang;
		}
		if (!/\blanguage-/.test(pre.className)) {
			pre.className = (pre.className ? pre.className + ' ' : '') + 'language-' + lang;
		}
		return lang;
	}

	function lineHeightOf(el) {
		var style = window.getComputedStyle(el);
		var lh = parseFloat(style.lineHeight);
		if (!lh || isNaN(lh)) lh = parseFloat(style.fontSize) * 1.5;
		return lh;
	}

	/* 行号列：绝对定位在 pre 左侧，与 code 第一行严格对齐 */
	function addRows(pre, code) {
		if (pre.getAttribute('data-ln') === '1') return;

		var text = (code.textContent || '').replace(/\n+$/, '');
		if (!text) return;

		var lines = text.split('\n');
		var rows = document.createElement('span');
		rows.className = 'line-numbers-rows';
		rows.setAttribute('aria-hidden', 'true');

		for (var i = 0; i < lines.length; i++) {
			var s = document.createElement('span');
			s.textContent = String(i + 1);
			rows.appendChild(s);
		}

		var codeStyle = window.getComputedStyle(code);
		var lh = lineHeightOf(code);
		rows.style.top = code.offsetTop + 'px';
		rows.style.lineHeight = lh + 'px';
		rows.style.height = lh * lines.length + 'px';
		rows.style.fontSize = codeStyle.fontSize;
		rows.style.fontFamily = codeStyle.fontFamily;

		pre.appendChild(rows);
		pre.className = (pre.className ? pre.className + ' ' : '') + 'line-numbers';
		pre.setAttribute('data-ln', '1');
	}

	function run() {
		var codes = document.querySelectorAll('.joe_detail__article pre > code');
		if (!codes.length) return;

		injectStyle();

		var i;
		for (i = 0; i < codes.length; i++) normalize(codes[i]);

		/* 类名若是本次补上的，Prism 之前没处理到，这里补一次高亮 */
		if (window.Prism && typeof Prism.highlightElement === 'function') {
			for (i = 0; i < codes.length; i++) {
				if (/language-/.test(codes[i].className) && !codes[i].querySelector('.token')) {
					try {
						Prism.highlightElement(codes[i]);
					} catch (e) {}
				}
			}
		}

		for (i = 0; i < codes.length; i++) addRows(codes[i].parentNode, codes[i]);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', run);
	} else {
		run();
	}
	/* 兜底：图片、字体加载完或内容异步插入后再补一次 */
	window.addEventListener('load', run);
})();
