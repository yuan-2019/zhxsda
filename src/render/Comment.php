<?php
/**
 * zhxsda · render/Comment —— 评论列表回调
 *
 * Typecho 的 listComments() 要一个全局函数名，模板里只负责调用。
 * 全局函数 threadedComments() 在 functions.php 里当壳，只做转发。
 *
 * 框架是硬编码按名字找回调的（function_exists('threadedComments')），
 * 不带 callback 选项，所以这个全局名不能省。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Comment
{
    /**
     * 输出一条评论
     *
     * @param \Widget\Comments\Archive $comments
     * @param \Typecho\Config          $options
     * @return void
     */
    public static function item($comments, $options): void
    {
        /* listComments() 的列表里同时含普通评论和 Trackback/Pingback（type 为
           trackback / pingback）。按官方文档先按 type 过滤，否则被引用过的文章
           评论区会多出一条无头像、内容为摘要的「评论」 */
        if ('comment' !== $comments->type) {
            return;
        }

        $zhxsDepth  = (int) $comments->levels;
        $zhxsAuthor = trim((string) $comments->author);

        if ($zhxsAuthor === '') {
            $zhxsAuthor = _t('匿名');
        }
        ?>
        <li class="zhxs-cmt<?php echo $zhxsDepth > 0 ? ' is-reply' : ''; ?>" id="<?php $comments->theId(); ?>">
            <span class="zhxs-cmt-avatar"><?php echo htmlspecialchars(mb_substr($zhxsAuthor, 0, 1, 'UTF-8')); ?></span>
            <div class="zhxs-cmt-body">
                <p class="zhxs-cmt-head">
                    <b class="zhxs-cmt-author"><?php echo htmlspecialchars($zhxsAuthor); ?></b>
                    <span class="zhxs-cmt-date"><?php $comments->date('Y-m-d H:i'); ?></span>
                    <?php /* 访客自己刚提交、还在等审核的评论只有本人能看见，必须给个状态提示 */ ?>
                    <?php if ('approved' !== $comments->status): ?>
                        <em class="zhxs-cmt-waiting"><?php $options->commentStatus(); ?></em>
                    <?php endif; ?>
                    <?php
                    /* reply() 自己会包一层 <a>，这里只能传纯文字，不能再塞 <button> */
                    $comments->reply(_t('回复'));
                    ?>
                </p>
                <div class="zhxs-cmt-text"><?php $comments->content(); ?></div>
            </div>
            <?php if ($comments->children): ?>
                <ul class="zhxs-cmt-kids">
                    <?php $comments->threadedComments(); ?>
                </ul>
            <?php endif; ?>
        </li>
        <?php
    }
}
