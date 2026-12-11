<?php
/**
 * zhxsda · data/BookIndex —— 书册右页
 *
 * 书柜每格存一个 cid。这一格翻开后有两种右页：
 *
 *   1. 格子上选了 tag：右页是大分类清单——每个一级分类一行，
 *      右侧写「这个分类（含子类）里带这个 tag 的文章有几篇」；
 *      点一行进该分类 ∩ 该 tag 的清单。
 *   2. 没选 tag：右页是这篇文章自己的章节（正文里的二级标题）。
 *
 * 全程只用三样东西：cid、tag（mid）、分类（mid）。不认 slug，不认标题文字。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Config;
use Zhxs\Kernel\Url;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class BookIndex
{
    /**
     * 一级分类清单（用于右页目录）
     *
     * 第一行固定是轴分类（默认「年代索引」），其余 parent=0 的分类按
     * Typecho 的分类顺序（metas.order）排；只挂文章、不参与导航的容器分类跳过。
     *
     * @return array<int,array{name:string,order:int}>
     */
    public static function tops(): array
    {
        static $memo = null;

        if ($memo !== null) {
            return $memo;
        }

        $db   = \Typecho\Db::get();
        $skip = Config::containerSlugs();
        $pin  = Axis::catMid();
        $out  = [];

        foreach ($db->fetchAll($db->select('mid', 'name', 'slug', 'parent', 'order')
            ->from('table.metas')->where('type = ?', 'category')) as $row) {
            $mid = (int) $row['mid'];

            if ((int) $row['parent'] !== 0) {
                continue;
            }

            $slug = (string) $row['slug'];

            /* 轴分类置顶，其它容器分类不列 */
            if ($mid !== $pin && in_array($slug, $skip, true)) {
                continue;
            }

            $out[$mid] = [
                'name'  => (string) $row['name'],
                'order' => $mid === $pin ? -1 : (int) $row['order'],
                'slug'  => $slug,
            ];
        }

        uasort($out, static function ($a, $b) {
            if ($a['order'] === $b['order']) {
                return 0;
            }

            return $a['order'] < $b['order'] ? -1 : 1;
        });

        return $memo = $out;
    }

    /**
     * 分类或标签的名字
     *
     * @param int $mid
     * @return string
     */
    public static function name(int $mid): string
    {
        if ($mid < 1) {
            return '';
        }

        $db  = \Typecho\Db::get();
        $row = $db->fetchRow($db->select('name')->from('table.metas')->where('mid = ?', $mid));

        return $row ? (string) $row['name'] : '';
    }

    /**
     * 一批 cid 各自带的 tag（type=tag，按 mid 升序）
     *
     * @param array<int> $cids
     * @return array<int,array<int,string>> cid => [mid => 名字]
     */
    public static function tags(array $cids): array
    {
        $cids = array_values(array_filter(array_map('intval', $cids)));

        if (!$cids) {
            return [];
        }

        $db  = \Typecho\Db::get();
        $out = [];

        $rows = $db->fetchAll($db->query(
            'SELECT r.cid, t.mid, t.name FROM ' . $db->getPrefix() . 'relationships r'
            . ' JOIN ' . $db->getPrefix() . 'metas t ON t.mid = r.mid'
            . ' WHERE t.type = \'tag\' AND r.cid IN (' . implode(',', $cids) . ')'
            . ' ORDER BY t.mid'
        ));

        foreach ($rows as $row) {
            $out[(int) $row['cid']][(int) $row['mid']] = (string) $row['name'];
        }

        return $out;
    }

    /**
     * 某个 tag 在各一级分类下的篇数
     *
     * 一篇挂多个分类时只算进第一个命中的一级分类，否则各行相加会超过总数。
     *
     * @param int $tagMid
     * @return array<int,array{name:string,count:int,url:string}>
     */
    public static function groups(int $tagMid): array
    {
        $tops = self::tops();
        $out  = [];

        foreach ($tops as $mid => $one) {
            $out[$mid] = [
                'name'  => $one['name'],
                'count' => 0,
                'url'   => self::listUrl($tagMid, $mid),
            ];
        }

        if ($tagMid < 1 || !$tops) {
            return array_values($out);
        }

        $db     = \Typecho\Db::get();
        $prefix = $db->getPrefix();

        /* 该 tag 下的全部 cid */
        $cids = [];

        foreach ($db->fetchAll($db->query(
            'SELECT c.cid FROM ' . $prefix . 'contents c'
            . ' JOIN ' . $prefix . 'relationships r ON r.cid = c.cid'
            . ' WHERE r.mid = ' . $tagMid . ' AND c.type = \'post\' AND c.status = \'publish\''
            . ' AND (c.password IS NULL OR c.password = \'\')'
        )) as $row) {
            $cids[(int) $row['cid']] = true;
        }

        if (!$cids) {
            return array_values($out);
        }

        /* cid → 它挂的分类 mid；只取分类表里 parent=0 的那一层要用的祖先 */
        $cats = [];

        foreach ($db->fetchAll($db->select('mid', 'parent')->from('table.metas')
            ->where('type = ?', 'category')) as $row) {
            $cats[(int) $row['mid']] = (int) $row['parent'];
        }

        $relByCid = [];

        foreach ($db->fetchAll($db->query(
            'SELECT cid, mid FROM ' . $prefix . 'relationships WHERE cid IN (' . implode(',', array_keys($cids)) . ')'
        )) as $rel) {
            $cid = (int) $rel['cid'];
            $mid = (int) $rel['mid'];

            if (!isset($cats[$mid])) {
                continue;
            }

            $relByCid[$cid][] = $mid;
        }

        $assigned = [];

        foreach ($relByCid as $cid => $mids) {
            sort($mids, SORT_NUMERIC);

            /* 与书脊同口径：先按最小 mid 定归属（Shelf::books 也这么做），
               落点是容器分类（不参与导航）时，再看其它分类能不能归到一个会显示的一级分类 */
            $top = self::walkTop($mids[0], $cats);

            if (!isset($tops[$top])) {
                $top = 0;

                foreach ($mids as $one) {
                    $try = self::walkTop($one, $cats);

                    if (isset($tops[$try])) {
                        $top = $try;
                        break;
                    }
                }
            }

            if ($top > 0) {
                $assigned[$cid] = $top;
            }
        }

        /* 一篇只记一次，落到哪个一级分类记哪个 */
        foreach ($assigned as $mid) {
            if (isset($out[$mid])) {
                $out[$mid]['count'] = $out[$mid]['count'] + 1;
            }
        }

        return array_values($out);
    }

    /**
     * 分类往上走到一级分类
     *
     * @param int   $mid
     * @param array<int,int> $cats mid => parent
     * @return int
     */
    private static function walkTop(int $mid, array $cats): int
    {
        $guard = 0;

        while (isset($cats[$mid]) && $cats[$mid] > 0 && $guard++ < 16) {
            $mid = $cats[$mid];
        }

        return $mid;
    }

    /**
     * 分类 ∩ tag 的清单；tagMid 为 0 时表示不限标签（目录页用它列全站）
     *
     * 与书架、统计同一口径：密码文章不进列表，也不算进总数。
     *
     * @param int $tagMid 0 表示不限
     * @param int $catMid 一级分类；0 表示不限分类
     * @param int $page
     * @param int $size
     * @return array{rows:array,total:int,page:int,pages:int}
     */
    public static function listing(int $tagMid, int $catMid, int $page = 1, int $size = 12): array
    {
        $out = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 0];

        $db     = \Typecho\Db::get();
        $prefix = $db->getPrefix();

        $mids = $catMid > 0 ? self::subtree($catMid) : [];
        $catIn = $mids
            ? ' AND c.cid IN (SELECT cid FROM ' . $prefix . 'relationships WHERE mid IN (' . implode(',', $mids) . '))'
            : '';
        $tagIn = $tagMid > 0
            ? ' AND c.cid IN (SELECT cid FROM ' . $prefix . 'relationships WHERE mid = ' . $tagMid . ')'
            : '';

        $where = ' FROM ' . $prefix . 'contents c'
            . ' WHERE c.type = \'post\' AND c.status = \'publish\''
            . ' AND (c.password IS NULL OR c.password = \'\')'
            . $tagIn
            . $catIn;

        $total = (int) $db->fetchRow($db->query('SELECT COUNT(*) AS n' . $where))['n'];

        $pages = $size > 0 ? (int) ceil($total / $size) : 0;
        $page  = max(1, $page);

        if ($pages > 0 && $page > $pages) {
            $page = $pages;
        }

        $offset = ($page - 1) * $size;

        $rows = $db->fetchAll($db->query(
            'SELECT c.cid, c.title, c.slug, c.created, c.modified, c.commentsNum, c.text'
            . $where
            . ' ORDER BY c.created DESC, c.cid DESC LIMIT ' . $offset . ', ' . $size
        ));

        /* 封面与阅读量在 fields 表里，单独取一枪，避免连表连出一堆重复行 */
        $cids  = [];
        $extra = [];

        foreach ($rows as $row) {
            $cids[] = (int) $row['cid'];
        }

        if ($cids) {
            foreach ($db->fetchAll($db->select('cid', 'name', 'str_value', 'int_value')
                ->from('table.fields')
                ->where('cid IN (' . implode(',', $cids) . ')')
                ->where('name IN (\'cover\', \'views\')')) as $f) {
                if ($f['name'] === 'cover') {
                    $extra[(int) $f['cid']]['cover'] = (string) $f['str_value'];
                } else {
                    $extra[(int) $f['cid']]['views'] = (int) $f['int_value'];
                }
            }
        }

        foreach ($rows as $i => $row) {
            $rows[$i]['cover'] = $extra[(int) $row['cid']]['cover'] ?? '';
            $rows[$i]['views'] = $extra[(int) $row['cid']]['views'] ?? 0;
        }

        $out['rows']  = $rows;
        $out['total'] = $total;
        $out['page']  = $page;
        $out['pages'] = $pages;

        return $out;
    }

    /**
     * 把 listing() 的一行包成 Entry::item 认的形状
     *
     * @param array $row
     * @return \stdClass
     */
    public static function entry(array $row): \stdClass
    {
        $one              = new \stdClass();
        $one->cid         = (int) $row['cid'];
        $one->slug        = (string) $row['slug'];
        $one->title       = (string) $row['title'];
        $one->text        = (string) $row['text'];
        $one->created     = (int) $row['created'];
        $one->modified    = (int) $row['modified'];
        $one->commentsNum = (int) $row['commentsNum'];
        $one->permalink   = Url::postUrl((int) $row['cid'], (string) $row['slug']);
        $one->fields      = (object) array(
            'cover' => (string) ($row['cover'] ?? ''),
            'views' => (int) ($row['views'] ?? 0),
        );

        return $one;
    }

    /**
     * 分类自身 + 全部子孙的 mid
     *
     * @param int $mid
     * @return array<int>
     */
    public static function subtree(int $mid): array
    {
        $db   = \Typecho\Db::get();
        $kids = [];
        $out  = [$mid => $mid];

        foreach ($db->fetchAll($db->select('mid', 'parent')->from('table.metas')
            ->where('type = ?', 'category')) as $row) {
            $kids[(int) $row['parent']][] = (int) $row['mid'];
        }

        $queue = [$mid];

        while ($queue) {
            $one = array_shift($queue);

            foreach (($kids[$one] ?? []) as $child) {
                if (!isset($out[$child])) {
                    $out[$child] = $child;
                    $queue[]    = $child;
                }
            }
        }

        return array_values($out);
    }

    /**
     * 正文里的章节（Markdown 的二级标题），用于没选 tag 时的右页
     *
     * 站点正文的章节层级是「## 」，正文最外层不写 「# 」，
     * 所以这里取的是文章自己的节，不是文章标题。
     *
     * @param string $text
     * @return array<int,array{t:string}>
     */
    public static function outline(string $text): array
    {
        $out = [];

        foreach (preg_split('/\r?\n/', (string) $text) as $line) {
            if (!preg_match('/^##\s+(.+?)\s*$/', $line, $m)) {
                continue;
            }

            $one = trim(preg_replace('/\s+#+\s*$/', '', $m[1]));
            $one = preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $one);
            $one = str_replace(['**', '__', '`'], '', $one);
            $one = trim(strip_tags($one));

            if ($one !== '') {
                $out[] = ['t' => $one];
            }
        }

        return $out;
    }

    /**
     * 右页目录里某一行的地址：标签清单页（全数字参数，不碰 Typecho 路由）
     *
     * @param int $tagMid
     * @param int $catMid
     * @return string
     */
    public static function listUrl(int $tagMid, int $catMid): string
    {
        /* 站点根可能带子目录或 index.php，一律走设置里的 index，不写死 "/" */
        $base = rtrim(Config::index(), '/');

        return ($base === '' ? '' : $base) . '/?tag=' . $tagMid . '&cat=' . $catMid;
    }
}
