<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * Joe 图库扩展
 * - 存储独立：usr/uploads/joe-gallery/ 目录 + gallery.json 索引，不写数据库、不占用附件
 * - 管理页：站点/index.php/joe/gallery（需管理员登录）
 * - 前台调用：在文章/页面内容里插入 [joe-gallery]、[joe-gallery limit="12" columns="4" ids="1,2,3"]
 */

/* ========== 基础配置 ========== */

function joe_gallery_dir()
{
  return __TYPECHO_ROOT_DIR__ . '/usr/uploads/joe-gallery';
}

function joe_gallery_index_file()
{
  return joe_gallery_dir() . '/gallery.json';
}

/* 开关是否开启 */
function joe_gallery_enabled()
{
  return 'on' === Helper::options()->JGallery;
}

/* 管理页钥匙：由站点 secret + 当前管理员账号派生。
   换密码、换站点密钥后旧链接立即失效；不登录拿不到可用地址。 */
function joe_gallery_manager_token()
{
  $secret = (string) Helper::options()->secret;
  $uid = 0;
  $auth = '';
  try {
    if (class_exists('\Widget\User')) {
      $user = \Widget\User::alloc();
      if ($user->hasLogin()) {
        $uid = (int) $user->uid;
        $auth = (string) $user->authCode;
      }
    }
  } catch (\Exception $e) {
    $uid = 0;
    $auth = '';
  } catch (\Throwable $e) {
    $uid = 0;
    $auth = '';
  }
  return substr(md5($secret . '|joe-gallery|' . $uid . '|' . $auth), 0, 24);
}

/* 带钥匙的管理页地址（后台「设置外观」里点按钮直接生成） */
function joe_gallery_manager_url()
{
  $index = (string) Helper::options()->index;
  if ('' === $index) {
    $index = rtrim((string) Helper::options()->siteUrl, '/') . '/index.php';
  }
  return rtrim($index, '/') . '/joe/gallery?k=' . joe_gallery_manager_token();
}

/* 输出转义 */
function joe_gallery_esc($value)
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* 本地图片的实际访问地址 */
function joe_gallery_local_url($file)
{
  return rtrim(Helper::options()->siteUrl, '/') . '/usr/uploads/joe-gallery/' . rawurlencode($file);
}

/* 确保目录存在且可写 */
function joe_gallery_ensure_dir()
{
  $dir = joe_gallery_dir();
  if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
  }
  return is_dir($dir) && is_writable($dir);
}

/* ========== 索引读写 ========== */

function joe_gallery_load()
{
  $file = joe_gallery_index_file();
  if (!is_file($file)) {
    return array();
  }
  $raw = @file_get_contents($file);
  if (false === $raw || '' === trim($raw)) {
    return array();
  }
  $data = json_decode($raw, true);
  if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
    return array();
  }
  return array_values($data['items']);
}

function joe_gallery_save($items)
{
  if (!joe_gallery_ensure_dir()) {
    return false;
  }
  $file = joe_gallery_index_file();
  /* 旧索引读不出来时先备份，避免一次保存把历史记录冲掉 */
  if (is_file($file)) {
    $old = (string) @file_get_contents($file);
    $oldData = json_decode($old, true);
    if ('' !== trim($old) && (!is_array($oldData) || !isset($oldData['items']))) {
      @copy($file, $file . '.bak-' . date('YmdHis'));
    }
  }
  $payload = json_encode(
    array('items' => array_values($items)),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
  );
  return false !== @file_put_contents($file, $payload, LOCK_EX);
}

/* 生成唯一 id */
function joe_gallery_new_id()
{
  return substr(md5(uniqid('', true) . mt_rand()), 0, 10);
}

/* 新增一条（$type: local 传文件名，remote 传完整网址） */
function joe_gallery_add($type, $src, $title)
{
  $items = joe_gallery_load();
  $item = array(
    'id' => joe_gallery_new_id(),
    'type' => $type,
    'src' => $src,
    'title' => (string) $title,
    'time' => time(),
  );
  $items[] = $item;
  if (!joe_gallery_save($items)) {
    return false;
  }
  return $item;
}

/* 删除一条，本地图片同时删文件 */
function joe_gallery_remove($id)
{
  $items = joe_gallery_load();
  $rest = array();
  $removed = null;
  foreach ($items as $item) {
    if (isset($item['id']) && $item['id'] === $id) {
      $removed = $item;
      continue;
    }
    $rest[] = $item;
  }
  if (null === $removed) {
    return false;
  }
  if ('local' === $removed['type']) {
    $path = joe_gallery_dir() . '/' . basename($removed['src']);
    if (is_file($path)) {
      @unlink($path);
    }
  }
  return joe_gallery_save($rest);
}

/* 取图片的可访问地址 */
function joe_gallery_item_url($item)
{
  if ('local' === $item['type']) {
    return joe_gallery_local_url($item['src']);
  }
  return $item['src'];
}

/* 目录里真实存在的图片文件（不含索引文件） */
function joe_gallery_scan_files()
{
  $dir = joe_gallery_dir();
  $files = array();
  if (!is_dir($dir)) {
    return $files;
  }
  $allow = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
  foreach ((array) @scandir($dir) as $name) {
    if ('.' === $name || '..' === $name || !is_file($dir . '/' . $name)) {
      continue;
    }
    if (in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $allow, true)) {
      $files[] = $name;
    }
  }
  sort($files);
  return $files;
}

/* 用目录里的真实文件补齐索引，返回新增条数（-1 = 写索引失败） */
function joe_gallery_rebuild()
{
  $items = joe_gallery_load();
  $known = array();
  foreach ($items as $item) {
    if (isset($item['type'], $item['src']) && 'local' === $item['type']) {
      $known[basename((string) $item['src'])] = true;
    }
  }
  $added = 0;
  foreach (joe_gallery_scan_files() as $file) {
    if (isset($known[$file])) {
      continue;
    }
    $mtime = @filemtime(joe_gallery_dir() . '/' . $file);
    $items[] = array(
      'id' => joe_gallery_new_id(),
      'type' => 'local',
      'src' => $file,
      'title' => pathinfo($file, PATHINFO_FILENAME),
      'time' => $mtime ? $mtime : time(),
    );
    $added++;
  }
  if ($added > 0 && !joe_gallery_save($items)) {
    return -1;
  }
  return $added;
}

/* 索引文件现状（后台诊断用） */
function joe_gallery_index_info()
{
  $file = joe_gallery_index_file();
  $info = array(
    'file' => $file,
    'exists' => is_file($file),
    'size' => 0,
    'parsed' => true,
    'items' => 0,
    'files' => count(joe_gallery_scan_files()),
    'writable' => is_dir(joe_gallery_dir()) && is_writable(joe_gallery_dir()),
  );
  if ($info['exists']) {
    $info['size'] = (int) @filesize($file);
    $data = json_decode((string) @file_get_contents($file), true);
    $info['parsed'] = is_array($data) && isset($data['items']) && is_array($data['items']);
    $info['items'] = $info['parsed'] ? count($data['items']) : 0;
  }
  return $info;
}

/* ========== 上传 ========== */

function joe_gallery_upload_array()
{
  if (!isset($_FILES['files'])) {
    return array();
  }
  $files = $_FILES['files'];
  $list = array();
  if (!is_array($files['name'])) {
    if (UPLOAD_ERR_NO_FILE !== $files['error']) {
      $list[] = $files;
    }
    return $list;
  }
  foreach ($files['name'] as $index => $name) {
    $list[] = array(
      'name' => $name,
      'type' => $files['type'][$index],
      'tmp_name' => $files['tmp_name'][$index],
      'error' => $files['error'][$index],
      'size' => $files['size'][$index],
    );
  }
  return $list;
}

/* 处理一次上传，返回 array('ok' => int, 'fail' => array()) */
function joe_gallery_handle_upload($title)
{
  $result = array('ok' => 0, 'fail' => array());
  if (!joe_gallery_ensure_dir()) {
    $result['fail'][] = '目录不可写：usr/uploads/joe-gallery';
    return $result;
  }

  $allow = array(
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
    'image/bmp' => 'bmp',
  );
  $maxSize = 8 * 1024 * 1024;

  foreach (joe_gallery_upload_array() as $file) {
    $name = (string) $file['name'];
    if (UPLOAD_ERR_NO_FILE === $file['error']) {
      continue;
    }
    if (UPLOAD_ERR_OK !== $file['error']) {
      $result['fail'][] = $name . '：上传失败（错误码 ' . $file['error'] . '）';
      continue;
    }
    if ($file['size'] > $maxSize) {
      $result['fail'][] = $name . '：超过 8MB';
      continue;
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($allow[$info['mime']])) {
      $result['fail'][] = $name . '：不是可识别的图片格式';
      continue;
    }
    $ext = $allow[$info['mime']];
    $newName = date('Ymd-His') . '-' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
    $target = joe_gallery_dir() . '/' . $newName;
    if (!@move_uploaded_file($file['tmp_name'], $target)) {
      $result['fail'][] = $name . '：写入文件失败';
      continue;
    }
    $itemTitle = '' !== trim($title) ? trim($title) : pathinfo($name, PATHINFO_FILENAME);
    if (!joe_gallery_add('local', $newName, $itemTitle)) {
      @unlink($target);
      $result['fail'][] = $name . '：写入索引失败';
      continue;
    }
    $result['ok']++;
  }

  return $result;
}

/* ========== 前台渲染 ========== */

/* 解析 [joe-gallery limit="12" columns="3" ids="1,2"] */
function joe_gallery_parse_atts($raw)
{
  $atts = array();
  if (preg_match_all('/([a-zA-Z-]+)\s*=\s*"([^"]*)"/', $raw, $matches, PREG_SET_ORDER)) {
    foreach ($matches as $match) {
      $atts[strtolower($match[1])] = $match[2];
    }
  }
  return $atts;
}

function joe_gallery_render($atts = array())
{
  $items = joe_gallery_load();
  if (empty($items)) {
    return '<div class="joe-gallery__empty">图库暂无图片</div>';
  }

  /* 指定 id 时按顺序取 */
  if (!empty($atts['ids'])) {
    $wanted = array_filter(array_map('trim', explode(',', $atts['ids'])));
    $byId = array();
    foreach ($items as $item) {
      $byId[$item['id']] = $item;
    }
    $picked = array();
    foreach ($wanted as $id) {
      if (isset($byId[$id])) {
        $picked[] = $byId[$id];
      }
    }
    $items = $picked;
  }

  /* 最新在前 */
  usort($items, function ($a, $b) {
    return $b['time'] <=> $a['time'];
  });

  if (!empty($atts['limit']) && ctype_digit((string) $atts['limit']) && (int) $atts['limit'] > 0) {
    $items = array_slice($items, 0, (int) $atts['limit']);
  }

  if (empty($items)) {
    return '<div class="joe-gallery__empty">图库暂无图片</div>';
  }

  $columns = !empty($atts['columns']) && ctype_digit((string) $atts['columns']) ? (int) $atts['columns'] : 3;
  $columns = max(2, min(6, $columns));

  $html = '<div class="joe-gallery" data-columns="' . $columns . '">';
  foreach ($items as $item) {
    $src = joe_gallery_item_url($item);
    $title = isset($item['title']) ? $item['title'] : '';
    $html .= '<a class="joe-gallery__item" href="' . joe_gallery_esc($src) . '" data-fancybox="joe-gallery" data-caption="' . joe_gallery_esc($title) . '">';
    $html .= '<img src="' . joe_gallery_esc($src) . '" alt="' . joe_gallery_esc($title) . '" loading="lazy">';
    $html .= '</a>';
  }
  $html .= '</div>';

  return joe_gallery_style($columns) . $html;
}

/* 组图样式，只输出一次 */
function joe_gallery_style($columns)
{
  static $printed = false;
  if ($printed) {
    return '';
  }
  $printed = true;
  return '<style>
    .joe-gallery{display:grid;gap:10px;grid-template-columns:repeat(' . $columns . ',1fr);margin:0 0 1em}
    .joe-gallery__item{position:relative;display:block;overflow:hidden;border-radius:6px;background:var(--classD,#f2f6fc);aspect-ratio:1/1}
    .joe-gallery__item img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s}
    .joe-gallery__item:hover img{transform:scale(1.06)}
    .joe-gallery__empty{padding:20px;text-align:center;color:var(--minor,#909399);font-size:13px;border:1px dashed var(--classB,#e4e7ed);border-radius:6px;margin-bottom:1em}
    @media (max-width:768px){.joe-gallery{grid-template-columns:repeat(2,1fr)}}
  </style>';
}

/* contentEx 钩子：把短代码换成图库 */
function joe_gallery_content($content, $widget)
{
  if (!joe_gallery_enabled()) {
    return $content;
  }
  if (false === stripos($content, '[joe-gallery')) {
    return $content;
  }
  /* 编辑器常在短代码外层包 <p>，先剥掉 */
  $content = preg_replace('#<p>\s*(\[joe-gallery[^\]]*\])\s*</p>#i', '$1', $content);
  return preg_replace_callback('#\[joe-gallery([^\]]*)\]#i', function ($match) {
    return joe_gallery_render(joe_gallery_parse_atts($match[1]));
  }, $content);
}

/* 模板里可直接调用 joe_gallery() */
function joe_gallery($atts = array())
{
  echo joe_gallery_render($atts);
}

/* ========== 后台管理页 ========== */

function _getGalleryManager($self)
{
  /* 先校验钥匙：地址不对一律当 404，不暴露这个入口存在 */
  $key = isset($_GET['k']) && is_string($_GET['k']) ? $_GET['k'] : '';
  if (!hash_equals(joe_gallery_manager_token(), $key)) {
    $self->response->setStatus(404);
    header('X-Robots-Tag: noindex, nofollow', true);
    echo joe_gallery_manager_404_page();
    exit;
  }

  $self->response->setStatus(200);
  header('Content-Type: text/html; charset=UTF-8');
  header('X-Robots-Tag: noindex, nofollow', true);
  header('Referrer-Policy: no-referrer', true);
  /* 管理页永远取最新数据，禁止浏览器/代理缓存（否则上传完还看到旧列表） */
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
  header('Pragma: no-cache', true);
  header('Expires: 0', true);

  $user = \Widget\User::alloc();
  if (!$user->hasLogin() || !$user->pass('administrator', true)) {
    echo joe_gallery_manager_login_page($self);
    exit;
  }

  $security = \Widget\Security::alloc();
  $token = $security->getToken('joe-gallery');
  $notice = array('ok' => array(), 'fail' => array());

  if ($self->request->isPost() && isset($_POST['action'])) {
    if (!isset($_POST['_']) || $_POST['_'] !== $token) {
      $notice['fail'][] = '页面令牌过期，请刷新后重试';
    } else {
      $action = (string) $_POST['action'];
      if ('upload' === $action) {
        $res = joe_gallery_handle_upload(isset($_POST['title']) ? $_POST['title'] : '');
        if ($res['ok'] > 0) {
          $notice['ok'][] = '成功上传 ' . $res['ok'] . ' 张图片';
        }
        foreach ($res['fail'] as $msg) {
          $notice['fail'][] = $msg;
        }
      } elseif ('url' === $action) {
        $url = trim((string) (isset($_POST['url']) ? $_POST['url'] : ''));
        $title = isset($_POST['url_title']) ? trim((string) $_POST['url_title']) : '';
        if (!preg_match('#^https?://#i', $url)) {
          $notice['fail'][] = '请填写以 http:// 或 https:// 开头的图片地址';
        } elseif (joe_gallery_add('remote', $url, $title)) {
          $notice['ok'][] = '已添加外链图片';
        } else {
          $notice['fail'][] = '写入索引失败，请检查 usr/uploads/joe-gallery 目录权限';
        }
      } elseif ('delete' === $action) {
        $id = isset($_POST['id']) ? (string) $_POST['id'] : '';
        if (joe_gallery_remove($id)) {
          $notice['ok'][] = '已删除';
        } else {
          $notice['fail'][] = '删除失败，图片可能已不存在';
        }
      } elseif ('rebuild' === $action) {
        $added = joe_gallery_rebuild();
        if ($added > 0) {
          $notice['ok'][] = '已从目录补齐 ' . $added . ' 张图片的索引';
        } elseif (0 === $added) {
          $notice['ok'][] = '索引已是最新，没有遗漏的图片';
        } else {
          $notice['fail'][] = '写索引失败，请检查 usr/uploads/joe-gallery 目录权限';
        }
      }
    }
    /* 提交后重定向，避免刷新重复提交（地址固定带钥匙） */
    $self->response->redirect(
      joe_gallery_manager_url() . '&notice=' . rawurlencode(json_encode($notice, JSON_UNESCAPED_UNICODE))
    );
    exit;
  }

  if (isset($_GET['notice'])) {
    $decoded = json_decode((string) $_GET['notice'], true);
    if (is_array($decoded) && isset($decoded['ok'], $decoded['fail'])) {
      $notice = array('ok' => (array) $decoded['ok'], 'fail' => (array) $decoded['fail']);
    }
  }

  echo joe_gallery_manager_page($self, $token, $notice);
  exit;
}

function joe_gallery_manager_404_page()
{
  return '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><title>404 Not Found</title></head>'
    . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
    . 'background:#f5f6f7;color:#909399;font:14px/1.8 -apple-system,BlinkMacSystemFont,\'Microsoft YaHei\',sans-serif">'
    . '<div style="text-align:center"><h1 style="font-size:48px;margin:0;color:#dcdfe6">404</h1>'
    . '<p style="margin:8px 0 0">您访问的页面不存在</p></div></body></html>';
}

function joe_gallery_manager_login_page($self)
{
  $admin = rtrim(Helper::options()->siteUrl, '/') . '/admin/login.php?referer=' . rawurlencode(joe_gallery_manager_url());
  return '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><title>图库管理</title>'
    . '<meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f6f7;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"PingFang SC","Microsoft YaHei",sans-serif;color:#333}'
    . '.box{background:#fff;padding:36px 32px;border-radius:12px;box-shadow:0 6px 26px rgba(0,0,0,.08);text-align:center;max-width:340px}'
    . 'h1{font-size:18px;margin:0 0 10px}p{font-size:13px;color:#888;line-height:1.8;margin:0 0 20px}'
    . 'a{display:inline-block;padding:0 20px;height:38px;line-height:38px;border-radius:6px;background:#409eff;color:#fff;text-decoration:none;font-size:14px}</style>'
    . '</head><body><div class="box"><h1>图库管理</h1><p>这个页面仅管理员可见，请先登录后台。</p>'
    . '<a href="' . joe_gallery_esc($admin) . '">前往登录</a></div></body></html>';
}

function joe_gallery_manager_page($self, $token, $notice)
{
  $items = joe_gallery_load();
  usort($items, function ($a, $b) {
    $ta = isset($a['time']) ? (int) $a['time'] : 0;
    $tb = isset($b['time']) ? (int) $b['time'] : 0;
    return $tb <=> $ta;
  });
  $enabled = joe_gallery_enabled();
  $dirOk = is_dir(joe_gallery_dir()) && is_writable(joe_gallery_dir());
  $selfUrl = joe_gallery_manager_url();
  $optionsUrl = rtrim(Helper::options()->siteUrl, '/') . '/admin/options-theme.php';

  $html = '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><title>图库管理 · 多元主题</title>'
    . '<meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">'
    . '<meta http-equiv="Pragma" content="no-cache">'
    . '<style>
      *{box-sizing:border-box}
      body{margin:0;background:#f5f6f7;color:#303133;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"PingFang SC","Microsoft YaHei",sans-serif;font-size:14px}
      .wrap{max-width:1080px;margin:0 auto;padding:24px 16px 60px}
      .head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:16px}
      .head h1{font-size:20px;margin:0}
      .head a{color:#409eff;text-decoration:none;font-size:13px}
      .card{background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 12px rgba(0,0,0,.05);margin-bottom:16px}
      .card h2{font-size:15px;margin:0 0 12px;font-weight:600}
      .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
      input[type=text],input[type=url]{flex:1;min-width:200px;height:38px;padding:0 12px;border:1px solid #dcdfe6;border-radius:6px;font-size:13px;outline:none}
      input[type=text]:focus,input[type=url]:focus{border-color:#409eff}
      input[type=file]{flex:1;min-width:220px;font-size:13px}
      button{height:38px;padding:0 18px;border:none;border-radius:6px;background:#409eff;color:#fff;font-size:13px;cursor:pointer}
      button.ghost{background:#f2f6fc;color:#606266}
      button.danger{background:#f56c6c;height:30px;padding:0 12px;font-size:12px}
      .tip{font-size:12px;color:#909399;line-height:1.9;margin:10px 0 0}
      .tip code{background:#f2f6fc;padding:1px 6px;border-radius:3px;color:#e6683c}
      .notice{padding:10px 14px;border-radius:6px;font-size:13px;margin-bottom:14px}
      .notice.ok{background:#f0f9eb;color:#67c23a}
      .notice.fail{background:#fef0f0;color:#f56c6c}
      .notice.warn{background:#fdf6ec;color:#e6a23c}
      .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px}
      .item{border:1px solid #ebeef5;border-radius:8px;overflow:hidden;background:#fff}
      .item .thumb{display:block;width:100%;aspect-ratio:1/1;object-fit:cover;background:#f2f6fc}
      .item .meta{padding:8px 10px;display:flex;align-items:center;gap:8px}
      .item .meta .name{flex:1;font-size:12px;color:#606266;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
      .item .tag{font-size:11px;color:#909399}
      .empty{padding:40px;text-align:center;color:#c0c4cc;font-size:13px}
      @media (max-width:600px){.grid{grid-template-columns:repeat(2,1fr)}}
    </style></head><body><div class="wrap">';

  $html .= '<div class="head"><h1>图库管理</h1><div><a href="' . joe_gallery_esc($optionsUrl) . '">外观设置</a> &nbsp;·&nbsp; <a href="' . joe_gallery_esc($selfUrl) . '">刷新</a></div></div>';

  if (!$enabled) {
    $html .= '<div class="notice warn">图库功能当前是关闭状态，前台不会显示图库。去「设置外观 → 其他设置 → 开启图库功能」打开。</div>';
  }
  if (!$dirOk) {
    $html .= '<div class="notice fail">目录不可写：<code>usr/uploads/joe-gallery</code>，请给该目录 755/777 权限。</div>';
  }
  foreach ($notice['ok'] as $msg) {
    $html .= '<div class="notice ok">' . joe_gallery_esc($msg) . '</div>';
  }
  foreach ($notice['fail'] as $msg) {
    $html .= '<div class="notice fail">' . joe_gallery_esc($msg) . '</div>';
  }

  /* 状态诊断：索引 vs 目录实际文件 */
  $diag = joe_gallery_index_info();
  $stateText = !$diag['exists']
    ? '<span style="color:#e6a23c">索引文件不存在</span>'
    : (!$diag['parsed']
      ? '<span style="color:#f56c6c">索引文件损坏（无法解析）</span>'
      : '正常（' . $diag['size'] . ' 字节）');
  $html .= '<div class="card"><h2>状态诊断</h2>'
    . '<p class="tip" style="margin-top:0">索引文件：<code>' . joe_gallery_esc($diag['file']) . '</code> — ' . $stateText . '<br>'
    . '索引条目：<b>' . $diag['items'] . '</b> 条 &nbsp;·&nbsp; 目录里实际图片：<b>' . $diag['files'] . '</b> 个 &nbsp;·&nbsp; 目录可写：'
    . ($diag['writable'] ? '是' : '<span style="color:#f56c6c">否</span>') . '<br>'
    . '如果「实际图片」比「索引条目」多，说明照片已传上去但记录没写进索引，点下面的按钮补齐即可（不会重复添加已有的图）。</p>'
    . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '">'
    . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
    . '<input type="hidden" name="action" value="rebuild">'
    . '<button type="submit" class="ghost">从目录重建索引</button></form></div>';

  /* 上传 */
  $html .= '<div class="card"><h2>上传照片（本地上传）</h2>'
    . '<form method="post" enctype="multipart/form-data" action="' . joe_gallery_esc($selfUrl) . '">'
    . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
    . '<input type="hidden" name="action" value="upload">'
    . '<div class="row"><input type="file" name="files[]" accept="image/*" multiple required>'
    . '<input type="text" name="title" placeholder="统一标题（可选，留空用文件名）">'
    . '<button type="submit">上传</button></div>'
    . '<p class="tip">支持 jpg / png / gif / webp，单张不超过 8MB，可一次多选；文件存放在 <code>usr/uploads/joe-gallery</code>，与文章附件互不影响。</p>'
    . '</form></div>';

  /* 外链 */
  $html .= '<div class="card"><h2>添加网址图片（外链）</h2>'
    . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '">'
    . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
    . '<input type="hidden" name="action" value="url">'
    . '<div class="row"><input type="url" name="url" placeholder="https://example.com/photo.jpg" required>'
    . '<input type="text" name="url_title" placeholder="标题（可选）">'
    . '<button type="submit">添加</button></div>'
    . '<p class="tip">外链只存地址、不下载文件；对方图床防盗链会导致前台裂图。</p>'
    . '</form></div>';

  /* 列表 */
  $html .= '<div class="card"><h2>图库图片（' . count($items) . ' 张）</h2>';
  if (empty($items)) {
    $html .= '<div class="empty">还没有图片，先上传几张吧</div>';
  } else {
    $html .= '<div class="grid">';
    foreach ($items as $item) {
      $src = joe_gallery_item_url($item);
      $title = isset($item['title']) && '' !== $item['title'] ? $item['title'] : '未命名';
      $html .= '<div class="item">'
        . '<a href="' . joe_gallery_esc($src) . '" target="_blank"><img class="thumb" src="' . joe_gallery_esc($src) . '" alt="' . joe_gallery_esc($title) . '" loading="lazy"></a>'
        . '<div class="meta"><span class="name" title="' . joe_gallery_esc($src) . '">' . joe_gallery_esc($title) . '</span>'
        . '<span class="tag">' . ('local' === $item['type'] ? '本地' : '外链') . '</span>'
        . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '" onsubmit="return confirm(\'确定删除这张图片？\')">'
        . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . joe_gallery_esc($item['id']) . '">'
        . '<button type="submit" class="danger">删除</button></form>'
        . '</div></div>';
    }
    $html .= '</div>';
  }
  $html .= '<p class="tip">单张图片的 id 可在下面的调用示例里用 <code>ids</code> 指定（把鼠标放到图片名上可看到地址）。</p></div>';

  /* 调用说明 */
  $html .= '<div class="card"><h2>怎么在页面里调用</h2>'
    . '<p class="tip">在文章或页面的正文里单独一行插入短代码，发布后即渲染成九宫格：<br>'
    . '<code>[joe-gallery]</code> 全部图片<br>'
    . '<code>[joe-gallery limit="6"]</code> 只取最新 6 张<br>'
    . '<code>[joe-gallery columns="4"]</code> 一行 4 张（2–6 可选，默认 3）<br>'
    . '<code>[joe-gallery ids="abc123,def456"]</code> 指定几张并按顺序排列<br>'
    . '点击缩略图会用主题自带的 fancybox 放大浏览，无需额外引入 JS。</p></div>';

  $html .= '</div></body></html>';
  return $html;
}

/* 注册内容过滤器：把短代码换成图库 */
\Typecho\Plugin::factory('Widget\Base\Contents')->contentEx = 'joe_gallery_content';
