<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/* 多元主题核心文件 */
require_once("core/core.php");

function themeConfig($form)
{
  $_db = Typecho_Db::get();
  $_prefix = $_db->getPrefix();
  try {
    if (!array_key_exists('views', $_db->fetchRow($_db->select()->from('table.contents')->page(1, 1)))) {
      $_db->query('ALTER TABLE `' . $_prefix . 'contents` ADD `views` INT DEFAULT 0;');
    }
    if (!array_key_exists('agree', $_db->fetchRow($_db->select()->from('table.contents')->page(1, 1)))) {
      $_db->query('ALTER TABLE `' . $_prefix . 'contents` ADD `agree` INT DEFAULT 0;');
    }
  } catch (Exception $e) {
  }
?>
  <?php
  /* 这两支文件改得频繁，带上文件修改时间做缓存钥匙：
     覆盖主题后浏览器一定会拿新文件，不用再教用户 Ctrl+F5。 */
  $duyCssVer = @filemtime(__DIR__ . '/assets/typecho/config/css/duy.update.admin.css') ?: _getVersion();
  $duyJsVer  = @filemtime(__DIR__ . '/assets/typecho/config/js/duy.update.admin.js') ?: _getVersion();
  ?>
  <link rel="stylesheet" href="<?php _getAssets('assets/typecho/config/css/joe.config.min.css') ?>">
  <link rel="stylesheet" href="<?php echo _getAssets('assets/typecho/config/css/duy.update.admin.css', false) . '?v=' . $duyCssVer ?>">
  <script src="<?php _getAssets('assets/typecho/config/js/joe.config.min.js') ?>"></script>
  <script src="<?php echo _getAssets('assets/typecho/config/js/duy.update.admin.js', false) . '?v=' . $duyJsVer ?>"></script>
  <div class="joe_config">
    <div>
      <div class="joe_config__aside">
        <div class="logo">多元主题 <span style="opacity:.65;font-weight:400;font-size:12px">v<?php echo _getVersion() ?></span></div>
        <ul class="tabs">
          <li class="item" data-current="joe_notice">最新公告</li>
          <li class="item" data-current="joe_global">全局设置</li>
          <li class="item" data-current="joe_index">首页设置</li>
          <li class="item" data-current="joe_multi">多元设置</li>
          <li class="item" data-current="joe_image">图片设置</li>
          <li class="item" data-current="joe_post">文章设置</li>
          <li class="item" data-current="joe_video">视频设置</li>
          <li class="item" data-current="joe_aside">侧栏设置</li>
          <li class="item" data-current="joe_other">其他设置</li>
        </ul>
        <?php require_once('core/backup.php'); ?>
      </div>
    </div>
    <div class="joe_config__notice">
      <div class="duy-update" id="duy-update"
        data-api="<?php echo htmlspecialchars(_duyUpdateApiBase(), ENT_QUOTES, 'UTF-8'); ?>"
        data-version="<?php echo htmlspecialchars(_getVersion(), ENT_QUOTES, 'UTF-8'); ?>"
        data-repo="<?php echo htmlspecialchars(_duyUpdateRepoUrl(), ENT_QUOTES, 'UTF-8'); ?>"
        data-zip="<?php echo htmlspecialchars(_duyUpdateZipUrl(), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="duy-update__hd">
          <div class="duy-update__info">
            <div class="duy-update__title">多元主题版本更新</div>
            <div class="duy-update__sub">
              当前版本
              <a class="duy-update__ver" id="duy-update-ver" href="<?php echo htmlspecialchars(_duyUpdateRepoUrl(), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">v<?php echo _getVersion(); ?></a>
              <span class="duy-update__badge" id="duy-update-badge">未检查</span>
            </div>
            <div class="duy-update__hint" id="duy-update-hint" style="display:none"></div>
          </div>
        </div>
      </div>
      <div class="duy-modal" id="duy-modal" hidden>
        <div class="duy-modal__mask" data-duy-close></div>
        <div class="duy-modal__panel" role="dialog" aria-modal="true" aria-labelledby="duy-modal-title">
          <div class="duy-modal__hd">
            <span id="duy-modal-title">升级方式：去仓库下载，手动覆盖</span>
            <button type="button" class="duy-modal__x" data-duy-close aria-label="关闭">×</button>
          </div>
          <div class="duy-modal__body">
            <p class="duy-modal__lead">先看清位置和要备份的东西，再去仓库下 zip 覆盖。下面按钮会新窗口打开 GitHub。</p>
            <ol class="duy-modal__steps">
              <li>
                <b>解压位置</b>：解压到站点的 <code>usr/themes/</code>，最终要得到 <code>usr/themes/Duoyuan/index.php</code>。
                仓库包解开是 <code>Duoyuan-main/</code> 一支，先改名成 <code>Duoyuan</code> 再覆盖，或把里面的文件拷进已有的 <code>Duoyuan/</code>。
              </li>
              <li>
                <b>先保存数据（很重要）</b>
                <ul>
                  <li>旧主题整个目录复制一份，改名 <code>Duoyuan_backup_日期</code>，出问题直接换回来；</li>
                  <li>主题设置存在数据库 <code>options</code> 表的 <code>theme:Duoyuan</code>，只覆盖主题文件不会动它，但改过设置建议先截图；</li>
                  <li>图库相册在 <code>usr/uploads/joe-gallery/</code>（<code>gallery.json</code> + 照片），不在主题目录内，覆盖不会删，稳妥起见一起备份；</li>
                  <li>直接改过主题里的 CSS / JS，先把改过的文件抄出来。</li>
                </ul>
              </li>
              <li>
                <b>覆盖后刷新后台</b>：版本号读的是 <code>index.php</code> 里的 <code>@version</code>，刷新即变成新版本；前台记得清一次缓存。
              </li>
            </ol>
            <p class="duy-modal__note">本主题不内置一键升级，也不会自动下载覆盖，升级由你在服务器上手动完成。</p>
          </div>
          <div class="duy-modal__ft">
            <a class="duy-modal__btn is-primary" id="duy-modal-repo" href="<?php echo htmlspecialchars(_duyUpdateRepoUrl(), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">打开仓库</a>
            <a class="duy-modal__btn" id="duy-modal-zip" href="<?php echo htmlspecialchars(_duyUpdateZipUrl(), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">直接下载 zip</a>
            <button type="button" class="duy-modal__btn" data-duy-close>知道了</button>
          </div>
        </div>
      </div>
      <?php $duyLog = function_exists('_duyChangelogLatest') ? _duyChangelogLatest() : array(); ?>
      <div class="duy-notice">
        <div class="duy-notice__hd">最新公告<span class="duy-notice__meta" id="duy-notice-meta"><?php echo !empty($duyLog) ? 'v' . htmlspecialchars($duyLog['version'], ENT_QUOTES, 'UTF-8') . ($duyLog['date'] !== '' ? ' · ' . htmlspecialchars($duyLog['date'], ENT_QUOTES, 'UTF-8') : '') : ''; ?></span></div>
        <div class="duy-notice__body" id="duy-notice-body">
          <p class="duy-notice__tip is-new" id="duy-notice-tip" style="display:none"></p>
          <?php if (!empty($duyLog['items'])): ?>
            <ul class="duy-notice__list">
              <?php foreach (array_slice($duyLog['items'], 0, 20) as $duyLine): ?>
                <li><?php echo htmlspecialchars($duyLine, ENT_QUOTES, 'UTF-8'); ?></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="duy-notice__tip">本版本没有登记公告内容，可查看主题目录下的 CHANGELOG.md。</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php
  $JFavicon = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JFavicon',
    NULL,
    'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAEAAAABACAYAAACqaXHeAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAAV/SURBVHhe5ZvLTxtXFIdZZpkly/4JWXbJmhAgfWEHyNgYYxscHqEtrwQcwiMYCC2RGpqoSJGioj4pqSrUhxRaRUKV0tIs8iBZRFUfZNEqpRIxzMyd03Pv3DtMhyGFO7gDniN9Msv5fufMvXfwuEimjiWNFysSUFKe1EMVCZIRHHfwsoNXBXGSqbIRdlAd10xiJrUOFCd1egQ/S2IIv8S9rdJGKC5L6cmypDGP8lDOqUAqOcc5LyUIA4UZr3BQHF6jNBCo4oSQMOdE3KQ6rjNq6k1qOSc5Sswkwoly6pAYpU6jLMaiamdCyb3AFeSqogUOH02RTFmK5I6lDDgI8vWcONKAJKLa5UYFirnSzusojnhpkjwto+IHVJ4FwFBzSWUjxNX+u0oTegQ7nysMeQ2SUZNUVMtwxe3LlDegAOUZjXXaBFfdWnTsC7TzpjwnpahJrrxZdKUvnHt+e/kmhpprVDaOcHWzSlPGRDDkNUhHVGiKqLNcXezzB3er26085RRiTUFZUu8MmrzJxmUzgBRZDJp8s8kKO+0FVB5aEPZgsxfyNU0Ern1gwN1lA9bWIC+lqgDLDwz4fI5AW9q7fCuC469VepVPdxH4bYVf5f9Uq38BDPTpnuRblQ0oKm/Qk17Hnnbdj1r53YDmBnn5NhoAfY73It9xnvDL8aemLunS8v8KQEaeLniTV/3pvqjPPiLS8qdFALLydKW/8La/AcxcI9Ly7TQA9u8rSXlKfQthq7Nf1d+tS8tbAcjKi31++ro/68CXX5jdl5V/HbECkJUXh5x3p0ne9n9n0Ymbw3vfq7wVgFd5+wlvaJRYDGdNLnBGbGQpIzqMcsZsjHMuciYctOLWtxfyb5zEAFCcBbAX8vvleLtTeSuAoMq/aQ8giPJWAEGV76ABoHwmqPKbAXBxL/KnWnW4uWDAw0cGrK7i05okf/4B8NMPBryFq32+5TuRIvZFpUf5nl4CT564C+2Wv23M38BHbRTMl3wXUsS+ofUgH0vocO++t64L7PKCK5M4XSiaD/mu2nUzAC/3PO2+m8xucZOnfH+L5E2+WwQgK08Xu6vveQ/ATVzw82Mjb/IsAPZSgqQ8ZXDIWwBu0nbu3CZ5k+8RAcjK022uMa1LL4Buwk4+vq7nTf6MPQAZebHPT03tfgrcZJ0s3zOgvT5/8lYAXuTFIWcsq8Ovv+xsN3CTdbLwFYGOVH7lz9ZgAOYLSd7k7Se8M506jAzpkBUMmoxyxjjjggGNcZEzgZzGrudz7IW8FcBeye+X4+1O5XtZADEzgCDKWwEEVb6vGgNgLx8GVN4KIKjyGXsAXuXb0xrc+JTAj7cNWMaHIycPcU+38903BN4Z03yVtwLwKn+uR4c7S+7iFKe8ndn3dd/kz9EAzBeO5eXTcQ0Wb7mLU9ykBY8YBCYHVF/krQBk5en9TrvvJk5xkxYIecr8J7ov8v0ncpsByMhTLo27B+AmLbDLUxYXiC/yVgCy8nSlH+zbGoCbtMApT/l6TvdF/jwLIKp2yspT2pIaLNlWfjdpgZs85QruBn7ImwHU6SFZebHPZ/vNKXCTFmwnT7vvl/wADYD+zMSLvDjkDHRr8C3u7TuVv7tE4MNp/zpP5VkAigLFXuWdJ7yRXo2RRUYpZ1UY44wjmWbVt3veLj+IsDdFUfzxXsnvh+PtTuWHws9yLACcgInAyVNCOfON8Xpl40jg5MP4d3itkgVAKx7VZ4MkPxzKLXF1s+gUBEbe2X1RSUXtDIL8cHjd/J2AW6H4TCHL4+dinwKHuO7WwnPBIRSfKVT5CeXpYa76/ELxTCHJ07F/bufdqknRSlD+5oGWDz2777rg7abSynolBjDTHNnIHRT5wfD6/HBVLsIVtqmion8Acqjoqmur/PUAAAAASUVORK5CYII=',
    '网站 Favicon 设置',
    '介绍：用于设置网站 Favicon，一个好的 Favicon 可以给用户一种很专业的观感 <br />
         格式：图片 URL地址 或 Base64 地址 <br />
         默认：主题内置的多元图标（64×64 PNG），填新的地址即可替换 <br />
         其他：免费转换 Favicon 网站 <a target="_blank" href="//tool.lu/favicon">tool.lu/favicon</a>'
  );
  $JFavicon->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JFavicon);

  $JLogo = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JLogo',
    NULL,
    'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAZAAAADICAYAAADGFbfiAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAB18SURBVHhe7Z1bkBzVfYd55CEPvKQKIgLyi4vyQ6TELzzqkSeQRIgv7HoltDu72otWAoHEVQLdEAIEIpQcQ7jYSAoELG4OFYItxwKEHaeEy5WSrbisxCFWqpIqJVWgkeaynfPrPme2p/ffPd093T2np39f1VfLzs70XDScb06f6ZkrCCGEEEIIIYQQQgghhBBCCCGEEEIIIYQQQgghhBBCCCGEEEIIIYQQQgghhBBCCCGEEEIIIYQQQgghhBBCCCHDzy3TzspbZ5xVxrWzrXW3zrV3St7mdybar8X0G73cuOjtCRyNtBnqWALX+52MdkOI45OtdernKuP4VONG/U9DCCH2sHbWuWGNGvzXzi2cUD/PqJ/OrYJ/Lnib31nPv+iy3fFrxplFvy6oArHEb/qdXvR2wZEQRyP81sZWqGMhrhNc73dq0TsENwiOC074HK81z03UGicmJpsHGRVCyEBYM7dw49pNCwfXzrXPqZ8OomFkPBaVwgEHEQ8VjY41rYrJ+cnJ5uFa7dJq/U9LCCHZg2goD6/e1D7vRsOoAsB4LFUKB7QlHn5VRJSNC+rnMcaEEJIZt8w7y9dsWjiudCDj4SlFwyiFA9obj26nao0TU9zFRQhJy23TztWYcZhwMB6LStEwSuGApYlHl63jk5P15fopQQgh0agZx1VYFF+9qV1nPJYqRcMohQOWMx6eGz0PTqsXFPopQgghS/HWOdoX/OFgPBaVomGUwgGHIB6uU7XGhY1cHyGESKze1JoKzjoYj0WlaBilcMBhicfGms+J5k79lCGEEMRj4WAwHIzHolI0jFI44DDGY3rRY2NjzpX66UMIqSJY71DxOMF4hCtFwyiFAw55PFzVaae5wE5IRcHbc1dvap9hPMKVomGUwgGrEA84Ayca56fHL6/UTylCSBVwZx5z7XOMR7hSNIxSOGCl4qGdruEARM5ECKkM3G0lR8MoRcMohQNWMR4dJ5pnuCZCSAXggrkcDaMUDaMUDljleMxqZyZax/VTjBAyjOCtuoxHuFI0jFI4IOOhnVCnTTT36acaIWSYuGXeWcXjPMKVomGUwgEZj8V4wDk3Ipe/rp9yhJBhwPtcKx5hHqYUDaMUDsh4LI2HZ6M+W7t0g37qEULKjgrEknUPxsNTioZRCgdkPMLi4QbEmRtvcD2EkGEAsw9+MKKsFA2jFA7IePSIh3aex4cQUn5UMF5kPJYqRcMohQMyHvHiscnzPf0UJISUkVvmnZWMx1KlaBilcEDGI1E8nE3jDWf2Dn56LyGlRUWD3yQYUIqGUQoHZDySxwPObWic1k9FQkiZcL/bg/HoUoqGUQoHZDzSxQPOQ85CCCkfKhzu2gfj4SlFwyiFAzIefcbD++8T+ilJCCkD+FwiHPfBeHhK0TBK4YCMR//xME6Pfc6vwyWkLOCoc8bDU4qGUQoHZDyyi4fn5XX6qUkIsR0VisOMB+NhQzw2e/ItvYSUhTWb2ucZDzkcUAoHZDxyiYfycn0HP+6dEPvBu68YDzkcUAoHZDzyiofnljv4IYuEWI+Kwz7GQ1YKB2Q88o2H9ph+ihJCbGXtbPsU47FUKRyQ8cg/Hlu8n+f1U5QQYitr5trnGY9upXBAxqOYeBi5DkKIxdwy71zFeHQrhQMyHsXGY8uGy+p8/IReQqwFC+iMx6JSOCDjUXw8XLmQToi93DrjrGI8PKVwQMZjQPFQ3nlHnQcUEmIra2db6xgPORyQ8RhgPLyfO/VTlRBiG/6AMB7dMh6DjQcDQojlrJlrbWY8lsp4DD4eDAghlnPrXHsn49Et42FHPBgQQixHCgjjwXjYEA94FwNCiL0EA8J4MB4WxYMBIcRm/AFhPBgPy+LBgBBiMyYgjAfjYWE8GBBCbAYBYTwYD0vjwYAQYjO3+QNSwnhsebDtPPVXC87xd5P7ZgLfiunbvXyn3fGdmL6bwB/4/OvnWs7DD7XKHA/IgBBiK52AlCge9zzcdn7+6YLzxUWHxKDRcJyzv15wnn3ai0lZ4rHV+1npgFx33Z999drlK504/tGX/uTL+mKEFIMbkBLF49U3F9wBkaTjk4/azt2byxGPqgfkj5f/6c1SKCSXXb9ilb4YIcVx24wXkDLEA7MO0j//dX7B2TJtfzyqHJBrr1sxI4VCEqHRFyOkWBCQMsTjO99lPLLk/ffavnDYGY8qBuQPv/KVP1i2fMXzUigkbY5Hkt1vtov7ou8W8dMdEDvjMbu9zfWOHHhiX8vqeMC7KxQQrGFce/2Ks9IANlDVbEjfxEQwIBVgMSB2xgNi3YNkzz//bMH2eFQmIMu+tGJEGriskAFhQMLwAmJvPCDXPvIBayGWx2PoA6IGpmuWLV/5fWnQskYGhAEJwx8QG+MB//t/9IhHMueeeavj4dy9fngDkmShfKAyIAxIGCYgtsYDkvzY/0jT3njcMZwBwVturVzrCJMBYUDCQEBsjgc+huT35/VoRzLnrmmL4zFkAcEgZP3uKkkGhAEJQ8XCC4gKgI3xgKf+iWsgefDZ7xbsjseQBKS04dCmPcKdAakAbkBUAGyNBzzyt9yNlQc4Kt3meNxT8oDgGI1l1688KQ1IcVSXvU9vKjOSHd2+8iSOS9EXTQwDUgH8AbExHnDqzpbzv/+nRz2SCfg4mD0PNK2ORxkDogaaazDwS4NQUrM8SNC9XQlmQf3Gg1QEExBb42E88AxnIVny9hst6+NRtoDk8Yo7i4gkfbcXQsN4kFggILbHA+K7O370E66FZMG//spb+7A9HmULCEiyiyiuaSPiBi3hu72WXb/igL44Ib2RAmJjPIzPvcyPNUkLdluVZeZh3FbCNZA8jipPsh6CRe80i/ZZ7jIjFSEYEJvjYdy0zZuN/Oa3nJHEAe+2woJ5GdY8uuIBS7qIjlfy0iDdpZodYNDGeoP494C9Zgfe+kuM6w2qbge/S4Skwh+QMsQDBr+CdtdjbWf/QZ9PRvuY4AHBx/0+0Yr0CcEnBQ/6fTzapwSfFjzUZbNLqw8S1IbGA5Y0ICA0DDoc+mzeJ/D2ERF3xpEmHEp88i/XO0hqTEDKGg/I7zC3+yPZU8cDljggmBF0DdiBcPjBIN513gjNNlQ0VvVzfAl2tblXTkhaEBDGg/GwMh6wxAEBZpDHT31SKO7HuQsDvWjCxXG/uD2Im75aQtKjYrEkIJ1wQDXYMx6Mx0DiAUsekKQkikgKuVBOMiUYkE44oBrsGQ/GY1Dx2I6fFQsIyON4EqyR5LnWUZpPFs7SlJ8RNlT4A9IJB+PBeCgHHY8qBsRdEM/wbcB6d1XuH8PBgFQUE5BOOBgPxkNpQzyqEhB3nQQff9LHusYS1bbirLtkBQNSURCQTjgYD8ZDaUs8hjUg7i4qNfj08w6qUCPe6ZUnDEhF6QqIGuwZD8bDlnjAe0seELzbCTOB3IJhxIwj7vbVebM+cJABqSidgKjBnvFgPKyKByxRQPQBffnHwicOBMSMxt0FJvw9KA5YzGMxnQGpKG5A1GDPeDAe1sUDliQgbjikQSYnEQzMbrwZTvyj2PN6JxYDUlG+sXExIIwH42FVPOD6emlmIHnPOjDb8C+MY61DOp9ozoMdA1JRTEDKHI9tD7ScXfvaXe4W3NNlq+NewX0xfdTv3kX3Cz4meMDnjntbjIff9ZdKFRB3cVwaaPoQswuEwj9zcGcdKibS+YsQodQ3pQMDUlEQkLLFY3pzy/ne0bZz8uMF59y/LTj/8Vm3nxXkf+bgv6v7c+rDtvPqK21n61zV41GugIAsZiGIBo4FQSj0Zjvk8VHxSZUC0i/S9fiNc51xA67PTrLgdiEgUjigFA2jFA2jFA6YJh6YXZz59dJoGKWBPg+lwT9rz/5qwTm4X3+ibiXjUb6ApJ2FuLunQqIB3O1meZxIH2YdkDiPGQNiKcGASOGAUjSMUjSMUjhgmng890JbjIZRGujzUBrs8/St170vgapaPO4rYUBArFmId6DfAaxpRC1sY1CMtb0CZUBIB39ApHBAKRpGKRpGKRwwTTwe2lXNeBiferSEXwYVMGk8ShuQkHdkmVlGnGMw9FuCU33HR95mHZA4u+XwrjN99lAYkAFgAiKFA0rRMErRMErhgGniUZttOb/8FzkcUBro81Aa2Ivy7JkF557ZasWjrAEB7joGZg7XrZjBwKZP7omNM46gmQckzjEsMRasGZABgIBI4YBSNIxSNIxSOGCaeMCoXVfSQJ+H0qBepL9XvvZKq1LxKHNAkoBdWHinFaIjDXi2iRmDvumZEOd++9++HAYDMgDCAiJFwyhFwyiFA6aNB3zvfcYD/viDdqXiAe8f4oBksZsqi8E8bJebJG6vvlgmIJ7S9QSNs9uPARkAUkCkaBilaBilcMB+4gFP/4LxgNiNVa14DF9A1CB3DQb9fmcb2I2EbenNpibO+oMRt1lfLDPixkufPRIGZAAEAyJFwyhFwyiFA/Ybj8nZFuPh8/7NVYrHcAQkq2gYs5h14JV/ktkPbnvUu8XSEueAyLhrLgzIAPAHRIqGUYqGUQoH7Dce5iNJ/Md9SAN9HkoDepFK8fjtbxYqFo/yBgSDmRp0s/2OD2UWsw5v11n8mOUVj7i7r/A46otEwoAMABMQKRpGKRpGKRwwq3jAf/gh4wF/+mG7YvEoX0AwwEuDVlb2uwaRZJcVzCseIO7Hn2A3l75IJAzIAEBApGgYpWgYpXDALOMB8bEl0kCfh9KAXqRSOIxvv96qWDxg+WYg7sxDGLiyMk1EELakbw/OMx5xZx8w7m3IOiB4nPFvicdOn0SCjEYERIqGUQoHzDoecOu2lvuZV9KAn6XSgF6kUjSMvzu34Oza3qxYPGA5d2Fh8JUGr6xMEpE0H3SI2OQVDxB79rF8xfP6Ij3JOiD+y+DfE7O3PB+TUhIWECkaRikcMI94mI9h//Z38p2FSAN6kUrR8HvsJW/2UaV4POD+LGdAsM7gH4Bieb33dbQJdu1ERsQdUFOswaSZ4SQhyWOT5Ot5swxI1AwJUQt+QnJlkQIiRcMohQPmGQ/jhx/Lg3+/SgN6kUrB8PvzT7y1j6rFo8wBAfFD4H1ku76YCwZx6bxBpQEWA2nS3VXGLN7hFQUG3SSzsySDdJYByXo2M7QEAyJFwyiFAxYRD7hxtuW8+lq2MxFpQC9SKRh+//7dtrNttprxKHtA3FexETMAvJLFQKXPvoSkEeknHDDqtmRF3PsEsf6gLxaLLAd9PKbSZf3GfXvxUOMPiBQNoxQOWFQ8/N8kiC+B+vQXchCSKA3oRSoFw/jLT9vO049Wb83DH4+yBwSoAbP7QDkERc1M1GAXa2E27qv1JK/qg+a93mFAEKTrDzPuY2TIMiCxZo/qPPrs1cUERIqGUQoHHEQ8/F9DOz3TdL898OWX286Ro55HY3rM75Fo/0bwVb+vSKrZkhafYRVHrHM8ubvpbJ2q2lt1PYPxGIaAAAzQeOWNmOiTYtNrFtO3BQ2Cyd8+nOqdZl+VthVUnz2SODM5XJ8+e3VBQKRoGKVwwEHHg99hPvzxgMMQkH5JtSDfQ8xY4ny+VBYk2W1lTDr7AJnOQITLBS1i1mY9oxuboQGRwgEZD8ajiHjAB8cYEMxc+lnbCJr3QrkBA2yq251yVhQ3IL3iFCfYCLA+e7UJC4gUDsh4MB6FxWNdNQOCAQ6DfJzPiUoiZgJFvWpG9KTb0Mt+Bua4AcFajL6ISJwZU69tVAYpIFI4IOPBeBQaj4oEBK943WBg4MphvQOzgKJ2V7nx6yN8/dzOuAFxFd7I4K43xVk8VyKQ+mLVJhgQKRyQ8WA8Co/HEAYEg5wXi5X3ZblbShLbx/Xpq86VJINvmNIxLUmRtpuHXP/Q+AMihQMyHozHQOJRwoDgFTQGbfc4AjWgYlaRdyiCFhkOQ7/3Mat1GWnbWcv1Dx8mIFI4IOPBeAwsHiULSK5vt40hYhXcLVMUuF7pNsURt1tvpm/c3YDCdWRpUW9CKAUIiBQOyHgwHgONByxRQLBfXBpw8hSvhjGg2bBLJc67l4JmGQ+AmZd0PVnK3Vc+xkICwngwHgOPByzZLqxCdlepmQ7WUIpaGE9CkohmseYhkfW71/xy9hFACgjjwXjYEI+H8LNkAcntFbCOBgZofVXWEudzpPJco8EMATMz6Xr7MevZ0lAQDAjjwXjYEo8yBgRkNQvBdvCK18aZRi8w2Mr3acXzRewC0hHJ7Iu9OPMIwR8QxoPxsCkeZQ1InFfgkm54vOMThuIzlrp2JbkzqOJnT1jcx+Dv3pYEb3Jw15ZUBPFvyTWPCExAyhaPnTtazuHDLef119vOj37Ydk59vBDLT2L60y7bHd9+o+W8/FzLeerRprNtjvGQwgGlaBilaBj98ShrQECvwcqdXagBCoPbsAQjiDsL0FHkIDykICBliseWzU03GlIceimFQjIsHh0/8jx5wvvIdcajWykaRikaxmA8Sh0QfVCdCYU+JmRVGXdHERKKFBBb47F3T8v5xx/bEQ+/b77Wcu6cZDygFA2jFA2jFA+4o6QBIaQSBANiazy23tV0PjxpXzyMR17wvrOc8ZCVomGUwgF3QAaEEHvxB8TWeMDjx+2NB/yZcu8D3jcIMh7dStEwSuGAbjwgA0KIvZiA2ByP/Y+2xDj0UgqFZBbxgB/8XZvxCChFwyiFA3biARkQQuwFAbE5HvCll5IHRAqFZFbxMN4zzXgYpWgYpXDA7ngwIIRYzXp/QNRgb1s84A/eTbb7SgqFZNbxgI/taDIeSikaRikccGk8IANCiLV0AqIGexvjMTOdbPFcCoVkHvGAzx3SAVGDPeOxVCkcUIrHTgaEELtxA6IGexvjAXFkedy37kqhkMwrHvDbB1VA1GDPeCxVCgcMiwcDQojlrJ9cDIiN8YBvxngHlhQKyTzjAXdvX5x9MB6LSuGAUfFgQAixHBMQW+MBX3g+ehFdCoVk3vGAW2uMR1ApHLBXPHaO1RkQQmwGAbE5HvhAxIfuDw+IFArJIuLx1qstxiOgFA4YJx4MCCGWIwXEpngYv/vi0ohIoZAsIh6nftJ2HphnPPxK4YBx4wEfZkAIsZdgQGyMBz6CfW5j0/ng/cW1ECkUkkXEAz57oMl4+JTCARPGgwEhxGb8AbE1HsZ7724677zVFkMhWUQ8MPN47mnGw68UDpgiHs7Do/YF5PFnjn15/6Ej3+/ymaPPP3bo6MiTT37vGn221Kht3Yxt4nr0SV30+ntSDjxzbJXa3oHOfTl05L7Hnz7S10fMP/bM0Rn3NoZsx70+9ZjpXxNR9OODbaW9rUH8z50df/ma+BH3Wd/+XDEBsT0eRnz50+FnWs5HJ6NDUkQ83jvecnbc2WA8fErhgKni8S1LA6IGRTVAOggG/hvq/+kPuKerwVOfNRW4PLYTNvj2+ntcMICp+3AS28I2O/dFBQSnYdAMG+R6ge2421ADoT6pg/kbrlOflAhcDpcPu/+9/p4E/LtiW1ltz3ff8djcp0/uQv0ts9ufOwhImeJh3LSx6TzyUMuNyatH2s5b31e+4fl2l61I34npu9oXnm05TzzScNc7uGDerRQOmDoelgdE+h8crxr14JD6+7N7DSC9/h6HTjyUUiQ696OPV96Ih3Q7zelp49Tr/vf6exJw/yG218+/qQG3CdtSnnVvozDLUKeXJyAbhIDYHg8jv4Z2yONRwoAA86o17QDQawDp9fc4dLYRsZuk3/uBy+HyCIY+yT+App6l4bJRt6vX3+OC3ZHYDh4HxAP/nTZ6BnP/sdsQPxFw/acO6vRMbn8hBAPCeDAeklI0jFI4YL/xeKSkAQHq72fxylX/moheA0ivv8cBt08avILgetLeDxCchbjXq37vZyBWly8kIGY7uK2+GdnN+s+pwG0yt80XkRH9Zxdzvf3e/kLwB4TxYDwkpWgYpXDALOJR5oCYgVP/moheA0ivv/cCAyIuj+3ok0LR9+Os/jUx5rHCdsyMJs71RoHLYzt5PT4GtY2uFwH4PU50ozCPh7lt5nniD6r6vXwBYTwYD0kpGkYpHDCreDAg+QyQ5vZjO/qkUPq5HwazDWXfsw+A243t5PX4APMY+Wcc6n64by6I2u3XC7Ndc9t8u8n8oSpXQBgPxkNSioZRCgfMMh4MSD4DpLn92I4+KZQsAuK7vr5nHwDbwLbyenyAut9L1jw6u7FC3j0VB/NY+G9b8PYGf7caKSCMB+MhRcMohQNmHQ+4q6xrIIeOnsTgq39NRK8BJIsBBpfHIKl/DaWf++EH28F19jv7AL3uf6+/98K3i8/b9ebTnK7PmhjcJum26cfH3VWofpYoIFON7YwH4+FXioZRCgfMJR6whAExuyXUoNC1OBoXs1YQtn0zwOhfU6EHw8i1jX7vhx8z+Opf+yLvx8dsHz9xHX79f9NnTwS2Id12M7tR4raXJyDjk611jAfjYZSiYZTCAXOLByxhQNxXk8q0r7Y7A7caSPRJXWDbGJD1r6kw9yEqDmqQdI9/yGLWkGVA8n583H+/iLjib2m3H/XcUdv0DuDUu8/Cnl9WYQLCeDAeUjSMUjhgrvGAJQoIXkXqgfJsPwutIGwQwYCf1eBiBqxgRBCMzvX3eT8M+nHJJCAgr8ens6gdsc5hHjecV58UG9yusNund525bzQIO491bKg1b2I8GA8pGkYpHDD3eCgfHv1iSj9VrcEMAuaVrh4czf/4M1m8YteDuBng3evR13EWxw/os/WNPhbBve2+++L+d1bxAGa7+te+yevxMduMuu/4m3u9ITOgKKICAjrHhkScxyo2TDZXMR6MR5hSOGAR8YC7R+rr9FPVGjB44X/uLjMcbIOY60jzijcu2La5niwCGASPD7atf82ULB+fuLfTvc4U/+bmuRP1GJv7k8e/Q+aMTTtXMx6Mh6QUDlhYPODYFzfqpyohxEYmJhsXGA/Gw68UDlhoPJQ7xi5cpZ+mhBAbUeE4zXgwHkYpHLDoeOwerV/QT1FCiK1M1JovMh6MB5TCAQuPBxy9eEI/RQkhtlKrXVrNeDAeUjjgYOIBv9isn6KEEFsZG3OurE026owH4xF0cPGoO/vG6sv1U5QQYjMTk63jjAfj4XeQ8dg1Wj+ln5qEENsZn7y8jvFgPIyDjAfcY+ER6ISQEMbGnKsmJxt1xoPxsCAezp6xSzfopyYhpAzUao0TjAfjMeh47B65eE4/JQkhZUEFZIrxYDwGGQ+4d6S+Tz8lCSFlAe/GUrE4zXgwHoOKx56R+nkefU5ISdlYu7Sa8WA8BhIP93ce+0FIqVHhcGchjIdWDfaMR/7x8GYfzpX6aUgIKSPT45dXMh5aNdgzHgXEA458sVo/BQkhZWZqsnWc8ViU8cg5HqP10/qpRwgpO+4sRAWA8WA8CoiHs3fk85v0U48QMgxM1RqbGQ/GI+947BmpH9RPOULIMDE92TzMeDAeucVj9NJ7+qlGCBk2cGzIdK1xgvFgPLKOx96Ri2d4zAchQ878mHPV9ETzHOPBeGQXj/oFflw7IRUBi+oztUad8WA8+o4H5KI5IdViuta8yUSE8WA80sZj90h9nX5KEUKqBGYisxON84wH45E4HiP1C5x5EFJxpqedq9Us5BTjwXjEj8fFM/yOD0KIC96dNTvePMZ4MB494zF68QTfbUUIWcLceGMz48F4hMWDBwkSQiKZ2dBcpcJxgvFgPHye5noHISQ2s7VLq1UwzjAeFY7HSP0832VFCEnN7PjldSoe5xmPpUrRMErRMErhgNbEY6R+Ydfoxe38Pg9CSN9gkX3Thkvb5zc0zjAenlI0jFI0jFI4oBXxUDMOrHNwkZwQkguztUs3bFYx2byhcZrxWKoUDaMUDjjIeOzCW3JVNHZ/8/OV+p+YEELyZ36yvlzFY0pF4wTjIUfDKIUDDiIeu0brp7GLisdyEEKsYevY51fPb6ivml9/abMKyM6gKhaxVNFYdH2022J6b5f1SO9P4YNjyd2RQBUOz9FoVRwEL27fNVZfxQ88JIQQQgghhBBCCCGEEEIIIYQQQgghhBBCCCGEEEIIIYQQQgghhBBCCCGEEEIIIYQQQgghhBBCCCGEEEIIieCKK/4fvNJhOnHGKmAAAAAASUVORK5CYII=',
    '网站 Logo 设置',
    '介绍：用于设置网站 Logo，一个好的 Logo 能为网站带来有效的流量 <br />
         格式：图片 URL地址 或 Base64 地址 <br />
         默认：主题内置的「多元」字标（图标 + 多元 + DUOYUAN），填新的地址即可替换 <br />
         其他：免费制作 logo 网站 <a target="_blank" href="//www.uugai.com">www.uugai.com</a>'
  );
  $JLogo->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JLogo);

  $JAssetsURL = new Typecho_Widget_Helper_Form_Element_Text(
    'JAssetsURL',
    NULL,
    NULL,
    '自定义静态资源CDN地址（非必填）',
    '介绍：自定义静态资源CDN地址，不填则走本地资源 <br />
     教程：<br />
     1. 将整个assets目录上传至你的CDN <br />
     2. 填写静态资源地址访问的前缀 <br />
     3. 例如：https://npm.elemecdn.com/typecho-joe-latest'
  );
  $JAssetsURL->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JAssetsURL);

  $JCommentStatus = new Typecho_Widget_Helper_Form_Element_Select(
    'JCommentStatus',
    array(
      'on' => '开启（默认）',
      'off' => '关闭'
    ),
    '3',
    '开启或关闭全站评论',
    '介绍：用于一键开启关闭所有页面的评论 <br>
         注意：此处的权重优先级最高 <br>
         若关闭此项而文章内开启评论，评论依旧为关闭状态'
  );
  $JCommentStatus->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCommentStatus->multiMode());

  $JNavMaxNum = new Typecho_Widget_Helper_Form_Element_Select(
    'JNavMaxNum',
    array(
      '3' => '3个（默认）',
      '4' => '4个',
      '5' => '5个',
      '6' => '6个',
      '7' => '7个',
    ),
    '3',
    '选择导航栏最大显示的个数',
    '介绍：用于设置最大多少个后，以更多下拉框显示'
  );
  $JNavMaxNum->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JNavMaxNum->multiMode());

  $JCustomNavs = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JCustomNavs',
    NULL,
    NULL,
    '导航栏自定义链接（非必填）',
    '介绍：用于自定义导航栏链接 <br />
         格式：跳转文字 || 跳转链接（中间使用两个竖杠分隔）<br />
         其他：一行一个，一行代表一个超链接 <br />
         例如：<br />
            百度一下 || https://baidu.com <br />
            腾讯视频 || https://v.qq.com
         '
  );
  $JCustomNavs->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomNavs);

  $JList_Animate = new Typecho_Widget_Helper_Form_Element_Select(
    'JList_Animate',
    array(
      'off' => '关闭（默认）',
      'bounce' => 'bounce',
      'flash' => 'flash',
      'pulse' => 'pulse',
      'rubberBand' => 'rubberBand',
      'headShake' => 'headShake',
      'swing' => 'swing',
      'tada' => 'tada',
      'wobble' => 'wobble',
      'jello' => 'jello',
      'heartBeat' => 'heartBeat',
      'bounceIn' => 'bounceIn',
      'bounceInDown' => 'bounceInDown',
      'bounceInLeft' => 'bounceInLeft',
      'bounceInRight' => 'bounceInRight',
      'bounceInUp' => 'bounceInUp',
      'bounceOut' => 'bounceOut',
      'bounceOutDown' => 'bounceOutDown',
      'bounceOutLeft' => 'bounceOutLeft',
      'bounceOutRight' => 'bounceOutRight',
      'bounceOutUp' => 'bounceOutUp',
      'fadeIn' => 'fadeIn',
      'fadeInDown' => 'fadeInDown',
      'fadeInDownBig' => 'fadeInDownBig',
      'fadeInLeft' => 'fadeInLeft',
      'fadeInLeftBig' => 'fadeInLeftBig',
      'fadeInRight' => 'fadeInRight',
      'fadeInRightBig' => 'fadeInRightBig',
      'fadeInUp' => 'fadeInUp',
      'fadeInUpBig' => 'fadeInUpBig',
      'fadeOut' => 'fadeOut',
      'fadeOutDown' => 'fadeOutDown',
      'fadeOutDownBig' => 'fadeOutDownBig',
      'fadeOutLeft' => 'fadeOutLeft',
      'fadeOutLeftBig' => 'fadeOutLeftBig',
      'fadeOutRight' => 'fadeOutRight',
      'fadeOutRightBig' => 'fadeOutRightBig',
      'fadeOutUp' => 'fadeOutUp',
      'fadeOutUpBig' => 'fadeOutUpBig',
      'flip' => 'flip',
      'flipInX' => 'flipInX',
      'flipInY' => 'flipInY',
      'flipOutX' => 'flipOutX',
      'flipOutY' => 'flipOutY',
      'rotateIn' => 'rotateIn',
      'rotateInDownLeft' => 'rotateInDownLeft',
      'rotateInDownRight' => 'rotateInDownRight',
      'rotateInUpLeft' => 'rotateInUpLeft',
      'rotateInUpRight' => 'rotateInUpRight',
      'rotateOut' => 'rotateOut',
      'rotateOutDownLeft' => 'rotateOutDownLeft',
      'rotateOutDownRight' => 'rotateOutDownRight',
      'rotateOutUpLeft' => 'rotateOutUpLeft',
      'rotateOutUpRight' => 'rotateOutUpRight',
      'hinge' => 'hinge',
      'jackInTheBox' => 'jackInTheBox',
      'rollIn' => 'rollIn',
      'rollOut' => 'rollOut',
      'zoomIn' => 'zoomIn',
      'zoomInDown' => 'zoomInDown',
      'zoomInLeft' => 'zoomInLeft',
      'zoomInRight' => 'zoomInRight',
      'zoomInUp' => 'zoomInUp',
      'zoomOut' => 'zoomOut',
      'zoomOutDown' => 'zoomOutDown',
      'zoomOutLeft' => 'zoomOutLeft',
      'zoomOutRight' => 'zoomOutRight',
      'zoomOutUp' => 'zoomOutUp',
      'slideInDown' => 'slideInDown',
      'slideInLeft' => 'slideInLeft',
      'slideInRight' => 'slideInRight',
      'slideInUp' => 'slideInUp',
      'slideOutDown' => 'slideOutDown',
      'slideOutLeft' => 'slideOutLeft',
      'slideOutRight' => 'slideOutRight',
      'slideOutUp' => 'slideOutUp',
    ),
    'off',
    '选择一款炫酷的列表动画',
    '介绍：开启后，列表将会显示所选择的炫酷动画'
  );
  $JList_Animate->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JList_Animate->multiMode());

  $JFooter_Left = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JFooter_Left',
    NULL,
    '2024 - ' . date('Y') . ' © 我的博客 - <a href="https://www.xs2012.cn" target="_blank" rel="noopener noreferrer">多元主题</a>',
    '自定义底部栏左侧内容（非必填）',
    '介绍：用于修改全站底部左侧内容（wap端上方） <br>
         例如：2024 - 2026 © 我的博客 - 多元主题             '
  );
  $JFooter_Left->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JFooter_Left);

  $JFooter_Right = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JFooter_Right',
    NULL,
    '<a href="https://www.xs2012.cn/feed/" target="_blank" rel="noopener noreferrer">RSS</a>
         <a href="https://www.xs2012.cn/sitemap.xml" target="_blank" rel="noopener noreferrer" style="margin-left: 15px">MAP</a>',
    '自定义底部栏右侧内容（非必填）',
    '介绍：用于修改全站底部右侧内容（wap端下方） <br>
         例如：&lt;a href="/"&gt;首页&lt;/a&gt; &lt;a href="/"&gt;关于&lt;/a&gt;'
  );
  $JFooter_Right->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JFooter_Right);

  $JDocumentTitle = new Typecho_Widget_Helper_Form_Element_Text(
    'JDocumentTitle',
    NULL,
    NULL,
    '网页被隐藏时显示的标题',
    '介绍：在PC端切换网页标签时，网站标题显示的内容。如果不填写，则默认不开启 <br />
         注意：严禁加单引号或双引号！！！否则会导致网站出错！！'
  );
  $JDocumentTitle->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JDocumentTitle);

  $JCursorEffects = new Typecho_Widget_Helper_Form_Element_Select(
    'JCursorEffects',
    array(
      'off' => '关闭（默认）',
      'cursor1.js' => '效果1',
      'cursor2.js' => '效果2',
      'cursor3.js' => '效果3',
      'cursor4.js' => '效果4',
      'cursor5.js' => '效果5',
      'cursor6.js' => '效果6',
      'cursor7.js' => '效果7',
      'cursor8.js' => '效果8',
      'cursor9.js' => '效果9',
      'cursor10.js' => '效果10',
      'cursor11.js' => '效果11',
    ),
    'off',
    '选择鼠标特效',
    '介绍：用于开启炫酷的鼠标特效'
  );
  $JCursorEffects->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCursorEffects->multiMode());

  $JCustomCSS = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JCustomCSS',
    NULL,
    NULL,
    '自定义CSS（非必填）',
    '介绍：请填写自定义CSS内容，填写时无需填写style标签。<br />
         其他：如果想修改主题色、卡片透明度等，都可以通过这个实现 <br />
         例如：body { --theme: #ff6800; --background: rgba(255,255,255,0.85) }'
  );
  $JCustomCSS->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomCSS);

  $JCustomScript = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JCustomScript',
    NULL,
    NULL,
    '自定义JS（非必填）',
    '介绍：请填写自定义JS内容，例如网站统计等，填写时无需填写script标签。'
  );
  $JCustomScript->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomScript);

  $JCustomHeadEnd = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JCustomHeadEnd',
    NULL,
    NULL,
    '自定义增加&lt;head&gt;&lt;/head&gt;里内容（非必填）',
    '介绍：此处用于在&lt;head&gt;&lt;/head&gt;标签里增加自定义内容 <br />
         例如：可以填写引入第三方css、js等等'
  );
  $JCustomHeadEnd->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomHeadEnd);

  $JCustomBodyEnd = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JCustomBodyEnd',
    NULL,
    NULL,
    '自定义&lt;body&gt;&lt;/body&gt;末尾位置内容（非必填）',
    '介绍：此处用于填写在&lt;body&gt;&lt;/body&gt;标签末尾位置的内容 <br>
         例如：可以填写引入第三方js脚本等等'
  );
  $JCustomBodyEnd->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomBodyEnd);

  $JBirthDay = new Typecho_Widget_Helper_Form_Element_Text(
    'JBirthDay',
    NULL,
    NULL,
    '网站成立日期（非必填）',
    '介绍：用于显示当前站点已经运行了多少时间。<br>
         注意：填写时务必保证填写正确！例如：2021/1/1 00:00:00 <br>
         其他：不填写则不显示，若填写错误，则不会显示计时'
  );
  $JBirthDay->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JBirthDay);

  $JCustomFont = new Typecho_Widget_Helper_Form_Element_Text(
    'JCustomFont',
    NULL,
    NULL,
    '自定义网站字体（非必填）',
    '介绍：用于修改全站字体，填写则使用引入的字体，不填写使用默认字体 <br>
         格式：字体URL链接（推荐使用woff格式的字体，网页专用字体格式） <br>
         注意：字体文件一般有几兆，建议使用cdn链接'
  );
  $JCustomFont->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomFont);

  $JCustomAvatarSource = new Typecho_Widget_Helper_Form_Element_Text(
    'JCustomAvatarSource',
    NULL,
    NULL,
    '自定义头像源（非必填）',
    '介绍：用于修改全站头像源地址 <br>
         例如：https://gravatar.ihuan.me/avatar/ <br>
         其他：非必填，默认头像源为https://gravatar.helingqi.com/wavatar/ <br>
         注意：填写时，务必保证最后有一个/字符，否则不起作用！'
  );
  $JCustomAvatarSource->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JCustomAvatarSource);

  $JDY_GrayMode = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_GrayMode',
    array(
      'off' => '关闭（默认）',
      'on'  => '开启'
    ),
    'off',
    '纪念日全站变灰',
    '介绍：开启后，纪念日当天前台自动变为黑白（灰度），次日自动恢复彩色，无需手动操作 <br>
         内置日期：9-30 烈士纪念日、12-13 南京大屠杀死难者国家公祭日、9-3 抗战胜利纪念日、9-18 九一八事变纪念日、7-7 七七事变纪念日、清明 <br>
         其他：只影响前台页面；后台管理界面不变灰；默认关闭'
  );
  $JDY_GrayMode->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JDY_GrayMode);

  $JDY_GrayDates = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_GrayDates',
    NULL,
    '',
    '变灰日期自定义（非必填）',
    '介绍：除内置纪念日外，还需要变灰的日期，多个用逗号分隔 <br>
         格式：MM-DD，例如 05-12,11-27 <br>
         其他：留空表示只用内置纪念日；这里填写的日期会叠加在内置列表上（可填今天的日期来预览变灰效果）'
  );
  $JDY_GrayDates->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JDY_GrayDates);

  $JDY_AntiBlock = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_AntiBlock',
    array(
      'off' => '关闭（默认）',
      'on'  => '开启'
    ),
    'off',
    '微信 / QQ 防洪拦截',
    '介绍：开启后，用微信、QQ 内置浏览器打开前台页面时，自动拦到「请在浏览器中打开」的提示页，避免链接被拦截、分享异常 <br>
         说明：正常浏览器（Chrome / Edge / Safari / 手机自带浏览器）不受影响；已登录的管理员不受影响；后台接口 /joe/api 不受影响 <br>
         自定义：下面的「防洪跳转地址」留空用主题内置提示页；填了地址则直接 302 跳过去'
  );
  $JDY_AntiBlock->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JDY_AntiBlock);

  $JDY_AntiBlockUrl = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_AntiBlockUrl',
    NULL,
    '',
    '防洪跳转地址（非必填）',
    '介绍：留空则显示主题内置的「请点击右上角用浏览器打开」提示页 <br>
         格式：完整网址，例如 https://www.xs2012.cn/block.html <br>
         其他：只有上面的开关开启时才会生效'
  );
  $JDY_AntiBlockUrl->setAttribute('class', 'joe_content joe_global');
  $form->addInput($JDY_AntiBlockUrl);

  $JAside_Author_Nick = new Typecho_Widget_Helper_Form_Element_Text(
    'JAside_Author_Nick',
    NULL,
    "Typecho",
    '博主栏博主昵称 - PC/WAP',
    '介绍：用于修改博主栏的博主昵称 <br />
         注意：如果不填写时则显示 *个人设置* 里的昵称'
  );
  $JAside_Author_Nick->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Author_Nick);
  /* --------------------------------------- */
  $JAside_Author_Avatar = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JAside_Author_Avatar',
    NULL,
    NULL,
    '博主栏博主头像 - PC/WAP',
    '介绍：用于修改博主栏的博主头像 <br />
         注意：如果不填写时则显示 *个人设置* 里的头像'
  );
  $JAside_Author_Avatar->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Author_Avatar);
  /* --------------------------------------- */
  $JAside_Author_Image = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JAside_Author_Image',
    NULL,
    "https://npm.elemecdn.com/typecho-joe-latest/assets/img/aside_author_image.jpg",
    '博主栏背景壁纸 - PC',
    '介绍：用于修改PC端博主栏的背景壁纸 <br/>
         格式：图片地址 或 Base64地址'
  );
  $JAside_Author_Image->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Author_Image);
  /* --------------------------------------- */
  $JAside_Wap_Image = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JAside_Wap_Image',
    NULL,
    "https://npm.elemecdn.com/typecho-joe-latest/assets/img/wap_aside_image.jpg",
    '博主栏背景壁纸 - WAP',
    '介绍：用于修改WAP端博主栏的背景壁纸 <br/>
         格式：图片地址 或 Base64地址'
  );
  $JAside_Wap_Image->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Wap_Image);
  /* --------------------------------------- */
  $JAside_Author_Link = new Typecho_Widget_Helper_Form_Element_Text(
    'JAside_Author_Link',
    NULL,
    "https://www.xs2012.cn",
    '博主栏昵称跳转地址 - PC/WAP',
    '介绍：用于修改博主栏点击博主昵称后的跳转地址'
  );
  $JAside_Author_Link->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Author_Link);
  /* --------------------------------------- */
  $JAside_Author_Motto = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JAside_Author_Motto',
    NULL,
    "有钱终成眷属，没钱亲眼目睹",
    '博主栏座右铭（一言）- PC/WAP',
    '介绍：用于修改博主栏的座右铭（一言） <br />
         格式：可以填写多行也可以填写一行，填写多行时，每次随机显示其中的某一条，也可以填写API地址 <br />
         其他：API和自定义的座右铭完全可以一起写（换行填写），不会影响 <br />
         注意：API需要开启跨域权限才能调取，否则会调取失败！<br />
         推荐API：https://api.vvhan.com/api/ian'
  );
  $JAside_Author_Motto->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Author_Motto);
  /* --------------------------------------- */
  $JAside_Author_Nav = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_Author_Nav',
    array(
      'off' => '关闭（默认）',
      '3' => '开启，随机显示3条文章',
      '4' => '开启，随机显示4条文章',
      '5' => '开启，随机显示5条文章',
      '6' => '开启，随机显示6条文章',
      '7' => '开启，随机显示7条文章',
      '8' => '开启，随机显示8条文章',
      '9' => '开启，随机显示9条文章',
      '10' => '开启，随机显示10条文章'
    ),
    'off',
    '博主栏下方随机文章条目 - PC',
    '介绍：用于设置博主栏下方的随机文章显示数量'
  );
  $JAside_Author_Nav->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Author_Nav->multiMode());
  /* --------------------------------------- */
  $JAside_Timelife_Status = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_Timelife_Status',
    array(
      'off' => '关闭（默认）',
      'on' => '开启'
    ),
    'off',
    '是否开启人生倒计时模块 - PC',
    '介绍：用于控制是否显示人生倒计时模块'
  );
  $JAside_Timelife_Status->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Timelife_Status->multiMode());
  /* --------------------------------------- */
  $JDY_LoveTimer_Status = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_LoveTimer_Status',
    array(
      'on' => '显示（默认）',
      'off' => '关闭'
    ),
    'on',
    '是否显示「失恋计时」模块 - PC',
    '介绍：博主卡下面的三张头像 + 计时卡片 <br />
         默认显示；选「关闭」即整块不输出'
  );
  $JDY_LoveTimer_Status->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_LoveTimer_Status->multiMode());
  /* --------------------------------------- */
  $_loveDefaults = _duyLoveTimerDefaults();
  $JDY_LoveTimer_Left = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_LoveTimer_Left',
    NULL,
    $_loveDefaults['JDY_LoveTimer_Left'],
    '失恋计时 · 左边图片地址',
    '介绍：左边那张圆形头像的图片地址，直接粘网址（https:// 开头）或站内路径（/img/xx.jpg）'
  );
  $JDY_LoveTimer_Left->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_LoveTimer_Left);
  /* --------------------------------------- */
  $JDY_LoveTimer_Mid = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_LoveTimer_Mid',
    NULL,
    $_loveDefaults['JDY_LoveTimer_Mid'],
    '失恋计时 · 中间图片地址',
    '介绍：中间那张圆形图片的地址（一般放 gif 动图）'
  );
  $JDY_LoveTimer_Mid->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_LoveTimer_Mid);
  /* --------------------------------------- */
  $JDY_LoveTimer_Right = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_LoveTimer_Right',
    NULL,
    $_loveDefaults['JDY_LoveTimer_Right'],
    '失恋计时 · 右边图片地址',
    '介绍：右边那张圆形头像的图片地址，留空则这一侧不显示'
  );
  $JDY_LoveTimer_Right->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_LoveTimer_Right);
  /* --------------------------------------- */
  $JDY_LoveTimer_Start = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_LoveTimer_Start',
    NULL,
    $_loveDefaults['JDY_LoveTimer_Start'],
    '失恋计时 · 起始时间',
    '介绍：从哪一刻开始算，格式固定为 年-月-日 时:分:秒 <br />
         例如：2021-06-15 18:31:00（留空则用这个默认值）'
  );
  $JDY_LoveTimer_Start->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_LoveTimer_Start);
  /* --------------------------------------- */
  $JDY_LoveTimer_Text = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_LoveTimer_Text',
    NULL,
    $_loveDefaults['JDY_LoveTimer_Text'],
    '失恋计时 · 文字前缀',
    '介绍：计时文字开头那一句，默认「我失恋了：」，下面会接「X年X天X时X分X秒啦」'
  );
  $JDY_LoveTimer_Text->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_LoveTimer_Text);
  /* --------------------------------------- */
  $JAside_Hot_Num = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_Hot_Num',
    array(
      'off' => '关闭（默认）',
      '3' => '显示3条',
      '4' => '显示4条',
      '5' => '显示5条',
      '6' => '显示6条',
      '7' => '显示7条',
      '8' => '显示8条',
      '9' => '显示9条',
      '10' => '显示10条',
    ),
    'off',
    '是否开启热门文章栏 - PC',
    '介绍：用于控制是否开启热门文章栏'
  );
  $JAside_Hot_Num->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Hot_Num->multiMode());
  /* --------------------------------------- */
  $JAside_Newreply_Status = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_Newreply_Status',
    array(
      'off' => '关闭（默认）',
      'on' => '开启'
    ),
    'off',
    '是否开启最新回复栏 - PC',
    '介绍：用于控制是否开启最新回复栏 <br>
         注意：如果您关闭了全站评论，将不会显示最新回复！'
  );
  $JAside_Newreply_Status->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Newreply_Status->multiMode());
  /* --------------------------------------- */
  $JADContent = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JADContent',
    NULL,
    NULL,
    '侧边栏广告 - PC',
    '介绍：用于设置侧边栏广告 <br />
         格式：广告图片 || 跳转链接 （中间使用两个竖杠分隔）<br />
         注意：如果您只想显示图片不想跳转，可填写：广告图片 || javascript:void(0)'
  );
  $JADContent->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JADContent);
  /* --------------------------------------- */
  $JCustomAside = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JCustomAside',
    NULL,
    NULL,
    '自定义侧边栏模块 - PC',
    '介绍：用于自定义侧边栏模块 <br />
         格式：请填写前端代码，不会写请勿填写 <br />
         例如：您可以在此处添加一个搜索框、时间、宠物、恋爱计时等等'
  );
  $JCustomAside->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JCustomAside);
  /* --------------------------------------- */
  $JAside_3DTag = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_3DTag',
    array(
      'off' => '关闭（默认）',
      'on' => '开启'
    ),
    'off',
    '是否开启3D云标签 - PC',
    '介绍：用于设置侧边栏是否显示3D云标签'
  );
  $JAside_3DTag->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_3DTag->multiMode());
  /* --------------------------------------- */
  $JAside_Flatterer = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_Flatterer',
    array(
      'off' => '关闭（默认）',
      'on' => '开启'
    ),
    'off',
    '是否开启舔狗日记 - PC',
    '介绍：用于设置侧边栏是否显示舔狗日记'
  );
  $JAside_Flatterer->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_Flatterer->multiMode());
  /* --------------------------------------- */
  $JAside_History_Today = new Typecho_Widget_Helper_Form_Element_Select(
    'JAside_History_Today',
    array(
      'off' => '关闭（默认）',
      'on' => '开启'
    ),
    'off',
    '是否开启那年今日 - PC',
    '介绍：用于设置侧边栏是否显示往年今日的文章 <br />
         其他：如果往年今日有文章则显示，没有则不显示！'
  );
  $JAside_History_Today->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JAside_History_Today->multiMode());
  /* --------------------------------------- */
  $JDY_RepoUrl = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_RepoUrl',
    NULL,
    NULL,
    '仓库卡片 - 仓库地址',
    '介绍：填写后侧边栏会显示一张开源仓库卡片，留空则不显示 <br />
         格式：owner/repo 或完整地址都可以，例如 typecho/typecho、https://github.com/typecho/typecho <br />
         其他：支持 GitHub 与 Gitee；Star / Fork 数会自动拉取并缓存 6 小时，拉不到时用下面的备用数字'
  );
  $JDY_RepoUrl->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_RepoUrl);
  /* --------------------------------------- */
  $JDY_RepoDesc = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_RepoDesc',
    NULL,
    NULL,
    '仓库卡片 - 简介',
    '介绍：卡片上显示的一句话简介 <br />
         注意：留空时自动使用仓库在 GitHub / Gitee 上的描述'
  );
  $JDY_RepoDesc->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_RepoDesc);
  /* --------------------------------------- */
  $JDY_RepoLang = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_RepoLang',
    NULL,
    NULL,
    '仓库卡片 - 语言',
    '介绍：卡片上显示的开发语言，例如 PHP、JavaScript <br />
         注意：留空时自动使用仓库的主语言，不想显示可以填一个 - '
  );
  $JDY_RepoLang->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_RepoLang);
  /* --------------------------------------- */
  $JDY_RepoStars = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_RepoStars',
    NULL,
    NULL,
    '仓库卡片 - 备用 Star 数',
    '介绍：接口拉不到实时数据时显示的 Star 数量，直接写数字，例如 12463 <br />
         注意：留空且接口失败时，卡片不显示 Star 一项'
  );
  $JDY_RepoStars->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_RepoStars);
  /* --------------------------------------- */
  $JDY_RepoForks = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_RepoForks',
    NULL,
    NULL,
    '仓库卡片 - 备用 Fork 数',
    '介绍：接口拉不到实时数据时显示的 Fork 数量 <br />
         注意：留空且接口失败时，卡片不显示 Fork 一项'
  );
  $JDY_RepoForks->setAttribute('class', 'joe_content joe_aside');
  $form->addInput($JDY_RepoForks);

  $JThumbnail = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JThumbnail',
    NULL,
    NULL,
    '自定义缩略图',
    '介绍：用于修改主题默认缩略图 <br/>
         格式：图片地址，一行一个 <br />
         注意：不填写时，则使用主题内置的默认缩略图
         '
  );
  $JThumbnail->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JThumbnail);

  $JLazyload = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JLazyload',
    NULL,
    "https://npm.elemecdn.com/typecho-joe-latest/assets/img/lazyload.jpg",
    '自定义懒加载图',
    '介绍：用于修改主题默认懒加载图 <br/>
         格式：图片地址'
  );
  $JLazyload->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JLazyload);

  $JDynamic_Background = new Typecho_Widget_Helper_Form_Element_Select(
    'JDynamic_Background',
    array(
      'off' => '关闭（默认）',
      'backdrop1.js' => '效果1',
      'backdrop2.js' => '效果2',
      'backdrop3.js' => '效果3',
      'backdrop4.js' => '效果4',
      'backdrop5.js' => '效果5',
      'backdrop6.js' => '效果6'
    ),
    'off',
    '是否开启动态背景图（仅限PC）',
    '介绍：用于设置PC端动态背景<br />
         注意：如果您填写了下方PC端静态壁纸，将优先展示下方静态壁纸！如需显示动态壁纸，请将PC端静态壁纸设置成空'
  );
  $JDynamic_Background->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JDynamic_Background->multiMode());

  $JWallpaper_Background_PC = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JWallpaper_Background_PC',
    NULL,
    NULL,
    'PC端网站背景图片（非必填）',
    '介绍：PC端网站的背景图片，不填写时显示默认的灰色。<br />
         格式：图片URL地址 或 随机图片api 例如：https://api.btstu.cn/sjbz/?lx=dongman <br />
         注意：如果需要显示上方动态壁纸，请不要填写此项，此项优先级最高！'
  );
  $JWallpaper_Background_PC->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JWallpaper_Background_PC);

  $JWallpaper_Background_WAP = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JWallpaper_Background_WAP',
    NULL,
    NULL,
    'WAP端网站背景图片（非必填）',
    '介绍：WAP端网站的背景图片，不填写时显示默认的灰色。<br />
         格式：图片URL地址 或 随机图片api 例如：https://api.btstu.cn/sjbz/?lx=m_dongman'
  );
  $JWallpaper_Background_WAP->setAttribute('class', 'joe_content joe_image');
  $form->addInput($JWallpaper_Background_WAP);

  $JIndex_Carousel = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JIndex_Carousel',
    NULL,
    NULL,
    '首页轮播图',
    '介绍：用于显示首页轮播图，请务必填写正确的格式 <br />
         格式：图片地址 || 跳转链接 || 标题 （中间使用两个竖杠分隔）<br />
         其他：一行一个，一行代表一个轮播图 <br />
         例如：<br />
            https://puui.qpic.cn/media_img/lena/PICykqaoi_580_1680/0 || https://baidu.com || 百度一下 <br />
            https://puui.qpic.cn/tv/0/1223447268_1680580/0 || https://v.qq.com || 腾讯视频
         '
  );
  $JIndex_Carousel->setAttribute('class', 'joe_content joe_index');
  $form->addInput($JIndex_Carousel);

  $JIndex_Recommend = new Typecho_Widget_Helper_Form_Element_Text(
    'JIndex_Recommend',
    NULL,
    NULL,
    '首页推荐文章（非必填，填写时请填写2个，否则不显示！）',
    '介绍：用于显示推荐文章，请务必填写正确的格式 <br/>
         格式：文章的id || 文章的id （中间使用两个竖杠分隔）<br />
         例如：1 || 2 <br />
         注意：如果填写的不是2个，将不会显示'
  );
  $JIndex_Recommend->setAttribute('class', 'joe_content joe_index');
  $form->addInput($JIndex_Recommend);

  $JIndexSticky = new Typecho_Widget_Helper_Form_Element_Text(
    'JIndexSticky',
    NULL,
    NULL,
    '首页置顶文章（非必填）',
    '介绍：请务必填写正确的格式 <br />
         格式：文章的ID || 文章的ID || 文章的ID （中间使用两个竖杠分隔）<br />
         例如：1 || 2 || 3'
  );
  $JIndexSticky->setAttribute('class', 'joe_content joe_index');
  $form->addInput($JIndexSticky);

  $JIndex_Hot = new Typecho_Widget_Helper_Form_Element_Radio(
    'JIndex_Hot',
    array('off' => '关闭（默认）', 'on' => '开启'),
    'off',
    '是否开启首页热门文章',
    '介绍：开启后，网站首页将会显示浏览量最多的4篇热门文章'
  );
  $JIndex_Hot->setAttribute('class', 'joe_content joe_index');
  $form->addInput($JIndex_Hot->multiMode());

  $JIndex_Ad = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JIndex_Ad',
    NULL,
    NULL,
    '首页大屏广告',
    '介绍：请务必填写正确的格式 <br />
         格式：广告图片 || 广告链接 （中间使用两个竖杠分隔，限制一个）<br />
         例如：https://puui.qpic.cn/media_img/lena/PICykqaoi_580_1680/0 || https://baidu.com'
  );
  $JIndex_Ad->setAttribute('class', 'joe_content joe_index');
  $form->addInput($JIndex_Ad);

  $JIndex_Notice = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JIndex_Notice',
    NULL,
    NULL,
    '首页通知文字（非必填）',
    '介绍：请务必填写正确的格式 <br />
         格式：通知文字 || 跳转链接（中间使用两个竖杠分隔，限制一个）<br />
         例如：欢迎来到我的博客 || https://baidu.com'
  );
  $JIndex_Notice->setAttribute('class', 'joe_content joe_index');
  $form->addInput($JIndex_Notice);

  $JFriends = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JFriends',
    NULL,
    '我的博客 || https://www.xs2012.cn || https://npm.elemecdn.com/typecho-joe-latest/assets/img/link.png || 记录技术与生活',
    '友情链接（非必填）',
    '介绍：用于填写友情链接 <br />
         注意：您需要先增加友链链接页面（新增独立页面-右侧模板选择友链），该项才会生效 <br />
         格式：博客名称 || 博客地址 || 博客头像 || 博客简介 <br />
         其他：一行一个，一行代表一个友链'
  );
  $JFriends->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JFriends);

  /* ---------------- 多元主题 · 视频设置 ---------------- */
  $JDY_PlayerKernel = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_PlayerKernel',
    array(
      'joe' => 'Joe 播放器',
      'artplaypro' => 'ArtPlayPro 播放器'
    ),
    'joe',
    '播放器内核',
    '介绍：影视页用哪套播放器，保存后前台立即生效，不用改模板 <br />
         Joe 播放器：Joe 模板原来那套 iframe（地址取主题自带 library/player.php），最稳、最省资源，默认就是这套 <br />
         ArtPlayPro 播放器：主题内置的苹果CMS ArtPlayPro 皮肤（ArtPlayer 内核），自带清晰度 / 倍速 / 画中画 / 网页全屏 / 网络状态，文件在 player/artplaypro/，不依赖外部服务器 <br />
         说明：两套都只有播放器本身，没有弹幕功能；需要换回原版随时切回 Joe 播放器'
  );
  $JDY_PlayerKernel->setAttribute('class', 'joe_content joe_video');
  $form->addInput($JDY_PlayerKernel);

  $JDY_ArtPlayerUrl = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_ArtPlayerUrl',
    NULL,
    NULL,
    'ArtPlayPro 播放页地址（非必填）',
    '介绍：留空 = 用主题自带的那份（player/artplaypro/artplayer.html，已内置，不依赖外部服务器） <br />
         填了 = 用你指定的播放页地址，主题会在后面按 ?url= 拼视频地址 <br />
         例如：http://tv.xs2012.cn:12816/static/player/ArtPlayPro/artplayer.html <br />
         说明：地址里已经带 url= 参数位时，直接接在后面，不再重复补参数 <br />
         注意：内置那份来自苹果CMS 的 ArtPlayPro 皮肤，属第三方文件，对方更新了把新的 static/player/ArtPlayPro/ 覆盖到 player/artplaypro/ 即可'
  );
  $JDY_ArtPlayerUrl->setAttribute('class', 'joe_content joe_video');
  $form->addInput($JDY_ArtPlayerUrl);

  $JMaccmsAPI = new Typecho_Widget_Helper_Form_Element_Text(
    'JMaccmsAPI',
    NULL,
    NULL,
    '苹果CMS开放API',
    '介绍：请填写苹果CMS V10开放API，用于视频页面使用<br />
         例如：https://v.ini0.com/api.php/provide/vod/ <br />
         如果您搭建了苹果cms网站，那么用你自己的即可，如果没有，请去网上找API <br />
         '
  );
  $JMaccmsAPI->setAttribute('class', 'joe_content joe_video');
  $form->addInput($JMaccmsAPI);

  $JCustomPlayer = new Typecho_Widget_Helper_Form_Element_Text(
    'JCustomPlayer',
    NULL,
    NULL,
    '自定义视频播放器（非必填）',
    '介绍：留空则用主题自带的播放器（已支持 m3u8 / mp4）；填了就用你提供的解析接口 <br />
         填写格式：末尾要保留参数位，主题会自动把视频地址接在后面并做 URL 编码 <br />
         例如：https://v.ini0.com/player/?url= 或者 https://jx.example.com/jx.php?url= <br />
         只填域名或文件（不带 ? 参数）时，会自动补成「你填的地址?url=」 <br />
         注意：接口不支持跨域/防盗链的视频，换一个解析接口即可；视频模板与文章视频共用这个设置'
  );
  $JCustomPlayer->setAttribute('class', 'joe_content joe_video');
  $form->addInput($JCustomPlayer);

  $JSensitiveWords = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JSensitiveWords',
    NULL,
    '你妈死了 || 傻逼 || 操你妈 || 射你妈一脸',
    '评论敏感词（非必填）',
    '介绍：用于设置评论敏感词汇，如果用户评论包含这些词汇，则将会把评论置为审核状态 <br />
         例如：你妈死了 || 你妈炸了 || 我是你爹 || 你妈坟头冒烟 （多个使用 || 分隔开）'
  );
  $JSensitiveWords->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JSensitiveWords);

  $JLimitOneChinese = new Typecho_Widget_Helper_Form_Element_Select(
    'JLimitOneChinese',
    array('off' => '关闭（默认）', 'on' => '开启'),
    'off',
    '是否开启评论至少包含一个中文',
    '介绍：开启后如果评论内容未包含一个中文，则将会把评论置为审核状态 <br />
         其他：用于屏蔽国外机器人刷的全英文垃圾广告信息'
  );
  $JLimitOneChinese->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JLimitOneChinese->multiMode());

  $JTextLimit = new Typecho_Widget_Helper_Form_Element_Text(
    'JTextLimit',
    NULL,
    NULL,
    '限制用户评论最大字符',
    '介绍：如果用户评论的内容超出字符限制，则将会把评论置为审核状态 <br />
         其他：请输入数字格式，不填写则不限制'
  );
  $JTextLimit->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JTextLimit->multiMode());

  $JSiteMap = new Typecho_Widget_Helper_Form_Element_Select(
    'JSiteMap',
    array(
      'off' => '关闭（默认）',
      '100' => '显示最新 100 条链接',
      '200' => '显示最新 200 条链接',
      '300' => '显示最新 300 条链接',
      '400' => '显示最新 400 条链接',
      '500' => '显示最新 500 条链接',
      '600' => '显示最新 600 条链接',
      '700' => '显示最新 700 条链接',
      '800' => '显示最新 800 条链接',
      '900' => '显示最新 900 条链接',
      '1000' => '显示最新 1000 条链接',
    ),
    'off',
    '是否开启主题自带SiteMap功能',
    '介绍：开启后博客将享有SiteMap功能 <br />
         其他：链接为博客最新实时链接 <br />
         好处：无需手动生成，无需频繁提交，提交一次即可 <br />
         开启后SiteMap访问地址：<br />
         http(s)://域名/sitemap.xml （开启了伪静态）<br />  
         http(s)://域名/index.php/sitemap.xml （未开启伪静态）
         '
  );
  $JSiteMap->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JSiteMap->multiMode());

  /* 评论发信 */
  $JCommentMail = new Typecho_Widget_Helper_Form_Element_Select(
    'JCommentMail',
    array('off' => '关闭（默认）', 'on' => '开启'),
    'off',
    '是否开启评论邮件通知',
    '介绍：开启后评论内容将会进行邮箱通知 <br />
         注意：此项需要您完整无错的填写下方的邮箱设置！！ <br />
         其他：下方例子以QQ邮箱为例，推荐使用QQ邮箱'
  );
  $JCommentMail->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentMail->multiMode());

  $JCommentMailHost = new Typecho_Widget_Helper_Form_Element_Text(
    'JCommentMailHost',
    NULL,
    NULL,
    '邮箱服务器地址',
    '例如：smtp.qq.com'
  );
  $JCommentMailHost->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentMailHost->multiMode());

  $JCommentSMTPSecure = new Typecho_Widget_Helper_Form_Element_Select(
    'JCommentSMTPSecure',
    array('ssl' => 'ssl（默认）', 'tls' => 'tls（STARTTLS，端口 587）'),
    'ssl',
    '加密方式',
    '介绍：用于选择登录鉴权加密方式'
  );
  $JCommentSMTPSecure->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentSMTPSecure->multiMode());

  $JCommentMailPort = new Typecho_Widget_Helper_Form_Element_Text(
    'JCommentMailPort',
    NULL,
    NULL,
    '邮箱服务器端口号',
    '例如：465'
  );
  $JCommentMailPort->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentMailPort->multiMode());

  $JCommentMailFromName = new Typecho_Widget_Helper_Form_Element_Text(
    'JCommentMailFromName',
    NULL,
    NULL,
    '发件人昵称',
    '例如：帅气的象拔蚌'
  );
  $JCommentMailFromName->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentMailFromName->multiMode());

  $JCommentMailAccount = new Typecho_Widget_Helper_Form_Element_Text(
    'JCommentMailAccount',
    NULL,
    NULL,
    '发件人邮箱',
    '例如：2323333339@qq.com'
  );
  $JCommentMailAccount->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentMailAccount->multiMode());

  $JCommentMailPassword = new Typecho_Widget_Helper_Form_Element_Text(
    'JCommentMailPassword',
    NULL,
    NULL,
    '邮箱授权码',
    '介绍：这里填写的是邮箱生成的授权码 <br>
         获取方式（以QQ邮箱为例）：<br>
         QQ邮箱 > 设置 > 账户 > IMAP/SMTP服务 > 开启 <br>
         其他：这个可以百度一下开启教程，有图文教程'
  );
  $JCommentMailPassword->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JCommentMailPassword->multiMode());

  /* 宝塔面板（1.3.1：移到「其他设置」最下方） */
  $JBTPanel = new Typecho_Widget_Helper_Form_Element_Text(
    'JBTPanel',
    NULL,
    NULL,
    '宝塔面板地址',
    '介绍：用于统计页面获取服务器状态使用 <br>
         例如：http://192.168.1.245:8888/ <br>
         注意：结尾需要带有一个 / 字符！<br>
         该功能需要去宝塔面板开启开放API，并添加白名单才可使用'
  );
  $JBTPanel->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JBTPanel->multiMode());

  $JBTKey = new Typecho_Widget_Helper_Form_Element_Text(
    'JBTKey',
    NULL,
    NULL,
    '宝塔开放接口密钥',
    '介绍：用于统计页面获取服务器状态使用 <br>
         例如：thVLXFtUCCNzBShBweKTPBmw8296q8R8 <br>
         该功能需要去宝塔面板开启开放API，并添加白名单才可使用'
  );
  $JBTKey->setAttribute('class', 'joe_content joe_other');
  $form->addInput($JBTKey->multiMode());

  $JBaiduToken = new Typecho_Widget_Helper_Form_Element_Text(
    'JBaiduToken',
    NULL,
    NULL,
    '百度推送Token',
    '介绍：填写此处，前台文章页如果未收录，则会自动将当前链接推送给百度加快收录 <br />
         其他：Token在百度收录平台注册账号获取'
  );
  $JBaiduToken->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JBaiduToken);

  $JOverdue = new Typecho_Widget_Helper_Form_Element_Select(
    'JOverdue',
    array(
      'off' => '关闭（默认）',
      '3' => '大于3天',
      '7' => '大于7天',
      '15' => '大于15天',
      '30' => '大于30天',
      '60' => '大于60天',
      '90' => '大于90天',
      '120' => '大于120天',
      '180' => '大于180天'
    ),
    'off',
    '是否开启文章更新时间大于多少天提示（仅针对文章有效）',
    '介绍：开启后如果文章在多少天内无任何修改，则进行提示'
  );
  $JOverdue->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JOverdue->multiMode());

  $JEditor = new Typecho_Widget_Helper_Form_Element_Select(
    'JEditor',
    array(
      'on' => '开启（默认）',
      'off' => '关闭',
    ),
    'on',
    '是否启用多元自定义编辑器',
    '介绍：开启后，文章编辑器将替换成多元主题内置的 Markdown 编辑器（基于 Joe 编辑器定制）<br>
         其他：若想继续使用 Typecho 原生编辑器，关闭此项即可'
  );
  $JEditor->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JEditor->multiMode());

  $JPrismTheme = new Typecho_Widget_Helper_Form_Element_Select(
    'JPrismTheme',
    array(
      '//npm.elemecdn.com/prismjs@1.29.0/themes/prism.min.css' => 'prism（默认）',
      '//npm.elemecdn.com/prismjs@1.29.0/themes/prism-dark.min.css' => 'prism-dark',
      '//npm.elemecdn.com/prismjs@1.29.0/themes/prism-okaidia.min.css' => 'prism-okaidia',
      '//npm.elemecdn.com/prismjs@1.29.0/themes/prism-solarizedlight.min.css' => 'prism-solarizedlight',
      '//npm.elemecdn.com/prismjs@1.29.0/themes/prism-tomorrow.min.css' => 'prism-tomorrow',
      '//npm.elemecdn.com/prismjs@1.29.0/themes/prism-twilight.min.css' => 'prism-twilight',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-a11y-dark.min.css' => 'prism-a11y-dark',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-atom-dark.min.css' => 'prism-atom-dark',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-base16-ateliersulphurpool.light.min.css' => 'prism-base16-ateliersulphurpool.light',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-cb.min.css' => 'prism-cb',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-coldark-cold.min.css' => 'prism-coldark-cold',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-coldark-dark.min.css' => 'prism-coldark-dark',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-darcula.min.css' => 'prism-darcula',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-dracula.min.css' => 'prism-dracula',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-duotone-dark.min.css' => 'prism-duotone-dark',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-duotone-earth.min.css' => 'prism-duotone-earth',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-duotone-forest.min.css' => 'prism-duotone-forest',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-duotone-light.min.css' => 'prism-duotone-light',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-duotone-sea.min.css' => 'prism-duotone-sea',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-duotone-space.min.css' => 'prism-duotone-space',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-ghcolors.min.css' => 'prism-ghcolors',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-gruvbox-dark.min.css' => 'prism-gruvbox-dark',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-hopscotch.min.css' => 'prism-hopscotch',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-lucario.min.css' => 'prism-lucario',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-material-dark.min.css' => 'prism-material-dark',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-material-light.min.css' => 'prism-material-light',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-material-oceanic.min.css' => 'prism-material-oceanic',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-night-owl.min.css' => 'prism-night-owl',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-nord.min.css' => 'prism-nord',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-pojoaque.min.css' => 'prism-pojoaque',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-shades-of-purple.min.css' => 'prism-shades-of-purple',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-synthwave84.min.css' => 'prism-synthwave84',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-vs.min.css' => 'prism-vs',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-vsc-dark-plus.min.css' => 'prism-vsc-dark-plus',
      '//npm.elemecdn.com/prism-themes@1.9.0/themes/prism-xonokai.min.css' => 'prism-xonokai',
      '//npm.elemecdn.com/prism-theme-one-light-dark@1.0.4/prism-onelight.min.css' => 'prism-onelight',
      '//npm.elemecdn.com/prism-theme-one-light-dark@1.0.4/prism-onedark.min.css' => 'prism-onedark',
      '//npm.elemecdn.com/prism-theme-one-dark@1.0.0/prism-onedark.min.css' => 'prism-onedark2',
    ),
    '//npm.elemecdn.com/prismjs@1.29.0/themes/prism.min.css',
    '选择一款您喜欢的代码高亮样式',
    '介绍：用于修改代码块的高亮风格 <br>
         其他：如果您有其他样式，可通过源代码修改此项，引入您的自定义样式链接'
  );
  $JPrismTheme->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JPrismTheme->multiMode());

  $JReward = new Typecho_Widget_Helper_Form_Element_Select(
    'JReward',
    array(
      'on' => '开启（默认）',
      'off' => '关闭',
    ),
    'on',
    '是否开启文章打赏',
    '介绍：开启后，文章页点赞按钮右侧会显示打赏入口，点击弹窗展示收款二维码 <br />
         说明：默认开启，并已内置微信 / 支付宝收款码，无需额外配置即可使用'
  );
  $JReward->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JReward->multiMode());

  $JRewardQR = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JRewardQR',
    NULL,
    NULL,
    '微信收款二维码链接（可替换内置）',
    '介绍：默认使用主题内置的微信收款码（assets/img/reward/wechat.png） <br />
         替换：填入新的二维码图片链接或 Base64 即可覆盖内置码，清空则自动回到内置码 <br />
         建议：正方形图片，边长 400px 以上，弹窗内会等比缩放到 220px 宽'
  );
  $JRewardQR->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JRewardQR);

  $JRewardQRAlipay = new Typecho_Widget_Helper_Form_Element_Textarea(
    'JRewardQRAlipay',
    NULL,
    NULL,
    '支付宝收款二维码链接（可替换内置）',
    '介绍：默认使用主题内置的支付宝收款码（assets/img/reward/alipay.png） <br />
         替换：填入新的二维码图片链接或 Base64 即可覆盖内置码，清空则自动回到内置码 <br />
         说明：微信、支付宝都有二维码时，弹窗顶部会出现「微信支付 / 支付宝」切换按钮'
  );
  $JRewardQRAlipay->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JRewardQRAlipay);

  $JRewardDesc = new Typecho_Widget_Helper_Form_Element_Text(
    'JRewardDesc',
    NULL,
    '感谢您的支持，我会继续努力！',
    '打赏弹窗提示语（非必填）',
    '介绍：显示在二维码下方的说明文字，留空则不显示'
  );
  $JRewardDesc->setAttribute('class', 'joe_content joe_post');
  $form->addInput($JRewardDesc);

  /* ===================================================================
   * 多元外观系统（多元主题新增）
   * 全部通过 CSS 变量 + html 上的布局类生效，不改动 Joe 原有的模板结构与脚本
   * =================================================================== */

  $JDY_ColorScheme = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_ColorScheme',
    array(
      'joe' => 'Joe 原版蓝（默认）',
      'azure' => '天青 #2563eb',
      'bamboo' => '竹绿 #2f9e6e',
      'sunset' => '落日橙 #f97316',
      'rose' => '绯樱 #ec4899',
      'violet' => '星紫 #7c5cff',
      'ink' => '石墨灰 #4b5563',
      'custom' => '自定义（用下方主色）',
    ),
    'joe',
    '多元配色方案',
    '介绍：一键切换全站主题色（导航高亮、按钮、链接悬停等全部联动）<br />
         说明：这里选中的配色始终生效；只有选「自定义」时才读取下方的自定义主色 <br />
         注意：改完保存后到前台 Ctrl+F5 强刷，避免旧 CSS 缓存'
  );
  $JDY_ColorScheme->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_ColorScheme->multiMode());

  $JDY_MainColor = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_MainColor',
    NULL,
    NULL,
    '自定义主色（选「自定义」时生效）',
    '介绍：只有上面的配色方案选「自定义（用下方主色）」时，这里填的颜色才生效 <br />
         格式：例如 #ff6800 或 #f60（留空则退回 Joe 原版蓝） <br />
         注意：白天与夜间模式会使用同一主色'
  );
  $JDY_MainColor->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_MainColor);

  $JDY_NightMode = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_NightMode',
    array(
      'auto' => '跟随访客（默认）',
      'schedule' => '定时切换',
      'light' => '自选白天',
      'night' => '自选夜间',
    ),
    'auto',
    '深色模式状态',
    '介绍：
         <b>跟随访客</b>：按访客系统/浏览器的深色偏好自动决定（默认）<br />
         <b>定时切换</b>：早上 06:00–19:59 白天，20:00–次日 05:59 深色（时段固定，不可修改；按访客本机时间算）<br />
         <b>自选白天 / 自选夜间</b>：站点固定白天或固定夜间<br />
         注意：访客随时可用右下角月亮按钮切换；「跟随访客」「自选白天/夜间」会记住访客的选择，定时模式下手动切换只在本次浏览有效，关掉浏览器后重新按时段走'
  );
  $JDY_NightMode->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_NightMode->multiMode());

  $JDY_Radius = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_Radius',
    array(
      'medium' => '适中 8px（默认）',
      'small' => '紧凑 4px',
      'large' => '圆润 14px',
      'pill' => '胶囊 20px',
    ),
    'medium',
    '卡片圆角风格',
    '介绍：统一调整卡片、图片、按钮、输入框的圆角半径'
  );
  $JDY_Radius->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_Radius->multiMode());

  $JDY_ContentWidth = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_ContentWidth',
    array(
      '1140' => '标准 1140px（默认）',
      '1280' => '宽屏 1280px',
      '1440' => '超宽 1440px',
    ),
    '1140',
    '内容区最大宽度',
    '介绍：控制 PC 端正文与侧栏所在的整体宽度，窄屏（手机）不受影响'
  );
  $JDY_ContentWidth->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_ContentWidth->multiMode());

  $JDY_FontSize = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_FontSize',
    array(
      '15' => '15px（默认）',
      '16' => '16px 舒适',
      '17' => '17px 大字',
    ),
    '15',
    '文章正文默认字号',
    '介绍：仅影响文章 / 独立页面正文，不影响主题其它区域'
  );
  $JDY_FontSize->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_FontSize->multiMode());

  $JDY_ListLayout = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_ListLayout',
    array(
      'default' => '原版图文列表（默认）',
      'grid' => '杂志网格卡片',
      'minimal' => '极简无图列表',
      'forum' => '论坛样式（行式列表 + 小图标）',
      'store' => '应用商店样式（图标卡片）',
    ),
    'default',
    '列表版式（首页 + 分类/搜索/归档页）',
    '介绍：只改变样式，不影响后台「文章显示方式」字段 <br />
         其他：杂志网格更适合图多的站点；极简无图适合纯文字博客；论坛样式把列表压成带分隔线的行、左侧留小图标，适合论坛 / 社区；应用商店样式输出成「图标 + 名称 + 简介 + 数据」的卡片，适合软件下载站 / 资源站 <br />
         注意：网格、极简、论坛、商店都会覆盖单篇文章里设置的大图/三图排版，三图文章只取第一张图'
  );
  $JDY_ListLayout->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_ListLayout->multiMode());

  $JDY_Glass = new Typecho_Widget_Helper_Form_Element_Radio(
    'JDY_Glass',
    array(
      'off' => '关闭（默认）',
      'on' => '开启',
    ),
    'off',
    '毛玻璃卡片效果',
    '介绍：把卡片背景改为半透明并加模糊，适合搭配壁纸/动态背景使用 <br />
         注意：关闭或低性能设备建议不开启'
  );
  $JDY_Glass->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_Glass->multiMode());

  $JDY_EditorFontSize = new Typecho_Widget_Helper_Form_Element_Select(
    'JDY_EditorFontSize',
    array(
      '14' => '14px（默认）',
      '13' => '13px 更紧凑',
      '15' => '15px',
      '16' => '16px 大字',
    ),
    '14',
    '多元编辑器字号',
    '介绍：只调整后台编辑器的代码字号，不改动任何编辑功能 <br />
         其他：编辑器开关仍由「文章设置 - 是否启用多元自定义编辑器」控制'
  );
  $JDY_EditorFontSize->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_EditorFontSize->multiMode());

  $JDY_AgreeUrl = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_AgreeUrl',
    NULL,
    NULL,
    '用户协议链接（登录弹窗底部）',
    '介绍：填写后，登录 / 注册弹窗底部的《用户协议》会变成可点击链接 <br />
         建议：在后台「管理 - 独立页面」新建一个「用户协议」页面，把它的地址填进来 <br />
         注意：留空则只显示文字，不出现点不开的死链'
  );
  $JDY_AgreeUrl->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_AgreeUrl);

  $JDY_PrivacyUrl = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_PrivacyUrl',
    NULL,
    NULL,
    '隐私政策链接（登录弹窗底部）',
    '介绍：填写后，登录 / 注册弹窗底部的《隐私政策》会变成可点击链接 <br />
         建议：在后台「管理 - 独立页面」新建一个「隐私政策」页面，把它的地址填进来 <br />
         注意：留空则只显示文字，不出现点不开的死链'
  );
  $JDY_PrivacyUrl->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_PrivacyUrl);

  $JDY_LawUrl = new Typecho_Widget_Helper_Form_Element_Text(
    'JDY_LawUrl',
    NULL,
    NULL,
    '公共网络安全法律法规链接（登录弹窗底部）',
    '介绍：填写后，弹窗底部的《公共网络安全法律法规》会变成可点击链接 <br />
         格式：完整网址，例如 https://www.gov.cn/... <br />
         注意：留空则只显示文字，不出现点不开的死链'
  );
  $JDY_LawUrl->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JDY_LawUrl);

  /* 图库（1.3.1：由「其他设置」迁入多元设置；1.3.2 加相册） */
  $JGalleryIntro = '介绍：开启后获得一个独立图库：可自由创建相册（如「李哲的相册」「老婆的相册」），把照片传进指定相册；也可只填图片网址 <br />
         管理入口：就在本设置下方按钮（地址带随机钥匙，只在这里显示，别人猜不到也进不来）<br />
         存储位置：usr/uploads/joe-gallery，独立存放，不占用文章附件；删相册不删照片 <br />
         短代码：<br />
         [joe-gallery albums] 相册封面墙（点相册进入看照片，推荐）<br />
         [joe-gallery album="相册名"] 只显示某个相册（写相册名或 id 都行）<br />
         [joe-gallery] 全部照片<br />
         [joe-gallery limit="6"] 只取最新 6 张<br />
         [joe-gallery columns="4"] 一行 4 张（2-6，默认 3）<br />
         [joe-gallery ids="图片id1,图片id2"] 指定图片并按顺序排列';

  $JGallery = new Typecho_Widget_Helper_Form_Element_Select(
    'JGallery',
    array(
      'off' => '关闭（默认）',
      'on' => '开启',
    ),
    'off',
    '图库',
    $JGalleryIntro
  );
  $JGallery->setAttribute('class', 'joe_content joe_multi');
  $form->addInput($JGallery);
  /* 开关正下方：带钥匙的「进入图库管理」按钮 */
  if (function_exists('joe_gallery_manager_url')) {
    $JGallery->description(
      '<span style="display:block;margin:0 0 8px">'
        . '<a class="btn btn-xs" style="background:#409eff;color:#fff;border-color:#409eff" href="'
        . htmlspecialchars(joe_gallery_manager_url(), ENT_QUOTES, 'UTF-8')
        . '">进入图库管理</a>'
        . '<span style="margin-left:8px;color:#909399;font-size:12px">新建相册 / 上传照片到相册 / 移动 / 删除（地址随机生成，不需要手动输入）</span>'
        . '</span>'
        . $JGalleryIntro
    );
  }
} ?>