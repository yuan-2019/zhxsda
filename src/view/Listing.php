<?php
/**
 * zhxsda · view/Listing —— 列表页的公共片段
 *
 * 首页目录、分类页、标签/搜索归档用的是同一套条目列表与分页结构，
 * 这里收成一处，模板只决定页头写什么。
 *
 * @package zhxsda
 */

namespace Zhxs\View;

use Zhxs\Data\Metas;
use Zhxs\Render\Entry;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Listing
{
    /**
     * 当前分类页的上下文：本分类 mid、直接子类
     *
     * @param \Widget\Archive $w
     * @param array           $tree Metas::categoryTree()
     * @return array{current:int,kids:array}
     */
    public static function category($w, array $tree): array
    {
        $slug    = (string) $w->getArchiveSlug();
        $current = 0;

        foreach ($tree['all'] as $cat) {
            if ($cat['slug'] === $slug) {
                $current = (int) $cat['mid'];
                break;
            }
        }

        return [
            'current' => $current,
            'kids'    => $current ? ($tree['children'][$current] ?? []) : [],
        ];
    }

}
