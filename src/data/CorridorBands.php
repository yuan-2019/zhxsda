<?php
/**
 * zhxsda · data/CorridorBands —— 怀旧书架页的年代分段
 *
 * 三段横向、每段两层，格子按数值轴铺。分段写在主题设置里，
 * 一行一段，格式：段标题|第一层起|第一层止|第二层起|第二层止
 * 段标题留空时自动写成「起 — 止」。
 *
 * 没设置（或写得全不合法）时用下面这份默认值，即本站 1949–2049。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Config;
use Zhxs\Kernel\Text;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class CorridorBands
{
    /** 默认分段：三段各两层 */
    const DEFAULT_BANDS = "1949 — 1980|1949|1964|1965|1980\n"
        . "1981 — 2020|1981|2000|2001|2020\n"
        . "2021 — 2049|2021|2036|2037|2049";

    /**
     * 解析后的分段
     *
     * @return array{from:int,to:int,panels:array<int,array{0:string,1:int,2:int,3:int,4:int}>}
     */
    public static function axis(): array
    {
        $raw = trim((string) Config::get('zhxsCorridorBands', ''));
        $panels = self::parse($raw === '' ? self::DEFAULT_BANDS : $raw);

        if (!$panels) {
            $panels = self::parse(self::DEFAULT_BANDS);
        }

        $first = $panels[0];
        $last  = $panels[count($panels) - 1];

        return [
            'from'   => $first[1],
            'to'     => $last[4],
            'panels' => $panels,
        ];
    }

    /**
     * 逐行解析，跳过写错的行
     *
     * @param string $raw
     * @return array<int,array{0:string,1:int,2:int,3:int,4:int}>
     */
    private static function parse(string $raw): array
    {
        $out = [];

        foreach (preg_split('/\n/', Text::lines($raw)) as $line) {
            $line = trim((string) $line);

            if ($line === '' || substr_count($line, '|') < 4) {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));

            if (count($parts) < 5) {
                continue;
            }

            list($one, $two, $three, $four) = array_map('intval', array_slice($parts, 1, 4));

            if ($two < $one || $four < $three) {
                continue;
            }

            $title = $parts[0] !== '' ? $parts[0] : ($one . ' — ' . $four);

            $out[] = [$title, $one, $two, $three, $four];
        }

        return $out;
    }
}
