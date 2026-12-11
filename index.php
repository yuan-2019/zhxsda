<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * zhxsda · 首页与目录页
 *
 * 同一个模板两种形态：默认是档案馆门面（书柜 + 分类行 + 最近排），
 * 带 ?dir=1 时列全站条目。模板只负责取数据、把数据交给 render，
 * 任何排版细节都不写在这里。
 *
 * @package zhxsda
 * @author 愿路长
 * @link https://blog.ouzo.dpdns.org
 * @version beta0.2
 * @since beta0.1
 */

/* 与 functions.php 里 themeInit 的判据一致：只认 '1'，
   ?dir=0、?dir= 之类不算目录页，避免"参数一出现就换形态" */
$isDir  = '1' === (string) $this->request->get('dir', '');
$tagMid = (int) $this->request->get('tag');
$catMid = (int) $this->request->get('cat');
$isTag  = $tagMid > 0;

$this->need('header.php');
?>
<div class="zhxs-shell">
<div class="zhxs-zoom">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main <?php echo ($isDir || $isTag) ? 'zhxs-list' : 'zhxs-home'; ?>"<?php if (!$isDir): ?> aria-label="<?php _e('档案馆首页'); ?>"<?php endif; ?>>

<?php if ($isTag): ?>
    <?php
    /* 第一条路的落点：某个一级分类（或全站）里带这个 tag 的文章 */
    $pageNo = max(1, (int) $this->request->get('p', 1));
    $hit    = \Zhxs\Data\BookIndex::listing($tagMid, $catMid, $pageNo);
    $tagNm  = \Zhxs\Data\BookIndex::name($tagMid);
    $catNm  = $catMid > 0 ? \Zhxs\Data\BookIndex::name($catMid) : '';
    $site   = (string) $this->options->siteUrl;
    $linkTo = function ($n) use ($site, $tagMid, $catMid) {
        return $site . '?tag=' . $tagMid . '&cat=' . $catMid . ($n > 1 ? '&p=' . $n : '');
    };
    ?>
    <section class="zhxs-list-head">
        <p class="zhxs-crumb">
            <a href="<?php echo htmlspecialchars($site); ?>"><?php _e('首页'); ?></a>
            <span>/</span>
            <?php if ($catNm !== ''): ?>
                <span><?php echo htmlspecialchars($catNm); ?></span><span>/</span>
            <?php else: ?>
                <span><?php _e('全站'); ?></span><span>/</span>
            <?php endif; ?>
            <span>#<?php echo htmlspecialchars($tagNm); ?></span>
        </p>
        <h1 class="zhxs-list-title"><?php echo htmlspecialchars($catNm !== '' ? $catNm : _t('全站')); ?></h1>

        <p class="zhxs-list-meta">
            <?php _e('标签'); ?> <b>#<?php echo htmlspecialchars($tagNm); ?></b>
            · <?php _e('共'); ?> <b><?php echo (int) $hit['total']; ?></b> <?php _e('篇'); ?>
            <?php if ($hit['pages'] > 1): ?>
                · <?php _e('第'); ?> <?php echo (int) $hit['page']; ?> / <?php echo (int) $hit['pages']; ?> <?php _e('页'); ?>
            <?php endif; ?>
        </p>
    </section>

    <?php if ($hit['rows']): ?>
        <ul class="zhxs-entries">
            <?php foreach ($hit['rows'] as $row): ?>
                <?php
                $one              = new \stdClass();
                $one->cid         = (int) $row['cid'];
                $one->slug        = (string) $row['slug'];
                $one->title       = (string) $row['title'];
                $one->text        = (string) $row['text'];
                $one->created     = (int) $row['created'];
                $one->modified    = (int) $row['modified'];
                $one->commentsNum = (int) $row['commentsNum'];
                $one->permalink   = \Zhxs\Kernel\Url::postUrl((int) $row['cid'], (string) $row['slug']);
                $one->fields      = (object) array(
                    'cover' => (string) ($row['cover'] ?? ''),
                    'views' => (int) ($row['views'] ?? 0),
                );
                \Zhxs\Render\Entry::item($one);
                ?>
            <?php endforeach; ?>
        </ul>

        <?php if ($hit['pages'] > 1): ?>
            <nav class="zhxs-pagebar" aria-label="<?php echo htmlspecialchars($tagNm); ?>">
                <?php if ($hit['page'] > 1): ?>
                    <a class="zhxs-pagebar-arrow" href="<?php echo htmlspecialchars($linkTo($hit['page'] - 1)); ?>" rel="prev">&#8249; <?php _e('上一页'); ?></a>
                <?php else: ?>
                    <span class="zhxs-pagebar-arrow is-disabled">&#8249; <?php _e('上一页'); ?></span>
                <?php endif; ?>

                <?php
                $zhxsLast = 0;

                foreach (array(1, 2, $hit['page'] - 1, $hit['page'], $hit['page'] + 1, $hit['pages'] - 1, $hit['pages']) as $zhxsP) {
                    if ($zhxsP < 1 || $zhxsP > $hit['pages']) {
                        continue;
                    }

                    if ($zhxsLast && $zhxsP - $zhxsLast > 1) {
                        echo '<span class="zhxs-pagebar-dots">…</span>';
                    }

                    if ($zhxsP === $hit['page']) {
                        echo '<span class="zhxs-pagebar-num is-current">' . $zhxsP . '</span>';
                    } else {
                        echo '<a class="zhxs-pagebar-num" href="' . htmlspecialchars($linkTo($zhxsP)) . '">' . $zhxsP . '</a>';
                    }

                    $zhxsLast = $zhxsP;
                }
                ?>

                <?php if ($hit['page'] < $hit['pages']): ?>
                    <a class="zhxs-pagebar-arrow" href="<?php echo htmlspecialchars($linkTo($hit['page'] + 1)); ?>" rel="next"><?php _e('下一页'); ?> &#8250;</a>
                <?php else: ?>
                    <span class="zhxs-pagebar-arrow is-disabled"><?php _e('下一页'); ?> &#8250;</span>
                <?php endif; ?>

                <span class="zhxs-pagebar-total"><?php echo _t('共 %d 页', (int) $hit['pages']); ?></span>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <p class="zhxs-empty"><?php _e('这个分类下没有带该标签的条目'); ?></p>
    <?php endif; ?>
<?php elseif ($isDir): ?>
    <?php
    $total = (int) $this->getTotal();
    $pages = (int) $this->getTotalPage();
    $page  = (int) $this->getCurrentPage();
    ?>
    <section class="zhxs-list-head">
        <p class="zhxs-crumb">
            <a href="<?php $this->options->siteUrl(); ?>"><?php _e('首页'); ?></a>
            <span>/</span>
            <?php _e('目录页'); ?>
        </p>
        <h1 class="zhxs-list-title"><?php _e('全站目录'); ?></h1>

        <p class="zhxs-list-meta">
            <?php _e('共'); ?> <b><?php echo $total; ?></b> <?php _e('篇'); ?>
            <?php if ($pages > 1): ?>
                · <?php _e('第'); ?> <?php echo $page; ?> / <?php echo $pages; ?> <?php _e('页'); ?>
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
        <p class="zhxs-empty"><?php _e('目录里还没有条目'); ?></p>
    <?php endif; ?>

    <?php \Zhxs\Render\Pager::bar($pages, $page); ?>
<?php else: ?>
    <?php
    $shelf = \Zhxs\Render\Shelf::data();

    /* 翻书数据走 endpoint/book.php，不再内联进 HTML：这一块约 36 KB，
       占首页源码五分之一，而且每个访客都一样，没必要跟着页面走。
       版本号取数据本身的哈希，数据一变地址就变，所以端点可以放心长缓存。 */
    $zhxsBookVer = substr(md5(serialize($shelf['books'])), 0, 10);
    ?>

    <header class="zhxs-arch-head">
        <h1 class="zhxs-arch-name"><?php echo htmlspecialchars(\Zhxs\Data\Archive::name((string) $this->options->title)); ?></h1>
    </header>

    <?php \Zhxs\Render\Shelf::bank($shelf); ?>
    <?php \Zhxs\Render\Corridor::render(); ?>
    <div class="zhxs-room-left" aria-hidden="true"></div>
    </div>
<?php endif; ?>

</main>
</div>
</div>

<?php
/* 脚本外置并带文件时间版本号：main 里不留 <script>，首页才能走 pjax */
$zhxsAssetVer = function ($file) {
    $path = __DIR__ . '/' . $file;

    return file_exists($path) ? (string) filemtime($path) : '1';
};
?>
<?php if (!empty($zhxsBookVer)): ?>
<script src="<?php echo htmlspecialchars(rtrim((string) $this->options->siteUrl, '/') . '/?zhxs_book=1&v=' . $zhxsBookVer); ?>" defer></script>
<?php endif; ?>
<script src="<?php echo $this->options->themeUrl('assets/shelf.js', (string) $this->options->theme); ?>?v=<?php echo $zhxsAssetVer('assets/shelf.js'); ?>" defer></script>
<script src="<?php echo $this->options->themeUrl('assets/pan.js', (string) $this->options->theme); ?>?v=<?php echo $zhxsAssetVer('assets/pan.js'); ?>" defer></script>

<?php $this->need('footer.php'); ?>
