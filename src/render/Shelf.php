<?php
/**
 * zhxsda · render/Shelf —— 书柜、分类行、最近一排
 *
 * 只把数据拼成 HTML，不取数、不判断业务。
 * 类名与层级是与 style.css 的契约，改动必须同步视觉验收。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

use Zhxs\Data\Shelf as ShelfData;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Shelf
{
    /**
     * 一根书脊（有书）
     *
     * @return void
     */
    public static function spine(array $item, $vol = false, $max = 9, $aria = '')
    {
    $title = htmlspecialchars($item['title']);
    $label = $aria !== '' ? htmlspecialchars($aria) : $title;

    return '<a class="zhxs-spine' . ($vol ? ' is-vol' : '') . '"'
        . ' data-cid="' . (int) ($item['cid'] ?? 0) . '"'
        . ' href="' . htmlspecialchars($item['url']) . '"'
        . ' title="' . $title . '"'
        . ' aria-label="' . $label . '">'
        . '<i class="zhxs-sp-cap"><b></b><b></b></i>'
        . '<i class="zhxs-sp-yr">' . \Zhxs\Kernel\Text::vtext(\Zhxs\Kernel\Text::spineTitle($item['title'], $max)) . '</i>'
        . '<em class="zhxs-sp-foot"></em>'
        . '</a>';
    }

    /**
     * 一根空书脊
     *
     * @return void
     */
    public static function blank($class = 'is-empty')
    {
    return '<span class="zhxs-spine ' . $class . '">'
        . '<i class="zhxs-sp-cap"><b></b><b></b></i>'
        . '</span>';
    }

    /**
     * 整座书柜
     *
     * @return void
     */
    public static function bank(array $d): void
    {
    $rows   = $d['rows'];
    $items  = $d['items'];
    $pins   = $d['pins'];
    $cats   = $d['cats'];
    $recent = $d['recent'];
    $labels = $d['labels'];

    $pages = array(
        array('leftUp', 'leftDown'),
        array('midUp', 'midDown'),
        array('rightUp', 'rightDown'),
    );

    /* 翻书数据的地址也挂在书柜上：pjax 换回首页时 shelf.js 靠它现取一次，
       版本号与 index.php 里 <script> 用的一致（数据哈希），数据一变地址就变 */
    $bookVer = substr(md5(serialize($d['books'])), 0, 10);
    $bookSrc = rtrim((string) \Zhxs\Kernel\Config::siteUrl(), '/') . '/?zhxs_book=1&v=' . $bookVer;
    ?>
    <div class="zhxs-bank" data-labels="<?php echo htmlspecialchars(json_encode($labels, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>" data-book-src="<?php echo htmlspecialchars($bookSrc, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="zhxs-books" data-books>
        <?php foreach ($pages as $si => $page): ?>
            <div class="zhxs-page" data-screen="<?php echo $si; ?>">
                <?php foreach (array(0, 1) as $half): ?>
                    <?php
                    $key     = $page[$half];
                    $pinBase = $half === 0 ? 1 : 4;
                    ?>
                    <div class="zhxs-half">
                        <?php for ($k = 0; $k < 20; $k++): ?>
                            <?php
                            $cid  = (int) ($rows[$key][$k] ?? 0);
                            $item = ($cid > 0 && isset($items[$cid])) ? $items[$cid] + array('cid' => $cid) : null;
                            ?>
                            <?php if ($item): ?>
                                <?php echo \Zhxs\Render\Shelf::spine($item, $k % 10 === 9, 9); ?>
                            <?php else: ?>
                                <?php echo \Zhxs\Render\Shelf::blank('is-empty'); ?>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php for ($p = $pinBase; $p < $pinBase + 3; $p++): ?>
                            <?php $pin = $pins[$p] ?? null; ?>
                            <?php if ($pin): ?>
                                <?php echo \Zhxs\Render\Shelf::spine($pin, false, 9, '置顶 ' . $pin['title']); ?>
                            <?php else: ?>
                                <?php echo \Zhxs\Render\Shelf::blank('is-pin-blank'); ?>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <?php if ($half === 0): ?>
                        <div class="zhxs-plank is-row6"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php /* 书架默认落在「中屏」：三屏横排，第 1 屏是 1941–1980（本站这一屏基本是空书脊）。
            shelf.js 是 defer，要等 HTML 解析完、脚本下载完才执行它的 settle()，
           这中间读者看到的就是一整屏空书脊 —— 也就是"打开时闪一下、刷新才正常"
           （刷新时浏览器会恢复滚动位置，所以看不到）。这段内联脚本解析到这里就同步执行，
           早于首次绘制，跳转不可见；shelf.js 里的 settle() 保留作兜底。 */ ?>
    <script data-zhxs-once>
    (function () {
        var b = document.querySelector('.zhxs-books');
        if (!b) { return; }
        var p = b.querySelectorAll('.zhxs-page');
        if (p.length > 1) { b.scrollLeft = p[1].offsetLeft; }
    })();
    </script>
    <div class="zhxs-plank is-row6 is-waist"></div>
    <?php for ($r = 3; $r <= 5; $r++): ?>
        <div class="zhxs-row6 is-cats">
            <div class="zhxs-cats">
                <?php for ($i = 0; $i < 4; $i++): ?>
                    <?php
                    $cat  = $cats[($r - 3) * 4 + $i] ?? null;
                    $no   = ($r - 3) * 4 + $i + 1;

                    if (!$cat) {
                        continue;
                    }

                    $slots = array_slice($cat['subs'], 0, 5);
                    ?>
                    <div class="zhxs-cat">
                        <a class="zhxs-spine is-cat-top"
                           href="<?php echo htmlspecialchars($cat['url']); ?>"
                           title="<?php echo htmlspecialchars($cat['name']); ?>">
                            <i class="zhxs-sp-cap"><b></b><b></b></i>
                            <i class="zhxs-sp-yr"><?php echo \Zhxs\Kernel\Text::vtext($cat['name']); ?></i>
                            <em class="zhxs-cat-tag"><i><?php echo str_pad($no, 2, '0', STR_PAD_LEFT); ?></i><b><?php echo (int) $cat['count']; ?></b></em>
                        </a>
                        <?php foreach ($slots as $sub): ?>
                            <?php if ((int) $sub['count'] < 1): ?>
                                <span class="zhxs-spine is-cat-sub is-zero"
                                      aria-label="<?php echo htmlspecialchars($sub['name']); ?>，尚无归档">
                                    <i class="zhxs-sp-cap"><b></b><b></b></i>
                                    <i class="zhxs-sp-yr"><?php echo \Zhxs\Kernel\Text::vtext($sub['name']); ?></i>
                                    <em class="zhxs-cat-tag">待</em>
                                </span>
                            <?php else: ?>
                                <a class="zhxs-spine is-cat-sub"
                                   href="<?php echo htmlspecialchars($sub['url']); ?>"
                                   title="<?php echo htmlspecialchars($sub['name']); ?>">
                                    <i class="zhxs-sp-cap"><b></b><b></b></i>
                                    <i class="zhxs-sp-yr"><?php echo \Zhxs\Kernel\Text::vtext($sub['name']); ?></i>
                                    <em class="zhxs-cat-tag"><?php echo (int) $sub['count']; ?></em>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php for ($b = count($slots); $b < 5; $b++): ?>
                            <span class="zhxs-cat-gap" aria-hidden="true"></span>
                        <?php endfor; ?>
                        <?php if (!empty($cat['more'])): ?>
                            <span class="zhxs-cat-more" aria-label="这一格还有 <?php echo (int) $cat['more']; ?> 个子类没摆上来">+<?php echo (int) $cat['more']; ?></span>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php if ($r < 5): ?><div class="zhxs-plank is-row6"></div><?php endif; ?>
    <?php endfor; ?>
    <div class="zhxs-plank is-row6"></div>
    <div class="zhxs-row6 is-recent">
        <div class="zhxs-half">
            <?php foreach ($recent as $one): ?>
                <?php echo \Zhxs\Render\Shelf::spine($one, false, 7); ?>
            <?php endforeach; ?>
            <?php for ($i = count($recent); $i < 23; $i++): ?>
                <?php echo \Zhxs\Render\Shelf::blank('is-pin-blank'); ?>
            <?php endfor; ?>
        </div>
    </div>

    <div class="zhxs-slidebar" role="slider" tabindex="0" aria-label="<?php _e('书架翻屏'); ?>" aria-valuemin="1" aria-valuemax="3" aria-valuenow="2" aria-valuetext="<?php echo htmlspecialchars($labels[1]); ?>">
        <span class="zhxs-slidebar-track" aria-hidden="true"></span>
        <span class="zhxs-slidebar-thumb" aria-hidden="true"><i>&#8249;</i><i>&#8250;</i></span>
    </div>

    </div>

    <div class="zhxs-bank-base" aria-hidden="true"></div>
    <div class="zhxs-floor" aria-hidden="true"></div>
    <?php
    }

    /**
     * 把首页需要的六块数据一次备齐
     *
     * @return void
     */
    public static function data()
    {
    $rows   = \Zhxs\Data\Shelf::rows();
    $pool   = \Zhxs\Data\Shelf::pool($rows);
    $items  = \Zhxs\Data\Shelf::items($pool);
    $books  = \Zhxs\Data\Shelf::books($rows, $items);
    $cats   = \Zhxs\Data\Shelf::categories();
    $recent = \Zhxs\Data\Shelf::recent(23);

    return array(
        'rows'   => $rows,
        'items'  => $items,
        'pins'   => \Zhxs\Data\Shelf::pins(),
        'books'  => $books,
        'cats'   => $cats,
        'recent' => $recent,
        'labels' => \Zhxs\Data\Shelf::labels(),
    );
    }
}
