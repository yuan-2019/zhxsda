<?php
/**
 * zhxsda · data/Posts —— 文章取数
 *
 * 全站唯一允许直接查 contents 表的地方。其它层要拿文章，必须经这里。
 *
 * 统一口径：只取已发布、且没有密码的正文；一次性按 cid 批量取，
 * 不允许在渲染循环里逐条发查询。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Posts
{
    /**
     * 批量取文章
     *
     * @param array $cids
     * @param bool  $withText 是否带正文（列表页不需要正文时传 false 省内存）
     * @return array<int,array> cid => 行
     */
    public static function byCids(array $cids, bool $withText = true): array
    {
        $cids = array_values(array_unique(array_filter(array_map('intval', $cids))));

        if (!$cids) {
            return [];
        }

        $fields = ['cid', 'title', 'slug', 'created', 'modified', 'type', 'status'];

        if ($withText) {
            $fields[] = 'text';
        }

        $db = \Typecho\Db::get();

        try {
            $q = $db->select(...$fields)->from('table.contents')
                ->where('cid IN (' . implode(',', $cids) . ')')
                ->where('type = ?', 'post')
                ->where('status = ?', 'publish')
                ->where('password IS NULL OR password = ?', '');
            $rows = $db->fetchAll($q);
        } catch (\Throwable $e) {
            return [];
        }

        $out = [];

        foreach ((array) $rows as $row) {
            $out[(int) $row['cid']] = $row;
        }

        return $out;
    }

    /**
     * 最近发布
     *
     * @param int $limit
     * @return array<int,array>
     */
    public static function recent(int $limit = 23): array
    {
        if ($limit <= 0) {
            return [];
        }

        $db = \Typecho\Db::get();

        try {
            $rows = $db->fetchAll($db->select('cid', 'title', 'slug', 'created', 'modified', 'type', 'status')
                ->from('table.contents')
                ->where('type = ?', 'post')
                ->where('status = ?', 'publish')
                ->where('password IS NULL OR password = ?', '')
                ->order('created', \Typecho\Db::SORT_DESC)
                ->limit($limit));
        } catch (\Throwable $e) {
            return [];
        }

        return (array) $rows;
    }

}
