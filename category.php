<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<?php
$this->need('header.php');

$zhxsTree    = \Zhxs\Data\Metas::categoryTree();
$zhxsCtx     = \Zhxs\View\Listing::category($this, $zhxsTree);
$zhxsCurrent = $zhxsCtx['current'];
$zhxsKids    = $zhxsCtx['kids'];
?>

<div class="zhxs-shell">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main zhxs-list">

    <section class="zhxs-list-head">
        <p class="zhxs-crumb">
            <a href="<?php $this->options->siteUrl(); ?>"><?php _e('首页'); ?></a>
            <span>/</span>
            <?php _e('分类'); ?>
        </p>
        <h1 class="zhxs-list-title"><?php ob_start(); $this->archiveTitle('', '', ''); echo \Zhxs\Kernel\Text::escape(ob_get_clean()); ?></h1>

        <?php if (!$zhxsKids): ?>
            <?php $zhxsDesc = $this->getArchiveDescription(); ?>
            <?php if ($zhxsDesc): ?>
                <p class="zhxs-list-desc"><?php echo htmlspecialchars($zhxsDesc); ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <p class="zhxs-list-meta">
            <?php _e('共'); ?> <b><?php echo (int) $this->getTotal(); ?></b> <?php _e('条'); ?>
            <?php if ((int) $this->getTotalPage() > 1): ?>
                · <?php _e('第'); ?> <?php echo (int) $this->getCurrentPage(); ?> / <?php echo (int) $this->getTotalPage(); ?> <?php _e('页'); ?>
            <?php endif; ?>
        </p>
    </section>

    <?php if ($zhxsKids): ?>
        <nav class="zhxs-subnav">
            <?php foreach ($zhxsKids as $zhxsKidMid): ?>
                <?php $zhxsKid = $zhxsTree['all'][$zhxsKidMid]; ?>
                <a href="<?php echo htmlspecialchars($zhxsKid['permalink']); ?>">
                    <span><?php echo htmlspecialchars($zhxsKid['name']); ?></span>
                    <b><?php echo \Zhxs\Data\Metas::catTotal($zhxsKidMid, $zhxsTree); ?></b>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($this->have()): ?>
        <ul class="zhxs-entries">
            <?php while ($this->next()): ?>
                <?php \Zhxs\Render\Entry::item($this); ?>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p class="zhxs-empty"><?php _e('这个分类下还没有条目'); ?></p>
    <?php endif; ?>

    <?php if ((int) $this->getTotalPage() > 1): ?>
        <nav class="zhxs-pager">
            <?php $this->pageNav(_t('前一页'), _t('后一页'), 1, '…', [
                'wrapTag' => 'ul',
                'wrapClass' => 'zhxs-pager-list',
            ]); ?>
        </nav>
    <?php endif; ?>

</main>
</div>

<?php $this->need('footer.php'); ?>
