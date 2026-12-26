<?php

/**
 * 多元主题 · 公共函数库
 *
 * 放在这里的都是「模板和接口都会用到」的通用能力，按用途大致分组：
 *   - 版本与主题标识：_getVersion() / _getThemeName()
 *   - 多元外观取值：  _getMultiOption()
 *   - 防洪拦截：      _duyAntiBlock()（由 core.php 的 themeInit 调用）
 *   - 侧边栏仓库卡片：_duyRepoParse() / _duyRepoFetch() / _duyRepoNum() …
 *   - 其它：资源地址、缩略图、时间格式化、评论处理等 Joe 体系函数
 *
 * 改这里的函数前先全文搜一遍调用点（模板 public/、core/、接口 route.php 都在用）。
 */

/* 获取主题当前版本号：唯一来源是主题根目录 index.php 头部注释里的 @version
   - 只读文件前 1200 字节，避免每次把整个模板读进来
   - 解析失败（注释被改坏）时回退到兜底值，保证后台不白屏
   - static 缓存：同一次请求里多次调用只读一次文件
   注意：升级、发版、公告显示的版本号都取自这里，不要另外写死版本。 */
function _getVersion()
{
  static $cache = null;
  if (null !== $cache) return $cache;
  $cache = '1.3.6';
  $file = dirname(__DIR__) . '/index.php';
  if (is_file($file)) {
    $head = (string) @file_get_contents($file, false, null, 0, 1200);
    if (preg_match('#@version\s+([0-9]+(?:\.[0-9]+)*)#i', $head, $m)) {
      $cache = $m[1];
    }
  }
  return $cache;
};

/* 获取主题名称 */
function _getThemeName()
{
  return "多元主题";
};

/* 读取 CHANGELOG.md 里最新一个版本段落，供后台「最新公告」展示本版本的新功能与修复
   - 只认形如 `## 1.3.1（2026-12-25）` 的标题，取第一段
   - 返回 array('version' => '1.3.1', 'date' => '2026-12-25', 'items' => array(...))
   - 文件不存在、标题不匹配时返回空数组，后台显示兜底文案，不报错
   - static 缓存：同一次请求只读一次文件 */
function _duyChangelogLatest()
{
  static $cache = null;
  if (null !== $cache) return $cache;
  $cache = array();
  $file = dirname(__DIR__) . '/CHANGELOG.md';
  if (!is_file($file)) return $cache;
  $text = (string) @file_get_contents($file);
  if ($text === '') return $cache;
  if (!preg_match('/^##\s*([0-9]+(?:\.[0-9]+)+)\s*(?:[（(]([^）)]*)[）)])?\s*$(.*?)(?=^##\s|\z)/msu', $text, $m)) {
    return $cache;
  }
  $items = array();
  foreach (preg_split('/\R/u', $m[3]) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] !== '-') continue;
    $items[] = trim(str_replace(chr(96), '', preg_replace('/^-\s*/u', '', $line)));
  }
  $cache = array(
    'version' => $m[1],
    'date'    => isset($m[2]) ? trim($m[2]) : '',
    'items'   => $items,
  );
  return $cache;
}
/* 读取多元外观设置（带默认值，兼容主题启用后新增字段读到 null 的情况） */
function _getMultiOption($name, $default = '')
{
  $value = Helper::options()->{$name};
  return ($value === null || $value === '') ? $default : $value;
};

/* 汇总多元外观变量（config.php 与 public/multi.php 共用，避免跨文件作用域问题） */
function _getMultiVars()
{
  $colors = array(
    'azure' => '#2563eb',
    'bamboo' => '#2f9e6e',
    'sunset' => '#f97316',
    'rose' => '#ec4899',
    'violet' => '#7c5cff',
    'ink' => '#4b5563',
  );
  $scheme = _getMultiOption('JDY_ColorScheme', 'joe');
  $main = trim((string) _getMultiOption('JDY_MainColor', ''));
  $theme = '';
  if ($scheme === 'custom') {
    /* 选「自定义」时才用自定义主色，避免主色常驻把配色方案吃掉 */
    if ($main !== '' && preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $main)) {
      $theme = $main;
    }
  } elseif (isset($colors[$scheme])) {
    $theme = $colors[$scheme];
  }

  $radiusMap = array(
    'small' => array('4px', '3px'),
    'medium' => array('8px', '4px'),
    'large' => array('14px', '8px'),
    'pill' => array('20px', '14px'),
  );
  $radiusKey = _getMultiOption('JDY_Radius', 'medium');
  $radius = isset($radiusMap[$radiusKey]) ? $radiusMap[$radiusKey] : $radiusMap['medium'];

  $width = (int) _getMultiOption('JDY_ContentWidth', '1140');
  if ($width < 960 || $width > 1600) $width = 1140;

  $font = (int) _getMultiOption('JDY_FontSize', '15');
  if ($font < 13 || $font > 20) $font = 15;

  $layout = _getMultiOption('JDY_ListLayout', 'default');
  if (!in_array($layout, array('default', 'grid', 'minimal', 'forum', 'store'), true)) $layout = 'default';

  $glass = _getMultiOption('JDY_Glass', 'off') === 'on';

  $classes = '';
  if ($layout === 'grid') {
    $classes .= ' duy-layout-grid';
  } elseif ($layout === 'minimal') {
    $classes .= ' duy-layout-min';
  } elseif ($layout === 'forum') {
    $classes .= ' duy-layout-forum';
  } elseif ($layout === 'store') {
    $classes .= ' duy-layout-store';
  }
  if ($glass) {
    $classes .= ' duy-glass';
  }

  return array(
    'theme' => $theme,
    'radiusWrap' => $radius[0],
    'radiusInner' => $radius[1],
    'width' => $width,
    'font' => $font,
    'layout' => $layout,
    'glass' => $glass,
    'night' => _getMultiOption('JDY_NightMode', 'auto'),
    'classes' => trim($classes),
  );
};

/* 获取资源路径 */
function _getAssets($assets, $type = true)
{
  $assetsURL = "";
  // 是否本地化资源（后台填了 CDN 地址就走 CDN，不追缓存钥匙）
  if (Helper::options()->JAssetsURL) {
    $assetsURL = Helper::options()->JAssetsURL . '/' . $assets;
  } else {
    $assetsURL = Helper::options()->themeUrl . '/' . $assets;
    /* 本地资源追加 ?v=文件最后修改时间：改完样式/脚本访客刷新就是新的，
       不用再教人强刷（主题升级包覆盖文件后 mtime 也会变）。 */
    $localFile = dirname(__DIR__) . '/' . $assets;
    if (is_file($localFile)) {
      $assetsURL .= '?v=' . filemtime($localFile);
    }
  }
  if ($type) echo $assetsURL;
  else return  $assetsURL;
}

/* 判断是否是手机 */
function _isMobile()
{
  if (isset($_SERVER['HTTP_X_WAP_PROFILE']))
    return true;
  if (isset($_SERVER['HTTP_VIA'])) {
    return stristr($_SERVER['HTTP_VIA'], "wap") ? true : false;
  }
  if (isset($_SERVER['HTTP_USER_AGENT'])) {
    $clientkeywords = array('nokia', 'sony', 'ericsson', 'mot', 'samsung', 'htc', 'sgh', 'lg', 'sharp', 'sie-', 'philips', 'panasonic', 'alcatel', 'lenovo', 'iphone', 'ipod', 'blackberry', 'meizu', 'android', 'netfront', 'symbian', 'ucweb', 'windowsce', 'palm', 'operamini', 'operamobi', 'openwave', 'nexusone', 'cldc', 'midp', 'wap', 'mobile');
    if (preg_match("/(" . implode('|', $clientkeywords) . ")/i", strtolower($_SERVER['HTTP_USER_AGENT'])))
      return true;
  }
  if (isset($_SERVER['HTTP_ACCEPT'])) {
    if ((strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') !== false) && (strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === false || (strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') < strpos($_SERVER['HTTP_ACCEPT'], 'text/html')))) {
      return true;
    }
  }
  return false;
}

/* 根据评论agent获取浏览器类型 */
function _getAgentBrowser($agent)
{
  if (preg_match('/MSIE\s([^\s|;]+)/i', $agent, $regs)) {
    $outputer = 'Internet Explore';
  } else if (preg_match('/FireFox\/([^\s]+)/i', $agent, $regs)) {
    $outputer = 'FireFox';
  } else if (preg_match('/Maxthon([\d]*)\/([^\s]+)/i', $agent, $regs)) {
    $outputer = 'MicroSoft Edge';
  } else if (preg_match('#360([a-zA-Z0-9.]+)#i', $agent, $regs)) {
    $outputer = '360 Fast Browser';
  } else if (preg_match('/Edge([\d]*)\/([^\s]+)/i', $agent, $regs)) {
    $outputer = 'MicroSoft Edge';
  } else if (preg_match('/UC/i', $agent)) {
    $outputer = 'UC Browser';
  } else if (preg_match('/QQ/i', $agent, $regs) || preg_match('/QQ Browser\/([^\s]+)/i', $agent, $regs)) {
    $outputer = 'QQ Browser';
  } else if (preg_match('/UBrowser/i', $agent, $regs)) {
    $outputer = 'UC Browser';
  } else if (preg_match('/Opera[\s|\/]([^\s]+)/i', $agent, $regs)) {
    $outputer = 'Opera';
  } else if (preg_match('/Chrome([\d]*)\/([^\s]+)/i', $agent, $regs)) {
    $outputer = 'Google Chrome';
  } else if (preg_match('/safari\/([^\s]+)/i', $agent, $regs)) {
    $outputer = 'Safari';
  } else {
    $outputer = 'Google Chrome';
  }
  echo $outputer;
}

/* 根据评论agent获取设备类型 */
function _getAgentOS($agent)
{
  $os = "Linux";
  if (preg_match('/win/i', $agent)) {
    if (preg_match('/nt 6.0/i', $agent)) {
      $os = 'Windows Vista';
    } else if (preg_match('/nt 6.1/i', $agent)) {
      $os = 'Windows 7';
    } else if (preg_match('/nt 6.2/i', $agent)) {
      $os = 'Windows 8';
    } else if (preg_match('/nt 6.3/i', $agent)) {
      $os = 'Windows 8.1';
    } else if (preg_match('/nt 5.1/i', $agent)) {
      $os = 'Windows XP';
    } else if (preg_match('/nt 10.0/i', $agent)) {
      $os = 'Windows 10';
    } else {
      $os = 'Windows X64';
    }
  } else if (preg_match('/android/i', $agent)) {
    if (preg_match('/android 9/i', $agent)) {
      $os = 'Android Pie';
    } else if (preg_match('/android 8/i', $agent)) {
      $os = 'Android Oreo';
    } else {
      $os = 'Android';
    }
  } else if (preg_match('/ubuntu/i', $agent)) {
    $os = 'Ubuntu';
  } else if (preg_match('/linux/i', $agent)) {
    $os = 'Linux';
  } else if (preg_match('/iPhone/i', $agent)) {
    $os = 'iPhone';
  } else if (preg_match('/mac/i', $agent)) {
    $os = 'MacOS';
  } else if (preg_match('/fusion/i', $agent)) {
    $os = 'Android';
  } else {
    $os = 'Linux';
  }
  echo $os;
}

/* 获取全局懒加载图 */
function _getLazyload($type = true)
{
  if ($type) echo Helper::options()->JLazyload;
  else return Helper::options()->JLazyload;
}

/* 获取头像懒加载图 */
function _getAvatarLazyload($type = true)
{
  $str = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAFAAAABQCAMAAAC5zwKfAAAC/VBMVEUAAAD87++g2veg2ff++fmg2feg2fb75uag2fag2fag2fag2fag2feg2vah2fef2POg2feg2vag2fag2fag2fag2fag2vah2fag2vb7u3Gg2fag2fb0tLSg2fb3vHig2ff0s7P2wMD0s7Og2fXzs7Pzs7Of2fWh2veh2vf+/v7///+g2vf9/f2e1/ag2fSg2/mg3PT3r6+30tSh2fb+0Hj76ev4u3P6u3K11dr60H3UyKr+/v766On80Hz49vj2xcXm5u3z0IfUx6v2u7vazKTn0pfi6PKg2fbztLT///+g2faf2fag2vf///+g2feg2fe63O6l3vb///+g2fb80Kb8um+x1uD80Hv86er+0Hf73tb0s7P10YX/0Hiq2Or+/v6g2vbe0qL60YT+/v6y1NzuvoS20dSz09ru0Y6z3fTI1MDbxp+h2fag2fb////O4PDuv4XA3/LOz7bh06Du0o/1t7ex3PP+/v6h2ffSzrLdxZ3s5u3/2qag2fb7+/z40NCg2fb9/f2f2PWf2PX0tLT+/v70s7P+/v7M7Pyf1/b1s7P////zs7P0tbWZ2fL20dH+/v7+0Hep2vWl2O+x2/P+/v641tbI1b7C1cf8xpCz0tj1wMD1x8fTya392KPo0ZT56ez4vXbN1bn26Orh0p3x8/jbxZ/CzcT8xo7327DV1tHt0Y7u8/n759661tLyy6L049710IK8z870s7PX1a3xvX/y6OzA1cvBzsXI1cG30dP+38D73Mn/0oX3ysrpwYzv5+zo0pXv5+zH4PDW4e/n5O3+/v786+vN4vP9/f30s7P9/f2f2fSu0er//Pzgu8X///+4zOD////z8/OW0vCq1f+g2fb86er0s7P+z3f8um/+/v72xcX948ym2O/85+T839D8v3v86ej54eH828X+3Kz80qz8w4T8u3Oq2/Wq1ees2Ob64OCx1d/F2N785tv529v94MH82b/1vb382bj93LD91pf91ZH+04b+0X2p2er+2aH8zJ78yZX8yJU3IRXQAAAA1nRSTlMA8PbEz5vhv1X6Y0wzrX9A8/DJt6mHsnH98uzo4NzY19DJwKGAf3tpZmVVSD86LysgIP787ejn4uHf29jW1M3MysnHxcK+vbywn5ONg39wW0AlIBr8+/f29PTx7+rm5eTj4+Df29nX1tLR0dHQz8zKyMXFxcPCwL+9u7u5t7KsqaObmH1wbWBcVVJQSUAwFA34+Pbz8vHx8O7u7ero6Ofl4ODf3t7d3Nvb2djY19fU1NLS0M/NzcrJycjHx8LCwcHAwL68uraxr5SSkId4X1NTNTItFREGybAGmgAABQNJREFUWMOl13N0HEEcwPFp2lzTpElq20jTpLZt27Zt27Zt27b7m9vbpqlt+3Xvdvd2ZncWufv+e+993t7saJFJ0wL8M1UKjJ4yTpyU0QMrZfIPmIa8qLZ/edBU3r+2Z1pY5qGg09DMYVHmsicCwxJljxIXnABMSxBsmcsxAiw1IoclLtQXLOcbau75tYAo1MLPzMsEUSyTsZceolx6Iy86eFB0fS8ZeFQyPS85eFhythcfPC4+y0sIXpRQ6yUGr0qs9vzBy/xpLwC8LsDghXj/YvzApJdgHrmsB4BuzfaXKVkwT6u6+VL1KNXOEBygeNVBrwJlm3LOlj13OEtV6r6BWN10Cc/rwEl9rOMQy1fIYFGbTZk9Mzm5iEYOubYFTKdOPPa/LckpvccP3WLSUnpgPOkIAVb1CnJEGP9xKHXWE8VDpgowekt5PzD+5CDSG8gqLrALaHvdhCP7hnHkQ1Jcyga7OL3YwGgNR/UUY1yHBOvmYouxdbatBRzdRwF84CBrq7+NpQZN91vR3s9HWOifw3wYUyOUE7St4uh+Y6x5xHzALCeaCNo2q8AI7OoZJbJHcSLKDJp+cepXIhb5nATXMcHMKAg0zedUc0buATl1kjLBIOQLmlqqn08RXxAic+PxRYyL5XLS+4rJnhD/+hXzIsraGYhV8j0C00U+kx7yxd937P3BBprqu5fw10dY04Mnn748exKJMRO0oVhA16l3h40u8ef3L5HYqO2DetXTgLGQD1CVFajDOCIi4j02a6HDkb+NGvRR3ZA4Z0OwlcQtd5Hm3pRSO2GOWvKKiLNRNXlSoq7kLsi5arjVCniEuXt3pU68Thxn/T9vEMGVqpOPWinysVTUgrfDIdVetVKygFIeGTxhDm6SwYEUmIU8AZpxUgN7mnqnIL8EHqfPAPKmflDy8syGwSZe3n4wSAJTUfd36ibXWwJPAtiKGINnANo4pHKTdzrqLrxT9PqAUD9D7ywIHUgqgu2omzF5qDR0eWXB1WkDb7W4XneJw1iGPFLIu9c2J9dU+DkJOCunP4A2EGu/1wn2UN+/RoNYH2G+9PIRPBGEnnnZXom4irA+lSAeArnRiHF1SOIe5DklGNyK7kCV6+2r+8qkYX2C5iZ2yI6DG9BcgxIvLXyYBtNbpAASZDllAj3a130WGBWMpAIpkNpyEwTVrnmh3Ja1xYoVG3atFgqtVl7fC2R/9vj4EFz2kKojeaL+VW/FrhTH/NNnFBP0rZExBq/pfMabVeKyvFFIKcxGgNIYpr6asbFdAh9/XlxRBmPaG2cMDdR6tjACJDexONLjXU9ht8vgG3sK1NoN2u27p1bTgFkQVaAK9Btutysg/jA8K6+AQuP8NG+ErqaNAoOz3ZNBORpMN5YWbTWRKvfvcV0erwKbt6bBvvz4YPrLUVNCBQzKxtPg48/pkBrkswWRd2tGCWQwdY3CIki9FBoszfOFa8R1z1fEzFecNlC9Iq8C8YfHvAbkR1ZzH3U6VRaveJN5AqSiQX6yuJVWRrq5RiWgmwJG09bI7iwtL9QtQLwFG5QYIN54XgbZKSCf1QaxsiPDYkPl/tbBYVfi3UEm3Z3AWwfnTkDmjbUEFuddVUUWylrYKtg8K7LU7cszLIEXpyOr1arILzEGj/HnQswUmgyZeimNnpZmTHjIDeRB4WMYZoVx4ciLwqdMypChQroUwmOlq5Ahw6QpZuP2HxxXd11eM9wcAAAAAElFTkSuQmCC";
  if ($type) echo $str;
  else return $str;
}

/* 查询文章浏览量 */
function _getViews($item, $type = true)
{
  $db = Typecho_Db::get();
  $result = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $item->cid))['views'];
  if ($type) echo number_format($result);
  else return number_format($result);
}

/* 查询文章点赞量 */
function _getAgree($item, $type = true)
{
  $db = Typecho_Db::get();
  $result = $db->fetchRow($db->select('agree')->from('table.contents')->where('cid = ?', $item->cid))['agree'];
  if ($type) echo number_format($result);
  else return number_format($result);
}

/* 页面开始计时 */
function _startCountTime()
{
  global $timeStart;
  $mTime     = explode(' ', microtime());
  $timeStart = $mTime[1] + $mTime[0];
  return true;
}

/* 页面结束计时 */
function _endCountTime($precision = 3)
{
  global $timeStart, $timeEnd;
  $mTime     = explode(' ', microtime());
  $timeEnd   = $mTime[1] + $mTime[0];
  $timeTotal = number_format($timeEnd - $timeStart, $precision);
  echo $timeTotal < 1 ? $timeTotal * 1000 . 'ms' : $timeTotal . 's';
}


/* 通过邮箱生成头像地址 */
function _getAvatarByMail($mail)
{
  $gravatarsUrl = Helper::options()->JCustomAvatarSource ? Helper::options()->JCustomAvatarSource : 'https://gravatar.helingqi.com/wavatar/';
  $mailLower = strtolower($mail);
  $md5MailLower = md5($mailLower);
  $qqMail = str_replace('@qq.com', '', $mailLower);
  if (strstr($mailLower, "qq.com") && is_numeric($qqMail) && strlen($qqMail) < 11 && strlen($qqMail) > 4) {
    echo 'https://thirdqq.qlogo.cn/g?b=qq&nk=' . $qqMail . '&s=100';
  } else {
    echo $gravatarsUrl . $md5MailLower . '?d=mm';
  }
};

/* 获取侧边栏随机一言 */
function _getAsideAuthorMotto()
{
  $JMottoRandom = explode("\r\n", Helper::options()->JAside_Author_Motto);
  echo $JMottoRandom[array_rand($JMottoRandom, 1)];
}

/* 获取文章摘要 */
function _getAbstract($item, $type = true)
{
  $abstract = "";
  if ($item->password) {
    $abstract = "加密文章，请前往内页查看详情";
  } else {
    if ($item->fields->abstract) {
      $abstract = $item->fields->abstract;
    } else {
      $abstract = strip_tags($item->excerpt);
      if (strpos($abstract, '{hide') !== false) {
        $abstract = preg_replace('/{hide[^}]*}([\s\S]*?){\/hide}/', '隐藏内容，请前往内页查看详情', $abstract);
      }
    }
  }
  if ($abstract === '') $abstract = "暂无简介";
  if ($type) echo $abstract;
  else return $abstract;
}

/* 获取列表缩略图 */
function _getThumbnails($item)
{
  $result = [];
  $pattern = '/\<img.*?src\=\"(.*?)\"[^>]*>/i';
  $patternMD = '/\!\[.*?\]\((http(s)?:\/\/.*?(jpg|jpeg|gif|png|webp))/i';
  $patternMDfoot = '/\[.*?\]:\s*(http(s)?:\/\/.*?(jpg|jpeg|gif|png|webp))/i';
  /* 如果填写了自定义缩略图，则优先显示填写的缩略图 */
  if ($item->fields->thumb) {
    $fields_thumb_arr = explode("\r\n", $item->fields->thumb);
    foreach ($fields_thumb_arr as $list) $result[] = $list;
  }
  /* 如果匹配到正则，则继续补充匹配到的图片 */
  if (preg_match_all($pattern, $item->content, $thumbUrl)) {
    foreach ($thumbUrl[1] as $list) $result[] = $list;
  }
  if (preg_match_all($patternMD, $item->content, $thumbUrl)) {
    foreach ($thumbUrl[1] as $list) $result[] = $list;
  }
  if (preg_match_all($patternMDfoot, $item->content, $thumbUrl)) {
    foreach ($thumbUrl[1] as $list) $result[] = $list;
  }
  /* 如果上面的数量不足3个，则直接补充3个随即图进去 */
  if (sizeof($result) < 3) {
    $custom_thumbnail = Helper::options()->JThumbnail;
    /* 将for循环放里面，减少一次if判断 */
    if ($custom_thumbnail) {
      $custom_thumbnail_arr = explode("\r\n", $custom_thumbnail);
      for ($i = 0; $i < 3; $i++) {
        $result[] = $custom_thumbnail_arr[array_rand($custom_thumbnail_arr, 1)] . "?key=" . mt_rand(0, 1000000);
      }
    } else {
      for ($i = 0; $i < 3; $i++) {
        $result[] = _getAssets('assets/thumb/' . rand(1, 42) . '.jpg', false);
      }
    }
  }
  return $result;
}



/* 获取父级评论 */
function _getParentReply($parent)
{
  if ($parent !== "0") {
    $db = Typecho_Db::get();
    $commentInfo = $db->fetchRow($db->select('author')->from('table.comments')->where('coid = ?', $parent));
    $parentAuthor = is_array($commentInfo) && isset($commentInfo['author']) ? $commentInfo['author'] : '';
    if ($parentAuthor === '') return;
    echo '<div class="parent"><span style="vertical-align: 1px;">@</span> ' . $parentAuthor . '</div>';
  }
}

/* 获取侧边栏博主卡下方的随机文章
   注意：旧写法用 MySQL 专有的 RAND()/floor() 拼 SQL 取随机，
   SQLite 里没有 RAND 函数，一打开这个开关首页直接 500。
   现在改成「查询构造器取 cid 列表 → PHP 里打乱 → 取前 N 条 → 回查」，
   MySQL / SQLite / PostgreSQL 都能跑；任何一步出错都只让这块不显示，不影响整页。 */
function _getAsideAuthorNav()
{
  $nav = Helper::options()->JAside_Author_Nav;
  if (!$nav || 'off' === $nav) {
    return;
  }
  $limit = (int) $nav;
  if ($limit <= 0) {
    return;
  }

  $db = Typecho_Db::get();

  /* 第一步：拿出所有可展示文章（已发布、非加密）的 cid */
  $cids = array();
  try {
    $rows = $db->fetchAll(
      $db->select('cid')->from('table.contents')
        ->where('type = ?', 'post')
        ->where('status = ?', 'publish')
        ->where('(table.contents.password IS NULL OR table.contents.password = ?)', '')
    );
    foreach ($rows as $row) {
      $cids[] = (int) $row['cid'];
    }
  } catch (Exception $e) {
    error_log('[Duoyuan] 随机文章取列表失败：' . $e->getMessage());
    return;
  }
  if (!$cids) {
    return;
  }

  /* 第二步：打乱后取前 N 条（随机放在 PHP 侧，不依赖数据库方言） */
  shuffle($cids);
  $cids = array_slice($cids, 0, $limit);

  /* 第三步：按打乱后的顺序回查并输出 */
  $contents = Typecho_Widget::widget('Widget_Abstract_Contents');
  foreach ($cids as $cid) {
    try {
      $row = $db->fetchRow($db->select()->from('table.contents')->where('table.contents.cid = ?', $cid));
      if (!$row) {
        continue;
      }
      $item = $contents->push($row);
    } catch (Exception $e) {
      error_log('[Duoyuan] 随机文章渲染失败（cid ' . $cid . '）：' . $e->getMessage());
      continue;
    }
    $title = htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8');
    $permalink = htmlspecialchars($item['permalink'], ENT_QUOTES, 'UTF-8');
    echo "
						<li class='item'>
							<a class='link' href='{$permalink}' title='{$title}'>{$title}</a>
							<svg class='icon' viewBox='0 0 1024 1024' xmlns='http://www.w3.org/2000/svg' width='16' height='16'><path d='M448.12 320.331a30.118 30.118 0 0 1-42.616-42.586L552.568 130.68a213.685 213.685 0 0 1 302.2 0l38.552 38.551a213.685 213.685 0 0 1 0 302.2L746.255 618.497a30.118 30.118 0 0 1-42.586-42.616l147.034-147.035a153.45 153.45 0 0 0 0-217.028l-38.55-38.55a153.45 153.45 0 0 0-216.998 0L448.12 320.33zM575.88 703.67a30.118 30.118 0 0 1 42.616 42.586L471.432 893.32a213.685 213.685 0 0 1-302.2 0l-38.552-38.551a213.685 213.685 0 0 1 0-302.2l147.065-147.065a30.118 30.118 0 0 1 42.586 42.616L173.297 595.125a153.45 153.45 0 0 0 0 217.027l38.55 38.551a153.45 153.45 0 0 0 216.998 0L575.88 703.64zm-234.256-63.88L639.79 341.624a30.118 30.118 0 0 1 42.587 42.587L384.21 682.376a30.118 30.118 0 0 1-42.587-42.587z'/></svg>
						</li>
					";
  }
}

function _curl($url)
{
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 3000);
  curl_setopt($ch, CURLOPT_TIMEOUT_MS, 3000);
  if (strpos($url, 'https') !== false) {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
  }
  curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.190 Safari/537.36');
  $result = curl_exec($ch);
  curl_close($ch);
  return $result;
}

/* 判断敏感词是否在字符串内 */
function _checkSensitiveWords($words_str, $str)
{
  $words = explode("||", $words_str);
  if (empty($words)) {
    return false;
  }
  foreach ($words as $word) {
    if (false !== strpos($str, trim($word))) {
      return true;
    }
  }
  return false;
}

/* 多元主题：兜底补齐 views / agree 字段（首次启用、尚未打开设置页时也不会因缺字段而报错） */
function _ensureMultiColumns()
{
  static $checked = false;
  if ($checked) return;
  $checked = true;

  try {
    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();

    if (_multiColumnsReady($db)) return;

    /* 字段缺失：逐个尝试补列，已存在时数据库会报错，忽略即可 */
    foreach (array('views', 'agree') as $column) {
      try {
        $db->query('ALTER TABLE `' . $prefix . 'contents` ADD `' . $column . '` INT DEFAULT 0');
      } catch (Throwable $e) {
      }
    }
  } catch (Throwable $e) {
  }
}

/* 多元主题：探测 contents 表是否已具备 views / agree 字段 */
function _multiColumnsReady($db)
{
  /* 有数据时直接看取回的字段（最可靠，且不依赖数据库方言） */
  try {
    $row = $db->fetchRow($db->select()->from('table.contents')->page(1, 1));
  } catch (Throwable $e) {
    return false;
  }

  if (is_array($row) && $row) {
    return array_key_exists('views', $row) && array_key_exists('agree', $row);
  }

  /* 空表时看不到字段，按数据库类型直接读表结构
     （注意：SQLite 会把不存在的 "列名" 当字符串返回而不报错，所以不能靠试查字段来判断） */
  $prefix = $db->getPrefix();
  $adapter = method_exists($db, 'getAdapterName') ? strtolower((string) $db->getAdapterName()) : '';

  try {
    if (false !== strpos($adapter, 'sqlite')) {
      $names = array();
      foreach ($db->fetchAll('PRAGMA table_info(`' . $prefix . 'contents`)') as $column) {
        $names[] = strtolower($column['name']);
      }
      return in_array('views', $names, true) && in_array('agree', $names, true);
    }

    if (false !== strpos($adapter, 'mysql')) {
      $names = array();
      foreach ($db->fetchAll('SHOW COLUMNS FROM `' . $prefix . 'contents`') as $column) {
        $names[] = strtolower($column['Field']);
      }
      return in_array('views', $names, true) && in_array('agree', $names, true);
    }

    if (false !== strpos($adapter, 'pgsql')) {
      $names = array();
      $rows = $db->fetchAll("SELECT column_name FROM information_schema.columns WHERE table_name = '"
        . $prefix . "contents'");
      foreach ($rows as $column) {
        $names[] = strtolower($column['column_name']);
      }
      return in_array('views', $names, true) && in_array('agree', $names, true);
    }
  } catch (Throwable $e) {
    return false;
  }

  /* 未知类型：返回 false 让上层尝试补列（重复列会报错并被忽略） */
  return false;
}

/* 兼容 Typecho 1.3：页面栈不再附带 permalink，这里统一用「站点入口地址 + 路由」生成完整地址
   （注意 Router::url 不传前缀只会得到 /4.html 这种站根相对地址，二级目录或未开伪静态时会 404） */
function _getPageUrl($item)
{
  $index = rtrim(Helper::options()->index, '/');
  $slug = '';
  $permalink = '';

  if (is_array($item)) {
    $slug = isset($item['slug']) ? (string) $item['slug'] : '';
    $permalink = isset($item['permalink']) ? (string) $item['permalink'] : '';
  } else {
    try {
      $slug = (string) $item->slug;
    } catch (Throwable $e) {
    }
    try {
      $permalink = (string) $item->permalink;
    } catch (Throwable $e) {
    }
  }

  /* 已经是带域名的完整地址，直接用 */
  if (preg_match('#^(https?:)?//#i', $permalink)) return $permalink;

  if ($slug !== '') {
    try {
      $router = class_exists('\Typecho\Router') ? '\Typecho\Router' : 'Typecho_Router';
      $url = call_user_func(array($router, 'url'), 'page', array('slug' => $slug), $index);
      if ($url && $url !== '#') return $url;
    } catch (Throwable $e) {
    }
    return $index . '/' . rawurlencode($slug) . '.html';
  }

  if ($permalink !== '') return $index . '/' . ltrim($permalink, '/');

  return $index . '/';
}

/* ---------------- 纪念日全站变灰 ---------------- */

/* 内置纪念日（MM-DD）：烈士纪念日、国家公祭日、抗战胜利纪念日、九一八事变、七七事变 + 清明 */
function _memorialDates()
{
  $dates = array('09-30', '12-13', '09-03', '09-18', '07-07');
  $qingming = _qingmingDate((int) date('Y'));
  if ($qingming !== '') $dates[] = $qingming;
  return $dates;
}

/* 计算某年的清明节日期（21 世纪通用公式，返回形如 04-05） */
function _qingmingDate($year)
{
  $year = (int) $year;
  if ($year < 2000 || $year > 2099) return '';
  $y = $year % 100;
  $day = (int) ($y * 0.2422 + 4.81) - (int) ($y / 4);
  if ($day < 1 || $day > 31) return '';
  return '04-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
}

/* 判断指定日期是否命纪念日；$extra 为后台追加的自定义日期（逗号分隔 MM-DD） */
function _memorialDayMatch($today, $extra = '')
{
  $dates = _memorialDates();

  $extra = trim((string) $extra);
  if ($extra !== '') {
    foreach (preg_split('/[,，、;；\s]+/u', $extra) as $item) {
      $item = trim($item);
      if ($item === '') continue;
      if (preg_match('/^(\d{1,2})[-.\/](\d{1,2})$/', $item, $m)) {
        $month = (int) $m[1];
        $day = (int) $m[2];
        if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
          $dates[] = str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
        }
      }
    }
  }

  return in_array($today, $dates, true);
}

/* 站点当前是否需要全站变灰（后台「全局设置 → 纪念日全站变灰」开启且今天命纪念日） */
function _isMemorialDay()
{
  if (_getMultiOption('JDY_GrayMode', 'off') !== 'on') return false;
  return _memorialDayMatch(date('m-d'), (string) _getMultiOption('JDY_GrayDates', ''));
}

/* 在 <html> 标签上输出变灰标记类 */
function _grayHtmlAttr()
{
  if (_isMemorialDay()) echo ' class="duy-gray"';
}

/* 打赏收款码内置默认：assets/img/reward/ 下的 wechat.png / alipay.png
 * 主题设置里留空时回落到这里，输出 data URI，避免站点地址配错导致 404 */
function _rewardDefaultQR($which = 'wechat')
{
  static $cache = array();
  $which = ($which === 'alipay') ? 'alipay' : 'wechat';
  if (isset($cache[$which])) return $cache[$which];
  $file = __DIR__ . '/../assets/img/reward/' . $which . '.png';
  if (!is_file($file) || !is_readable($file)) {
    $cache[$which] = '';
    return '';
  }
  $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
  $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : (($ext === 'gif') ? 'image/gif' : 'image/png');
  $cache[$which] = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
  return $cache[$which];
}

/* --------------------------------------------------
   侧边栏仓库卡片：解析地址 + 拉取 Star / Fork（带缓存与兜底）
   支持 owner/repo、完整 GitHub / Gitee 链接
   -------------------------------------------------- */
function _duyRepoParse($raw)
{
  $raw = trim((string) $raw);
  if ($raw === '') return NULL;
  $host = 'github.com';
  $path = $raw;
  if (preg_match('#^https?://#i', $raw) || preg_match('#^(www\.)?(github|gitee)\.com/#i', $raw)) {
    if (!preg_match('#^https?://#i', $raw)) $raw = 'https://' . $raw;
    $parts = parse_url($raw);
    if (!$parts || empty($parts['host'])) return NULL;
    $host = strtolower($parts['host']);
    $host = preg_replace('#^www\.#', '', $host);
    $path = isset($parts['path']) ? $parts['path'] : '';
  }
  $path = trim($path, '/');
  $path = preg_replace('#\.git$#i', '', $path);
  $segs = array_values(array_filter(explode('/', $path), 'strlen'));
  if (count($segs) < 2) return NULL;
  $owner = $segs[0];
  $repo = $segs[1];
  $isGitee = (strpos($host, 'gitee') !== false);
  return array(
    'owner' => $owner,
    'repo' => $repo,
    'host' => $isGitee ? 'gitee' : 'github',
    'url' => ($isGitee ? 'https://gitee.com/' : 'https://github.com/') . $owner . '/' . $repo,
    'api' => $isGitee
      ? 'https://gitee.com/api/v5/repos/' . $owner . '/' . $repo
      : 'https://api.github.com/repos/' . $owner . '/' . $repo,
  );
}

/* 把 12463 格式化成 12.5k */
function _duyRepoNum($num)
{
  $num = (int) $num;
  if ($num >= 1000) {
    $short = rtrim(rtrim(number_format($num / 1000, 1, '.', ''), '0'), '.');
    return $short . 'k';
  }
  return (string) $num;
}

/* 拉取仓库信息：6 小时文件缓存，失败静默返回 NULL */
function _duyRepoFetch($parsed)
{
  if (!$parsed) return NULL;
  $cacheFile = sys_get_temp_dir() . '/duy_repo_' . md5($parsed['host'] . '/' . $parsed['owner'] . '/' . $parsed['repo']) . '.json';
  $ttl = 6 * 3600;
  if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
    $cached = json_decode((string) @file_get_contents($cacheFile), true);
    if (is_array($cached)) return $cached;
  }
  $data = NULL;
  if (function_exists('curl_init')) {
    $ch = curl_init($parsed['api']);
    curl_setopt_array($ch, array(
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 4,
      CURLOPT_CONNECTTIMEOUT => 3,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_SSL_VERIFYPEER => false,
      CURLOPT_SSL_VERIFYHOST => false,
      CURLOPT_USERAGENT => 'Duoyuan-Theme',
      CURLOPT_HTTPHEADER => array('Accept: application/json'),
    ));
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body !== false && $code === 200) $data = json_decode($body, true);
  } elseif (ini_get('allow_url_fopen')) {
    $ctx = stream_context_create(array('http' => array('timeout' => 4, 'header' => "User-Agent: Duoyuan-Theme\r\nAccept: application/json\r\n"), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
    $body = @file_get_contents($parsed['api'], false, $ctx);
    if ($body !== false) $data = json_decode($body, true);
  }
  if (!is_array($data) || empty($data['full_name'])) return NULL;
  $result = array(
    'name' => isset($data['name']) ? $data['name'] : $parsed['repo'],
    'full_name' => $data['full_name'],
    'desc' => isset($data['description']) ? (string) $data['description'] : '',
    'lang' => isset($data['language']) ? (string) $data['language'] : '',
    'stars' => isset($data['stargazers_count']) ? (int) $data['stargazers_count'] : 0,
    'forks' => isset($data['forks_count']) ? (int) $data['forks_count'] : 0,
    'updated' => isset($data['pushed_at']) ? (string) $data['pushed_at'] : '',
  );
  @file_put_contents($cacheFile, json_encode($result));
  return $result;
}

/* --------------------------------------------------
   电视台 · 直播代理（同源播放）

   公开源的毛病不只是通不通：很多源站不回 Access-Control-Allow-Origin，
   hls.js 用 XHR 拉清单和切片时浏览器直接拒掉；还有的是 http 页面嵌 https 源、
   要求 Referer 才能播。所以统一让本站代理一次：
   - 前端把源地址编码成 ?duy_hls=<base64url> 交给当前页面
   - 代理取回 m3u8 后把里面每条地址改写回本站的 ?duy_hls=…，再吐给播放器
   - 切片（.ts/.m4s/.key）原样转发，Range 也原样转发
   - 只放行公网 http/https，内网地址一律拒绝，避免被当成内网代理用
   -------------------------------------------------- */

/* 源地址 → 代理参数 */
function _duyHlsProxyUrl($url)
{
  $b64 = rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
  return '?duy_hls=' . $b64;
}

/* 代理参数 → 源地址 */
function _duyHlsDecode($value)
{
  $v = strtr((string) $value, '-_', '+/');
  $pad = strlen($v) % 4;
  if ($pad) $v .= str_repeat('=', 4 - $pad);
  $url = @base64_decode($v, true);
  return is_string($url) ? $url : '';
}

/* 相对地址按清单地址补全 */
function _duyHlsAbsolute($base, $rel)
{
  $rel = trim($rel);
  if ($rel === '') return '';
  if (preg_match('#^https?://#i', $rel)) return $rel;
  $p = @parse_url($base);
  if (!$p || empty($p['scheme']) || empty($p['host'])) return '';
  $root = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
  if (substr($rel, 0, 2) === '//') return $p['scheme'] . ':' . $rel;
  if ($rel[0] === '/') return $root . $rel;

  $dir = isset($p['path']) ? $p['path'] : '/';
  $dir = substr($dir, 0, strrpos($dir, '/') + 1);
  if ($dir === '') $dir = '/';
  $path = $dir . $rel;
  /* 消掉 ./ 和 ../ */
  $out = array();
  foreach (explode('/', $path) as $seg) {
    if ($seg === '' && !$out) { $out[] = ''; continue; }
    if ($seg === '.' || $seg === '') continue;
    if ($seg === '..') { if (count($out) > 1) array_pop($out); continue; }
    $out[] = $seg;
  }
  return $root . '/' . implode('/', array_filter($out, 'strlen'));
}

/* 只允许公网 http/https */
function _duyHlsAllowed($url)
{
  if (!preg_match('#^https?://([^/:]+)#i', $url, $m)) return false;
  $host = strtolower($m[1]);
  if ($host === 'localhost' || substr($host, -6) === '.local') return false;
  if (filter_var($host, FILTER_VALIDATE_IP)) {
    if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
    return true;
  }
  return (bool) preg_match('/^[a-z0-9.-]+$/i', $host);
}

/* m3u8 原文 → 所有地址改写成代理地址 */
function _duyHlsRewrite($body, $base)
{
  $out = array();
  foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
    $t = trim($line);
    if ($t === '') { $out[] = ''; continue; }
    if ($t[0] === '#') {
      /* 密钥、初始化段、字幕轨这些写在属性里 */
      $out[] = preg_replace_callback('/URI="([^"]+)"/i', function ($m) use ($base) {
        $abs = _duyHlsAbsolute($base, $m[1]);
        return $abs === '' ? $m[0] : 'URI="' . _duyHlsProxyUrl($abs) . '"';
      }, $t);
      continue;
    }
    $abs = _duyHlsAbsolute($base, $t);
    $out[] = $abs === '' ? $t : _duyHlsProxyUrl($abs);
  }
  return implode("\n", $out) . "\n";
}

/* 真正干活：被 themeInit 调起来，一进页面就判断有没有代理请求 */
function _duyHlsProxy()
{
  if (!isset($_GET['duy_hls'])) return false;
  $url = _duyHlsDecode($_GET['duy_hls']);
  if ($url === '' || !_duyHlsAllowed($url)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'bad url';
    exit;
  }
  if (!function_exists('curl_init')) {
    http_response_code(501);
    exit;
  }

  /* 只有 m3u8 清单需要整份读进来改写；切片一律边收边吐，不能先存内存 */
  $isList = (bool) preg_match('/\.m3u8(\?|$)/i', $url);

  while (ob_get_level() > 0) @ob_end_clean();
  header('Access-Control-Allow-Origin: *');
  header('Cache-Control: no-store, no-cache, must-revalidate');
  header('X-Robots-Tag: noindex');
  if ($isList) header('Content-Type: application/vnd.apple.mpegurl');

  $range = isset($_SERVER['HTTP_RANGE']) ? (string) $_SERVER['HTTP_RANGE'] : '';
  $head = array();
  $body = '';
  $started = false;

  $ch = curl_init($url);
  $opts = array(
    CURLOPT_TIMEOUT => 60,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER => array(
      'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 Safari/537.36',
      'Accept: */*',
    ),
    CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$head) {
      $head[] = trim($line);
      return strlen($line);
    },
  );
  if ($range !== '') $opts[CURLOPT_RANGE] = str_replace('bytes=', '', $range);

  if ($isList) {
    $opts[CURLOPT_RETURNTRANSFER] = true;
  } else {
    /* 边收边发：直播切片几 MB，攒在内存里会让播放器一直转圈 */
    $opts[CURLOPT_WRITEFUNCTION] = function ($ch, $chunk) use (&$started, &$head, &$body) {
      if (!$started) {
        $type = '';
        foreach ($head as $h) {
          if (stripos($h, 'content-type:') === 0) $type = trim(substr($h, 13));
        }
        header('Content-Type: ' . ($type !== '' ? $type : 'video/mp2t'));
        $started = true;
      }
      /* 顺手把前一小段留出来，判断是不是误当切片的 m3u8 */
      if (strlen($body) < 64) $body .= $chunk;
      echo $chunk;
      @flush();
      return strlen($chunk);
    };
  }

  curl_setopt_array($ch, $opts);
  $resp = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $eff = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
  $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
  curl_close($ch);

  if ($code < 200 || $code >= 400) {
    if (!$started) http_response_code($code > 0 ? $code : 502);
    exit;
  }

  if ($isList) {
    $text = (string) $resp;
    if (strpos(ltrim(substr($text, 0, 64)), '#EXTM3U') === false) {
      http_response_code(502);
      exit;
    }
    echo _duyHlsRewrite($text, $eff !== '' ? $eff : $url);
    exit;
  }

  /* 没扩展名但其实是清单（有些源就是这样），开头没吐过东西还能补救 */
  if (!$started) {
    if (strpos(ltrim(substr($body, 0, 64)), '#EXTM3U') === 0) {
      header('Content-Type: application/vnd.apple.mpegurl');
      echo _duyHlsRewrite((string) $body, $eff !== '' ? $eff : $url);
    } else {
      header('Content-Type: ' . ($type !== '' ? $type : 'video/mp2t'));
      echo $body;
    }
  }
  exit;
}

/* --------------------------------------------------
   电视台 · 直播源（主源 autom3u.com + 备用源 vbskycn/iptv）

   - 频道全部来自公开源，页面正文不用再填任何播放地址
   - 主源：autom3u.com 的中国订阅 cn.m3u，缓存 usr/uploads/duy_iptv_main.m3u8（6 小时）
   - 央视补齐：autom3u 的频道目录页（/zh/channels）里的 CCTV 源离线抓好、验活后内置在主题里，
     见 _duyIptvCctvRaw()，跟着版本发布，不额外联网、不依赖任何第三方仓库
   - 备用源：vbskycn/iptv 的 tv/iptv4.m3u（频道最多，补地方台/卫视），缓存 usr/uploads/duy_iptv_backup.m3u8（12 小时）
   - 合并顺序：央视内置 → autom3u → vbskycn；同一直播频道最多留 4 条线路，主源优先，备用源补在前面几条都不通的时候
   - 主源慢、限速、抓不到都不影响页面：有旧缓存先发旧的，回源丢到响应结束之后
   -------------------------------------------------- */

/* 主源候选地址（autom3u 中国订阅，同一个订阅的两条导出方式） */
function _duyIptvCandidates()
{
  return array(
    'https://a.autom3u.com/playlist/country/cn.m3u',
    'https://a.autom3u.com/playlist/country/cn.m3u?download=1',
  );
}

/* 备用源候选地址（vbskycn/iptv，repo 多线路，谁连通用谁） */
function _duyIptvBackupCandidates()
{
  $path = 'vbskycn/iptv@master/tv/iptv4.m3u';
  return array(
    'https://gcore.jsdelivr.net/gh/' . $path,
    'https://fastly.jsdelivr.net/gh/' . $path,
    'https://cdn.jsdelivr.net/gh/' . $path,
    'https://raw.githubusercontent.com/vbskycn/iptv/master/tv/iptv4.m3u',
  );
}

/* 内置央视源：autom3u 频道目录里 CCTV 各台的源，离线验活后随主题发布
   （每条都实测能取到切片才算留下，最多 3 条；CCTV17 在源站已无可用地址，暂缺） */
function _duyIptvCctvRaw()
{
  static $raw = NULL;
  if ($raw !== NULL) return $raw;

  $list = array(
    'CCTV1' => array('http://120.40.39.246:352/newlive/live/hls/1/live.m3u8', 'http://183.11.239.36:808/hls/19/index.m3u8', 'http://120.198.95.220:9901/tsfile/live/1015_1.m3u8?key=txiptv&playlive=1&down=1'),
    'CCTV2' => array('http://112.123.243.37:50085/tsfile/live/0002_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://183.11.239.36:808/hls/20/index.m3u8', 'http://120.198.95.220:9901/tsfile/live/1016_1.m3u8?key=txiptv&playlive=1&down=1'),
    'CCTV3' => array('http://112.46.85.60:8009/hls/3/index.m3u8', 'http://112.123.243.37:50085/tsfile/live/0003_1.m3u8?key=txiptv&playlive=0&authid=0', 'https://piccpndali.v.myalicdn.com/audio/cctv3_2.m3u8'),
    'CCTV4' => array('http://112.46.85.60:8009/hls/4/index.m3u8', 'http://www.cdnstv.com:6398/hls/4/index.m3u8', 'http://120.198.95.220:9901/tsfile/live/1018_1.m3u8?key=txiptv&playlive=1&down=1'),
    'CCTV5' => array('http://120.76.248.139/live/bfgd/4200000246.m3u8', 'http://112.46.85.60:8009/hls/503/index.m3u8'),
    'CCTV5+' => array('http://223.78.65.165:9901/tsfile/live/0006_1.m3u8?key=txiptv&playlive=1&authid=0', 'http://cssbyd.imwork.net:8082/hls/6/index.m3u8', 'http://183.129.255.66:8480/hls/6/index.m3u8'),
    'CCTV6' => array('http://61.136.172.236:9901/tsfile/live/0006_1.m3u8', 'http://183.11.239.36:808/hls/94/index.m3u8'),
    'CCTV7' => array('http://112.46.85.60:8009/hls/504/index.m3u8', 'http://120.198.95.220:9901/tsfile/live/1022_1.m3u8?key=txiptv&playlive=1&down=1', 'http://183.11.239.36:808/hls/25/index.m3u8'),
    'CCTV8' => array('http://112.46.85.60:8009/hls/8/index.m3u8', 'http://112.123.243.37:50085/tsfile/live/0009_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://124.165.251.82:85/tsfile/live/0008_1.m3u8?key=txiptv&playlive=1&authid=0'),
    'CCTV9' => array('http://112.46.85.60:8009/hls/509/index.m3u8', 'http://112.123.243.37:50085/tsfile/live/0010_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://113.25.252.226:9901/tsfile/live/1013_1.m3u8?key=txiptv&playlive=1&authid=0'),
    'CCTV10' => array('https://cdn4.skygo.mn/live/disk1/CCTV-10/HLSv3-FTA/CCTV-10.m3u8'),
    'CCTV11' => array('http://112.123.243.37:50085/tsfile/live/0012_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://183.11.239.36:808/hls/29/index.m3u8', 'http://61.136.172.236:9901/tsfile/live/0011_1.m3u8'),
    'CCTV12' => array('http://112.46.85.60:8009/hls/507/index.m3u8', 'http://112.123.243.37:50085/tsfile/live/0013_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://183.11.239.36:808/hls/30/index.m3u8'),
    'CCTV13' => array('http://112.123.243.37:50085/tsfile/live/0014_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://ali-m-l.cztv.com/channels/lantian/channel21/1080p.m3u8', 'http://183.11.239.36:808/hls/31/index.m3u8'),
    'CCTV14' => array('https://event.pull.hebtv.com/jishi/cp2.m3u8', 'http://61.136.172.236:9901/tsfile/live/0014_1.m3u8?key=txiptv&playlive=1&authid=0', 'http://112.123.243.37:50085/tsfile/live/0015_1.m3u8?key=txiptv&playlive=0&authid=0'),
    'CCTV15' => array('http://222.134.245.16:9901/tsfile/live/0015_1.m3u8', 'http://112.123.243.37:50085/tsfile/live/0016_1.m3u8?key=txiptv&playlive=0&authid=0', 'http://63.141.224.162:82/live/cctv15md.m3u8?jsbt=1798252216&jsbk=47424d7396e6450e643c81b66a921433&from=zbdq5'),
    'CCTV16' => array('http://gmxw.7766.org:808/hls/169/index.m3u8', 'http://221.226.51.220:50081/newlive/live/hls/1/live.m3u8', 'https://piccpndali.v.myalicdn.com/audio/cctv16_2.m3u8'),
  );

  $lines = array('#EXTM3U');
  foreach ($list as $name => $urls) {
    foreach ($urls as $url) {
      $lines[] = '#EXTINF:-1 tvg-name="' . $name . '" group-title="央视频道", ' . $name;
      $lines[] = $url;
    }
  }
  return $raw = implode("\n", $lines) . "\n";
}

/* 缓存文件：优先站点 usr/uploads，没权限就退回系统临时目录
   主源（autom3u）、备用源（vbskycn）各一个文件，文件名带源标识
   换源之后不会读到上一套源的旧内容 */
function _duyIptvCacheFile($kind = 'main')
{
  $name = ($kind === 'backup') ? 'duy_iptv_vb.m3u8' : 'duy_iptv_a3u.m3u8';
  $dirs = array(
    __TYPECHO_ROOT_DIR__ . '/usr/uploads',
    sys_get_temp_dir(),
  );
  foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $file = rtrim($dir, '/\\') . '/' . $name;
    if (is_file($file) || is_writable($dir)) return $file;
  }
  return '';
}

/* 按候选地址依次试，返回第一个能用的 m3u 原文；全失败返回空串 */
function _duyIptvFetch($urls, $timeout = 8)
{
  foreach ((array) $urls as $url) {
    $body = '';
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'Duoyuan-Theme',
      ));
      $body = (string) curl_exec($ch);
      $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      /* 只收完整包：备用源经常发到一半就超时，半截内容直接丢掉 */
      if ($code !== 200 || strpos($body, '#EXTINF') === false) $body = '';
    } elseif (ini_get('allow_url_fopen')) {
      $ctx = stream_context_create(array(
        'http' => array('timeout' => $timeout, 'header' => "User-Agent: Duoyuan-Theme\r\n"),
        'ssl' => array('verify_peer' => false, 'verify_peer_name' => false),
      ));
      $tmp = @file_get_contents($url, false, $ctx);
      if ($tmp !== false) $body = (string) $tmp;
    }
    if (strpos($body, '#EXTM3U') !== false) return $body;
  }
  return '';
}

/* 主源：回源下载（autom3u 慢，给足 12 秒；缓存由 _duyIptvRaw 写） */
function _duyIptvDownload()
{
  return _duyIptvFetch(_duyIptvCandidates(), 12);
}

/* 备用源后台补一次（响应结束后执行，超时给足 12 秒） */
function _duyIptvBackupRefresh()
{
  if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
  $body = _duyIptvFetch(_duyIptvBackupCandidates(), 12);
  if ($body === '') return;
  $cache = _duyIptvCacheFile('backup');
  if ($cache !== '') @file_put_contents($cache, $body);
}

/* 备用源原文：12 小时 TTL。vbskycn 一般 1~2 秒就回，缺缓存时同步取一次也没压力；
   取不到就先用旧的，不抛错 */
function _duyIptvBackupRaw($ttl = 43200)
{
  $cache = _duyIptvCacheFile('backup');
  $cached = ($cache !== '' && is_file($cache)) ? (string) @file_get_contents($cache) : '';
  $time = ($cached !== '') ? (int) filemtime($cache) : 0;
  if ($cached !== '' && (time() - $time) < $ttl) return $cached;

  if (function_exists('fastcgi_finish_request')) {
    register_shutdown_function('_duyIptvBackupRefresh');
    return $cached; /* 有旧的先用旧的；连旧的都没有就先空着，下次访问补上 */
  }

  /* 没有 fastcgi_finish_request（CLI / CGI）才同步取一次 */
  $body = _duyIptvFetch(_duyIptvBackupCandidates(), 12);
  if ($body !== '' && $cache !== '') @file_put_contents($cache, $body);
  return ($body !== '') ? $body : $cached;
}

/* 页面响应结束后再去回源，别让访客替我们等 */
function _duyIptvBackgroundRefresh()
{
  if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
  $body = _duyIptvDownload();
  if ($body === '') return;
  $cache = _duyIptvCacheFile();
  if ($cache !== '') @file_put_contents($cache, $body);
}

/* 取一份 m3u 原文：返回 array('raw', 'time', 'stale')；拿不到就 raw 为空串
   主源 autom3u 慢（5~9 秒）还会限速，过期或缺失一律丢给响应结束之后补，
   页面这次直接用旧缓存或内置央视源，绝不替访客等 */
function _duyIptvRaw($ttl = 21600)
{
  $cache = _duyIptvCacheFile();
  $hasCache = ($cache !== '' && is_file($cache));
  $cached = $hasCache ? (string) @file_get_contents($cache) : '';
  $time = $hasCache ? (int) filemtime($cache) : 0;

  if ($cached !== '' && (time() - $time) < $ttl) {
    return array('raw' => $cached, 'time' => $time, 'stale' => false);
  }

  /* 有 fastcgi_finish_request：先结束后台补，这次页面不阻塞 */
  if (function_exists('fastcgi_finish_request')) {
    register_shutdown_function('_duyIptvBackgroundRefresh');
    return array('raw' => $cached, 'time' => $time, 'stale' => true);
  }

  /* CLI / CGI 才同步取一次 */
  $body = _duyIptvDownload();
  if ($body !== '') {
    if ($cache !== '') @file_put_contents($cache, $body);
    return array('raw' => $body, 'time' => time(), 'stale' => false);
  }

  /* 回源失败：有旧缓存就先用着，标记 stale 让模板提示 */
  if ($cached !== '') return array('raw' => $cached, 'time' => $time, 'stale' => true);
  return array('raw' => '', 'time' => 0, 'stale' => true);
}

/* 分组名统一收拢：源里的写法是「央视频道 / 卫视频道 / 地方频道 / 电影频道…」，
   这里收成前台用的短名；返回空串表示这条是垃圾数据（如源里那条「更新时间」占位） */
function _duyIptvGroupName($group)
{
  $group = trim((string) $group);
  if ($group === '') return '其他';
  if (preg_match('/更新|update|公告|notice/iu', $group)) return '';

  $map = array(
    '央视' => '/央视|cctv/i',
    '卫视' => '/卫视|satellite/i',
    '港澳台' => '/港澳|香港|台湾|澳門|澳门/i',
    '地方' => '/地方|城市|本地|local|regional/i',
    '电影' => '/电影|影视|影院|movie|film|cinema/i',
    '纪录' => '/纪录|记录|纪实|documentary/i',
    '少儿' => '/儿童|少儿|卡通|动漫|kid|cartoon/i',
    '春晚' => '/春晚/i',
    '音乐' => '/音乐|music/i',
    '体育' => '/体育|赛事|sport/i',
    '新闻' => '/新闻|资讯|news/i',
    '生活' => '/生活|lifestyle|life/i',
    '旅游' => '/旅游|travel|tour/i',
    '解说' => '/解说/i',
    '数字' => '/数字/i',
    '教育' => '/教育|科教|education/i',
    '国际' => '/国际|海外|international/i',
  );
  foreach ($map as $short => $rex) {
    if (preg_match($rex, $group)) return $short;
  }
  /* 源里没见过的分组：短名（≤4 字）就直接用，长了归「其他」 */
  if (mb_strlen($group, 'UTF-8') <= 4) return $group;
  return '其他';
}

/* 分组在前台的展示顺序（权重小的靠前；没列举到的排在「其他」前面） */
function _duyIptvGroupOrder()
{
  return array(
    '央视' => 1, '卫视' => 2, '港澳台' => 3, '地方' => 4, '电影' => 5, '纪录' => 6,
    '少儿' => 7, '春晚' => 8, '音乐' => 9, '体育' => 10, '新闻' => 11,
    '解说' => 12, '数字' => 13, '教育' => 14, '国际' => 15, '生活' => 16, '旅游' => 17,
    '其他' => 99,
  );
}

/* 频道名归一化：先去掉 (720p)（高清）【HD】这类后缀，再去掉空格/横杠/点等符号并统一大写，
   用于把 CCTV1、CCTV-1、CCTV-1 (720p) 合成同一个频道 */
function _duyIptvNameKey($name)
{
  $key = (string) $name;
  $key = preg_replace('/[\(（\[【][^\)）\]】]*[\)）\]】]/u', '', $key);
  $key = preg_replace('/(高清|超清|标清|蓝光|FHD|HD|SD)/iu', '', $key);
  $key = preg_replace('/[\s\-_·、,，.。]+/u', '', $key);
  return strtoupper((string) $key);
}

/* 解析 m3u：同名频道合并线路；有 response-time 按它排序，没有就按源内顺序 （新的源默认已挑好线路） */
function _duyIptvParse($raw)
{
  $channels = array();
  if (strpos((string) $raw, '#EXTINF') === false) return $channels;

  $curName = '';
  $curGroup = '';
  $curLogo = '';
  $curTime = 0;
  $seq = 0;

  foreach (preg_split('/\r\n|\r|\n/', (string) $raw) as $line) {
    $line = trim($line);
    if ($line === '') continue;

    if (stripos($line, '#EXTINF') === 0) {
      $seq++;
      /* 显示名取最后一个逗号后面的部分，再回退 tvg-name */
      $curName = '';
      $comma = strrpos($line, ',');
      if ($comma !== false) $curName = trim(substr($line, $comma + 1));
      if ($curName === '' && preg_match('/tvg-name="([^"]*)"/i', $line, $m)) $curName = trim($m[1]);

      $curGroup = preg_match('/group-title="([^"]*)"/i', $line, $m) ? $m[1] : '';
      $curLogo = preg_match('/tvg-logo="([^"]*)"/i', $line, $m) ? $m[1] : '';
      /* 源里带 response-time 就按它排；没有就用出现顺序兜底 */
      $curTime = preg_match('/response-time="(\d+)/i', $line, $m) ? (int) $m[1] : (100000 + $seq);
      continue;
    }

    if ($line[0] === '#') continue;
    if ($curName === '') continue;
    /* 源里那条形如「2026-12-26 12:09:12」的更新时间占位、以及「支持作者」这类非频道条目，丢掉 */
    if (preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}/u', $curName)) { $curName = ''; continue; }
    if (preg_match('/^(支持作者|更新时间|公告|捐赠|打赏|广告|推广|赞助|反馈)/u', $curName)) { $curName = ''; continue; }

    $key = _duyIptvNameKey($curName);
    $curGroupName = _duyIptvGroupName($curGroup);
    if ($key === '' || $curGroupName === '') { $curName = ''; continue; }
    if (!isset($channels[$key])) {
      $channels[$key] = array(
        'name' => $curName,
        'group' => $curGroupName,
        'logo' => $curLogo,
        'lines' => array(),
        'names' => array(),
        'groupVotes' => array(),
      );
    }
    if ($channels[$key]['logo'] === '' && $curLogo !== '') $channels[$key]['logo'] = $curLogo;
    /* 同名不同写法（CCTV1 / CCTV-1 / CCTV 1）合并时，用出现最多的那个写法当显示名 */
    if (!isset($channels[$key]['names'][$curName])) $channels[$key]['names'][$curName] = 0;
    $channels[$key]['names'][$curName]++;
    /* 分组也跟着投票，避免某一写法被标成「其他」把央视台甩到列表最后 */
    if (!isset($channels[$key]['groupVotes'][$curGroupName])) $channels[$key]['groupVotes'][$curGroupName] = 0;
    $channels[$key]['groupVotes'][$curGroupName]++;

    $channels[$key]['lines'][] = array('url' => $line, 'time' => $curTime);
    $curName = ''; /* 一行 EXTINF 只配一个地址 */
  }

  $result = array();
  foreach ($channels as $ch) {
    if (empty($ch['lines'])) continue;
    usort($ch['lines'], function ($a, $b) {
      if ($a['time'] === $b['time']) return 0;
      return $a['time'] < $b['time'] ? -1 : 1;
    });
    $ch['lines'] = array_slice($ch['lines'], 0, 4);
    $ch['urls'] = array();
    foreach ($ch['lines'] as $one) $ch['urls'][] = $one['url'];
    unset($ch['lines']);

    /* 显示名取出现最多的写法，同样多就留短一点的（CCTV1 优于 CCTV-1） */
    if (!empty($ch['names'])) {
      $bestName = '';
      $bestCount = -1;
      foreach ($ch['names'] as $nm => $cnt) {
        if ($cnt > $bestCount || ($cnt === $bestCount && mb_strlen($nm, 'UTF-8') < mb_strlen($bestName, 'UTF-8'))) {
          $bestName = $nm;
          $bestCount = $cnt;
        }
      }
      if ($bestName !== '') $ch['name'] = $bestName;
    }

    /* 分组同样取票数最多的那个 */
    if (!empty($ch['groupVotes'])) {
      $bestGroup = '';
      $bestGroupCount = -1;
      foreach ($ch['groupVotes'] as $gn => $gc) {
        if ($gc > $bestGroupCount) {
          $bestGroup = $gn;
          $bestGroupCount = $gc;
        }
      }
      if ($bestGroup !== '') $ch['group'] = $bestGroup;
    }
    unset($ch['groupVotes']);
    unset($ch['names']);

    $result[] = $ch;
  }

  /* 排序：先按分组顺序（央视→卫视→…→其他），组内按名称自然序 */
  $groupOrder = _duyIptvGroupOrder();
  usort($result, function ($a, $b) use ($groupOrder) {
    if ($a['group'] !== $b['group']) {
      $oa = isset($groupOrder[$a['group']]) ? $groupOrder[$a['group']] : 90;
      $ob = isset($groupOrder[$b['group']]) ? $groupOrder[$b['group']] : 90;
      if ($oa !== $ob) return $oa < $ob ? -1 : 1;
    }
    return strnatcasecmp($a['name'], $b['name']);
  });

  return $result;
}

/* 对外入口：频道列表 + 源更新时间 + 是否用的旧缓存 */
function _duyIptvChannels()
{
  static $cache = NULL;
  if ($cache !== NULL) return $cache;

  $raw = _duyIptvRaw();
  /* 合并顺序：内置央视源 → 主源 autom3u → 备用源 vbskycn。
     同名频道线路天然是「主源优先」，备用源只补主源缺的频道和第三条线路 */
  $backupRaw = _duyIptvBackupRaw();
  $channels = _duyIptvParse(_duyIptvCctvRaw() . "\n" . $raw['raw'] . "\n" . $backupRaw);

  $groups = array();
  foreach ($channels as $ch) {
    $g = $ch['group'];
    if (!isset($groups[$g])) $groups[$g] = 0;
    $groups[$g]++;
  }
  /* 分组按展示顺序排好，模板直接遍历，不用再写死数组 */
  $groupOrder = _duyIptvGroupOrder();
  uksort($groups, function ($a, $b) use ($groupOrder) {
    $oa = isset($groupOrder[$a]) ? $groupOrder[$a] : 90;
    $ob = isset($groupOrder[$b]) ? $groupOrder[$b] : 90;
    if ($oa !== $ob) return $oa < $ob ? -1 : 1;
    return strcmp($a, $b);
  });

  return $cache = array(
    'channels' => $channels,
    'groups' => $groups,
    'updated' => $raw['time'],
    'stale' => $raw['stale'],
  );
}

/* --------------------------------------------------
   微信 / QQ 防洪拦截（全局设置开关，默认关闭）
   命中内置浏览器时输出提示页或 302 到自定义地址
   -------------------------------------------------- */
function _duyAntiBlock()
{
  if (PHP_SAPI === 'cli') return;
  if (_getMultiOption('JDY_AntiBlock', 'off') !== 'on') return;

  $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
  if ($method !== 'GET') return;

  $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
  if (strpos($uri, '/joe/') !== false) return;

  /* 已登录用户放行，避免管理员在微信里进不了后台 */
  if (class_exists('Typecho_Cookie') && Typecho_Cookie::get('__typecho_uid')) return;

  $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
  if ($ua === '') return;
  $isWechat = stripos($ua, 'MicroMessenger') !== false;
  $isQQ = (bool) preg_match('#\bQQ/[\d.]+#i', $ua);
  if (!$isWechat && !$isQQ) return;

  /* 用户点了「用浏览器打开」后 24 小时内不再拦 */
  if (isset($_GET['duy_browser'])) {
    setcookie('duy_nb', '1', time() + 86400, '/');
    return;
  }
  if (!empty($_COOKIE['duy_nb'])) return;

  $target = trim((string) _getMultiOption('JDY_AntiBlockUrl', ''));
  if ($target !== '' && preg_match('#^https?://#i', $target)) {
    header('Location: ' . $target, true, 302);
    exit;
  }

  $vars = _getMultiVars();
  $color = $vars['theme'] !== '' ? $vars['theme'] : '#409eff';
  $options = Helper::options();
  $siteName = trim((string) $options->title);
  if ($siteName === '') $siteName = '本站';

  $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
  $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
  $full = $scheme . '://' . $host . $uri;
  $openUrl = $full . (strpos($full, '?') === false ? '?' : '&') . 'duy_browser=1';

  $tpl = <<<'HTML'
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="robots" content="noindex, nofollow">
<title>请在浏览器中打开 - {{SITE}}</title>
<style>
  *{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
  html,body{margin:0;height:100%}
  body{display:flex;align-items:center;justify-content:center;padding:22px;
    font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif;
    background:linear-gradient(160deg,#f4f6fb 0%,#eef2f8 60%,#eaeef7 100%);color:#303133}
  .card{width:100%;max-width:380px;background:#fff;border-radius:20px;padding:28px 22px 22px;
    box-shadow:0 24px 60px -30px rgba(15,23,42,.45);text-align:center}
  .icon{width:64px;height:64px;margin:0 auto 16px;border-radius:20px;display:flex;align-items:center;justify-content:center;
    background:{{COLOR}}1a;color:{{COLOR}}}
  .icon svg{width:32px;height:32px;fill:currentColor}
  h1{margin:0 0 8px;font-size:19px;line-height:1.4;font-weight:700}
  p.sub{margin:0;font-size:13px;line-height:1.7;color:#8a8f99}
  .steps{margin:18px 0 0;padding:14px 16px;text-align:left;background:#f7f8fa;border-radius:12px}
  .steps li{list-style:none;display:flex;gap:9px;align-items:flex-start;font-size:13px;line-height:1.65;color:#5c616b}
  .steps li+li{margin-top:8px}
  .steps i{flex:0 0 18px;width:18px;height:18px;border-radius:50%;background:{{COLOR}};color:#fff;
    font-size:11px;font-style:normal;line-height:18px;text-align:center;margin-top:2px}
  .steps b{color:{{COLOR}}}
  .btn{display:block;margin:18px 0 0;padding:13px 0;border-radius:12px;background:{{COLOR}};color:#fff;
    font-size:15px;font-weight:600;text-decoration:none;box-shadow:0 12px 24px -14px {{COLOR}}}
  .linkbox{margin:14px 0 0;display:flex;gap:8px;align-items:center;background:#f7f8fa;border-radius:10px;padding:8px 10px}
  .linkbox input{flex:1 1 auto;min-width:0;border:0;background:transparent;color:#8a8f99;font-size:12px;text-overflow:ellipsis}
  .linkbox button{flex:0 0 auto;border:0;background:{{COLOR}}1a;color:{{COLOR}};font-size:12px;padding:6px 10px;border-radius:8px}
  .foot{margin:16px 0 0;font-size:11px;color:#b3b8c2}
</style>
</head>
<body>
  <div class="card">
    <div class="icon">
      <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M12 1.8c-4.4 0-8 3.3-8 7.4 0 2.2 1.1 4.2 2.9 5.6v3.1c0 .5.6.8 1 .5l2.2-1.4c.6.1 1.2.2 1.9.2.3 0 .6 0 .9-.1-.4-.8-.6-1.7-.6-2.6 0-3.4 3.1-6.1 7-6.1.2 0 .4 0 .6 0-.8-3.7-4-6.6-7.9-6.6zM9 6.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4zm6 0a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4z"/>
        <path d="M22.5 14.6c0-2.6-2.5-4.7-5.6-4.7s-5.6 2.1-5.6 4.7 2.5 4.7 5.6 4.7c.6 0 1.2-.1 1.7-.2l1.6 1.1c.3.2.7 0 .7-.4v-2.2c1-.8 1.6-1.9 1.6-3zm-7.4-.7a.9.9 0 1 1 0-1.8.9.9 0 0 1 0 1.8zm3.7 0a.9.9 0 1 1 0-1.8.9.9 0 0 1 0 1.8z"/>
      </svg>
    </div>
    <h1>请点击右上角，用浏览器打开</h1>
    <p class="sub">当前是在微信 / QQ 内置浏览器中访问，部分内容会被限制显示。<br>复制链接到手机浏览器打开，体验更完整。</p>
    <ul class="steps">
      <li><i>1</i><span>点击右上角 <b>···</b> 按钮</span></li>
      <li><i>2</i><span>在弹出菜单里选择 <b>在浏览器打开</b></span></li>
    </ul>
    <a class="btn" href="{{OPEN}}">我已在浏览器中打开</a>
    <div class="linkbox">
      <input id="duyLink" value="{{URL}}" readonly>
      <button type="button" id="duyCopy">复制链接</button>
    </div>
    <div class="foot">{{SITE}} · 已开启外部浏览器访问保护</div>
  </div>
<script>
  (function () {
    var input = document.getElementById("duyLink");
    var btn = document.getElementById("duyCopy");
    if (!input || !btn) return;
    btn.addEventListener("click", function () {
      input.removeAttribute("readonly");
      input.select();
      input.setSelectionRange(0, input.value.length);
      var ok = false;
      try { ok = document.execCommand("copy"); } catch (e) { ok = false; }
      input.setAttribute("readonly", "readonly");
      btn.textContent = ok ? "已复制" : "长按框内复制";
      setTimeout(function () { btn.textContent = "复制链接"; }, 1800);
    });
  })();
</script>
</body>
</html>
HTML;

  $html = str_replace(
    array('{{COLOR}}', '{{SITE}}', '{{URL}}', '{{OPEN}}'),
    array(
      $color,
      htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'),
      htmlspecialchars($full, ENT_QUOTES, 'UTF-8'),
      htmlspecialchars($openUrl, ENT_QUOTES, 'UTF-8'),
    ),
    $tpl
  );

  header('Content-Type: text/html; charset=UTF-8');
  header('Cache-Control: no-store');
  echo $html;
  exit;
}

/* 侧边栏「失恋计时」卡片的默认值。
   后台「侧栏设置」里每一项留空时回落到这里的值，所以清空某一项不会让卡片消失。 */
function _duyLoveTimerDefaults()
{
  return array(
    'JDY_LoveTimer_Left' => 'https://www.xs2012.cn/img/ncxx1178.jpg',
    'JDY_LoveTimer_Mid' => 'https://www.xs2012.cn/img/ncxx1178.gif',
    'JDY_LoveTimer_Right' => 'https://www.xs2012.cn/img/ncxx1178.jpg',
    'JDY_LoveTimer_Start' => '2021-06-15 18:31:00',
    'JDY_LoveTimer_Text' => '我失恋了：',
  );
}

/* 取一项设置：没存过或留空都回落默认值 */
function _duyLoveTimerValue($options, $key)
{
  $defaults = _duyLoveTimerDefaults();
  $value = isset($options->$key) ? trim((string) $options->$key) : '';
  return '' !== $value ? $value : (isset($defaults[$key]) ? $defaults[$key] : '');
}

/* 输出失恋计时卡片：三张图 + 每秒刷新一次的计时文字。
   起始时间按 "年-月-日 时:分:秒" 写在 data-start 上，由前端脚本解析。 */
function _duyLoveTimerRender($left, $mid, $right, $start, $text)
{
  $esc = function ($str) {
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
  };
  $images = '';
  foreach (array($left, $mid, $right) as $src) {
    if ('' === trim((string) $src)) {
      continue;
    }
    $images .= '<img src="' . $esc($src) . '" alt="love" style="width: 60px; border-radius: 50%;">';
  }

  return '<div class="joe_aside__item hot" style="text-align: center; color:#888; font-size: 15px; padding:10px;">'
    . '<div style="width: 220px; margin: 0 auto;">' . $images . '</div>'
    . '<p class="duy-love-timer" data-start="' . $esc($start) . '" data-text="' . $esc($text) . '"></p>'
    . '</div>'
    . <<<'HTML'
<script>
  (function () {
    /* 按元素找而不是固定 id，同页出现多次也不会互相抢更新 */
    var boxes = document.querySelectorAll('.duy-love-timer[data-start]');
    if (!boxes.length) return;
    /* 把 "2021-06-15 18:31:00" 解析成时间戳（按访问者本地时区） */
    function parseStart(str) {
      var m = String(str).match(/(\d{4})-(\d{1,2})-(\d{1,2})[ T](\d{1,2}):(\d{1,2})(?::(\d{1,2}))?/);
      if (!m) return null;
      return new Date(+m[1], +m[2] - 1, +m[3], +m[4], +m[5], +(m[6] || 0)).getTime();
    }
    var started = [];
    for (var i = 0; i < boxes.length; i++) {
      var t = parseStart(boxes[i].getAttribute('data-start'));
      if (t !== null) started.push({ el: boxes[i], t1: t });
    }
    if (!started.length) return;

    var seconds = 1000, minutes = seconds * 60, hours = minutes * 60, days = hours * 24, years = days * 365;
    function tick() {
      var now = Date.now();
      for (var i = 0; i < started.length; i++) {
        var diff = Math.max(0, now - started[i].t1);
        var y = Math.floor(diff / years);
        var d = Math.floor(diff / days) - y * 365;
        var rest = diff - (y * 365 + d) * days;
        var h = Math.floor(rest / hours);
        rest -= h * hours;
        var mi = Math.floor(rest / minutes);
        rest -= mi * minutes;
        var s = Math.floor(rest / seconds);
        started[i].el.innerHTML = (started[i].el.getAttribute('data-text') || '') +
          '<br>' + y + '年' + d + '天' + h + '时' + mi + '分' + s + '秒啦';
      }
    }
    tick();
    setInterval(tick, 1000);
  })();
</script>
HTML;
}
