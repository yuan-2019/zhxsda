<?php
/**
 * zhxsda · render/Entry —— 列表里的一行
 *
 * 把一篇文章压成列表条目：封面、标题、摘要、编目信息。
 * 只输出 HTML，不查库。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Entry
{
    /**
     * 输出一个 <li>
     *
     * @return void
     */
    public static function item($a): void
    {
    static $zhxsIndex = 0;
    $zhxsIndex++;

    $zhxsCoverPair = \Zhxs\Render\Media::coverPair($a);
    $cover         = $zhxsCoverPair[0];
    $views     = \Zhxs\Data\Stats::viewsOf($a);
    $title     = (string) $a->title;
    $permalink = (string) $a->permalink;

    $zhxsStats   = \Zhxs\Kernel\Count::cached($a->cid, $a->modified, (string) $a->text);
    $zhxsCreated = (new \Typecho\Date((int) $a->created))->format('Y-m-d');
    $zhxsMod     = (new \Typecho\Date((int) $a->modified))->format('Y-m-d');

    // 顺手记一条给列表页的 ItemList（见 Seo::itemList），不做额外查询
    \Zhxs\Render\Seo::collect($title, $permalink);
    ?>
    <li class="zhxs-entry">
        <a class="zhxs-entry-cover<?php echo $cover === '' ? ' is-index' : ''; ?>"
            href="<?php echo htmlspecialchars($permalink); ?>"
            aria-label="<?php echo htmlspecialchars($title); ?>">
            <?php if ($cover !== ''): ?>
                <img src="<?php echo htmlspecialchars($cover); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"<?php echo \Zhxs\Render\Media::coverFallbackAttr($zhxsCoverPair); ?> onerror="<?php echo htmlspecialchars(\Zhxs\Render\Media::coverOnerrorList()); ?>">
                <?php /* 排在 img 后面备一份序号占位：封面加载失败时由 onerror 揭开，视觉上等同于「本来就没有封面」 */ ?>
                <span class="zhxs-entry-cover-index" style="display:none" aria-hidden="true"><?php echo str_pad((string) $zhxsIndex, 2, '0', STR_PAD_LEFT); ?></span>
            <?php else: ?>
                <span class="zhxs-entry-cover-index"><?php echo str_pad((string) $zhxsIndex, 2, '0', STR_PAD_LEFT); ?></span>
            <?php endif; ?>
        </a>

        <div class="zhxs-entry-body">
            <h2 class="zhxs-entry-title">
                <a href="<?php echo htmlspecialchars($permalink); ?>"><?php echo htmlspecialchars($title); ?></a>
            </h2>

            <?php $zhxsBrief = \Zhxs\Kernel\Text::summary((string) $a->text, \Zhxs\Kernel\Text::excerptLen()); ?>
            <?php if ($zhxsBrief !== ''): ?>
                <p class="zhxs-entry-excerpt"><?php echo htmlspecialchars($zhxsBrief); ?></p>
            <?php endif; ?>
        </div>

        <?php // 条目右端信息块：只读库 + 现算，不写任何字段 ?>
        <aside class="zhxs-entry-info">
            <div class="zhxs-info-top">
                <dl class="zhxs-info-list">
                    <?php /* 编号 = 文章 cid，只读取、不参与任何逻辑；放在最上面当"编目号" */ ?>
                    <dt><?php _e('编号'); ?></dt><dd><?php echo (int) $a->cid; ?></dd>
                    <?php if ($zhxsCreated === $zhxsMod): ?>
                        <?php /* 创建与修改同一天时不写两行一样的日期 */ ?>
                        <dt><?php _e('创建'); ?></dt><dd><?php echo $zhxsCreated; ?></dd>
                    <?php else: ?>
                        <dt><?php _e('创建'); ?></dt><dd><?php echo $zhxsCreated; ?></dd>
                        <dt><?php _e('修改'); ?></dt><dd><?php echo $zhxsMod; ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
            <div class="zhxs-info-foot">
                <p class="zhxs-info-line"><?php echo _t('%s 字，预计 %s 分钟', (string) (int) $zhxsStats['chars'], (string) (int) $zhxsStats['minutes']); ?></p>
                <p class="zhxs-info-line"><?php echo _t('阅读 %s，评论 %s', (string) (int) $views, (string) (int) $a->commentsNum); ?></p>
            </div>
        </aside>
    </li>
    <?php
    }
}
