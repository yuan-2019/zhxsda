<?php
/**
 * zhxsda · data/AxisShelves —— 轴值 → 文章 cid
 *
 * 书架一格一个值。格子点进去要是**那个值的那一篇**，不是那个值下的全部文章。
 * 两条筛选同时成立才算：
 *
 *   1. cid：只认轴所在分类（Axis::catMid）里的文章；
 *   2. mid：只认带本轴标签（Axis::tagSql）的文章——值从标签还原，标题怎么写都不影响；
 *   3. 一个值只留一篇（重复取 cid 小的），保证格子唯一。
 *
 * 不看 slug、不看标题、不数篇数：主题只认分类成员与标签命中这两种关系。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class AxisShelves
{
    /**
     * 值 => 文章 cid，按 Axis::compare 升序
     *
     * @param int $catMid 轴分类 mid；0 表示按约定取
     * @return array<string,int>
     */
    public static function map($catMid = 0)
    {
        $catMid = (int) $catMid;

        if ($catMid <= 0) {
            $catMid = Axis::catMid();
        }

        $out = array();

        try {
            $db     = \Typecho\Db::get();
            $prefix = $db->getPrefix();

            $rows = $db->fetchAll($db->query(
                'SELECT c.cid,'
                . ' (SELECT t.name FROM ' . $prefix . 'relationships r2'
                . '  JOIN ' . $prefix . 'metas t ON t.mid = r2.mid'
                . '  WHERE r2.cid = c.cid AND t.type = \'tag\''
                . '  AND t.name REGEXP \'' . Axis::tagSql() . '\' LIMIT 1) AS axis_tag'
                . ' FROM ' . $prefix . 'contents c'
                . ' JOIN ' . $prefix . 'relationships r ON r.cid = c.cid AND r.mid = ' . $catMid
                . ' WHERE c.type = \'post\' AND c.status = \'publish\''
                . ' ORDER BY c.cid'
            ));

            foreach ($rows as $row) {
                $value = Axis::value($row['axis_tag']);

                if ($value !== '' && !isset($out[$value])) {
                    $out[$value] = (int) $row['cid'];
                }
            }
        } catch (\Throwable $err) {
            return array();
        }

        uksort($out, function ($a, $b) {
            return Axis::compare($a, $b);
        });

        return $out;
    }
}
