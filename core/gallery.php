<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * Joe 图库扩展（含相册）
 * - 存储独立：usr/uploads/joe-gallery/ 目录 + gallery.json 索引，不写数据库、不占用附件
 * - 相册：可自由命名新建相册（如「李哲的相册」「老婆的相册」），照片上传时归入相册；
 *         删除相册时照片回到「未分类」，不删文件，避免误删
 * - 管理页：站点/index.php/joe/gallery（需管理员登录）
 * - 前台调用：在文章/页面正文里插入短代码
 *     [joe-gallery]                    全部照片
 *     [joe-gallery albums]             相册封面墙（点相册名进入该相册）
 *     [joe-gallery album="李哲的相册"]  只显示某个相册（写相册名或相册 id 都行）
 *     可选参数：limit="12" columns="4" ids="1,2,3"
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

/* ========== 索引读写 ==========
   gallery.json 的结构（1.3.2 起）：

   {
     "albums": [
       {"id":"8f3c1a2b9d","name":"李哲的相册","time":1798211532}
     ],
     "items": [
       {"id":"8853cc9520","type":"local","src":"文件名或网址","title":"玻璃后台",
        "time":1798211532,"album":"8f3c1a2b9d"}
     ]
   }

   兼容：1.3.1 及更早的索引只有 items、没有 albums，也没有 item.album；
   读出来自动补 albums = []，这些照片一律算「未分类」（album 为空串）。
*/

/* 读整个索引（albums + items），任何异常一律返回空结构，不抛错 */
function joe_gallery_data()
{
  $empty = array('albums' => array(), 'items' => array());
  $file = joe_gallery_index_file();
  if (!is_file($file)) {
    return $empty;
  }
  $raw = @file_get_contents($file);
  if (false === $raw || '' === trim($raw)) {
    return $empty;
  }
  $data = json_decode($raw, true);
  if (!is_array($data)) {
    return $empty;
  }
  $items = isset($data['items']) && is_array($data['items']) ? array_values($data['items']) : array();
  $albums = isset($data['albums']) && is_array($data['albums']) ? array_values($data['albums']) : array();

  /* 老数据补齐：照片没有 album 字段时归入未分类（空串） */
  foreach ($items as $index => $item) {
    if (!isset($item['album']) || !is_string($item['album'])) {
      $items[$index]['album'] = '';
    }
  }

  return array('albums' => $albums, 'items' => $items);
}

/* 写整个索引：原子写 + 坏文件先备份 */
function joe_gallery_data_save($data)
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
    array(
      'albums' => array_values(isset($data['albums']) ? (array) $data['albums'] : array()),
      'items' => array_values(isset($data['items']) ? (array) $data['items'] : array()),
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
  );
  return false !== @file_put_contents($file, $payload, LOCK_EX);
}

/* 只读照片列表（老调用点用这个） */
function joe_gallery_load()
{
  $data = joe_gallery_data();
  return $data['items'];
}

/* 只写照片列表，相册列表原样保留（老调用点用这个） */
function joe_gallery_save($items, $albums = null)
{
  $data = joe_gallery_data();
  $data['items'] = array_values($items);
  if (null !== $albums) {
    $data['albums'] = array_values($albums);
  }
  return joe_gallery_data_save($data);
}

/* ========== 相册 ========== */

/* 全部相册，新建的在前 */
function joe_gallery_albums()
{
  $albums = joe_gallery_data()['albums'];
  $kept = array();
  foreach ($albums as $album) {
    if (isset($album['id'], $album['name']) && '' !== (string) $album['name']) {
      $kept[] = $album;
    }
  }
  usort($kept, function ($a, $b) {
    $ta = isset($a['time']) ? (int) $a['time'] : 0;
    $tb = isset($b['time']) ? (int) $b['time'] : 0;
    return $tb <=> $ta;
  });
  return $kept;
}

/* 按 id 或相册名找相册（相册名精确匹配，忽略首尾空格），找不到返回 null */
function joe_gallery_album_find($key)
{
  $key = trim((string) $key);
  if ('' === $key) {
    return null;
  }
  foreach (joe_gallery_albums() as $album) {
    if ($album['id'] === $key) {
      return $album;
    }
  }
  foreach (joe_gallery_albums() as $album) {
    if (0 === strcasecmp(trim((string) $album['name']), $key)) {
      return $album;
    }
  }
  return null;
}

/* 相册名是否已被别的相册占用（$ignoreId 用于改名时排除自己） */
function joe_gallery_album_name_taken($name, $ignoreId = '')
{
  $name = trim((string) $name);
  foreach (joe_gallery_albums() as $album) {
    if ($album['id'] !== $ignoreId && 0 === strcasecmp(trim((string) $album['name']), $name)) {
      return true;
    }
  }
  return false;
}

/* 新建相册，成功返回相册数组，失败返回字符串原因 */
function joe_gallery_album_create($name)
{
  $name = trim((string) $name);
  if ('' === $name) {
    return '相册名不能为空';
  }
  if (mb_strlen($name, 'UTF-8') > 30) {
    return '相册名最多 30 个字';
  }
  if (joe_gallery_album_name_taken($name)) {
    return '已有同名相册：' . $name;
  }
  $data = joe_gallery_data();
  $album = array(
    'id' => joe_gallery_new_id(),
    'name' => $name,
    'time' => time(),
  );
  $data['albums'][] = $album;
  if (!joe_gallery_data_save($data)) {
    return '写入索引失败，请检查 usr/uploads/joe-gallery 目录权限';
  }
  return $album;
}

/* 改名 */
function joe_gallery_album_rename($id, $name)
{
  $name = trim((string) $name);
  if ('' === $name) {
    return '相册名不能为空';
  }
  if (mb_strlen($name, 'UTF-8') > 30) {
    return '相册名最多 30 个字';
  }
  $data = joe_gallery_data();
  $found = false;
  foreach ($data['albums'] as $index => $album) {
    if ($album['id'] === $id) {
      $found = true;
      if (joe_gallery_album_name_taken($name, $id)) {
        return '已有同名相册：' . $name;
      }
      $data['albums'][$index]['name'] = $name;
      break;
    }
  }
  if (!$found) {
    return '相册不存在，可能已被删除';
  }
  if (!joe_gallery_data_save($data)) {
    return '写入索引失败，请检查目录权限';
  }
  return true;
}

/* 删除相册：照片不删，只把归属清空回到「未分类」 */
function joe_gallery_album_delete($id)
{
  $data = joe_gallery_data();
  $rest = array();
  $found = false;
  foreach ($data['albums'] as $album) {
    if ($album['id'] === $id) {
      $found = true;
      continue;
    }
    $rest[] = $album;
  }
  if (!$found) {
    return '相册不存在，可能已被删除';
  }
  $data['albums'] = $rest;
  foreach ($data['items'] as $index => $item) {
    if (isset($item['album']) && $item['album'] === $id) {
      $data['items'][$index]['album'] = '';
    }
  }
  if (!joe_gallery_data_save($data)) {
    return '写入索引失败，请检查目录权限';
  }
  return true;
}

/* 照片排序：时间新的在前；同一秒内上传的，后加的排前面（用原始下标做稳定排序） */
function joe_gallery_sort_items($items)
{
  $pairs = array();
  foreach (array_values($items) as $index => $item) {
    $pairs[] = array($index, $item);
  }
  usort($pairs, function ($a, $b) {
    $ta = isset($a[1]['time']) ? (int) $a[1]['time'] : 0;
    $tb = isset($b[1]['time']) ? (int) $b[1]['time'] : 0;
    if ($ta === $tb) {
      return $b[0] <=> $a[0];
    }
    return $tb <=> $ta;
  });
  $sorted = array();
  foreach ($pairs as $pair) {
    $sorted[] = $pair[1];
  }
  return $sorted;
}

/* 某个相册里的照片，最新在前 */
function joe_gallery_album_items($id)
{
  $items = array();
  foreach (joe_gallery_load() as $item) {
    if (isset($item['album']) && $item['album'] === $id) {
      $items[] = $item;
    }
  }
  return joe_gallery_sort_items($items);
}

/* 相册照片数 */
function joe_gallery_album_count($id)
{
  return count(joe_gallery_album_items($id));
}

/* 未分类（没进任何相册）的照片，最新在前 */
function joe_gallery_unfiled_items()
{
  $items = array();
  foreach (joe_gallery_load() as $item) {
    if (empty($item['album'])) {
      $items[] = $item;
    }
  }
  return joe_gallery_sort_items($items);
}

/* 相册封面 = 该相册最新一张照片，空相册返回 null */
function joe_gallery_album_cover($id)
{
  $items = joe_gallery_album_items($id);
  return empty($items) ? null : $items[0];
}

/* 照片所属相册名（未分类返回空串） */
function joe_gallery_item_album_name($item)
{
  if (empty($item['album'])) {
    return '';
  }
  $album = joe_gallery_album_find((string) $item['album']);
  return null === $album ? '' : (string) $album['name'];
}

/* 生成唯一 id */
function joe_gallery_new_id()
{
  return substr(md5(uniqid('', true) . mt_rand()), 0, 10);
}

/* 新增一条（$type: local 传文件名，remote 传完整网址；$album 传相册 id，空串 = 未分类） */
function joe_gallery_add($type, $src, $title, $album = '')
{
  $items = joe_gallery_load();
  $item = array(
    'id' => joe_gallery_new_id(),
    'type' => $type,
    'src' => $src,
    'title' => (string) $title,
    'time' => time(),
    'album' => (string) $album,
  );
  $items[] = $item;
  if (!joe_gallery_save($items)) {
    return false;
  }
  return $item;
}

/* 把一张照片换到别的相册（$album 为空串 = 移出相册） */
function joe_gallery_move($id, $album)
{
  $items = joe_gallery_load();
  $found = false;
  foreach ($items as $index => $item) {
    if (isset($item['id']) && $item['id'] === $id) {
      $items[$index]['album'] = (string) $album;
      $found = true;
      break;
    }
  }
  if (!$found) {
    return false;
  }
  return joe_gallery_save($items);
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
      'album' => '',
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

/* 处理一次上传，返回 array('ok' => int, 'fail' => array())
   $album 传相册 id（空串 = 未分类） */
function joe_gallery_handle_upload($title, $album = '')
{
  $result = array('ok' => 0, 'fail' => array());
  if (!joe_gallery_ensure_dir()) {
    $result['fail'][] = '目录不可写：usr/uploads/joe-gallery';
    return $result;
  }
  /* 相册 id 不存在就退回未分类，避免照片挂到一个已经删掉的相册上 */
  $album = (string) $album;
  if ('' !== $album) {
    $check = joe_gallery_album_find($album);
    $album = null === $check ? '' : (string) $check['id'];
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
    if (!joe_gallery_add('local', $newName, $itemTitle, $album)) {
      @unlink($target);
      $result['fail'][] = $name . '：写入索引失败';
      continue;
    }
    $result['ok']++;
  }

  return $result;
}

/* ========== 前台渲染 ========== */

/* 解析短代码参数：支持 album="名字" 这种带值写法，也支持 albums 这种只有开关、没有值的写法 */
function joe_gallery_parse_atts($raw)
{
  $atts = array();
  /* 先取 key="value" */
  if (preg_match_all('/([a-zA-Z-]+)\s*=\s*"([^"]*)"/', $raw, $matches, PREG_SET_ORDER)) {
    foreach ($matches as $match) {
      $atts[strtolower($match[1])] = $match[2];
    }
  }
  /* 再取没有等号的裸开关（albums），已被上面取到的不重复设置 */
  $stripped = preg_replace('/([a-zA-Z-]+)\s*=\s*"[^"]*"/', ' ', $raw);
  if (preg_match_all('/([a-zA-Z-]+)/', (string) $stripped, $flags)) {
    foreach ($flags[1] as $flag) {
      $key = strtolower($flag);
      if (!isset($atts[$key])) {
        $atts[$key] = '';
      }
    }
  }
  return $atts;
}

/* 当前页面带上 ?album=相册id 时，取出来（前台点相册进入用） */
function joe_gallery_current_album_id()
{
  $id = isset($_GET['album']) && is_string($_GET['album']) ? trim($_GET['album']) : '';
  return $id;
}

/* 生成「带 ?album=」的地址（保留当前页其它参数，去掉 album） */
function joe_gallery_album_link($albumId)
{
  $params = $_GET;
  unset($params['album']);
  if ('' !== (string) $albumId) {
    $params['album'] = (string) $albumId;
  }
  $query = http_build_query($params);
  $path = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
  $path = strtok($path, '?');
  if (false === $path || '' === $path) {
    $path = '/';
  }
  return $path . ('' === $query ? '' : '?' . $query);
}

function joe_gallery_render($atts = array())
{
  /* 相册封面墙：一行一个相册卡片，点进去看这个相册的照片 */
  if (isset($atts['albums'])) {
    return joe_gallery_render_albums($atts);
  }

  $items = joe_gallery_load();

  /* 指定相册：album="相册名" 或 album="相册id" */
  $albumTitle = '';
  if (!empty($atts['album'])) {
    $album = joe_gallery_album_find($atts['album']);
    if (null === $album) {
      return '<div class="joe-gallery__empty">相册不存在：' . joe_gallery_esc($atts['album']) . '</div>';
    }
    $items = joe_gallery_album_items($album['id']);
    $albumTitle = (string) $album['name'];
    if (empty($items)) {
      return '<div class="joe-gallery__empty">相册「' . joe_gallery_esc($albumTitle) . '」还没有照片</div>';
    }
  }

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
  $items = joe_gallery_sort_items($items);

  if (!empty($atts['limit']) && ctype_digit((string) $atts['limit']) && (int) $atts['limit'] > 0) {
    $items = array_slice($items, 0, (int) $atts['limit']);
  }

  if (empty($items)) {
    return '<div class="joe-gallery__empty">图库暂无图片</div>';
  }

  $columns = !empty($atts['columns']) && ctype_digit((string) $atts['columns']) ? (int) $atts['columns'] : 3;
  $columns = max(2, min(6, $columns));

  /* 相册内的图用相册名当 fancybox 分组，避免和页面里其它图混在一起翻 */
  $group = '' !== $albumTitle ? 'joe-gallery-album' : 'joe-gallery';

  $html = '';
  if ('' !== $albumTitle) {
    $html .= '<div class="joe-gallery__hd">相册：' . joe_gallery_esc($albumTitle) . '（' . count($items) . ' 张）</div>';
  }
  $html .= '<div class="joe-gallery" data-columns="' . $columns . '">';
  foreach ($items as $item) {
    $src = joe_gallery_item_url($item);
    $title = isset($item['title']) ? $item['title'] : '';
    $html .= '<a class="joe-gallery__item" href="' . joe_gallery_esc($src) . '" data-fancybox="' . $group . '" data-caption="' . joe_gallery_esc($title) . '">';
    $html .= '<img src="' . joe_gallery_esc($src) . '" alt="' . joe_gallery_esc($title) . '" loading="lazy">';
    $html .= '</a>';
  }
  $html .= '</div>';

  return joe_gallery_style($columns) . $html;
}

/* 相册封面墙
   页面里写 [joe-gallery albums]：
   - 默认列出所有相册（含「未分类」），点相册名 → 当前页 ?album=相册id 看照片
   - 带 ?album= 进页时，直接显示这个相册的全部照片 + 返回相册列表
   limit/columns 同样可用（columns 控制相册卡一行几个、照片一行几张） */
function joe_gallery_render_albums($atts = array())
{
  $columns = !empty($atts['columns']) && ctype_digit((string) $atts['columns']) ? (int) $atts['columns'] : 3;
  $columns = max(2, min(6, $columns));

  /* 已在某个相册里：显示照片 + 返回 */
  $currentId = joe_gallery_current_album_id();
  if ('' !== $currentId) {
    $album = joe_gallery_album_find($currentId);
    if (null !== $album) {
      $items = joe_gallery_album_items($album['id']);
      $html = '<div class="joe-gallery__hd"><a class="joe-gallery__back" href="' . joe_gallery_esc(joe_gallery_album_link('')) . '">← 返回相册</a>'
        . '相册：' . joe_gallery_esc($album['name']) . '（' . count($items) . ' 张）</div>';
      if (empty($items)) {
        $html .= '<div class="joe-gallery__empty">这个相册还没有照片</div>';
      } else {
        $html .= '<div class="joe-gallery" data-columns="' . $columns . '">';
        foreach ($items as $item) {
          $src = joe_gallery_item_url($item);
          $title = isset($item['title']) ? $item['title'] : '';
          $html .= '<a class="joe-gallery__item" href="' . joe_gallery_esc($src) . '" data-fancybox="joe-gallery-album" data-caption="' . joe_gallery_esc($title) . '">'
            . '<img src="' . joe_gallery_esc($src) . '" alt="' . joe_gallery_esc($title) . '" loading="lazy"></a>';
        }
        $html .= '</div>';
      }
      return joe_gallery_style($columns) . joe_gallery_album_style() . $html;
    }
  }

  /* 相册列表 */
  $albums = joe_gallery_albums();
  $cards = array();
  foreach ($albums as $album) {
    $cards[] = array(
      'id' => (string) $album['id'],
      'name' => (string) $album['name'],
      'count' => joe_gallery_album_count($album['id']),
      'cover' => joe_gallery_album_cover($album['id']),
    );
  }
  $unfiled = joe_gallery_unfiled_items();
  if (!empty($unfiled)) {
    $cards[] = array('id' => '', 'name' => '未分类', 'count' => count($unfiled), 'cover' => $unfiled[0]);
  }
  if (!empty($atts['limit']) && ctype_digit((string) $atts['limit'])) {
    $cards = array_slice($cards, 0, (int) $atts['limit']);
  }
  if (empty($cards)) {
    return '<div class="joe-gallery__empty">还没有相册</div>';
  }

  $html = '<div class="joe-albums" data-columns="' . $columns . '">';
  foreach ($cards as $card) {
    $name = $card['name'];
    $count = $card['count'];
    $cover = null === $card['cover'] ? '' : joe_gallery_item_url($card['cover']);
    $link = joe_gallery_album_link($card['id']);
    $html .= '<a class="joe-albums__item" href="' . joe_gallery_esc($link) . '">';
    $html .= '<span class="joe-albums__cover">';
    if ('' !== $cover) {
      $html .= '<img src="' . joe_gallery_esc($cover) . '" alt="' . joe_gallery_esc($name) . '" loading="lazy">';
    }
    $html .= '<span class="joe-albums__name">' . joe_gallery_esc($name) . '<em>' . $count . ' 张</em></span></span>';
    $html .= '</a>';
  }
  $html .= '</div>';

  return joe_gallery_style($columns) . joe_gallery_album_style() . $html;
}

/* 相册墙 / 相册标题的样式，只输出一次 */
function joe_gallery_album_style()
{
  static $printed = false;
  if ($printed) {
    return '';
  }
  $printed = true;
  return '<style>
    .joe-gallery__hd{display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:13px;color:var(--routine,#606266);margin:0 0 10px}
    .joe-gallery__back{color:var(--theme,#409eff);text-decoration:none}
    .joe-albums{display:grid;gap:12px;grid-template-columns:repeat(3,1fr);margin:0 0 1em}
    .joe-albums__item{display:block;text-decoration:none;border-radius:8px;overflow:hidden;background:var(--classD,#f2f6fc);position:relative}
    .joe-albums__cover{display:block;position:relative;aspect-ratio:4/3;overflow:hidden}
    .joe-albums__cover img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s}
    .joe-albums__item:hover .joe-albums__cover img{transform:scale(1.05)}
    .joe-albums__cover::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 40%,rgba(0,0,0,.55) 100%)}
    .joe-albums__name{position:absolute;left:10px;right:10px;bottom:8px;color:#fff;font-size:13px;z-index:2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-shadow:0 1px 3px rgba(0,0,0,.4)}
    .joe-albums__name em{font-style:normal;font-size:11px;opacity:.85;margin-left:6px}
    @media (max-width:768px){.joe-albums{grid-template-columns:repeat(2,1fr)}}
  </style>';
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

/* 图库独立页面（gallery-page.php 模板）用：
   - 带 ?album= 相册id 时，只显示这个相册的照片 + 返回相册
   - 否则先给相册封面墙，再给全部照片 */
function joe_gallery_page_body($columns = 4)
{
  $columns = (string) $columns;
  $current = joe_gallery_current_album_id();
  if ('' !== $current && null !== joe_gallery_album_find($current)) {
    return joe_gallery_render_albums(array('columns' => $columns));
  }

  /* 图库页只展示相册：有相册就只列相册（点进去看相册内照片），
     一个相册都没建时兜底显示全部照片，免得页面空白 */
  $html = '';
  if (count(joe_gallery_albums()) > 0) {
    $html .= '<div class="joe-gallery-page__hd">相册</div>';
    $html .= joe_gallery_render_albums(array('columns' => '3'));
    return $html;
  }
  $html .= '<div class="joe-gallery-page__hd">全部照片</div>';
  $html .= joe_gallery_render(array('columns' => $columns));
  return $html;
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
      $albumPosted = isset($_POST['album']) ? (string) $_POST['album'] : '';
      if ('upload' === $action) {
        /* 上传时可以直接新建相册：填了「新相册名」就先建、再往里放 */
        $newAlbum = isset($_POST['album_new']) ? trim((string) $_POST['album_new']) : '';
        if ('' !== $newAlbum) {
          $created = joe_gallery_album_create($newAlbum);
          if (is_array($created)) {
            $albumPosted = (string) $created['id'];
            $notice['ok'][] = '已新建相册「' . $created['name'] . '」';
          } else {
            $notice['fail'][] = '新相册没建成：' . $created . '（照片将放到原相册/未分类）';
          }
        }
        $res = joe_gallery_handle_upload(isset($_POST['title']) ? $_POST['title'] : '', $albumPosted);
        if ($res['ok'] > 0) {
          $albumTip = '';
          if ('' !== $albumPosted) {
            $albumObj = joe_gallery_album_find($albumPosted);
            $albumTip = null === $albumObj ? '' : '，已放入相册「' . $albumObj['name'] . '」';
          }
          $notice['ok'][] = '成功上传 ' . $res['ok'] . ' 张图片' . $albumTip;
        }
        foreach ($res['fail'] as $msg) {
          $notice['fail'][] = $msg;
        }
      } elseif ('url' === $action) {
        $url = trim((string) (isset($_POST['url']) ? $_POST['url'] : ''));
        $title = isset($_POST['url_title']) ? trim((string) $_POST['url_title']) : '';
        if ('' !== $albumPosted) {
          $albumObj = joe_gallery_album_find($albumPosted);
          $albumPosted = null === $albumObj ? '' : (string) $albumObj['id'];
        }
        if (!preg_match('#^https?://#i', $url)) {
          $notice['fail'][] = '请填写以 http:// 或 https:// 开头的图片地址';
        } elseif (joe_gallery_add('remote', $url, $title, $albumPosted)) {
          $notice['ok'][] = '已添加外链图片';
        } else {
          $notice['fail'][] = '写入索引失败，请检查 usr/uploads/joe-gallery 目录权限';
        }
      } elseif ('album_create' === $action) {
        $name = isset($_POST['name']) ? (string) $_POST['name'] : '';
        $created = joe_gallery_album_create($name);
        if (is_array($created)) {
          $notice['ok'][] = '已新建相册「' . $created['name'] . '」';
        } else {
          $notice['fail'][] = $created;
        }
      } elseif ('album_rename' === $action) {
        $id = isset($_POST['album']) ? (string) $_POST['album'] : '';
        $name = isset($_POST['name']) ? (string) $_POST['name'] : '';
        $renamed = joe_gallery_album_rename($id, $name);
        if (true === $renamed) {
          $notice['ok'][] = '相册已改名';
        } else {
          $notice['fail'][] = $renamed;
        }
      } elseif ('album_delete' === $action) {
        $id = isset($_POST['album']) ? (string) $_POST['album'] : '';
        $deleted = joe_gallery_album_delete($id);
        if (true === $deleted) {
          $notice['ok'][] = '相册已删除，里面的照片已回到「未分类」（文件未删除）';
        } else {
          $notice['fail'][] = $deleted;
        }
      } elseif ('move' === $action) {
        $id = isset($_POST['id']) ? (string) $_POST['id'] : '';
        if (joe_gallery_move($id, $albumPosted)) {
          $albumObj = joe_gallery_album_find($albumPosted);
          $notice['ok'][] = '' === $albumPosted ? '已移出相册' : '已移动到相册「' . ($albumObj ? $albumObj['name'] : '') . '」';
        } else {
          $notice['fail'][] = '移动失败，图片可能已不存在';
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
  $albums = joe_gallery_albums();
  $items = joe_gallery_sort_items(joe_gallery_load());

  /* 相册筛选：?album=相册id / ?album=unfiled（未分类） */
  $filter = isset($_GET['album']) && is_string($_GET['album']) ? trim($_GET['album']) : '';
  $filterName = '';
  if ('unfiled' === $filter) {
    $shown = joe_gallery_unfiled_items();
    $filterName = '未分类';
  } elseif ('' !== $filter) {
    $albumObj = joe_gallery_album_find($filter);
    if (null !== $albumObj) {
      $filter = (string) $albumObj['id'];
      $filterName = (string) $albumObj['name'];
      $shown = joe_gallery_album_items($albumObj['id']);
    } else {
      $filter = '';
      $shown = $items;
    }
  } else {
    $shown = $items;
  }
  $unfiledCount = count(joe_gallery_unfiled_items());

  $enabled = joe_gallery_enabled();
  $dirOk = is_dir(joe_gallery_dir()) && is_writable(joe_gallery_dir());
  $selfUrl = joe_gallery_manager_url();
  $optionsUrl = rtrim(Helper::options()->siteUrl, '/') . '/admin/options-theme.php';
  /* 相册筛选链接（保留钥匙） */
  $filterUrl = function ($albumId) use ($selfUrl) {
    return $selfUrl . ('' === $albumId ? '' : '&album=' . rawurlencode($albumId));
  };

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
      .card h2{font-size:15px;margin:0 0 12px;font-weight:600;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
      .card h2 .sub{font-size:12px;font-weight:400;color:#909399}
      .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
      input[type=text],input[type=url],select{flex:1;min-width:180px;height:38px;padding:0 12px;border:1px solid #dcdfe6;border-radius:6px;font-size:13px;outline:none;background:#fff;color:#303133}
      input[type=text]:focus,input[type=url]:focus,select:focus{border-color:#409eff}
      input[type=file]{flex:1;min-width:220px;font-size:13px}
      button{height:38px;padding:0 18px;border:none;border-radius:6px;background:#409eff;color:#fff;font-size:13px;cursor:pointer}
      button.ghost{background:#f2f6fc;color:#606266}
      button.danger{background:#f56c6c;height:30px;padding:0 12px;font-size:12px}
      button.mini{height:28px;padding:0 10px;font-size:12px;background:#f2f6fc;color:#606266}
      .tip{font-size:12px;color:#909399;line-height:1.9;margin:10px 0 0}
      .tip code{background:#f2f6fc;padding:1px 6px;border-radius:3px;color:#e6683c}
      .notice{padding:10px 14px;border-radius:6px;font-size:13px;margin-bottom:14px}
      .notice.ok{background:#f0f9eb;color:#67c23a}
      .notice.fail{background:#fef0f0;color:#f56c6c}
      .notice.warn{background:#fdf6ec;color:#e6a23c}
      .chips{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 4px}
      .chip{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border-radius:16px;background:#f2f6fc;color:#606266;text-decoration:none;font-size:13px;border:1px solid transparent}
      .chip em{font-style:normal;font-size:11px;color:#a8abb2}
      .chip.on{background:#409eff;color:#fff;border-color:#409eff}
      .chip.on em{color:#e6f0ff}
      .album-manage{display:flex;align-items:center;gap:8px;padding:8px 0;border-top:1px dashed #ebeef5;flex-wrap:wrap}
      .album-manage .nm{min-width:120px;font-size:13px;color:#303133}
      .album-manage .nm i{font-style:normal;color:#a8abb2;font-size:12px;margin-left:6px}
      .album-manage form{display:flex;gap:6px;align-items:center}
      .album-manage input[type=text]{height:30px;min-width:150px;flex:0 0 auto}
      .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}
      .item{border:1px solid #ebeef5;border-radius:8px;overflow:hidden;background:#fff}
      .item .thumb{display:block;width:100%;aspect-ratio:1/1;object-fit:cover;background:#f2f6fc}
      .item .meta{padding:8px 10px;display:flex;flex-direction:column;gap:6px}
      .item .meta .line{display:flex;align-items:center;gap:8px}
      .item .meta .name{flex:1;font-size:12px;color:#606266;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
      .item .tag{font-size:11px;color:#909399;background:#f2f6fc;padding:1px 6px;border-radius:3px}
      .item form{display:flex;gap:6px;align-items:center}
      .item select{height:28px;min-width:100px;font-size:12px;padding:0 6px;flex:1}
      .empty{padding:40px;text-align:center;color:#c0c4cc;font-size:13px}
      @media (max-width:600px){.grid{grid-template-columns:repeat(2,1fr)}}
    </style></head><body><div class="wrap">';

  $html .= '<div class="head"><h1>图库管理</h1><div><a href="' . joe_gallery_esc($optionsUrl) . '">外观设置</a> &nbsp;·&nbsp; <a href="' . joe_gallery_esc($selfUrl) . '">刷新</a></div></div>';

  if (!$enabled) {
    $html .= '<div class="notice warn">图库功能当前是关闭状态，前台不会显示图库。去「设置外观 → 多元设置 → 图库」打开。</div>';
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

  /* ---------- 相册 ---------- */
  $html .= '<div class="card"><h2>相册 <span class="sub">可自由命名，如「李哲的相册」「老婆的相册」</span></h2>';
  $html .= '<div class="chips">'
    . '<a class="chip' . ('' === $filter ? ' on' : '') . '" href="' . joe_gallery_esc($filterUrl('')) . '">全部 <em>' . count($items) . '</em></a>';
  foreach ($albums as $album) {
    $on = $filter === (string) $album['id'] ? ' on' : '';
    $html .= '<a class="chip' . $on . '" href="' . joe_gallery_esc($filterUrl($album['id'])) . '">'
      . joe_gallery_esc($album['name']) . ' <em>' . joe_gallery_album_count($album['id']) . '</em></a>';
  }
  $html .= '<a class="chip' . ('unfiled' === $filter ? ' on' : '') . '" href="' . joe_gallery_esc($filterUrl('unfiled')) . '">未分类 <em>' . $unfiledCount . '</em></a>';
  $html .= '</div>';

  /* 新建相册 */
  $html .= '<div class="row" style="margin-top:12px">'
    . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '" class="row" style="flex:1">'
    . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
    . '<input type="hidden" name="action" value="album_create">'
    . '<input type="text" name="name" placeholder="新相册名，比如：李哲的相册" maxlength="30" required>'
    . '<button type="submit">新建相册</button>'
    . '</form></div>';

  /* 已有相册：改名 / 删除 */
  if (!empty($albums)) {
    foreach ($albums as $album) {
      $html .= '<div class="album-manage">'
        . '<span class="nm">' . joe_gallery_esc($album['name']) . '<i>' . joe_gallery_album_count($album['id']) . ' 张</i></span>'
        . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '">'
        . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
        . '<input type="hidden" name="action" value="album_rename">'
        . '<input type="hidden" name="album" value="' . joe_gallery_esc($album['id']) . '">'
        . '<input type="text" name="name" value="' . joe_gallery_esc($album['name']) . '" maxlength="30" required>'
        . '<button type="submit" class="mini">改名</button></form>'
        . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '" onsubmit="return confirm(\'删除相册「' . joe_gallery_esc($album['name']) . '」？里面的照片会回到「未分类」，照片文件不会被删。\')">'
        . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
        . '<input type="hidden" name="action" value="album_delete">'
        . '<input type="hidden" name="album" value="' . joe_gallery_esc($album['id']) . '">'
        . '<button type="submit" class="danger">删除相册</button></form>'
        . '</div>';
    }
  }
  $html .= '<p class="tip">删除相册只是把照片移回「未分类」，不会删文件；想彻底删照片，在下面的图片列表里单独删。</p></div>';

  /* ---------- 上传 ---------- */
  $html .= '<div class="card"><h2>上传照片</h2>'
    . '<form method="post" enctype="multipart/form-data" action="' . joe_gallery_esc($selfUrl) . '">'
    . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
    . '<input type="hidden" name="action" value="upload">'
    . '<div class="row"><input type="file" name="files[]" accept="image/*" multiple required></div>'
    . '<div class="row" style="margin-top:10px">'
    . '<select name="album"><option value="">未分类（不放进相册）</option>';
  foreach ($albums as $album) {
    $sel = $filter === (string) $album['id'] ? ' selected' : '';
    $html .= '<option value="' . joe_gallery_esc($album['id']) . '"' . $sel . '>放入相册：' . joe_gallery_esc($album['name']) . '</option>';
  }
  $html .= '</select>'
    . '<input type="text" name="album_new" placeholder="或在这里填新相册名（自动新建）" maxlength="30">'
    . '<input type="text" name="title" placeholder="统一标题（可选）">'
    . '<button type="submit">上传</button></div>'
    . '<p class="tip">支持 jpg / png / gif / webp，单张不超过 8MB，可一次多选；文件存放在 <code>usr/uploads/joe-gallery</code>，与文章附件互不影响。</p>'
    . '</form></div>';

  /* ---------- 外链 ---------- */
  $html .= '<div class="card"><h2>添加网址图片（外链）</h2>'
    . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '">'
    . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
    . '<input type="hidden" name="action" value="url">'
    . '<div class="row"><input type="url" name="url" placeholder="https://example.com/photo.jpg" required>'
    . '<input type="text" name="url_title" placeholder="标题（可选）">'
    . '<select name="album"><option value="">未分类</option>';
  foreach ($albums as $album) {
    $sel = $filter === (string) $album['id'] ? ' selected' : '';
    $html .= '<option value="' . joe_gallery_esc($album['id']) . '"' . $sel . '>放入相册：' . joe_gallery_esc($album['name']) . '</option>';
  }
  $html .= '</select><button type="submit">添加</button></div>'
    . '<p class="tip">外链只存地址、不下载文件；对方图床防盗链会导致前台裂图。</p>'
    . '</form></div>';

  /* ---------- 图片列表 ---------- */
  $listTitle = '' === $filterName ? '图库图片' : '「' . $filterName . '」里的照片';
  $html .= '<div class="card"><h2>' . joe_gallery_esc($listTitle) . '（' . count($shown) . ' 张）'
    . ('' !== $filter ? '<a class="sub" href="' . joe_gallery_esc($filterUrl('')) . '">看全部</a>' : '') . '</h2>';
  if (empty($shown)) {
    $html .= '<div class="empty">' . ('' === $filter ? '还没有图片，先上传几张吧' : '这个相册还没有照片，去上面上传时选择它') . '</div>';
  } else {
    $html .= '<div class="grid">';
    foreach ($shown as $item) {
      $src = joe_gallery_item_url($item);
      $title = isset($item['title']) && '' !== $item['title'] ? $item['title'] : '未命名';
      $albumName = joe_gallery_item_album_name($item);
      $html .= '<div class="item">'
        . '<a href="' . joe_gallery_esc($src) . '" target="_blank"><img class="thumb" src="' . joe_gallery_esc($src) . '" alt="' . joe_gallery_esc($title) . '" loading="lazy"></a>'
        . '<div class="meta">'
        . '<div class="line"><span class="name" title="' . joe_gallery_esc($src) . '">' . joe_gallery_esc($title) . '</span>'
        . '<span class="tag">' . ('' === $albumName ? '未分类' : joe_gallery_esc($albumName)) . '</span>'
        . '<span class="tag">' . ('local' === $item['type'] ? '本地' : '外链') . '</span></div>'
        . '<div class="line">'
        . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '" style="flex:1">'
        . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
        . '<input type="hidden" name="action" value="move">'
        . '<input type="hidden" name="id" value="' . joe_gallery_esc($item['id']) . '">'
        . '<select name="album"><option value="">未分类</option>';
      foreach ($albums as $album) {
        $sel = isset($item['album']) && $item['album'] === $album['id'] ? ' selected' : '';
        $html .= '<option value="' . joe_gallery_esc($album['id']) . '"' . $sel . '>' . joe_gallery_esc($album['name']) . '</option>';
      }
      $html .= '</select><button type="submit" class="mini">移动</button></form>'
        . '<form method="post" action="' . joe_gallery_esc($selfUrl) . '" onsubmit="return confirm(\'确定删除这张图片？\')">'
        . '<input type="hidden" name="_" value="' . joe_gallery_esc($token) . '">'
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . joe_gallery_esc($item['id']) . '">'
        . '<button type="submit" class="danger">删除</button></form>'
        . '</div>'
        . '</div></div>';
    }
    $html .= '</div>';
  }
  $html .= '<p class="tip">「移动」可以把这张照片换个相册；单张图片的 id 可在下面的调用示例里用 <code>ids</code> 指定（把鼠标放到图片名上可看到地址）。</p></div>';

  /* ---------- 调用说明 ---------- */
  $html .= '<div class="card"><h2>怎么在页面里调用</h2>'
    . '<p class="tip">在文章或页面的正文里单独一行插入短代码，发布后即渲染：<br>'
    . '<code>[joe-gallery albums]</code> 相册封面墙（推荐：点相册进入，看这个相册的照片）<br>'
    . '<code>[joe-gallery album="李哲的相册"]</code> 只显示某个相册（写相册名或 id 都行）<br>'
    . '<code>[joe-gallery]</code> 全部照片（不分相册）<br>'
    . '<code>[joe-gallery limit="6"]</code> 只取最新 6 张<br>'
    . '<code>[joe-gallery columns="4"]</code> 一行 4 张（2–6 可选，默认 3）<br>'
    . '<code>[joe-gallery ids="abc123,def456"]</code> 指定几张并按顺序排列<br>'
    . '点击缩略图会用主题自带的 fancybox 放大浏览，无需额外引入 JS。</p></div>';

  $html .= '</div></body></html>';
  return $html;
}

/* 注册内容过滤器：把短代码换成图库 */
\Typecho\Plugin::factory('Widget\Base\Contents')->contentEx = 'joe_gallery_content';
