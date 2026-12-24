<div class="joe_detail__agree">
  <div class="agree">
    <div class="icon">
      <svg class="icon-1" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg" width="28" height="28">
        <path d="M736 128c-65.952 0-128.576 25.024-176.384 70.464-4.576 4.32-28.672 28.736-47.328 47.68L464.96 199.04C417.12 153.216 354.272 128 288 128 146.848 128 32 242.848 32 384c0 82.432 41.184 144.288 76.48 182.496l316.896 320.128C450.464 911.68 478.304 928 512 928s61.568-16.32 86.752-41.504l316.736-320 2.208-2.464C955.904 516.384 992 471.392 992 384c0-141.152-114.848-256-256-256z" fill="#fff" />
      </svg>
      <svg class="icon-2" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg" width="28" height="28">
        <path d="M512 928c-28.928 0-57.92-12.672-86.624-41.376L106.272 564C68.064 516.352 32 471.328 32 384c0-141.152 114.848-256 256-256 53.088 0 104 16.096 147.296 46.592 14.432 10.176 17.92 30.144 7.712 44.608-10.176 14.432-30.08 17.92-44.608 7.712C366.016 204.064 327.808 192 288 192c-105.888 0-192 86.112-192 192 0 61.408 20.288 90.112 59.168 138.688l315.584 318.816C486.72 857.472 499.616 863.808 512 864c12.704.192 24.928-6.176 41.376-22.624l316.672-319.904C896.064 493.28 928 445.696 928 384c0-105.888-86.112-192-192-192-48.064 0-94.08 17.856-129.536 50.272l-134.08 134.112c-12.512 12.512-32.736 12.512-45.248 0s-12.512-32.736 0-45.248L562.24 196c48.32-44.192 109.664-68 173.76-68 141.152 0 256 114.848 256 256 0 82.368-41.152 144.288-75.68 181.696l-317.568 320.8C569.952 915.328 540.96 928 512 928z" fill="#fff" />
      </svg>
    </div>
    <span class="text"><?php _getAgree($this) ?></span>
  </div>
  <?php
  /* 打赏：仅文章页、开关开启、且至少填了一个收款码时输出
   * 收款码留空时回落到主题内置的 assets/img/reward/ 图片 */
  $joeRewardChannels = array();
  $joeRewardWx = trim((string) ($this->options->JRewardQR ?? ''));
  $joeRewardAli = trim((string) ($this->options->JRewardQRAlipay ?? ''));
  if ('' === $joeRewardWx) {
    $joeRewardWx = _rewardDefaultQR('wechat');
  }
  if ('' === $joeRewardAli) {
    $joeRewardAli = _rewardDefaultQR('alipay');
  }
  if ('' !== $joeRewardWx) {
    $joeRewardChannels[] = array('key' => 'wechat', 'name' => '微信支付', 'qr' => $joeRewardWx);
  }
  if ('' !== $joeRewardAli) {
    $joeRewardChannels[] = array('key' => 'alipay', 'name' => '支付宝', 'qr' => $joeRewardAli);
  }
  if ('on' === $this->options->JReward && $joeRewardChannels && $this->is('post')) :
  ?>
    <div class="joe_reward">
      <div class="joe_reward__btn" role="button" tabindex="0" aria-label="赞赏作者">
        <svg viewBox="0 0 28 28" width="28" height="28" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <circle cx="14" cy="14" r="11.1" fill="none" stroke="#fff" stroke-width="1.8" />
          <path d="M9.9 8.2 14 12.7l4.1-4.5M14 12.7v7.6M10.6 14.9h6.8M10.6 17.4h6.8" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </div>
      <span class="joe_reward__text">打赏</span>
      <div class="joe_reward__modal" aria-hidden="true">
        <div class="joe_reward__mask"></div>
        <div class="joe_reward__dialog" role="dialog" aria-modal="true" aria-label="赞赏作者">
          <div class="joe_reward__title">赞赏作者</div>
          <?php if (count($joeRewardChannels) > 1) : ?>
            <div class="joe_reward__tabs" role="tablist">
              <?php foreach ($joeRewardChannels as $joeIndex => $joeChannel) : ?>
                <button type="button" class="joe_reward__tab<?php echo 0 === $joeIndex ? ' active' : ''; ?>" data-chan="<?php echo $joeChannel['key']; ?>" role="tab" aria-selected="<?php echo 0 === $joeIndex ? 'true' : 'false'; ?>"><?php echo $joeChannel['name']; ?></button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="joe_reward__panes">
            <?php foreach ($joeRewardChannels as $joeIndex => $joeChannel) : ?>
              <div class="joe_reward__pane<?php echo 0 === $joeIndex ? ' active' : ''; ?>" data-chan="<?php echo $joeChannel['key']; ?>">
                <img class="joe_reward__qr" src="<?php echo htmlspecialchars($joeChannel['qr'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $joeChannel['name']; ?>收款二维码">
              </div>
            <?php endforeach; ?>
          </div>
          <div class="joe_reward__desc"><?php echo htmlspecialchars((string) ($this->options->JRewardDesc ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="joe_reward__close">关闭</div>
        </div>
      </div>
    </div>
    <style>
      .joe_detail__agree .joe_reward{text-align:center;font-size:12px;color:var(--minor);-webkit-user-select:none;-moz-user-select:none;-ms-user-select:none;user-select:none;margin-left:30px}
      .joe_detail__agree .joe_reward__btn{position:relative;display:flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;margin:0 auto 8px;cursor:pointer;background:linear-gradient(135deg,#ffb648,#fb8a2e);box-shadow:0 4px 10px rgba(251,138,46,0.28);transition:transform 0.25s,box-shadow 0.25s}
      .joe_detail__agree .joe_reward__btn:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(251,138,46,0.38)}
      .joe_detail__agree .joe_reward__btn:active{transform:scale(0.94)}
      .joe_detail__agree .joe_reward__btn:focus{outline:none}
      .joe_detail__agree .joe_reward__btn:focus-visible{box-shadow:0 0 0 3px rgba(251,138,46,0.35)}
      .joe_reward__modal{position:fixed;top:0;left:0;right:0;bottom:0;z-index:99999;display:none;align-items:center;justify-content:center}
      .joe_reward__modal.active{display:flex}
      .joe_reward__mask{position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.55)}
      .joe_reward__dialog{position:relative;z-index:1;width:calc(100% - 60px);max-width:320px;padding:20px 22px;border-radius:var(--radius-wrap,8px);background:var(--background,#fff);box-shadow:var(--box-shadow);text-align:center;animation:joeRewardIn 0.28s ease}
      @keyframes joeRewardIn{from{opacity:0;transform:translateY(14px) scale(0.96)}to{opacity:1;transform:translateY(0) scale(1)}}
      .joe_reward__title{font-size:15px;font-weight:600;margin-bottom:14px;color:var(--main,#303133)}
      .joe_reward__tabs{display:flex;gap:8px;margin-bottom:14px}
      .joe_reward__tab{flex:1;height:32px;line-height:32px;padding:0;border:none;outline:none;font-size:13px;font-family:inherit;border-radius:var(--radius-inner,4px);color:var(--routine,#606266);background:var(--classD,#f2f6fc);cursor:pointer;transition:color 0.25s,background 0.25s}
      .joe_reward__tab.active{color:#fff;background:var(--theme,#409eff)}
      .joe_reward__tab[data-chan="wechat"].active{background:#07c160}
      .joe_reward__tab[data-chan="alipay"].active{background:#1677ff}
      .joe_reward__pane{display:none}
      .joe_reward__pane.active{display:block}
      .joe_reward__qr{display:block;width:220px;max-width:100%;height:auto;margin:0 auto;border-radius:6px;background:#fff}
      .joe_reward__desc{margin-top:12px;font-size:12px;line-height:1.7;color:var(--minor,#909399)}
      .joe_reward__close{margin-top:16px;height:34px;line-height:34px;font-size:13px;border-radius:var(--radius-inner,4px);color:#fff;background:var(--theme,#409eff);cursor:pointer;transition:opacity 0.25s}
      .joe_reward__close:hover{opacity:0.86}
    </style>
    <script>
      (function () {
        var box = document.querySelector('.joe_detail__agree .joe_reward');
        if (!box) return;
        var modal = box.querySelector('.joe_reward__modal');
        var btn = box.querySelector('.joe_reward__btn');
        function open() {
          modal.classList.add('active');
          modal.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
        }
        function close() {
          modal.classList.remove('active');
          modal.setAttribute('aria-hidden', 'true');
          document.body.style.overflow = '';
        }
        btn.addEventListener('click', open);
        btn.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); }
        });
        Array.prototype.forEach.call(box.querySelectorAll('.joe_reward__tab'), function (tab) {
          tab.addEventListener('click', function () {
            var chan = tab.getAttribute('data-chan');
            Array.prototype.forEach.call(box.querySelectorAll('.joe_reward__tab'), function (t) {
              t.classList.remove('active');
              t.setAttribute('aria-selected', 'false');
            });
            Array.prototype.forEach.call(box.querySelectorAll('.joe_reward__pane'), function (p) {
              p.classList.toggle('active', p.getAttribute('data-chan') === chan);
            });
            tab.classList.add('active');
            tab.setAttribute('aria-selected', 'true');
          });
        });
        modal.querySelector('.joe_reward__mask').addEventListener('click', close);
        modal.querySelector('.joe_reward__close').addEventListener('click', close);
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') close();
        });
      })();
    </script>
  <?php endif; ?>
</div>
