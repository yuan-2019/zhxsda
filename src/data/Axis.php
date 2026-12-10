<?php
/**
 * zhxsda · data/Axis —— 索引轴
 *
 * 主题不认识站点用的是哪一种维度。站点的「一格一个值」可能按年份分，
 * 也可能按语言、按地区、按体裁分；这里只描述**轴**：值怎么变成标签、
 * 标签怎么还原成值、值怎么排序、值怎么显示、轴挂在哪个分类、URL 参数叫什么。
 *
 * 默认轴是「四位年份 + 年」这一种最常见的组织方式；换轴只改这里的四个常量，
 * 或用同名设置键覆盖（zhxsAxisTagFmt / zhxsAxisTagRe / zhxsAxisTagSql /
 * zhxsAxisParam / zhxsAxisCat），下游全部跟着变，没有别的文件再写一遍。
 *
 * 变量里不出现任何具体维度的名字：值叫 $value，标签叫 $tag，分类叫 $cat，
 * 参数叫 $param。下游一律按这个口径调。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Config;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Axis
{
    /** 值 → 标签名：{v} 处填值 */
    const TAG_FMT = '{v}年';

    /** 标签名 → 值：捕获组 1 是值 */
    const TAG_RE = '/^(\d{4})年$/u';

    /** 同一形状的 MySQL REGEXP 写法（整串锚定） */
    const TAG_SQL = '^[0-9]{4}年$';

    /** URL 参数名 */
    const PARAM = 'y';

    /** 轴所在分类的 mid */
    const CAT = 2;

    /**
     * 读设置（允许空）
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    private static function opt(string $key, $default)
    {
        $value = Config::get($key, null);

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $default;
        }

        return $value;
    }

    /**
     * 标签名 → 值；不是本轴的标签返回空串
     *
     * @param string $tag
     * @return string
     */
    public static function value($tag): string
    {
        $re = (string) self::opt('zhxsAxisTagRe', self::TAG_RE);

        if (@preg_match($re, trim((string) $tag), $hit) !== 1) {
            return '';
        }

        return isset($hit[1]) ? (string) $hit[1] : '';
    }

    /**
     * 标签形状的 MySQL REGEXP
     *
     * @return string
     */
    public static function tagSql(): string
    {
        $re = (string) self::opt('zhxsAxisTagSql', self::TAG_SQL);

        return $re !== '' ? $re : self::TAG_SQL;
    }

    /**
     * 轴所在分类的 mid
     *
     * @return int
     */
    public static function catMid(): int
    {
        $mid = (int) self::opt('zhxsAxisCat', self::CAT);

        return $mid > 0 ? $mid : self::CAT;
    }

    /**
     * 轴所在分类的 slug；查不到回落空串
     *
     * @return string
     */
    public static function catSlug(): string
    {
        static $slug = null;

        if ($slug !== null) {
            return $slug;
        }

        $slug = '';

        try {
            $db  = \Typecho\Db::get();
            $row = $db->fetchRow(
                $db->select('slug')->from('table.metas')
                    ->where('type = ?', 'category')
                    ->where('mid = ?', self::catMid())
                    ->limit(1)
            );

            if ($row && (string) $row['slug'] !== '') {
                $slug = (string) $row['slug'];
            }
        } catch (\Throwable $err) {
            $slug = '';
        }

        return $slug;
    }

    /**
     * 值排序：都是数字按数值，否则按字串
     *
     * @param string $a
     * @param string $b
     * @return int
     */
    public static function compare($a, $b): int
    {
        if (is_numeric($a) && is_numeric($b)) {
            return ((float) $a <=> (float) $b);
        }

        return strcmp((string) $a, (string) $b);
    }

    /**
     * 一组值是否全是数字（决定书架用「区间格」还是「实值格」）
     *
     * @param array $values
     * @return bool
     */
    public static function numeric(array $values): bool
    {
        if (!$values) {
            return false;
        }

        foreach ($values as $one) {
            if (!is_numeric($one)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 值的显示文案：四位数字写成汉字数字，其余原样
     *
     * @param string|int $value
     * @return string
     */
    public static function label($value): string
    {
        $one = (string) $value;

        if (!preg_match('/^\d{4}$/', $one)) {
            return $one;
        }

        $digits = array('0' => '〇', '1' => '一', '2' => '二', '3' => '三', '4' => '四',
                        '5' => '五', '6' => '六', '7' => '七', '8' => '八', '9' => '九');
        $out    = '';

        foreach (str_split($one) as $digit) {
            $out .= $digits[$digit];
        }

        return $out;
    }
}
