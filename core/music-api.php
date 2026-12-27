<?php

/**
 * 电台播放接口（站内备用接口，供 radio.php 的播放器调用）
 *
 *   music-api.php?types=url&id=3472139655&source=netease    取播放直链
 *   music-api.php?types=pic&id=3472139655&source=netease    取封面
 *   music-api.php?types=lyric&id=3472139655&source=netease  取歌词
 *   music-api.php?types=playlist&id=3778678&source=netease  取歌单曲目
 *   music-api.php?types=song&id=3472139655                  取单曲信息
 *   music-api.php?types=search&name=晴天&source=netease&page=1&count=20
 *
 * 数据与缓存都在 core/music-lib.php 里。
 */

error_reporting(0);

$types = isset($_GET['types']) ? strtolower(trim((string) $_GET['types'])) : '';
$source = isset($_GET['source']) ? trim((string) $_GET['source']) : 'netease';
$id = isset($_GET['id']) ? preg_replace('/[^0-9A-Za-z_]/', '', (string) $_GET['id']) : '';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function duy_music_out($code, $payload)
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$needId = array('url', 'pic', 'lyric', 'playlist', 'song');
if (!in_array($types, array_merge($needId, array('search')), true)) {
    duy_music_out(400, array('code' => 400, 'msg' => 'bad request', 'data' => null));
}
if (in_array($types, $needId, true) && '' === $id) {
    duy_music_out(400, array('code' => 400, 'msg' => 'bad request', 'data' => null));
}

require_once __DIR__ . '/music-lib.php';

if ('url' === $types) {
    $url = duy_music_url($id, $source);
    if (!$url) {
        duy_music_out(200, array('code' => 404, 'msg' => '这首歌暂时拿不到直链（版权或会员限制）', 'data' => null));
    }
    duy_music_out(200, array('code' => 200, 'data' => array('url' => $url)));
} elseif ('pic' === $types) {
    duy_music_out(200, array('code' => 200, 'data' => array('url' => duy_music_pic($id, $source))));
} elseif ('lyric' === $types) {
    duy_music_out(200, array('code' => 200, 'data' => duy_music_lyric($id, $source)));
} elseif ('song' === $types) {
    $song = duy_music_song($id);
    if (!$song) {
        duy_music_out(200, array('code' => 404, 'msg' => '没有这首单曲', 'data' => null));
    }
    duy_music_out(200, array('code' => 200, 'data' => $song));
} elseif ('search' === $types) {
    $name = isset($_GET['name']) ? trim((string) $_GET['name']) : '';
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $count = isset($_GET['count']) ? (int) $_GET['count'] : 20;
    $tracks = duy_music_search($name, $source, $page, $count);
    duy_music_out(200, array('code' => 200, 'data' => array('tracks' => $tracks)));
} else {
    $playlist = duy_music_playlist($id, $source);
    if (!$playlist) {
        duy_music_out(200, array('code' => 404, 'msg' => '没有拿到歌单', 'data' => null));
    }
    duy_music_out(200, array('code' => 200, 'data' => $playlist));
}
