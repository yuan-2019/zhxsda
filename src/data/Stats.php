<?php
/**
 * zhxsda · data/Stats —— 站点统计与阅读量
 *
 * 统计走缓存，阅读量写 fields 表，不建新表。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Cache;
use Zhxs\Kernel\Config;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Stats
{
    /**
     * 阅读量：读自定义字段 views
     *
     * @param \Widget\Base\Contents $content
     * @return int
     */
    public static function viewsOf($content): int
    {
        return (int) $content->fields->views;
    }

    /**
     * 阅读量 +1，直接写 fields 表，不建新表，换主题也不丢
     *
     * @param int $cid
     * @return void
     */
    public static function viewsIncr(int $cid): void
    {
        /* 默认关闭：读一篇文章就写一次库既伤性能，也让爬虫凭白抬高数值。
           需要计数时在后台「阅读量计数」里打开 */
        if (Config::get('zhxsCountViews', '0') !== '1') {
            return;
        }

        if ($cid <= 0) {
            return;
        }

        try {
            $db  = \Typecho\Db::get();
            $row = $db->fetchRow($db->select()->from('table.fields')
                ->where('cid = ?', $cid)
                ->where('name = ?', 'views'));

            if ($row) {
                /* 自增交给数据库一步做完：并发两条请求各自 read-modify-write 会丢计数 */
                $db->query('UPDATE ' . $db->getPrefix() . 'fields SET int_value = int_value + 1'
                    . ' WHERE cid = ' . (int) $cid . ' AND name = \'views\'');
            } else {
                $db->query($db->insert('table.fields')->rows([
                    'cid'         => $cid,
                    'name'        => 'views',
                    'type'        => 'int',
                    'str_value'   => '',
                    'int_value'   => 1,
                    'float_value' => 0,
                ]));
            }
        } catch (\Throwable $zhxsEx) {
            /* 计数失败不该让文章页打不开：静默跳过，正文照常输出 */
        }
    }

    /**
     * 左侧栏统计露哪几项
     *
     * 复选框全不勾时 Typecho 存的是 null，和「从未保存过」在 Options 里读出来一样，
     * 两者都靠 Config::get() 拿不到区别；这里再读一次主题设置的原始值来区分：
     * 原始 JSON 里存在这个键（值哪怕为 null）说明站长保存过，那就是「什么都不显示」。
     *
     * @return string[]
     */
    public static function items(): array
    {
        $items = Config::get('zhxsStatsItems', null);

        if (is_array($items)) {
            return array_values($items);
        }

        $raw     = Config::themeRaw(basename(ZHXS_ROOT));
        $decoded = $raw !== '' ? json_decode($raw, true) : null;

        // 旧版（<beta0.2）主题设置存的是 PHP 序列化串，这里只作迁移兜底。
        // allowed_classes=false：反序列化只允许标量/数组，任何对象都被降级成
        // __PHP_Incomplete_Class，彻底断掉「构造对象触发魔术方法」这条链。
        if (!is_array($decoded) && is_string($raw)) {
            $decoded = @unserialize($raw, ['allowed_classes' => false]);
        }

        if (is_array($decoded) && array_key_exists('zhxsStatsItems', $decoded)) {
            return [];
        }

        return ['days', 'posts', 'views', 'comments'];
    }

    /**
     * 左侧栏站点统计：运行天数、文章数、阅读次数、评论数
     *
     * 全部按库现算，不建表、不新增字段；结果缓存在系统临时目录里 10 分钟，
     * 缓冲期内一次查询都不发。缓存不可用时退回直查（819 篇规模下约 0.8 ms）。
     *
     * @return array{days:int,posts:int,views:int,comments:int}
     */
    public static function site(): array
    {
        $cached = Cache::get('site-stats');

        if (is_array($cached) && isset($cached['posts'])) {
            return $cached;
        }

        $stats = ['days' => 0, 'posts' => 0, 'views' => 0, 'comments' => 0];

        try {
            $db     = \Typecho\Db::get();
            $prefix = $db->getPrefix();

            /* 表前缀来自站点配置，不写死 typecho_，换前缀的站也能用 */
            $row = $db->fetchRow($db->query('SELECT COUNT(*) AS n, MIN(created) AS f FROM ' . $prefix
                . "contents WHERE type = 'post' AND status = 'publish'"
                . " AND (password IS NULL OR password = '')"));

            $stats['posts'] = (int) ($row['n'] ?? 0);
            $first          = (int) ($row['f'] ?? 0);

            if ($first > 0) {
                /* 从最早一篇文章发布当天算第 1 天 */
                $stats['days'] = (int) floor((time() - $first) / 86400) + 1;
            }

            $row = $db->fetchRow($db->query('SELECT COALESCE(SUM(int_value), 0) AS s FROM ' . $prefix
                . "fields WHERE name = 'views'"));

            $stats['views'] = (int) ($row['s'] ?? 0);

            $row = $db->fetchRow($db->query('SELECT COUNT(*) AS n FROM ' . $prefix
                . "comments WHERE status = 'approved'"));

            $stats['comments'] = (int) ($row['n'] ?? 0);
        } catch (\Throwable $zhxsEx) {
            /* 统计拿不到不该影响整页：返回零值，调用方只显示拿到了的项 */
            return $stats;
        }

        Cache::set('site-stats', $stats, 600);

        return $stats;
    }
}
