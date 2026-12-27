<?php

/**
 * 电台数据层（主题内部共用）
 *
 * radio.php 页面渲染与 core/music-api.php 接口都从这里取数据：
 * 歌单曲目、单曲信息、播放直链、封面、歌词、搜索，全部走 meting 内核并落 cache/ 缓存。
 */

if (!defined('DUY_MUSIC_LIB')) {
    define('DUY_MUSIC_LIB', 1);

    /* 客户端标识：meting 不带 cookie 时歌单只回一首，带上就按整单返回（默认这串够用） */
    if (!defined('DUY_MUSIC_COOKIE')) {
        define('DUY_MUSIC_COOKIE', 'os=pc; appver=8.9.70');
    }

    /* 想放会员曲的话，在后台把这个常量换成自己的 MUSIC_U（只填 MUSIC_U 的值） */
    if (!defined('DUY_MUSIC_U')) {
        define('DUY_MUSIC_U', '');
    }

    function duy_music_source($source)
    {
        $source = strtolower(trim((string) $source));
        $allow = array('netease', 'tencent', 'kugou', 'baidu', 'kuwo');
        return in_array($source, $allow, true) ? $source : 'netease';
    }

    function duy_music_cache_dir()
    {
        $dir = dirname(__DIR__) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    function duy_music_cache_read($key, $ttl)
    {
        $file = duy_music_cache_dir() . '/' . $key . '.json';
        if (!is_file($file) || (time() - (int) filemtime($file)) >= $ttl) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) && !empty($data['data']) ? $data : null;
    }

    function duy_music_cache_write($key, $payload)
    {
        @file_put_contents(duy_music_cache_dir() . '/' . $key . '.json', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $payload;
    }

    function duy_music_api($source = 'netease')
    {
        require_once __DIR__ . '/Meting.php';
        $source = duy_music_source($source);
        $api = new Metowolf\Meting($source);
        $api->format(true);
        if ('netease' === $source) {
            $api->cookie('' !== DUY_MUSIC_U ? DUY_MUSIC_COOKIE . '; MUSIC_U=' . DUY_MUSIC_U : DUY_MUSIC_COOKIE);
        }
        return $api;
    }

    function duy_music_is_https()
    {
        if (!empty($_SERVER['HTTPS']) && 'off' !== strtolower((string) $_SERVER['HTTPS'])) {
            return true;
        }
        return 443 === (int) ($_SERVER['SERVER_PORT'] ?? 0);
    }

    /* 歌单：name / cover / tracks[] */
    function duy_music_playlist($id, $source = 'netease')
    {
        $id = preg_replace('/[^0-9A-Za-z_]/', '', (string) $id);
        $source = duy_music_source($source);
        if ('' === $id) {
            return null;
        }
        $hit = duy_music_cache_read('music-playlist-' . $source . '-' . $id, 21600);
        if ($hit) {
            return $hit['data'];
        }

        $raw = json_decode((string) duy_music_api($source)->format(false)->playlist($id), true);
        $playlist = isset($raw['playlist']) ? $raw['playlist'] : array();
        $tracks = array();
        if (!empty($playlist['tracks']) && is_array($playlist['tracks'])) {
            foreach ($playlist['tracks'] as $one) {
                if (empty($one['id']) || empty($one['name'])) {
                    continue;
                }
                $artist = array();
                foreach ((array) (isset($one['ar']) ? $one['ar'] : array()) as $a) {
                    if (!empty($a['name'])) {
                        $artist[] = $a['name'];
                    }
                }
                $cover = isset($one['al']['picUrl']) ? (string) $one['al']['picUrl'] : '';
                if ('' !== $cover && duy_music_is_https()) {
                    $cover = str_replace('http://', 'https://', $cover);
                }
                $tracks[] = array(
                    'id' => (string) $one['id'],
                    'name' => (string) $one['name'],
                    'artist' => implode(' / ', $artist),
                    'album' => isset($one['al']['name']) ? (string) $one['al']['name'] : '',
                    'dt' => isset($one['dt']) ? (int) $one['dt'] : 0,
                    'pic' => $cover,
                    'source' => $source,
                );
            }
        }
        if (empty($tracks)) {
            return null;
        }

        $data = array(
            'name' => isset($playlist['name']) ? (string) $playlist['name'] : '',
            'cover' => isset($playlist['coverImgUrl']) ? (string) $playlist['coverImgUrl'] : '',
            'tracks' => $tracks,
        );
        if (duy_music_is_https()) {
            $data['cover'] = str_replace('http://', 'https://', $data['cover']);
        }
        duy_music_cache_write('music-playlist-' . $source . '-' . $id, array('code' => 200, 'data' => $data));
        return $data;
    }

    /* 单曲信息：name / artist / album / dt / cover（网易云单曲详情接口） */
    function duy_music_song($id)
    {
        $id = preg_replace('/\D/', '', (string) $id);
        if ('' === $id) {
            return null;
        }
        $hit = duy_music_cache_read('music-song-' . $id, 2592000);
        if ($hit) {
            return $hit['data'];
        }

        $data = null;
        $ch = curl_init('https://music.163.com/api/song/detail?ids=[' . $id . ']');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => array(
                'Referer: https://music.163.com/',
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
            ),
        ));
        $body = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string) $body, true);
        if (!empty($json['songs'][0])) {
            $one = $json['songs'][0];
            $artist = array();
            foreach ((array) (isset($one['artists']) ? $one['artists'] : array()) as $a) {
                if (!empty($a['name'])) {
                    $artist[] = $a['name'];
                }
            }
            $data = array(
                'id' => $id,
                'name' => isset($one['name']) ? (string) $one['name'] : ('歌曲 ' . $id),
                'artist' => implode(' / ', $artist),
                'album' => isset($one['album']['name']) ? (string) $one['album']['name'] : '',
                'dt' => isset($one['duration']) ? (int) $one['duration'] : 0,
                'cover' => isset($one['album']['picUrl']) ? (string) $one['album']['picUrl'] : '',
                'source' => 'netease',
            );
        }
        if (!$data) {
            return null;
        }
        duy_music_cache_write('music-song-' . $id, array('code' => 200, 'data' => $data));
        return $data;
    }

    /* 播放直链：拿不到就返回 null */
    function duy_music_url($id, $source = 'netease')
    {
        $id = preg_replace('/[^0-9A-Za-z_]/', '', (string) $id);
        $source = duy_music_source($source);
        if ('' === $id) {
            return null;
        }
        $hit = duy_music_cache_read('music-url-' . $source . '-' . $id, 300);
        if ($hit) {
            return $hit['data']['url'];
        }

        $raw = json_decode((string) duy_music_api($source)->url($id, 320), true);
        $url = isset($raw['url']) ? trim((string) $raw['url']) : '';
        if ('' === $url) {
            return null;
        }
        if (duy_music_is_https()) {
            $url = str_replace('http://', 'https://', $url);
        }
        duy_music_cache_write('music-url-' . $source . '-' . $id, array('code' => 200, 'data' => array(
            'url' => $url,
            'br' => isset($raw['br']) ? (int) $raw['br'] : 0,
        )));
        return $url;
    }

    function duy_music_pic($id, $source = 'netease')
    {
        $id = preg_replace('/[^0-9A-Za-z_]/', '', (string) $id);
        $source = duy_music_source($source);
        if ('' === $id) {
            return '';
        }
        $hit = duy_music_cache_read('music-pic-' . $source . '-' . $id, 604800);
        if ($hit) {
            return $hit['data']['url'];
        }

        $url = '';
        /* 网易云：meting 拼的 {id}.jpg 对不少新歌是 404，优先取单曲详情的专辑封面 */
        if ('netease' === $source) {
            $song = duy_music_song($id);
            if (!empty($song['cover'])) {
                $url = (string) $song['cover'];
            }
        }
        if ('' === $url) {
            $raw = json_decode((string) duy_music_api($source)->pic($id, 300), true);
            $url = isset($raw['url']) ? trim((string) $raw['url']) : '';
        }
        if ('' !== $url && duy_music_is_https()) {
            $url = str_replace('http://', 'https://', $url);
        }
        if ('' !== $url) {
            duy_music_cache_write('music-pic-' . $source . '-' . $id, array('code' => 200, 'data' => array('url' => $url)));
        }
        return $url;
    }

    function duy_music_lyric($id, $source = 'netease')
    {
        $id = preg_replace('/[^0-9A-Za-z_]/', '', (string) $id);
        $source = duy_music_source($source);
        if ('' === $id) {
            return array('lyric' => '', 'tlyric' => '');
        }
        $hit = duy_music_cache_read('music-lyric-' . $source . '-' . $id, 604800);
        if ($hit) {
            return $hit['data'];
        }
        $raw = json_decode((string) duy_music_api($source)->lyric($id), true);
        $data = array(
            'lyric' => isset($raw['lyric']) ? (string) $raw['lyric'] : '',
            'tlyric' => isset($raw['tlyric']) ? (string) $raw['tlyric'] : '',
        );
        duy_music_cache_write('music-lyric-' . $source . '-' . $id, array('code' => 200, 'data' => $data));
        return $data;
    }

    /* 搜索：返回精简曲目数组
     * meting 返回一维数组，字段 id / name / artist[] / album / pic_id / url_id / lyric_id / source
     */
    function duy_music_search($keywords, $source = 'netease', $page = 1, $limit = 20)
    {
        $keywords = trim((string) $keywords);
        $source = duy_music_source($source);
        $page = max(1, (int) $page);
        $limit = min(50, max(1, (int) $limit));
        if ('' === $keywords) {
            return array();
        }

        $raw = json_decode((string) duy_music_api($source)->search($keywords, array(
            'page' => $page,
            'limit' => $limit,
        )), true);

        if (!is_array($raw)) {
            return array();
        }
        if (isset($raw['result']['songs'])) {
            $raw = $raw['result']['songs'];
        } elseif (isset($raw['result']) && is_array($raw['result'])) {
            $raw = $raw['result'];
        }
        if (!is_array($raw)) {
            return array();
        }

        $tracks = array();
        foreach ($raw as $one) {
            if (!is_array($one) || empty($one['id']) || empty($one['name'])) {
                continue;
            }
            $artist = isset($one['artist']) ? $one['artist'] : '';
            if (is_array($artist)) {
                $artist = implode(' / ', $artist);
            }
            $tracks[] = array(
                'id' => (string) $one['id'],
                'name' => (string) $one['name'],
                'artist' => (string) $artist,
                'album' => isset($one['album']) ? (string) $one['album'] : '',
                'dt' => 0,
                'source' => isset($one['source']) ? (string) $one['source'] : $source,
                'pic_id' => isset($one['pic_id']) ? (string) $one['pic_id'] : '',
            );
        }
        return $tracks;
    }
}
