<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<?php $this->need('header.php'); ?>

<div class="zhxs-shell">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main zhxs-list">

    <section class="zhxs-list-head">
        <h1 class="zhxs-list-title">
            <?php ob_start(); $this->archiveTitle([
                'category' => _t('分类 %s 下的条目'),
                'search'   => _t('包含关键字 %s 的条目'),
                'tag'      => _t('标签 %s 下的条目'),
                'author'   => _t('%s 发布的条目'),
                'date'     => _t('%s 归档'),
            ], '', ''); echo \Zhxs\Kernel\Text::escape(ob_get_clean()); ?>
        </h1>

        <?php $zhxsDesc = $this->getArchiveDescription(); ?>
        <?php if ($zhxsDesc && !$this->is('search')): ?>
            <p class="zhxs-list-desc"><?php echo htmlspecialchars($zhxsDesc); ?></p>
        <?php endif; ?>

        <p class="zhxs-list-meta">
            <?php _e('共'); ?> <b><?php echo (int) $this->getTotal(); ?></b> <?php _e('条'); ?>
            <?php if ((int) $this->getTotalPage() > 1): ?>
                · <?php _e('第'); ?> <?php echo (int) $this->getCurrentPage(); ?> / <?php echo (int) $this->getTotalPage(); ?> <?php _e('页'); ?>
            <?php endif; ?>
        </p>
    </section>

    <?php if ($this->have()): ?>
        <ul class="zhxs-entries">
            <?php while ($this->next()): ?>
                <?php \Zhxs\Render\Entry::item($this); ?>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p class="zhxs-empty"><?php _e('没有找到内容'); ?></p>
    <?php endif; ?>

    <?php /* pageNav 在只有一页时不输出任何内容，导航外壳也一起省掉，免得留下一条空行 */ ?>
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
