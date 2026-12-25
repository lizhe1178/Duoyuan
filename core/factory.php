<?php

require_once("phpmailer.php");
require_once("smtp.php");

/* 加强评论拦截功能 */
Typecho_Plugin::factory('Widget_Feedback')->comment = array('Intercept', 'message');
class Intercept
{
  public static function message($comment)
  {
    /* 用户输入内容画图模式 */
    if (preg_match('/\{!\{(.*)\}!\}/', $comment['text'], $matches)) {
      /* 如果判断是否有双引号，如果有双引号，则禁止评论 */
      if (strpos($matches[1], '"') !== false || _checkXSS($matches[1])) {
        $comment['status'] = 'waiting';
      }
      /* 普通评论 */
    } else {
      /* 判断用户输入是否大于字符 */
      if (Helper::options()->JTextLimit && strlen($comment['text']) > Helper::options()->JTextLimit) {
        $comment['status'] = 'waiting';
      } else {
        /* 判断评论内容是否包含敏感词 */
        if (Helper::options()->JSensitiveWords) {
          if (_checkSensitiveWords(Helper::options()->JSensitiveWords, $comment['text'])) {
            $comment['status'] = 'waiting';
          }
        }
        /* 判断评论是否至少包含一个中文 */
        if (Helper::options()->JLimitOneChinese === "on") {
          if (preg_match("/[\x{4e00}-\x{9fa5}]/u", $comment['text']) == 0) {
            $comment['status'] = 'waiting';
          }
        }
      }
    }
    Typecho_Cookie::delete('__typecho_remember_text');
    return $comment;
  }
}

/* 邮件通知（1.3.1：失败不再影响评论提交，地址非法自动跳过） */
if (
  Helper::options()->JCommentMail === 'on' &&
  Helper::options()->JCommentMailHost &&
  Helper::options()->JCommentMailPort &&
  Helper::options()->JCommentMailFromName &&
  Helper::options()->JCommentMailAccount &&
  Helper::options()->JCommentMailPassword
) {
  Typecho_Plugin::factory('Widget_Feedback')->finishComment = array('Email', 'send');
}

class Email
{
  /**
   * 评论邮件通知入口
   * 约定：任何异常都在这里吞掉并写日志，绝不把异常抛回评论流程
   */
  public static function send($comment)
  {
    try {
      self::deliver($comment);
    } catch (Throwable $e) {
      error_log('[Duoyuan] 评论邮件通知发送失败: ' . $e->getMessage());
    }
  }

  /**
   * 统一校验邮箱，非法或空返回空字符串
   */
  private static function safeMail($mail)
  {
    $mail = trim((string) $mail);
    return ($mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL)) ? $mail : '';
  }

  /**
   * 真正的发送逻辑
   */
  private static function deliver($comment)
  {
    $options = Helper::options();
    $mail = new PHPMailer();
    $mail->isSMTP();
    $mail->SMTPAuth = true;
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 15;
    /* 加密方式：兼容旧版误写的 tsl，port 465 默认走 ssl */
    $secure = strtolower(trim((string) $options->JCommentSMTPSecure));
    if ($secure === 'tsl') $secure = 'tls';
    if ($secure !== 'ssl' && $secure !== 'tls') $secure = ((int) $options->JCommentMailPort === 465 ? 'ssl' : '');
    $mail->SMTPSecure = $secure;
    $mail->Host = $options->JCommentMailHost;
    $mail->Port = $options->JCommentMailPort;
    $mail->FromName = $options->JCommentMailFromName;
    $mail->Username = $options->JCommentMailAccount;
    $mail->From = $options->JCommentMailAccount;
    $mail->Password = $options->JCommentMailPassword;
    $mail->isHTML(true);
    $text = $comment->text;
    $text = preg_replace_callback(
      '/\:\:\(\s*(呵呵|哈哈|吐舌|太开心|笑眼|花心|小乖|乖|捂嘴笑|滑稽|你懂的|不高兴|怒|汗|黑线|泪|真棒|喷|惊哭|阴险|鄙视|酷|啊|狂汗|what|疑问|酸爽|呀咩爹|委屈|惊讶|睡觉|笑尿|挖鼻|吐|犀利|小红脸|懒得理|勉强|爱心|心碎|玫瑰|礼物|彩虹|太阳|星星月亮|钱币|茶杯|蛋糕|大拇指|胜利|haha|OK|沙发|手纸|香蕉|便便|药丸|红领巾|蜡烛|音乐|灯泡|开心|钱|咦|呼|冷|生气|弱|吐血|狗头)\s*\)/is',
      function ($match) use ($options) {
        return '<img style="max-height: 22px;" src="' . $options->themeUrl . '/assets/owo/paopao/' . str_replace('%', '', urlencode($match[1])) . '_2x.png"/>';
      },
      $text
    );
    $text = preg_replace_callback(
      '/\:\@\(\s*(高兴|小怒|脸红|内伤|装大款|赞一个|害羞|汗|吐血倒地|深思|不高兴|无语|亲亲|口水|尴尬|中指|想一想|哭泣|便便|献花|皱眉|傻笑|狂汗|吐|喷水|看不见|鼓掌|阴暗|长草|献黄瓜|邪恶|期待|得意|吐舌|喷血|无所谓|观察|暗地观察|肿包|中枪|大囧|呲牙|抠鼻|不说话|咽气|欢呼|锁眉|蜡烛|坐等|击掌|惊喜|喜极而泣|抽烟|不出所料|愤怒|无奈|黑线|投降|看热闹|扇耳光|小眼睛|中刀)\s*\)/is',
      function ($match) use ($options) {
        return '<img style="max-height: 22px;" src="' . $options->themeUrl . '/assets/owo/aru/' . str_replace('%', '', urlencode($match[1])) . '_2x.png"/>';
      },
      $text
    );
    $text = preg_replace('/\{!\{([^\"]*)\}!\}/', '<img style="max-width: 100%;vertical-align: middle;" src="$1"/>', $text);
    $html = '
            <style>.Joe{width:550px;margin:0 auto;border-radius:8px;overflow:hidden;font-family:"Helvetica Neue",Helvetica,"PingFang SC","Hiragino Sans GB","Microsoft YaHei","微软雅黑",Arial,sans-serif;box-shadow:0 2px 12px 0 rgba(0,0,0,0.1);word-break:break-all}.Joe_title{color:#fff;background:linear-gradient(-45deg,rgba(9,69,138,0.2),rgba(68,155,255,0.7),rgba(117,113,251,0.7),rgba(68,155,255,0.7),rgba(9,69,138,0.2));background-size:400% 400%;background-position:50% 100%;padding:15px;font-size:15px;line-height:1.5}</style>
            <div class="Joe"><div class="Joe_title">{title}</div><div style="background: #fff;padding: 20px;font-size: 13px;color: #666;"><div style="margin-bottom: 20px;line-height: 1.5;">{subtitle}</div><div style="padding: 15px;margin-bottom: 20px;line-height: 1.5;background: repeating-linear-gradient(145deg, #f2f6fc, #f2f6fc 15px, #fff 0, #fff 25px);">{content}</div><div style="line-height: 2">请注意：此邮件由系统自动发送，请勿直接回复。<br>若此邮件不是您请求的，请忽略并删除！</div></div></div>
        ';
    /* 文章链接（去掉锚点） */
    $permalink = (string) $comment->permalink;
    $hashPos = strrpos($permalink, '#');
    if ($hashPos !== false) $permalink = substr($permalink, 0, $hashPos);
    $title = htmlspecialchars((string) $comment->title, ENT_QUOTES, 'UTF-8');

    /* 收件人只算一次：被回复的人 + 博主（去重，博主自己不发给自己） */
    $ownerMail = '';
    $db = Typecho_Db::get();
    $authoInfo = $db->fetchRow($db->select('mail')->from('table.users')->where('uid = ?', $comment->ownerId));
    if ($authoInfo) $ownerMail = self::safeMail($authoInfo['mail']);

    $parentMail = '';
    if ($comment->parent != 0) {
      $parentInfo = $db->fetchRow($db->select('mail')->from('table.comments')->where('coid = ?', $comment->parent));
      if ($parentInfo) $parentMail = self::safeMail($parentInfo['mail']);
    }

    /* 依次尝试：被回复者 -> 博主（各发一封，地址相同只发一次） */
    $targets = array();
    if ($parentMail !== '' && $parentMail !== self::safeMail($comment->mail)) $targets[] = array('mail' => $parentMail, 'type' => 'reply');
    if ($ownerMail !== '' && $ownerMail !== self::safeMail($comment->mail) && $ownerMail !== $parentMail) $targets[] = array('mail' => $ownerMail, 'type' => 'owner');
    if (!$targets) return;

    foreach ($targets as $target) {
      $isReply = ($target['type'] === 'reply');
      /* 博主自己回复自己时不必再发 */
      if ($isReply && $comment->authorId == $comment->ownerId && $target['mail'] === $ownerMail) continue;
      $mail->clearAddresses();
      $mail->addAddress($target['mail']);
      if ($isReply) {
        $mail->Subject = '您在 [' . $comment->title . '] 的评论有了新的回复！';
        $mail->Body = strtr($html, array(
          "{title}" => '您在 [' . $title . '] 的评论有了新的回复！',
          "{subtitle}" => '博主：[ ' . htmlspecialchars((string) $comment->author, ENT_QUOTES, 'UTF-8') . ' ] 在《 <a style="color: #12addb;text-decoration: none;" href="' . $permalink . '" target="_blank">' . $title . '</a> 》上回复了您:',
          "{content}" => $text,
        ));
      } else {
        $mail->Subject = '您的文章 [' . $comment->title . '] 收到一条新的评论！';
        $mail->Body = strtr($html, array(
          "{title}" => '您的文章 [' . $title . '] 收到一条新的评论！',
          "{subtitle}" => htmlspecialchars((string) $comment->author, ENT_QUOTES, 'UTF-8') . ' [' . $comment->ip . '] 在您的《 <a style="color: #12addb;text-decoration: none;" href="' . $permalink . '" target="_blank">' . $title . '</a> 》上发表评论:',
          "{content}" => $text,
        ));
      }
      if (!$mail->send()) {
        error_log('[Duoyuan] 评论邮件通知未发出（' . $target['mail'] . '）: ' . $mail->ErrorInfo);
      }
    }
  }
}




/* 加强后台编辑器功能（多元主题内置：基于 Joe 编辑器的 CodeMirror6 Markdown 编辑器） */
if (Helper::options()->JEditor !== 'off') {
  Typecho_Plugin::factory('admin/write-post.php')->richEditor  = array('Editor', 'Edit');
  Typecho_Plugin::factory('admin/write-page.php')->richEditor  = array('Editor', 'Edit');
}

class Editor
{
  public static function Edit()
  {
    /* 多元设置：编辑器字号（只影响观感，不影响任何编辑能力） */
    $editorFontSize = (int) _getMultiOption('JDY_EditorFontSize', '14');
    if ($editorFontSize < 12 || $editorFontSize > 20) $editorFontSize = 14;
?>
    <link href="<?php _getAssets('assets/lib/APlayer@1.10.1/APlayer.min.css') ?>" rel="stylesheet" />
    <link href="<?php _getAssets('assets/lib/prism/prism.min.css'); ?>" rel="stylesheet">
    <link href="<?php _getAssets('assets/typecho/write/css/joe.write.min.css') ?>" rel="stylesheet" />
    <style>
      /* 多元主题：编辑器字号变量 */
      .cm-container .cm-editor,
      .cm-container .cm-scroller,
      .cm-container .cm-content,
      .cm-container .CodeMirror {
        font-size: <?php echo $editorFontSize; ?>px
      }
    </style>
    <script>
      window.DuoyuanConfig = window.JoeConfig = {
        /* 编辑器内部脚本统一读取 JoeConfig，这里保留同名对象以保证完全兼容 */
        name: '多元主题',
        version: '<?php echo _getVersion(); ?>',
        uploadAPI: '<?php echo Helper::security()->index('/action/upload'); ?>',
        emojiAPI: '<?php _getAssets('assets/typecho/write/json/emoji.json') ?>',
        expressionAPI: '<?php _getAssets('assets/typecho/write/json/expression.json') ?>',
        characterAPI: '<?php _getAssets('assets/typecho/write/json/character.json') ?>',
        playerAPI: <?php echo json_encode(_getPlayerBase(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        autoSave: <?php Helper::options()->autoSave(); ?>,
        themeURL: '<?php Helper::options()->themeUrl(); ?>',
        canPreview: false,
        fontSize: <?php echo $editorFontSize; ?>
      }
    </script>
    <script src="<?php _getAssets('assets/lib/APlayer@1.10.1/APlayer.min.js'); ?>"></script>
    <script src="<?php _getAssets('assets/lib/prism/prism.min.js'); ?>"></script>
    <script src="<?php _getAssets('assets/typecho/write/parse/parse.min.js') ?>"></script>
    <script src="<?php _getAssets('assets/typecho/write/dist/index.bundle.js') ?>"></script>
    <script src="<?php _getAssets('assets/js/joe.short.min.js') ?>"></script>
<?php
  }
}
