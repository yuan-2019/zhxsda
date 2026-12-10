<?php
/**
 * zhxsda · render/Pager —— 目录页的分页条
 *
 * 首页、上下页、页码窗口、跳转表单。只在 /?dir=1 用，
 * 分类页仍走 Typecho 自带分页。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Pager
{
    /**
     * 输出分页条
     *
     * @return void
     */
    public static function bar($totalPages, $current = 0): void
    {
    $totalPages = (int) $totalPages;
    $current    = (int) $current;

    if ($totalPages < 2) {
        return;
    }

    $siteUrl = \Zhxs\Kernel\Config::siteUrl();

    /* 页码取舍：首页（没有当前页）就是首三页 + 末两页；
       目录页是首两页、当前页前后各一页、末两页，断档处用省略号收拢 */
    if ($current < 1) {
        $want = [1, 2, 3, $totalPages - 1, $totalPages];
    } else {
        $want = [1, 2, $current - 1, $current, $current + 1, $totalPages - 1, $totalPages];
    }

    $want = array_values(array_unique(array_filter($want, function ($p) use ($totalPages) {
        return $p >= 1 && $p <= $totalPages;
    })));
    sort($want);

    $last = 0;
    ?>
    <nav class="zhxs-pagebar" aria-label="<?php _e('目录页'); ?>">
        <a class="zhxs-pagebar-label" href="<?php echo htmlspecialchars(\Zhxs\Kernel\Url::dirUrl(1)); ?>"><?php _e('目录页'); ?></a>

        <?php /* 首页（$current 为 0）不在目录页码序列里，不显示上一页/下一页，免得指向不存在的位置 */ ?>
        <?php if ($current > 0): ?>
            <?php if ($current > 1): ?>
                <a class="zhxs-pagebar-arrow" href="<?php echo htmlspecialchars(\Zhxs\Kernel\Url::dirUrl($current - 1)); ?>" rel="prev">‹ <?php _e('上一页'); ?></a>
            <?php else: ?>
                <span class="zhxs-pagebar-arrow is-disabled">‹ <?php _e('上一页'); ?></span>
            <?php endif; ?>
        <?php endif; ?>

        <?php foreach ($want as $page): ?>
            <?php if ($last && $page - $last > 1): ?><span class="zhxs-pagebar-dots">…</span><?php endif; ?>
            <?php if ($page === $current): ?>
                <span class="zhxs-pagebar-num is-current"><?php echo $page; ?></span>
            <?php else: ?>
                <a class="zhxs-pagebar-num" href="<?php echo htmlspecialchars(\Zhxs\Kernel\Url::dirUrl($page)); ?>"><?php echo $page; ?></a>
            <?php endif; ?>
            <?php $last = $page; ?>
        <?php endforeach; ?>

        <?php if ($current !== $totalPages): ?>
            <a class="zhxs-pagebar-edge" href="<?php echo htmlspecialchars(\Zhxs\Kernel\Url::dirUrl($totalPages)); ?>"><?php _e('尾页'); ?></a>
        <?php endif; ?>

        <?php if ($current > 0): ?>
            <?php if ($current < $totalPages): ?>
                <a class="zhxs-pagebar-arrow" href="<?php echo htmlspecialchars(\Zhxs\Kernel\Url::dirUrl($current + 1)); ?>" rel="next"><?php _e('下一页'); ?> ›</a>
            <?php else: ?>
                <span class="zhxs-pagebar-arrow is-disabled"><?php _e('下一页'); ?> ›</span>
            <?php endif; ?>
        <?php endif; ?>

        <span class="zhxs-pagebar-total"><?php echo _t('共 %d 页', $totalPages); ?></span>

        <form class="zhxs-jump" method="get" action="<?php echo htmlspecialchars($siteUrl); ?>">
            <input type="hidden" name="dir" value="1">
            <label for="zhxs-jump-page"><?php _e('跳转到第'); ?></label>
            <input id="zhxs-jump-page" type="number" name="page" min="1" max="<?php echo $totalPages; ?>"
                value="<?php echo $current > 0 ? $current : 1; ?>" aria-label="<?php _e('页码'); ?>">
            <label for="zhxs-jump-page"><?php _e('页'); ?></label>
            <button class="zhxs-jump-btn" type="submit"><?php _e('跳转'); ?></button>
        </form>
    </nav>
    <?php
    }
}
