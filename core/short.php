<?php

/* 播放器地址解析：后台「自定义播放器」优先 → 「播放器内核」选的 ArtPlayPro → 主题自带解析器
   返回形如 https://xxx/jx?url= ，前端只负责在后面拼上地址 */
if (!function_exists('_getPlayerBase')) {
    function _getPlayerBase()
    {
        $custom = trim((string) Helper::options()->JCustomPlayer);
        if ('' !== $custom) {
            /* 只填了域名或文件、没带查询参数时，自动补 ?url= */
            if (false === strpos($custom, '?')) {
                $custom = rtrim($custom, '/') . '?url=';
            }
            return $custom;
        }

        $themeUrl = rtrim(Helper::options()->themeUrl, '/');
        $kernel = trim((string) Helper::options()->JDY_PlayerKernel);

        /* ArtPlayPro 播放器：后台填了外部播放页就用外部，否则用主题内置那份 */
        if ('artplaypro' === $kernel) {
            $art = trim((string) Helper::options()->JDY_ArtPlayerUrl);
            if ('' !== $art) {
                if (false === strpos($art, '?')) {
                    $art = rtrim($art, '/') . '?url=';
                }
                return $art;
            }
            return $themeUrl . '/player/artplaypro/artplayer.html?url=';
        }

        /* 默认：Joe 播放器（主题自带解析器） */
        return $themeUrl . '/library/player.php?url=';
    }
}

function _parseContent($post, $login)
{
    $content = $post->content;
    $content = _parseReply($content);

    if (strpos($content, '{lamp/}') !== false) {
        $content = strtr($content, array(
            "{lamp/}" => '<span class="joe_lamp"></span>',
        ));
    }
    if (strpos($content, '{x}') !== false || strpos($content, '{ }') !== false) {
        $content = strtr($content, array(
            "{x}" => '<input type="checkbox" class="joe_checkbox" checked disabled></input>',
            "{ }" => '<input type="checkbox" class="joe_checkbox" disabled></input>'
        ));
    }
    if (strpos($content, '{music') !== false) {
        $content = preg_replace('/{music-list([^}]*)\/}/SU', '<joe-mlist $1></joe-mlist>', $content);
        $content = preg_replace('/{music([^}]*)\/}/SU', '<joe-music $1></joe-music>', $content);
    }
    if (strpos($content, '{mp3') !== false) {
        $content = preg_replace('/{mp3([^}]*)\/}/SU', '<joe-mp3 $1></joe-mp3>', $content);
    }
    if (strpos($content, '{bilibili') !== false) {
        $content = preg_replace('/{bilibili([^}]*)\/}/SU', '<joe-bilibili $1></joe-bilibili>', $content);
    }
    if (strpos($content, '{dplayer') !== false) {
        $player = _getPlayerBase();
        $content = preg_replace('/{dplayer([^}]*)\/}/SU', '<joe-dplayer player="' . $player . '" $1></joe-dplayer>', $content);
    }
    if (strpos($content, '{mtitle') !== false) {
        $content = preg_replace('/{mtitle([^}]*)\/}/SU', '<joe-mtitle $1></joe-mtitle>', $content);
    }
    if (strpos($content, '{abtn') !== false) {
        $content = preg_replace('/{abtn([^}]*)\/}/SU', '<joe-abtn $1></joe-abtn>', $content);
    }
    if (strpos($content, '{cloud') !== false) {
        $content = preg_replace('/{cloud([^}]*)\/}/SU', '<joe-cloud $1></joe-cloud>', $content);
    }
    if (strpos($content, '{anote') !== false) {
        $content = preg_replace('/{anote([^}]*)\/}/SU', '<joe-anote $1></joe-anote>', $content);
    }
    if (strpos($content, '{dotted') !== false) {
        $content = preg_replace('/{dotted([^}]*)\/}/SU', '<joe-dotted $1></joe-dotted>', $content);
    }
    if (strpos($content, '{message') !== false) {
        $content = preg_replace('/{message([^}]*)\/}/SU', '<joe-message $1></joe-message>', $content);
    }
    if (strpos($content, '{progress') !== false) {
        $content = preg_replace('/{progress([^}]*)\/}/SU', '<joe-progress $1></joe-progress>', $content);
    }
    if (strpos($content, '{hide') !== false) {
        $db = Typecho_Db::get();
        $hasComment = $db->fetchAll($db->select()->from('table.comments')->where('cid = ?', $post->cid)->where('mail = ?', $post->remember('mail', true))->limit(1));
        if ($hasComment || $login) {
            $content = strtr($content, array("{hide}" => "", "{/hide}" => ""));
        } else {
            $content = preg_replace('/{hide[^}]*}([\s\S]*?){\/hide}/', '<joe-hide></joe-hide>', $content);
        }
    }
    if (strpos($content, '{card-default') !== false) {
        $content = preg_replace('/{card-default([^}]*)}([\s\S]*?){\/card-default}/', '<section style="margin-bottom: 15px"><joe-card-default $1><span class="_temp" style="display: none">$2</span></joe-card-default></section>', $content);
    }
    if (strpos($content, '{callout') !== false) {
        $content = preg_replace('/{callout([^}]*)}([\s\S]*?){\/callout}/', '<section style="margin-bottom: 15px"><joe-callout $1><span class="_temp" style="display: none">$2</span></joe-callout></section>', $content);
    }
    if (strpos($content, '{alert') !== false) {
        $content = preg_replace('/{alert([^}]*)}([\s\S]*?){\/alert}/', '<section style="margin-bottom: 15px"><joe-alert $1><span class="_temp" style="display: none">$2</span></joe-alert></section>', $content);
    }
    if (strpos($content, '{card-describe') !== false) {
        $content = preg_replace('/{card-describe([^}]*)}([\s\S]*?){\/card-describe}/', '<section style="margin-bottom: 15px"><joe-card-describe $1><span class="_temp" style="display: none">$2</span></joe-card-describe></section>', $content);
    }
    if (strpos($content, '{tabs') !== false) {
        $content = preg_replace('/{tabs}([\s\S]*?){\/tabs}/', '<section style="margin-bottom: 15px"><joe-tabs><span class="_temp" style="display: none">$1</span></joe-tabs></section>', $content);
    }
    if (strpos($content, '{card-list') !== false) {
        $content = preg_replace('/{card-list}([\s\S]*?){\/card-list}/', '<section style="margin-bottom: 15px"><joe-card-list><span class="_temp" style="display: none">$1</span></joe-card-list></section>', $content);
    }
    if (strpos($content, '{timeline') !== false) {
        $content = preg_replace('/{timeline}([\s\S]*?){\/timeline}/', '<section style="margin-bottom: 15px"><joe-timeline><span class="_temp" style="display: none">$1</span></joe-timeline></section>', $content);
    }
    if (strpos($content, '{collapse') !== false) {
        $content = preg_replace('/{collapse}([\s\S]*?){\/collapse}/', '<section style="margin-bottom: 15px"><joe-collapse><span class="_temp" style="display: none">$1</span></joe-collapse></section>', $content);
    }
    if (strpos($content, '{gird') !== false) {
        $content = preg_replace('/{gird([^}]*)}([\s\S]*?){\/gird}/', '<section style="margin-bottom: 15px"><joe-gird $1><span class="_temp" style="display: none">$2</span></joe-gird></section>', $content);
    }
    if (strpos($content, '{copy') !== false) {
        $content = preg_replace('/{copy([^}]*)\/}/SU', '<joe-copy $1></joe-copy>', $content);
    }

    /* 图库短代码：[joe-gallery]、[joe-gallery albums]、[joe-gallery album="相册名"] …
       主题正文是走本函数输出的（不走 Typecho 的 contentEx 钩子），所以图库的
       短代码替换必须在这里接一次，否则写进文章里不会生效。函数在 core/gallery.php。 */
    if (stripos($content, '[joe-gallery') !== false && function_exists('joe_gallery_content')) {
        $content = joe_gallery_content($content, $post);
    }

    echo $content;
}
