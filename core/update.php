<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/* ============================================================
   多元主题 · 版本校验（客户端，只读不写）
   ------------------------------------------------------------
   本地版本：主题根目录 index.php 头部注释的 @version（_getVersion() 解析）
   对照版本：GitHub 仓库 main 分支上的 index.php —— 直接从仓库拉，不再依赖任何自建服务器
             依次尝试 raw.githubusercontent.com → jsdelivr 各节点，取到 @version 即用
   接口    ：/index.php/joe/api?routeType=update_check（仅管理员，GET）
   不做的事：不再下载安装包、不再备份覆盖目录。升级改为人工：点后台版本号 → 跳仓库 →
             按弹窗里的说明下载 zip、手动覆盖 usr/themes/ 下的主题目录。
   缓存    ：拉到的仓库版本号在 usr/uploads/duy_update_version.json 缓存 10 分钟，
             避免每次打开后台都去打一次外网。
   ============================================================ */

if (!function_exists('_duyUpdateRepo')) {

  /* 仓库与分支 */
  function _duyUpdateRepo()
  {
    return 'lizhe1178/Duoyuan';
  }

  function _duyUpdateBranch()
  {
    return 'main';
  }

  /* 仓库主页（后台点击版本号跳这里） */
  function _duyUpdateRepoUrl()
  {
    return 'https://github.com/' . _duyUpdateRepo();
  }

  /* 仓库主分支 zip 直链（弹窗里「去仓库下载」用） */
  function _duyUpdateZipUrl()
  {
    return _duyUpdateRepoUrl() . '/archive/refs/heads/' . _duyUpdateBranch() . '.zip';
  }

  /* 版本号读取源：都是仓库 index.php 的只读地址，前者不行自动换下一个 */
  function _duyUpdateVersionSources()
  {
    $repo = _duyUpdateRepo();
    $branch = _duyUpdateBranch();
    return array(
      'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/index.php',
      'https://cdn.jsdelivr.net/gh/' . $repo . '@' . $branch . '/index.php',
      'https://fastly.jsdelivr.net/gh/' . $repo . '@' . $branch . '/index.php',
      'https://gcore.jsdelivr.net/gh/' . $repo . '@' . $branch . '/index.php',
    );
  }

  /* 接口基址（前端调 /joe/api 用） */
  function _duyUpdateApiBase()
  {
    return rtrim(Helper::options()->siteUrl, '/') . '/index.php/joe/api';
  }

  /* 简易 GET（优先 curl，其次 file_get_contents） */
  function _duyUpdateHttpGet($url, $timeout = 10)
  {
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
      curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
      curl_setopt($ch, CURLOPT_USERAGENT, 'Duoyuan-Theme-Updater/' . _getVersion());
      $body = curl_exec($ch);
      $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      return ($body && $code >= 200 && $code < 300) ? $body : false;
    }
    $ctx = stream_context_create(array(
      'http' => array('timeout' => $timeout),
      'ssl' => array('verify_peer' => false, 'verify_peer_name' => false),
    ));
    return @file_get_contents($url, false, $ctx);
  }

  /* 缓存文件（放在 uploads 下，不进主题目录，升级覆盖不会被删） */
  function _duyUpdateCacheFile()
  {
    return __TYPECHO_ROOT_DIR__ . '/usr/uploads/duy_update_version.json';
  }

  /* 读缓存：10 分钟内有效 */
  function _duyUpdateCacheRead()
  {
    $file = _duyUpdateCacheFile();
    if (!is_file($file)) return null;
    $data = json_decode((string) @file_get_contents($file), true);
    if (!is_array($data) || empty($data['version']) || empty($data['time'])) return null;
    if (time() - (int) $data['time'] > 600) return null;
    return $data;
  }

  function _duyUpdateCacheWrite($version, $source)
  {
    $file = _duyUpdateCacheFile();
    if (!is_dir(dirname($file))) return;
    @file_put_contents($file, json_encode(array(
      'version' => $version,
      'source' => $source,
      'time' => time(),
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  }

  /* 从仓库读最新版本号 */
  function _duyUpdateRepoVersion()
  {
    $cached = _duyUpdateCacheRead();
    if ($cached) {
      return array('ok' => true, 'version' => $cached['version'], 'source' => $cached['source'], 'cached' => true);
    }

    $errors = array();
    foreach (_duyUpdateVersionSources() as $url) {
      $raw = _duyUpdateHttpGet($url, 10);
      if (false === $raw || '' === trim((string) $raw)) {
        $errors[] = $url . '（连不上）';
        continue;
      }
      if (preg_match('#@version\s+([0-9]+(?:\.[0-9]+)*)#i', (string) $raw, $m)) {
        _duyUpdateCacheWrite($m[1], $url);
        return array('ok' => true, 'version' => $m[1], 'source' => $url, 'cached' => false);
      }
      $errors[] = $url . '（返回内容里没有 @version）';
    }

    return array(
      'ok' => false,
      'msg' => '从仓库读取版本号失败，先确认服务器能访问 raw.githubusercontent.com 或 jsdelivr，再看仓库 main 分支的 index.php 有没有 @version。详情：' . implode('；', $errors),
    );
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

  /* ---------- 检查更新：只比对，不安装 ---------- */
  function _duyUpdateCheckApi($self)
  {
    if (!_duyUpdateIsAdmin()) {
      _duyUpdateOut($self, array('code' => 0, 'msg' => '只有管理员可以检查版本'));
    }

    $current = _getVersion();
    $repo = _duyUpdateRepoVersion();

    if (!$repo['ok']) {
      _duyUpdateOut($self, array(
        'code' => 0,
        'msg' => $repo['msg'],
        'current' => $current,
        'repoUrl' => _duyUpdateRepoUrl(),
        'zipUrl' => _duyUpdateZipUrl(),
      ));
    }

    $need = version_compare($repo['version'], $current, '>');
    _duyUpdateOut($self, array(
      'code' => 1,
      'msg' => $need ? ('仓库已是 v' . $repo['version'] . '，本地 v' . $current) : ('本地已是仓库最新 v' . $current),
      'current' => $current,
      'latest' => $repo['version'],
      'needUpdate' => $need,
      'repoUrl' => _duyUpdateRepoUrl(),
      'zipUrl' => _duyUpdateZipUrl(),
      'source' => $repo['source'],
      'cached' => !empty($repo['cached']),
    ));
  }
}
