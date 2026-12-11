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

            /* 先取轴分类里的文章，再取这些文章的标签，匹配放在 PHP 里做：
               MySQL 的 REGEXP 在 SQLite 下直接当函数名解析失败，而且把可配置的
               正则原样拼进 SQL 字符串，模式里带个单引号就把语句截断了 */
            $cids = array();

            foreach ($db->fetchAll($db->query(
                'SELECT c.cid FROM ' . $prefix . 'contents c'
                . ' JOIN ' . $prefix . 'relationships r ON r.cid = c.cid AND r.mid = ' . $catMid
                . ' WHERE c.type = \'post\' AND c.status = \'publish\''
                . ' AND (c.password IS NULL OR c.password = \'\')'
                . ' ORDER BY c.cid'
            )) as $row) {
                $cids[] = (int) $row['cid'];
            }

            if (!$cids) {
                return array();
            }

            $tagRows = $db->fetchAll($db->query(
                'SELECT r.cid, t.name FROM ' . $prefix . 'relationships r'
                . ' JOIN ' . $prefix . 'metas t ON t.mid = r.mid'
                . ' WHERE t.type = \'tag\' AND r.cid IN (' . implode(',', $cids) . ')'
                . ' ORDER BY r.cid, t.mid'
            ));

            $regex = self::phpRegex(Axis::tagSql());
            $first = array();

            foreach ($tagRows as $row) {
                $cid  = (int) $row['cid'];
                $name = (string) $row['name'];

                if (isset($first[$cid]) || $name === '') {
                    continue;
                }

                $hit = $regex === '' ? true : @preg_match($regex, $name);

                if ($hit) {
                    $first[$cid] = $name;
                }
            }

            foreach ($cids as $cid) {
                $value = Axis::value($first[$cid] ?? '');

                if ($value !== '' && !isset($out[$value])) {
                    $out[$value] = $cid;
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

    /**
     * 把 MySQL 的 REGEXP 模式改成 PHP 的 preg 模式
     *
     * 两边的语法基本重合（^ $ [] {} | + * ? ），差别只在定界符和转义；
     * 编译不过就返回空串，调用方按「全命中」处理，不让整页报错。
     *
     * @param string $sql
     * @return string
     */
    private static function phpRegex(string $sql): string
    {
        $sql = trim($sql);

        if ($sql === '') {
            return '';
        }

        $re = '#' . str_replace('#', '\#', $sql) . '#u';

        return @preg_match($re, '') === false ? '' : $re;
    }
}
