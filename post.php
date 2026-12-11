<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<?php
/* 每次打开正文页把阅读量 +1；写的是 fields 表，不建新表 */
\Zhxs\Data\Stats::viewsIncr($this->cid);

$zhxsViews     = \Zhxs\Data\Stats::viewsOf($this);
$zhxsPermalink = (string) $this->permalink;
$zhxsTitle     = (string) $this->title;

/* 正文先抓成字符串统一预处理：补标题 id、去掉重复标题、给表格套滚动壳 */
$zhxsSingle    = \Zhxs\View\Single::prepare($this);
$zhxsBody      = $zhxsSingle['body'];
$zhxsToc       = $zhxsSingle['toc'];
$zhxsHasToc    = $zhxsSingle['hasToc'];
$zhxsCoverPair = $zhxsSingle['pair'];
$zhxsCover     = $zhxsSingle['cover'];
$zhxsStats     = $zhxsSingle['stats'];

/* 页眉章名：取文章所属的最后一个分类（父在前子在后，最后一个最具体） */
$zhxspChapter = \Zhxs\View\Single::chapter($this, (string) $this->options->title);

/* 首字下沉只在正文第一块就是段落时启用 */
$zhxspDropCap = $zhxsSingle['dropcap'];
?>

<?php $this->need('header.php'); ?>

<div class="zhxs-shell is-read">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main zhxs-single<?php echo $zhxsHasToc ? ' has-toc' : ''; ?>">

<div class="zhxs-single-body">

<div class="zhxsp-paper">

    <p class="zhxsp-runhead">
        <span><?php echo htmlspecialchars($zhxspChapter !== '' ? $zhxspChapter : (string) $this->options->title); ?></span>
        <span><time datetime="<?php echo \Zhxs\Kernel\Url::iso8601((int) $this->created); ?>"><?php $this->date('Y-m-d'); ?></time></span>
    </p>

    <article class="zhxs-article">

        <h1 class="zhxs-article-title" id="zhxs-title"><?php echo \Zhxs\Kernel\Text::escape($this->title); ?></h1>

        <p class="zhxs-article-meta">
            <span><?php $this->category(', '); ?></span>
            <span><?php $this->author(); ?></span>
            <span class="zhxs-views"><?php _e('阅读'); ?> <b data-zhxs-views><?php echo $zhxsViews; ?></b></span>
            <span class="zhxs-comments-num"><?php $this->commentsNum(_t('暂无评论'), _t('1 条评论'), _t('%d 条评论')); ?></span>
        </p>

        <div class="zhxs-content zhxsp-text<?php echo $zhxspDropCap ? ' has-dropcap' : ''; ?>">
            <?php echo $zhxsBody; ?>
        </div>

        <?php if ($this->tags): ?>
            <p class="zhxs-article-tags">
                <?php _e('标签'); ?>：<?php $this->tags(', ', true, _t('无')); ?>
            </p>
        <?php endif; ?>

        <p class="zhxsp-runfoot">
            <span><?php _e('本篇'); ?> <?php echo $zhxsStats['chars']; ?> <?php _e('字'); ?> · <?php _e('约'); ?> <?php echo $zhxsStats['minutes']; ?> <?php _e('分钟'); ?></span>
            <?php if ($zhxsHasToc): ?>
                <span><?php _e('共'); ?> <?php echo count($zhxsToc); ?> <?php _e('节'); ?></span>
            <?php endif; ?>
        </p>

        <section class="zhxs-share">
            <span class="zhxs-share-label"><?php _e('分享'); ?></span>
            <button type="button" class="zhxs-share-btn" data-zhxs-copy="<?php echo htmlspecialchars($zhxsPermalink); ?>">
                <?php _e('复制链接'); ?>
            </button>
            <a class="zhxs-share-btn"
                href="https://service.weibo.com/share/share.php?url=<?php echo rawurlencode($zhxsPermalink); ?>&title=<?php echo rawurlencode($zhxsTitle); ?>"
                target="_blank" rel="noopener nofollow"><?php _e('微博'); ?></a>
        </section>

        <?php /* 上下篇放在文末、评论之前：读完就能带走线索，评论沉到最后 */ ?>
        <nav class="zhxs-article-nav">
            <span><?php $this->thePrev('« %s', _t('没有上一篇')); ?></span>
            <span><?php $this->theNext('%s »', _t('没有下一篇')); ?></span>
        </nav>

    </article>

    <?php $this->need('comments.php'); ?>

</div>

</div>

<?php if ($zhxsHasToc): ?>
<aside class="zhxs-toc" aria-label="<?php _e('本篇目录'); ?>">
    <?php if ($zhxsCover !== ''): ?>
        <span class="zhxs-toc-cover">
            <img src="<?php echo htmlspecialchars($zhxsCover); ?>" alt="" loading="lazy" decoding="async"<?php echo \Zhxs\Render\Media::coverFallbackAttr($zhxsCoverPair); ?> onerror="<?php echo htmlspecialchars(\Zhxs\Render\Media::coverOnerror()); ?>" />
        </span>
    <?php else: ?>
        <?php /* 没有封面图时用标题占位，不用空一块白 */ ?>
        <p class="zhxs-toc-title"><?php echo \Zhxs\Kernel\Text::escape($this->title); ?></p>
    <?php endif; ?>

    <p class="zhxs-toc-kicker"><?php _e('本篇目录'); ?> · <?php echo count($zhxsToc); ?> <?php _e('节'); ?></p>

    <?php \Zhxs\View\Single::tocList($zhxsToc); ?>
</aside>
<?php endif; ?>

</main>
</div>

<?php $this->need('footer.php'); ?>
