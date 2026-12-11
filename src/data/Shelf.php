<?php
/**
 * zhxsda · data/Shelf —— 首页书柜的取数与排布
 *
 * 这一层只算数据，不输出一个字节 HTML。
 * 书柜的格子是「位置」：六组各二十格，填 cid 就有书，填 0 就是空位。
 * 有 cid 但文章不存在（草稿、加密、已删）同样按空位处理——
 * cid 是唯一开关，mid 与分类只决定翻开后右页怎么排。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Config;
use Zhxs\Kernel\Count;
use Zhxs\Kernel\Url;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Shelf
{
    /** 每组书架用的设置键 */
    private const ROW_KEYS = [
        'leftUp'    => 'zhxsShelfLeftUp',
        'leftDown'  => 'zhxsShelfLeftDown',
        'midUp'     => 'zhxsShelfMidUp',
        'midDown'    => 'zhxsShelfMidDown',
        'rightUp'   => 'zhxsShelfRightUp',
        'rightDown' => 'zhxsShelfRightDown',
    ];

    /** 每组书架对应的「右页 tag」设置键（20 个 tag mid，0＝不做标签筛选） */
    private const TAG_KEYS = [
        'leftUp'    => 'zhxsShelfTagLeftUp',
        'leftDown'  => 'zhxsShelfTagLeftDown',
        'midUp'     => 'zhxsShelfTagMidUp',
        'midDown'   => 'zhxsShelfTagMidDown',
        'rightUp'   => 'zhxsShelfTagRightUp',
        'rightDown' => 'zhxsShelfTagRightDown',
    ];

    /**
     * 六个置顶位用的设置键
     *
     * 这几个键名是拼接出来的（zhxsShelfPin + 序号），静态搜「zhxsShelfPin」
     * 搜不到读的地点。这里显式列出，改键名或加置顶位都要动这张表，
     * 不要再回到字符串拼接——否则后台一存空值，首页书柜会静默清空。
     */
    private const PIN_KEYS = [
        1 => 'zhxsShelfPin1',
        2 => 'zhxsShelfPin2',
        3 => 'zhxsShelfPin3',
        4 => 'zhxsShelfPin4',
        5 => 'zhxsShelfPin5',
        6 => 'zhxsShelfPin6',
    ];

    /**
     * 六组书架设置 → 六组二十个 cid
     *
     * @return array<string,array<int>>
     */
    public static function rows(): array
    {
        $rows = [];

        foreach (self::ROW_KEYS as $key => $option) {
            $raw   = trim((string) Config::get($option, ''));
            $parts = $raw === '' ? [] : preg_split('/[,，、\s]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
            $list  = [];

            for ($i = 0; $i < 20; $i++) {
                $list[$i] = isset($parts[$i]) ? (int) $parts[$i] : 0;
            }

            $rows[$key] = $list;
        }

        return $rows;
    }

    /**
     * 六组书架设置 → 六组二十个 tag mid
     *
     * 和 cid 逐格对齐：第 3 格填的 tag 就是第 3 格那本书右页要筛的 tag。
     * 0 或空表示这一格不做标签筛选，右页改为列这本书自己的章节。
     *
     * @return array<string,array<int,int>>
     */
    public static function tagRows(): array
    {
        $rows = [];

        foreach (self::TAG_KEYS as $key => $option) {
            $raw   = trim((string) Config::get($option, ''));
            $parts = $raw === '' ? [] : preg_split('/[,，、\s]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
            $list  = [];

            for ($i = 0; $i < 20; $i++) {
                $list[$i] = isset($parts[$i]) ? (int) $parts[$i] : 0;
            }

            $rows[$key] = $list;
        }

        return $rows;
    }

    /**
     * 书柜里出现过的全部 cid（去重）
     *
     * @param array $rows
     * @return array<int>
     */
    public static function pool(array $rows): array
    {
        $pool = [];

        foreach ($rows as $list) {
            foreach ($list as $cid) {
                if ($cid > 0) {
                    $pool[$cid] = $cid;
                }
            }
        }

        return array_values($pool);
    }

    /**
     * cid → 书脊条目
     *
     * @param array<int> $cids
     * @return array<int,array{title:string,url:string}>
     */
    public static function items(array $cids): array
    {
        $items = [];

        foreach (Posts::byCids($cids, false) as $cid => $row) {
            $items[$cid] = [
                'title' => (string) $row['title'],
                'url'   => Url::postUrl((int) $cid, (string) $row['slug']),
            ];
        }

        return $items;
    }

    /**
     * 六个置顶位：设置优先，留空或文章不存在就是空位
     *
     * @return array<int,array|null>
     */
    public static function pins(): array
    {
        $want = [];
        $pins = [];

        foreach (self::PIN_KEYS as $i => $key) {
            $cid      = (int) Config::get($key, 0);
            $pins[$i] = null;
            $want[$i] = $cid;
        }

        $items = self::items(array_filter($want));

        foreach ($want as $i => $cid) {
            if ($cid > 0 && isset($items[$cid])) {
                $pins[$i] = $items[$cid];
            }
        }

        return $pins;
    }

    /**
     * 书册数据 + 整柜顺序
     *
     * 每本书记下：标题、地址、发布日期、所属分类、字数、阅读时间，
     * 以及右页要看的东西：格子上选了 tag 就是各一级分类的篇数（g），
     * 没选 tag 就是这篇文章自己的章节（h）。tag 只认设置里这一格填的 mid。
     *
     * @param array $rows  六组二十格
     * @param array $items cid → 条目
     * @return array{by:array,order:array}
     */
    public static function books(array $rows, array $items): array
    {
        if (!$items) {
            return ['by' => [], 'order' => []];
        }

        $db   = \Typecho\Db::get();
        $cids = array_keys($items);
        $in   = implode(',', array_map('intval', $cids));

        /* 分类名与「一篇归哪个分类」：取最小的 mid，保证同一篇每次落同一格 */
        $catName = [];

        foreach ($db->fetchAll($db->select('mid', 'name')->from('table.metas')->where('type = ?', 'category')) as $m) {
            $catName[(int) $m['mid']] = (string) $m['name'];
        }

        $catOf = [];

        foreach ($db->fetchAll($db->select('cid', 'mid')->from('table.relationships')->where('cid IN (' . $in . ')')) as $rel) {
            $rc = (int) $rel['cid'];
            $rm = (int) $rel['mid'];

            if (!isset($catName[$rm])) {
                continue;
            }

            if (!isset($catOf[$rc]) || $rm < $catOf[$rc]) {
                $catOf[$rc] = $rm;
            }
        }

        $posts = Posts::byCids($cids);
        $by    = [];

        foreach ($posts as $cid => $p) {
            $mid  = (int) ($catOf[$cid] ?? 0);
            $stat = Count::cached((int) $cid, (int) $p['modified'], (string) $p['text']);

            $by[$cid] = [
                't' => (string) $p['title'],
                'u' => Url::postUrl((int) $cid, (string) $p['slug']),
                'd' => (new \Typecho\Date((int) $p['created']))->format('Y-m-d'),
                'c' => $mid > 0 ? ($catName[$mid] ?? '') : '',
                'p' => $mid,
                'w' => (int) $stat['chars'],
                'm' => (int) $stat['minutes'],
            ];
        }

        /* 整柜顺序：滑屏与开书的「上一本／下一本」都按这个走 */
        $order = [];

        foreach ($rows as $list) {
            foreach ($list as $cid) {
                if ($cid > 0 && isset($by[$cid])) {
                    $order[] = ['i' => $cid, 't' => $by[$cid]['t'], 'u' => $by[$cid]['u']];
                }
            }
        }

        /* 右页：格子上选了 tag 就列大分类清单，没选就列这篇文章自己的章节 */
        $tagRows = self::tagRows();
        $tagOf   = [];

        foreach ($rows as $key => $list) {
            foreach ($list as $i => $cid) {
                $cid = (int) $cid;

                if ($cid > 0 && !isset($tagOf[$cid])) {
                    $tagOf[$cid] = (int) ($tagRows[$key][$i] ?? 0);
                }
            }
        }

        $groupsByTag = [];

        foreach ($posts as $cid => $p) {
            if (!isset($by[$cid])) {
                continue;
            }

            $tagMid        = (int) ($tagOf[$cid] ?? 0);
            $by[$cid]['k'] = $tagMid;

            if ($tagMid > 0) {
                if (!isset($groupsByTag[$tagMid])) {
                    $groupsByTag[$tagMid] = BookIndex::groups($tagMid);
                }

                $by[$cid]['g'] = $groupsByTag[$tagMid];
            } else {
                $by[$cid]['h'] = BookIndex::outline((string) $p['text']);
            }
        }

        return ['by' => $by, 'order' => $order];
    }

    /**
     * 首页分类行：十二个一级分类，各带最多五个子类
     *
     * @return array
     */
    public static function categories(): array
    {
        $db   = \Typecho\Db::get();
        $skip = Config::containerSlugs();
        $top  = [];
        $sub  = [];

        foreach ($db->fetchAll($db->select()->from('table.metas')->where('type = ?', 'category')) as $row) {
            $mid  = (int) $row['mid'];
            $item = [
                'name'  => (string) $row['name'],
                /* 与左栏、分类页同一口径：含子类、双挂去重（metas.count 只有直属文章） */
                'count' => Metas::catTotal((int) $row['mid']),
                'url'   => Url::catUrl((string) $row['slug']),
                'order' => (int) $row['order'],
                'slug'  => (string) $row['slug'],
            ];

            if ((int) $row['parent'] === 0) {
                $top[$mid] = $item;
            } else {
                $sub[(int) $row['parent']][] = $item;
            }
        }

        $out = [];

        foreach ($top as $mid => $cat) {
            if ($cat['count'] < 1 || in_array($cat['slug'], $skip, true)) {
                continue;
            }

            $subs = [];

            foreach (($sub[$mid] ?? []) as $one) {
                if (Archive::isPandian((string) $one['slug'])) {
                    continue;
                }

                $subs[] = $one;
            }

            /* 有内容的排前面，0 篇的接在后面当灰项 */
            usort($subs, function ($a, $b) {
                $za = $a['count'] < 1 ? 1 : 0;
                $zb = $b['count'] < 1 ? 1 : 0;

                return $za !== $zb ? $za - $zb : $a['order'] - $b['order'];
            });

            $cat['subs'] = $subs;
            $cat['more'] = max(0, count($subs) - 5);
            $out[]       = $cat;
        }

        usort($out, function ($a, $b) {
            return $a['order'] - $b['order'];
        });

        return array_slice($out, 0, 12);
    }

    /**
     * 首页最近一排
     *
     * @param int $limit
     * @return array
     */
    public static function recent(int $limit = 23): array
    {
        $out = [];

        foreach (Posts::recent($limit) as $row) {
            $out[] = [
                'title' => (string) $row['title'],
                'url'   => Url::postUrl((int) $row['cid'], (string) $row['slug']),
            ];
        }

        return $out;
    }

    /**
     * 三屏标签
     *
     * @return array<int,string>
     */
    public static function labels(): array
    {
        $raw = trim((string) Config::get('zhxsShelfLabels', ''));
        $got = [];

        foreach (preg_split('/[,，|]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $one) {
            $one = trim($one);

            if ($one !== '') {
                $got[] = $one;
            }
        }

        $fallback = ['左屏', '中屏', '右屏'];

        return [
            $got[0] ?? $fallback[0],
            $got[1] ?? $fallback[1],
            $got[2] ?? $fallback[2],
        ];
    }

}
