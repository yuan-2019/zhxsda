<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
/**
 * 评论：列表（支持嵌套）+ 表单
 *
 * threadedComments() 回调定义在 functions.php 里（Typecho 官方推荐的位置），
 * 这里只放模板，避免被 post.php / page.php 同时引入时重复声明。
 *
 * listComments() 默认会自己输出 <ol class="comment-list">，我们把 before/after 置空，
 * 让每条评论的 <li> 直接落在主题自己的 <ul class="zhxs-cmt-list"> 里，
 * 否则会出现 ul 套 ol 的非法嵌套，并带出浏览器默认的 40px 左缩进。
 */
?>
<section class="zhxs-comments" id="comments">
    <?php $this->comments()->to($comments); ?>

    <h2 class="zhxs-comments-title"><?php _e('评论'); ?></h2>

    <?php if ($comments->have()): ?>
        <ul class="zhxs-cmt-list">
            <?php $comments->listComments(['before' => '', 'after' => '']); ?>
        </ul>
        <?php $comments->pageNav(_t('上一页'), _t('下一页'), 3, '...', [
            'wrapTag'    => 'nav',
            'wrapClass'  => 'zhxs-cmt-nav',
            'itemTag'    => 'span',
            'textTag'    => 'a',
            'currentClass' => 'is-current',
            'prevClass'  => 'is-prev',
            'nextClass'  => 'is-next',
        ]); ?>
    <?php endif; ?>

    <?php
    /* 评论列表按 type 过滤掉了 Trackback/Pingback（见 functions.php 的 threadedComments），
       这里单独把引用列出来，否则被引用过的文章在页面上完全看不到引用。
       官方文档明确不要用 pings()（1.3.0 会致命错误），只能从 comments() 里按 type 挑 */
    $zhxsPingHtml = '';

    while ($comments->next()) {
        if ('comment' === $comments->type) {
            continue;
        }

        ob_start();
        ?>
        <li class="zhxs-ping"><?php $comments->author(); ?>：<?php $comments->excerpt(60); ?></li>
        <?php
        $zhxsPingHtml .= (string) ob_get_clean();
    }
    ?>
    <?php if ($zhxsPingHtml !== ''): ?>
        <section class="zhxs-pings">
            <h3 class="zhxs-pings-title"><?php _e('引用'); ?></h3>
            <ul class="zhxs-ping-list"><?php echo $zhxsPingHtml; ?></ul>
        </section>
    <?php endif; ?>

    <?php if ($this->allow('comment')): ?>
        <div class="zhxs-respond" id="<?php $this->respondId(); ?>">
            <p class="zhxs-respond-head">
                <?php _e('写评论'); ?>
                <span class="zhxs-cancel-reply"><?php $comments->cancelReply(); ?></span>
            </p>

            <form method="post" action="<?php $this->commentUrl(); ?>" class="zhxs-cmt-form">
                <?php
                /* 防垃圾评论（后台默认开启，线上也是开的）会校验 _ 令牌 = md5(secret & Referer)；
                   表单不带这个字段，提交一律被静默打回首页，评论一条也存不进去。
                   后缀用「站点地址 + 当前 URI」拼，等于浏览器会带来的 Referer；
                   不能直接用 request->getRequestUrl()，反向代理后面它会判成 http。 */
                $_zhxsTokenBase = rtrim((string) $this->options->siteUrl, '/') . $this->request->getRequestUri();
                ?>
                <input type="hidden" name="_" value="<?php echo htmlspecialchars(\Widget\Security::alloc()->getToken($_zhxsTokenBase)); ?>">
                <?php if ($this->user->hasLogin()): ?>
                    <p class="zhxs-cmt-login">
                        <?php _e('登录身份：'); ?><a href="<?php $this->options->profileUrl(); ?>"><?php $this->user->screenName(); ?></a>
                        <a href="<?php $this->options->logoutUrl(); ?>"><?php _e('退出'); ?> &raquo;</a>
                    </p>
                <?php else: ?>
                    <div class="zhxs-cmt-fields">
                        <label class="zhxs-cmt-field">
                            <span><?php _e('称呼'); ?> *</span>
                            <input type="text" name="author" id="author" value="<?php $this->remember('author'); ?>" required>
                        </label>
                        <label class="zhxs-cmt-field">
                            <span><?php _e('邮箱'); ?><?php if ($this->options->commentsRequireMail): ?> *<?php endif; ?></span>
                            <input type="email" name="mail" id="mail" value="<?php $this->remember('mail'); ?>"<?php if ($this->options->commentsRequireMail): ?> required<?php endif; ?>>
                        </label>
                        <label class="zhxs-cmt-field">
                            <span><?php _e('网站'); ?><?php if ($this->options->commentsRequireUrl): ?> *<?php endif; ?></span>
                            <input type="url" name="url" id="url" placeholder="http://" value="<?php $this->remember('url'); ?>"<?php if ($this->options->commentsRequireUrl): ?> required<?php endif; ?>>
                        </label>
                    </div>
                <?php endif; ?>

                <label class="zhxs-cmt-field is-wide">
                    <span><?php _e('内容'); ?> *</span>
                    <textarea name="text" id="textarea" rows="5" required></textarea>
                </label>

                <p class="zhxs-cmt-actions">
                    <button type="submit" class="zhxs-cmt-submit"><?php _e('提交评论'); ?></button>
                    <span class="zhxs-cmt-hint"><?php _e('邮箱只用于显示头像，不会公开。'); ?></span>
                </p>
            </form>
        </div>
    <?php else: ?>
        <p class="zhxs-comments-closed"><?php _e('这个页面的评论已关闭。'); ?></p>
    <?php endif; ?>
</section>
