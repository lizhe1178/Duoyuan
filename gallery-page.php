<?php

/**
 * 图库
 *
 * @package custom
 *
 **/

?>
<!DOCTYPE html>
<html lang="zh-CN"<?php _grayHtmlAttr(); ?>>

<head>
  <?php $this->need('public/include.php'); ?>
  <style>
    .joe-gallery-page .joe_detail__article { margin-bottom: 15px; }
    .joe-gallery-page__empty {
      padding: 60px 20px;
      text-align: center;
      color: var(--minor, #909399);
      font-size: 13px;
      border: 1px dashed var(--classB, #e4e7ed);
      border-radius: 6px;
    }
    .joe-gallery-page .joe-gallery { margin-bottom: 0; }
    /* 相册区与照片区的小标题（1.3.2 相册） */
    .joe-gallery-page__hd {
      font-size: 15px;
      font-weight: 600;
      color: var(--routine, #303133);
      margin: 22px 0 12px;
      padding-left: 10px;
      border-left: 3px solid var(--theme, #409eff);
      line-height: 1;
    }
    .joe-gallery-page__hd:first-child { margin-top: 0; }
    .joe-gallery-page__body { padding-bottom: 10px; }
  </style>
</head>

<body>
  <div id="Joe">
    <?php $this->need('public/header.php'); ?>
    <div class="joe_container">
      <div class="joe_main">
        <div class="joe_detail joe-gallery-page">
          <h1 class="joe_detail__title"><?php $this->title() ?></h1>
          <?php if ('' !== trim((string) $this->content)) : ?>
            <div class="joe_detail__article">
              <?php $this->content() ?>
            </div>
          <?php endif; ?>
          <?php if (function_exists('joe_gallery_page_body') && function_exists('joe_gallery_enabled') && joe_gallery_enabled()) : ?>
            <div class="joe-gallery-page__body"><?php echo joe_gallery_page_body(4); ?></div>
          <?php else : ?>
            <div class="joe-gallery-page__empty">图库整理中，稍后再来看看吧</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $this->need('public/footer.php'); ?>
  </div>
</body>

</html>
