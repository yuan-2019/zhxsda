<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<?php
/* 独立页面和文章页共用同一套正文外壳：单栏包裹、可选右侧目录、封面与字数，
   否则同一个站点的两种页面会各按一套栅格排，改布局时必然一处生效一处不生效 */
$zhxsTitle = (string) $this->title;

$zhxsSingle    = \Zhxs\View\Single::prepare($this);
$zhxsBody      = $zhxsSingle['body'];
$zhxsToc       = $zhxsSingle['toc'];
$zhxsHasToc    = $zhxsSingle['hasToc'];
$zhxsCoverPair = $zhxsSingle['pair'];
$zhxsCover     = $zhxsSingle['cover'];
$zhxsStats     = $zhxsSingle['stats'];
$zhxsPermalink = (string) $this->permalink;
?>

<?php $this->need('header.php'); ?>

<div class="zhxs-shell">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main zhxs-single<?php echo $zhxsHasToc ? ' has-toc' : ''; ?>">

<div class="zhxs-single-body">

    <p class="zhxs-crumb">
        <a href="<?php $this->options->siteUrl(); ?>"><?php _e('首页'); ?></a>
        <span>/</span>
        <?php echo \Zhxs\Kernel\Text::escape($this->title); ?>
    </p>

    <article class="zhxs-article">
        <h1 class="zhxs-article-title" id="zhxs-title"><?php echo \Zhxs\Kernel\Text::escape($this->title); ?></h1>

        <div class="zhxs-content">
            <?php echo $zhxsBody; ?>
        </div>
    </article>

    <?php $this->need('comments.php'); ?>

</div>

<?php if ($zhxsHasToc): ?>
<aside class="zhxs-toc" aria-label="<?php _e('本篇目录'); ?>">
    <?php if ($zhxsCover !== ''): ?>
        <a class="zhxs-toc-cover" href="<?php echo htmlspecialchars($zhxsPermalink); ?>" aria-hidden="true" tabindex="-1">
            <img src="<?php echo htmlspecialchars($zhxsCover); ?>" alt="" loading="lazy" decoding="async"<?php echo \Zhxs\Render\Media::coverFallbackAttr($zhxsCoverPair); ?> onerror="<?php echo htmlspecialchars(\Zhxs\Render\Media::coverOnerror()); ?>" />
        </a>
    <?php endif; ?>

    <p class="zhxs-toc-kicker"><?php _e('本篇'); ?> <?php echo $zhxsStats['chars']; ?> <?php _e('字'); ?> · <?php _e('约'); ?> <?php echo $zhxsStats['minutes']; ?> <?php _e('分钟'); ?></p>

    <?php \Zhxs\View\Single::tocList($zhxsToc); ?>
</aside>
<?php endif; ?>

</main>
</div>

<?php $this->need('footer.php'); ?>
