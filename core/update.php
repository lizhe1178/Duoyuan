<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/* ============================================================
   多元主题 · 版本校验与升级（客户端）
   ------------------------------------------------------------
   版本号来源：主题根目录 index.php 头部注释的 @version（_getVersion() 解析）
   清单来源  ：后台设置「更新清单地址」，由独立发布台（Duoyuan-发布台）发布生成
   接口      ：/index.php/joe/api?routeType=update_check   读清单比对
                /index.php/joe/api?routeType=update_run     下载 → 备份 → 覆盖
   仅管理员可用；升级前把当前主题整目录改名备份，失败自动回滚。

   清单（update.json）格式，由发布台生成，客户端只读不写：
     {
       "version":   "1.3.1",                 新版版本号（要和包里 index.php 的 @version 一致）
       "package":   "https://…/Duoyuan-v1.3.1.zip",  升级包直链，必须 http(s)
       "date":      "2026-12-24",
       "changelog": ["一条改动", "另一条改动"],  也允许直接给多行字符串
       "updated":   "2026-12-24 16:17:33"
     }

   升级落盘规则：
     1. 下载到  usr/themes/.duy_update_<时间戳>.zip
     2. 当前目录改名为 usr/themes/Duoyuan_backup_<版本去点>_<YmdHis>
     3. 按包内唯一的 <主题名>/ 一支解压成新的主题目录
     4. 任何一步失败 → 删半成品 + 把备份改名回来（回滚）
     5. 备份只保留最近 3 份，更早的自动清理；装完从新 index.php 回读版本号
   ============================================================ */

if (!function_exists('_duyUpdateManifestUrl')) {

  /* 清单地址（后台设置，留空用默认） */
  function _duyUpdateManifestUrl()
  {
    $url = trim((string) Helper::options()->JDY_UpdateUrl);
    if ('' === $url) $url = 'https://www.xs2012.cn/duoyuan/update.json';
    return $url;
  }

  /* 主题目录 / 主题父目录 */
  function _duyUpdateThemeDir()
  {
    return rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
  }

  function _duyUpdateThemesDir()
  {
    return dirname(_duyUpdateThemeDir());
  }

  /* 接口基址 */
  function _duyUpdateApiBase()
  {
    return rtrim(Helper::options()->siteUrl, '/') . '/index.php/joe/api';
  }

  /* 简易 GET（优先 curl，其次 file_get_contents），可落盘 */
  function _duyUpdateHttpGet($url, $timeout = 12, $saveTo = null)
  {
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
      curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
      curl_setopt($ch, CURLOPT_USERAGENT, 'Duoyuan-Theme-Updater/' . _getVersion());
      if (null !== $saveTo) {
        $fp = @fopen($saveTo, 'wb');
        if (!$fp) return false;
        curl_setopt($ch, CURLOPT_FILE, $fp);
        $ok = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        fclose($fp);
        curl_close($ch);
        return ($ok && $code >= 200 && $code < 300 && is_file($saveTo) && filesize($saveTo) > 0);
      }
      $body = curl_exec($ch);
      $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      return ($body && $code >= 200 && $code < 300) ? $body : false;
    }
    $ctx = stream_context_create(array('http' => array('timeout' => $timeout), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
    if (null !== $saveTo) {
      return @copy($url, $saveTo, $ctx);
    }
    return @file_get_contents($url, false, $ctx);
  }

  /* 拉清单并校验 */
  function _duyUpdateManifest()
  {
    $raw = _duyUpdateHttpGet(_duyUpdateManifestUrl(), 12);
    if (false === $raw || '' === trim((string) $raw)) {
      return array('ok' => false, 'msg' => '拉取更新清单失败：' . _duyUpdateManifestUrl() . '（检查地址、证书或服务器是否允许外连）');
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
      return array('ok' => false, 'msg' => '更新清单不是合法 JSON，检查发布台输出的 update.json');
    }
    $version = isset($data['version']) ? trim((string) $data['version']) : '';
    $package = isset($data['package']) ? trim((string) $data['package']) : '';
    if ('' === $version || !preg_match('#^[0-9]+(\.[0-9]+)*$#', $version)) {
      return array('ok' => false, 'msg' => '更新清单里的 version 缺失或格式不对');
    }
    if ('' === $package || !preg_match('#^https?://#i', $package)) {
      return array('ok' => false, 'msg' => '更新清单里的 package 缺失或不是 http(s) 地址');
    }
    $logs = isset($data['changelog']) ? $data['changelog'] : array();
    if (is_string($logs)) $logs = preg_split('/\r\n|\r|\n/', $logs);
    $clean = array();
    foreach ((array) $logs as $l) {
      $l = trim((string) $l);
      if ('' !== $l) $clean[] = $l;
    }
    return array(
      'ok' => true,
      'version' => $version,
      'package' => $package,
      'date' => isset($data['date']) ? (string) $data['date'] : '',
      'changelog' => $clean,
      'updated' => isset($data['updated']) ? (string) $data['updated'] : '',
      'url' => _duyUpdateManifestUrl(),
    );
  }

  /* 读某个主题目录 index.php 里的 @version */
  function _duyUpdateReadVersion($dir)
  {
    $file = rtrim(str_replace('\\', '/', $dir), '/') . '/index.php';
    if (!is_file($file)) return '';
    $head = (string) @file_get_contents($file, false, null, 0, 1200);
    return preg_match('#@version\s+([0-9]+(?:\.[0-9]+)*)#i', $head, $m) ? $m[1] : '';
  }

  /* 管理员判定 */
  function _duyUpdateIsAdmin()
  {
    try {
      $user = \Widget\User::alloc();
      return $user->hasLogin() && $user->pass('administrator', true);
    } catch (\Exception $e) {
      return false;
    }
  }

  /* 统一 JSON 输出（必须 200，否则前端会被 404 页截断） */
  function _duyUpdateOut($self, $arr)
  {
    $self->response->setStatus(200);
    $self->response->throwJson($arr);
  }

  /* ---------- 检查更新 ---------- */
  function _duyUpdateCheckApi($self)
  {
    if (!_duyUpdateIsAdmin()) _duyUpdateOut($self, array('code' => 0, 'msg' => '只有管理员可以检查更新'));

    $current = _getVersion();
    $man = _duyUpdateManifest();
    if (!$man['ok']) _duyUpdateOut($self, array('code' => 0, 'msg' => $man['msg'], 'current' => $current));

    $need = version_compare($man['version'], $current, '>');
    $payload = array(
      'code' => 1,
      'msg' => $need ? ('发现新版本 v' . $man['version']) : ('已是最新版本 v' . $current),
      'current' => $current,
      'latest' => $man['version'],
      'needUpdate' => $need,
      'date' => $man['date'],
      'changelog' => $man['changelog'],
      'package' => $man['package'],
      'manifest' => $man['url'],
    );

    /* 自动升级：清单比本地新就直接装 */
    if ($need && 'on' === (string) Helper::options()->JDY_AutoUpdate) {
      $ins = _duyUpdateInstall($man['version'], $man['package']);
      $payload['auto'] = true;
      $payload['autoResult'] = $ins;
      if (!empty($ins['code'])) {
        $payload['installed'] = true;
        $payload['current'] = isset($ins['to']) ? $ins['to'] : $man['version'];
        $payload['needUpdate'] = false;
        $payload['msg'] = '已自动升级到 v' . $payload['current'];
      }
    }
    _duyUpdateOut($self, $payload);
  }

  /* ---------- 立即升级 ---------- */
  function _duyUpdateRunApi($self)
  {
    if (!_duyUpdateIsAdmin()) _duyUpdateOut($self, array('code' => 0, 'msg' => '只有管理员可以升级主题'));
    if (!$self->request->isPost()) _duyUpdateOut($self, array('code' => 0, 'msg' => '升级必须用 POST 提交'));

    $man = _duyUpdateManifest();
    if (!$man['ok']) _duyUpdateOut($self, array('code' => 0, 'msg' => $man['msg']));

    if (!version_compare($man['version'], _getVersion(), '>')) {
      _duyUpdateOut($self, array('code' => 0, 'msg' => '当前已是最新版本 v' . _getVersion()));
    }
    _duyUpdateOut($self, _duyUpdateInstall($man['version'], $man['package']));
  }

  /* ---------- 安装：下载 → 校验 → 备份 → 覆盖 ---------- */
  function _duyUpdateInstall($newVersion, $packageUrl)
  {
    if (!class_exists('ZipArchive')) {
      return array('code' => 0, 'msg' => 'PHP 缺少 zip 扩展，无法解压升级包');
    }
    $themesDir = _duyUpdateThemesDir();
    $themeDir  = _duyUpdateThemeDir();
    $themeName = basename($themeDir);

    if (!is_writable($themesDir) || !is_writable($themeDir)) {
      return array('code' => 0, 'msg' => '主题目录不可写，先给 ' . $themesDir . ' 写权限');
    }

    /* 1. 下载 */
    $tmpZip = $themesDir . '/.duy_update_' . time() . '.zip';
    if (!_duyUpdateHttpGet($packageUrl, 180, $tmpZip)) {
      @unlink($tmpZip);
      return array('code' => 0, 'msg' => '升级包下载失败：' . $packageUrl);
    }

    /* 2. 校验 zip 结构：只允许一层根目录，根目录里必须有 index.php */
    $zip = new ZipArchive();
    if (true !== $zip->open($tmpZip)) {
      @unlink($tmpZip);
      return array('code' => 0, 'msg' => '升级包不是有效 zip，可能下载不完整');
    }
    $root = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
      $name = str_replace('\\', '/', $zip->getNameIndex($i));
      if (substr($name, -10) === '/index.php' && 1 === substr_count(trim($name, '/'), '/')) {
        $root = substr($name, 0, strpos($name, '/'));
        break;
      }
    }
    if ('' === $root) {
      $zip->close();
      @unlink($tmpZip);
      return array('code' => 0, 'msg' => '升级包结构不对：里面要有一层主题目录（含 index.php），例如 Duoyuan/index.php');
    }

    /* 3. 备份：把当前主题整目录改名 */
    $oldVersion = _getVersion();
    $stamp = date('YmdHis');
    $backupDir = $themesDir . '/' . $themeName . '_backup_' . str_replace('.', '', $oldVersion) . '_' . $stamp;
    if (!@rename($themeDir, $backupDir)) {
      $zip->close();
      @unlink($tmpZip);
      return array('code' => 0, 'msg' => '备份失败：无法重命名 ' . $themeDir . '（检查占用或权限）');
    }

    /* 4. 解压到新主题目录 */
    @mkdir($themeDir, 0755, true);
    $files = 0;
    $okExtract = true;
    for ($i = 0; $i < $zip->numFiles; $i++) {
      $name = str_replace('\\', '/', $zip->getNameIndex($i));
      if (0 !== strpos($name, $root . '/')) continue;
      $rel = substr($name, strlen($root) + 1);
      if ('' === $rel) continue;
      $dest = $themeDir . '/' . $rel;
      if ('/' === substr($name, -1)) {
        @mkdir($dest, 0755, true);
        continue;
      }
      @mkdir(dirname($dest), 0755, true);
      $data = $zip->getFromIndex($i);
      if (false === $data || false === @file_put_contents($dest, $data)) {
        $okExtract = false;
        break;
      }
      $files++;
    }
    $zip->close();
    @unlink($tmpZip);

    /* 5. 失败回滚 */
    if (!$okExtract || !is_file($themeDir . '/index.php')) {
      _duyUpdateRemoveDir($themeDir);
      @rename($backupDir, $themeDir);
      return array('code' => 0, 'msg' => '解压失败，已回滚到 v' . $oldVersion . '（备份：' . basename($backupDir) . '）');
    }

    /* 6. 清理旧的备份，只留 3 份 */
    $backs = array();
    foreach ((array) @scandir($themesDir) as $d) {
      if (0 === strpos($d, $themeName . '_backup_') && is_dir($themesDir . '/' . $d)) $backs[] = $d;
    }
    usort($backs, 'strcmp');
    $drop = array_slice($backs, 0, max(0, count($backs) - 3));
    foreach ($drop as $d) _duyUpdateRemoveDir($themesDir . '/' . $d);

    $toVersion = _duyUpdateReadVersion($themeDir);
    if ('' === $toVersion) $toVersion = $newVersion;

    return array(
      'code' => 1,
      'msg' => '升级成功：v' . $oldVersion . ' → v' . $toVersion . '，写入 ' . $files . ' 个文件',
      'from' => $oldVersion,
      'to' => $toVersion,
      'backup' => basename($backupDir),
      'files' => $files,
    );
  }

  /* 递归删目录 */
  function _duyUpdateRemoveDir($dir)
  {
    if (!is_dir($dir)) return;
    foreach ((array) @scandir($dir) as $f) {
      if ('.' === $f || '..' === $f) continue;
      $path = $dir . '/' . $f;
      if (is_dir($path)) {
        _duyUpdateRemoveDir($path);
      } else {
        @unlink($path);
      }
    }
    @rmdir($dir);
  }
}
