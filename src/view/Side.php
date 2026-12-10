<?php
/**
 * zhxsda · view/Side —— 左侧栏的数据准备
 *
 * 相框、CD 机、年代条、分类清单、站点统计。
 * 这里只算数据和判断，HTML 仍在 sidebar.php 里，因为左栏的层级属于视觉契约。
 *
 * @package zhxsda
 */

namespace Zhxs\View;

use Zhxs\Data\Metas;
use Zhxs\Data\Stats;
use Zhxs\Kernel\Config;
use Zhxs\Render\Media;
use Widget\Options;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Side
{
    /**
     * 左栏全部数据
     *
     * @param \Widget\Archive $w
     * @return array
     */
    public static function data($w): array
    {
        /* 朝花夕拾是作者署名，不是站名；站名在主区 h1 与页脚 */
        $author = trim((string) Config::get('zhxsAuthor', ''));

        if ($author === '') {
            $author = '朝花夕拾';
        }

        /* 简介：后台站训优先，其次本站简介，最后站点描述 */
        $hint = trim((string) Config::get('zhxsTagline', ''));

        if ($hint === '') {
            $hint = trim((string) Config::get('zhxsIntro', ''));
        }

        if ($hint === '') {
            /* 不能走 $w->options：只有带别名的 Widget 才有这个属性，
               无别名上下文（空库、异常态）取到 null 会报
               "Attempt to read property description on null" */
            $hint = trim((string) Options::alloc()->description);
        }

        /* 这句站训断成两行读着才稳：「把旧时光里的东西 / 一件一件收好」 */
        $hintHtml = htmlspecialchars($hint);
        $hintHtml = str_replace('把旧时光里的东西一件一件收好', '把旧时光里的东西<br>一件一件收好', $hintHtml);

        $tree = Metas::categoryTree();
        $slugs = [];

        if ($w->is('category')) {
            $slugs[] = (string) $w->getArchiveSlug();
        } elseif ($w->is('post') || $w->is('page')) {
            foreach ((array) $w->categories as $cat) {
                if (isset($cat['slug'])) {
                    $slugs[] = (string) $cat['slug'];
                }
            }
        }

        $cfg = Metas::sideConfig();

        return [
            'author'   => $author,
            'hintHtml' => $hintHtml,
            'logo'     => trim((string) Config::get('zhxsLogo', '')),
            'quote'    => Media::quote(),
            'list'     => Media::playlist(),
            'tree'     => $tree,
            'active'   => Metas::activeMids($slugs),
            'cfg'      => $cfg,
            'tops'     => Metas::sideTops($tree, $cfg),
            /* 首页（不带 dir）时左栏跟着书架走，样式类不同 */
            'shelf'    => $w->is('index') && '1' !== (string) $w->request->get('dir', ''),
        ];
    }

    /**
     * 站点统计：整块开关 + 逐项开关 + 已经格式化的行
     *
     * 阅读次数为 0 时不显示那行——没开阅读量计数的站不该出现一个 0。
     *
     * @return array{show:bool,rows:array}
     */
    public static function stats(): array
    {
        $show = (string) Config::get('zhxsShowStats', '1') === '1';

        if (!$show) {
            return ['show' => false, 'rows' => []];
        }

        $items = Stats::items();
        $site  = Stats::site();
        $rows  = [];

        if (in_array('days', $items, true) && $site['days'] > 0) {
            $rows[] = [_t('运行'), number_format($site['days']) . ' ' . _t('天')];
        }

        if (in_array('posts', $items, true) && $site['posts'] > 0) {
            $rows[] = [_t('文章'), number_format($site['posts']) . ' ' . _t('篇')];
        }

        if (in_array('views', $items, true) && $site['views'] > 0) {
            $rows[] = [_t('阅读'), number_format($site['views']) . ' ' . _t('次')];
        }

        if (in_array('comments', $items, true) && $site['comments'] > 0) {
            $rows[] = [_t('评论'), number_format($site['comments']) . ' ' . _t('条')];
        }

        return ['show' => true, 'rows' => $rows];
    }
}
