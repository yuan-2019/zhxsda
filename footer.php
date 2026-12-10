<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<footer class="zhxs-foot">
    <div class="zhxs-foot-inner">
        <p class="zhxs-foot-line">
            &copy; <?php echo (new \Typecho\Date())->format('Y'); ?> <?php echo \Zhxs\Kernel\Text::escape($this->options->title); ?>
            <?php if (\Zhxs\Kernel\Config::get('zhxsRss', '1') === '1'): ?>
            · <a class="zhxs-rss" href="<?php $this->options->feedUrl(); ?>" title="<?php _e('RSS 订阅'); ?>" aria-label="<?php _e('RSS 订阅'); ?>"><svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true" focusable="false"><circle cx="5" cy="19" r="2.2" fill="currentColor"/><path d="M3 11a10 10 0 0 1 10 10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M3 4a17 17 0 0 1 17 17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg><span><?php _e('订阅'); ?></span></a>
            <?php endif; ?>
            · <a href="<?php $this->options->adminUrl(); ?>"><?php _e('管理'); ?></a>
        </p>
        <?php $zhxsFooterText = \Zhxs\Kernel\Config::get('zhxsFooterText', ''); ?>
        <?php if ($zhxsFooterText): ?>
            <p class="zhxs-foot-line"><?php echo htmlspecialchars($zhxsFooterText); ?></p>
        <?php endif; ?>
    </div>
</footer>
<script>
/* 界面文案走 PHP 翻译表，不写死在 JS 里；脚本主体在 assets/app.js */
window.ZHXSP_I18N = <?php echo \Zhxs\Kernel\I18n::json(); ?>;
</script>
<?php /* 脚本外置：一页只传一次，读者第二次访问直接命中缓存；文件一改版本号就变 */ $zhxspJsUrl = \Zhxs\View\Chrome::assetUrl($this->options, 'assets/app.js'); ?>
<script src="<?php echo htmlspecialchars($zhxspJsUrl); ?>"></script>
<?php /* 无刷新翻页：只替换主区，侧栏和播放器原地保留，翻页时音乐不断。出问题在地址后加 ?no-pjax=1 就退回整页刷新 */ $zhxspPjaxUrl = \Zhxs\View\Chrome::assetUrl($this->options, 'assets/pjax.js'); ?>
<script src="<?php echo htmlspecialchars($zhxspPjaxUrl); ?>"></script>
<?php /* 列表页的 ItemList 结构化数据：放在页尾，这时当页条目已经渲染完、都收进来了 */ ?>
<?php echo \Zhxs\Render\Seo::itemList($this); ?>
<?php $this->footer(); ?>
</body>
</html>
