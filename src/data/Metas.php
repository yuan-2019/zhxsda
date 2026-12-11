<?php
/**
 * zhxsda · data/Metas —— 分类树、页面清单、分类 cid 集合
 *
 * 侧栏与索引面板共用的取数层。只取数，不拼 HTML。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Cache;
use Zhxs\Kernel\Config;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Metas
{
    /**
     * 顶栏的独立页面导航：Typecho 里 type=page 的内容
     *
     * 按后台「独立页面 → 排序」里的 order 升序，取标题和页面地址。
     * 带密码的页面不列（Typecho 允许给独立页面设密码，标题同样是受保护内容）。
     *
     * @return array [['title' => string, 'url' => string], ...]
     */
    public static function pages(): array
    {
        static $pages = null;

        if ($pages !== null) {
            return $pages;
        }

        $pages = [];

        try {
            $db   = \Typecho\Db::get();
            $rows = $db->fetchAll($db->select('cid', 'title', 'slug', 'order')
                ->from('table.contents')
                ->where('type = ?', 'page')
                ->where('status = ?', 'publish')
                ->where('(password IS NULL OR password = ?)', '')
                ->order('order', \Typecho\Db::SORT_ASC)
                ->order('cid', \Typecho\Db::SORT_ASC));
        } catch (\Exception $e) {
            return $pages;
        }

        $index = Config::index();

        foreach ($rows as $row) {
            /* 与 Typecho 自己的 ___permalink 一致：先用 Router 拼路径，再按站点 index 补前缀 */
            $path = \Typecho\Router::url('page', [
                'cid'  => (int) $row['cid'],
                'slug' => (string) $row['slug'],
            ]);

            $pages[] = [
                'title' => (string) $row['title'],
                'url'   => \Typecho\Common::url((string) $path, $index),
            ];
        }

        return $pages;
    }

    /**
     * 分类树：全部节点、一级节点、子节点索引
     *
     * 结构：['all' => [mid => 行], 'top' => [mid...], 'children' => [mid => [mid...]]]
     * 每行的 permalink 在遍历 Category\Rows 时直接取得，避免自己拼路由。
     *
     * @return array
     */
    public static function categoryTree(): array
    {
        static $tree = null;

        if ($tree !== null) {
            return $tree;
        }

        $tree = ['all' => [], 'top' => [], 'children' => []];
        $rows = \Widget\Metas\Category\Rows::alloc();
        $order = [];

        while ($rows->next()) {
            $mid = (int) $rows->mid;
            $tree['all'][$mid] = [
                'mid'         => $mid,
                'name'        => (string) $rows->name,
                'slug'        => (string) $rows->slug,
                'description' => (string) $rows->description,
                'count'       => (int) $rows->count,
                'parent'      => (int) $rows->parent,
                'permalink'   => (string) $rows->permalink,
            ];
            $order[] = $mid;
        }

        foreach ($order as $mid) {
            $parent = $tree['all'][$mid]['parent'];

            if ($parent === 0 || !isset($tree['all'][$parent])) {
                $tree['top'][] = $mid;
            } else {
                $tree['children'][$parent][] = $mid;
            }
        }

        return $tree;
    }

    /**
     * 左栏目录的显示配置
     *
     * 只解析后台那几项设置，不碰数据库。结构：
     * ['order'=>[键...], 'hide'=>[键...], 'no'=>bool, 'count'=>bool,
     *  'panels'=>['mid或slug'=>['title'=>..,'url'=>..]], 'era'=>['label'=>..,'url'=>..]|null, 'fold'=>bool]
     *
     * @return array
     */
    public static function sideConfig(): array
    {
        static $cfg = null;

        if ($cfg !== null) {
            return $cfg;
        }

        $cfg = [
            'order'  => [],
            'hide'   => [],
            'no'     => Config::get('zhxsSideNo', '1') === '1',
            'count'  => Config::get('zhxsSideCount', '1') === '1',
            'panels' => [],
            'era'    => null,
            'fold'   => Config::get('zhxsSideFold', '1') === '1',
        ];

        $raw = (string) Config::get('zhxsSideOrder', '');
        foreach (preg_split('/[\r\n,，]+/', $raw) as $one) {
            $one = trim($one);
            if ($one !== '') {
                $cfg['order'][] = $one;
            }
        }

        $raw = (string) Config::get('zhxsSideHide', '');
        foreach (preg_split('/[\s,，]+/', $raw) as $one) {
            $one = trim($one);
            if ($one !== '') {
                $cfg['hide'][] = $one;
            }
        }

        /* 盘点：一行一条，「mid 地址」或「mid 标题|地址」 */
        $raw = (string) Config::get('zhxsSidePanels', '');
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if ($line === '' || !preg_match('/^([^\s|]+)\s+(.+)$/', $line, $m)) {
                continue;
            }

            $title = '盘点';
            $url   = trim($m[2]);

            if (strpos($url, '|') !== false) {
                [$title, $url] = array_map('trim', explode('|', $url, 2));
            }

            if ($title === '') {
                $title = '盘点';
            }

            if ($url !== '') {
                $cfg['panels'][$m[1]] = ['title' => $title, 'url' => $url];
            }
        }

        /* 年代入口：1981—2020|地址 */
        $raw = trim((string) Config::get('zhxsSideEra', ''));
        if ($raw !== '') {
            $label = $raw;
            $url   = '';

            if (strpos($raw, '|') !== false) {
                [$label, $url] = array_map('trim', explode('|', $raw, 2));
            }

            if ($label !== '') {
                $cfg['era'] = ['label' => $label, 'url' => $url];
            }
        }

        return $cfg;
    }

    /**
     * 按左栏设置过滤并排序一级分类
     *
     * @param array $tree categoryTree() 的结果
     * @param array $cfg  sideConfig() 的结果
     * @return int[] 一级分类 mid，按左栏应有顺序
     */
    public static function sideTops(array $tree, array $cfg): array
    {
        $tops = $tree['top'];

        if (!empty($cfg['hide'])) {
            $hideMid  = [];
            $hideSlug = [];

            foreach ($cfg['hide'] as $key) {
                if (ctype_digit((string) $key)) {
                    $hideMid[(int) $key] = true;
                } else {
                    $hideSlug[$key] = true;
                }
            }

            $tops = array_values(array_filter($tops, function ($mid) use ($tree, $hideMid, $hideSlug) {
                if (isset($hideMid[$mid])) {
                    return false;
                }

                return !isset($hideSlug[$tree['all'][$mid]['slug'] ?? '']);
            }));
        }

        if (!empty($cfg['order'])) {
            $rank = [];

            foreach ($cfg['order'] as $i => $key) {
                if (ctype_digit((string) $key)) {
                    $rank[(int) $key] = $i;
                    continue;
                }

                foreach ($tree['all'] as $mid => $row) {
                    if ($row['slug'] === $key) {
                        $rank[(int) $mid] = $i;
                        break;
                    }
                }
            }

            if ($rank) {
                usort($tops, function ($a, $b) use ($rank) {
                    $ra = $rank[$a] ?? PHP_INT_MAX;
                    $rb = $rank[$b] ?? PHP_INT_MAX;

                    return $ra === $rb ? 0 : ($ra <=> $rb);
                });
            }
        }

        return $tops;
    }

    /**
     * 每个分类下「已发布文章的 cid 集合」
     *
     * 站点允许一篇文章同时挂父分类和子分类（双挂）。此时按 relationships 行数
     * 逐层累加会把同一篇文章算两遍——怀旧游戏篇因此从 749 变成 1498。
     * 所以先取回全站 cid，再按集合合并去重，一篇文章在任何栏目里只算一次。
     *
     * 关系行数在千级，一次取完放内存足够；结果本请求内 static 复用，只查一次库。
     *
     * @return array<int, array<int, true>>
     */
    public static function catCidSets(): array
    {
        static $sets = null;

        if ($sets !== null) {
            return $sets;
        }

        /* 首页 14 个块的条数都从这份关系表算。它每次请求都要拉一遍全表，
           放文件缓存 10 分钟后省掉一次库查询；缓存不可用时照旧回源，结果一样 */
        $cached = Cache::get('cat-cid-sets');

        if (is_array($cached)) {
            return $sets = $cached;
        }

        $sets = [];

        try {
            $db   = \Typecho\Db::get();
            $rows = $db->fetchAll(
                $db->select('table.relationships.mid', 'table.relationships.cid')
                    ->from('table.relationships')
                    ->join('table.contents', 'table.contents.cid = table.relationships.cid')
                    ->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status = ?', 'publish')
                    ->where('table.contents.password IS NULL OR table.contents.password = ?', '')
            );
        } catch (\Throwable $zhxsEx) {
            /* 查库出问题只让数字变 0，不让整页 500 */
            return $sets;
        }

        foreach ((array) $rows as $row) {
            $sets[(int) $row['mid']][(int) $row['cid']] = true;
        }

        Cache::set('cat-cid-sets', $sets, 600);

        return $sets;
    }

    /**
     * 某分类（含全部子分类）下的 cid 集合，双挂文章只留一份
     *
     * @param int        $mid
     * @param array|null $tree
     * @return array<int, true>
     */
    public static function catCids(int $mid, ?array $tree = null): array
    {
        static $memo = [];

        if (isset($memo[$mid])) {
            return $memo[$mid];
        }

        $sets   = self::catCidSets();
        $result = $sets[$mid] ?? [];
        $tree   = $tree ?: self::categoryTree();

        if (!empty($tree['children'][$mid])) {
            foreach ($tree['children'][$mid] as $childMid) {
                /* 数组相加按键合并，同一 cid 只保留一份 */
                $result += self::catCids((int) $childMid, $tree);
            }
        }

        return $memo[$mid] = $result;
    }

    /**
     * 某分类的条目数（含所有子分类，按 cid 去重）
     *
     * Typecho 的 count 只统计直属文章，父分类与子分类双挂时逐层相加会翻倍；
     * 这里以 cid 集合的实际大小为准，保证与点进分类页看到的总数一致。
     *
     * @param int        $mid
     * @param array|null $tree
     * @return int
     */
    public static function catTotal(int $mid, ?array $tree = null): int
    {
        return count(self::catCids($mid, $tree));
    }

    /**
     * 侧栏高亮用的分类集合：当前分类及其所有上级
     *
     * @param string[] $slugs 当前页涉及的分类缩略名
     * @return array ['self' => [mid => true], 'parents' => [mid => true]]
     */
    public static function activeMids(array $slugs): array
    {
        $tree   = self::categoryTree();
        $result = ['self' => [], 'parents' => []];

        foreach ($slugs as $slug) {
            $mid = 0;
            foreach ($tree['all'] as $cat) {
                if ($cat['slug'] === $slug) {
                    $mid = $cat['mid'];
                    break;
                }
            }

            if (!$mid) {
                continue;
            }

            $result['self'][$mid] = true;

            /* 沿 parent 往上走，把整条链路都记成父级高亮 */
            $parent = (int) $tree['all'][$mid]['parent'];
            $guard  = 0;

            while ($parent && isset($tree['all'][$parent]) && $guard < 10) {
                $result['parents'][$parent] = true;
                $parent = (int) $tree['all'][$parent]['parent'];
                $guard++;
            }
        }

        return $result;
    }
}
