<?php
/**
 * zhxsda · 农历换算
 *
 * 公历 → 农历、月日中文写法、干支纪年、生肖。
 * 1901–2100 年的月相数据取自 overtrue/chinese-calendar（MIT），
 * 已与香港天文台《公历与农历日期对照表》核对。
 *
 * 全部是纯函数：同样的入参永远得到同样的结果，不读库、不读设置
 * （时区那一处例外，由调用方传入，见 now()）。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

class Lunar
{
    /**
     * 1900-2100 年逐年的月大小与闰月，一年一个整数
     *
     * 低 4 位是闰月月份（0 表示无闰月）；第 5~16 位从高到低依次是
     * 1~12 月的大小（1 表示 30 天）；第 17 位是闰月的大小。
     *
     * @var int[]|null
     */
    private static $table = null;

    /**
     * 农历 1900-01-31 对应的儒略日序数
     */
    private const EPOCH = 2415051;

    /**
     * @return int[]
     */
    private static function table(): array
    {
        if (self::$table === null) {
            self::$table = [
                0x04BD8, 0x04AE0, 0x0A570, 0x054D5, 0x0D260, 0x0D950, 0x16554, 0x056A0, 0x09AD0, 0x055D2,
                0x04AE0, 0x0A5B6, 0x0A4D0, 0x0D250, 0x1D255, 0x0B540, 0x0D6A0, 0x0ADA2, 0x095B0, 0x14977,
                0x04970, 0x0A4B0, 0x0B4B5, 0x06A50, 0x06D40, 0x1AB54, 0x02B60, 0x09570, 0x052F2, 0x04970,
                0x06566, 0x0D4A0, 0x0EA50, 0x16A95, 0x05AD0, 0x02B60, 0x186E3, 0x092E0, 0x1C8D7, 0x0C950,
                0x0D4A0, 0x1D8A6, 0x0B550, 0x056A0, 0x1A5B4, 0x025D0, 0x092D0, 0x0D2B2, 0x0A950, 0x0B557,
                0x06CA0, 0x0B550, 0x15355, 0x04DA0, 0x0A5B0, 0x14573, 0x052B0, 0x0A9A8, 0x0E950, 0x06AA0,
                0x0AEA6, 0x0AB50, 0x04B60, 0x0AAE4, 0x0A570, 0x05260, 0x0F263, 0x0D950, 0x05B57, 0x056A0,
                0x096D0, 0x04DD5, 0x04AD0, 0x0A4D0, 0x0D4D4, 0x0D250, 0x0D558, 0x0B540, 0x0B6A0, 0x195A6,
                0x095B0, 0x049B0, 0x0A974, 0x0A4B0, 0x0B27A, 0x06A50, 0x06D40, 0x0AF46, 0x0AB60, 0x09570,
                0x04AF5, 0x04970, 0x064B0, 0x074A3, 0x0EA50, 0x06B58, 0x05AC0, 0x0AB60, 0x096D5, 0x092E0,
                0x0C960, 0x0D954, 0x0D4A0, 0x0DA50, 0x07552, 0x056A0, 0x0ABB7, 0x025D0, 0x092D0, 0x0CAB5,
                0x0A950, 0x0B4A0, 0x0BAA4, 0x0AD50, 0x055D9, 0x04BA0, 0x0A5B0, 0x15176, 0x052B0, 0x0A930,
                0x07954, 0x06AA0, 0x0AD50, 0x05B52, 0x04B60, 0x0A6E6, 0x0A4E0, 0x0D260, 0x0EA65, 0x0D530,
                0x05AA0, 0x076A3, 0x096D0, 0x04AFB, 0x04AD0, 0x0A4D0, 0x1D0B6, 0x0D250, 0x0D520, 0x0DD45,
                0x0B5A0, 0x056D0, 0x055B2, 0x049B0, 0x0A577, 0x0A4B0, 0x0AA50, 0x1B255, 0x06D20, 0x0ADA0,
                0x14B63, 0x09370, 0x049F8, 0x04970, 0x064B0, 0x168A6, 0x0EA50, 0x06AA0, 0x1A6C4, 0x0AAE0,
                0x092E0, 0x0D2E3, 0x0C960, 0x0D557, 0x0D4A0, 0x0DA50, 0x05D55, 0x056A0, 0x0A6D0, 0x055D4,
                0x052D0, 0x0A9B8, 0x0A950, 0x0B4A0, 0x0B6A6, 0x0AD50, 0x055A0, 0x0ABA4, 0x0A5B0, 0x052B0,
                0x0B273, 0x06930, 0x07337, 0x06AA0, 0x0AD50, 0x14B55, 0x04B60, 0x0A570, 0x054E4, 0x0D160,
                0x0E968, 0x0D520, 0x0DAA0, 0x16AA6, 0x056D0, 0x04AE0, 0x0A9D4, 0x0A2D0, 0x0D150, 0x0F252,
                0x0D520,
            ];
        }

        return self::$table;
    }

    /**
     * 农历某年的闰月，没有闰月返回 0
     */
    public static function leapMonth(int $year): int
    {
        return self::table()[$year - 1900] & 0xF;
    }

    /**
     * 农历某年闰月的天数，无闰月返回 0
     */
    public static function leapDays(int $year): int
    {
        if (0 === self::leapMonth($year)) {
            return 0;
        }

        return (self::table()[$year - 1900] & 0x10000) ? 30 : 29;
    }

    /**
     * 农历某年某月（非闰月）的天数
     */
    public static function monthDays(int $year, int $month): int
    {
        return (self::table()[$year - 1900] & (0x10000 >> $month)) ? 30 : 29;
    }

    /**
     * 农历某年的总天数
     */
    public static function yearDays(int $year): int
    {
        $sum = 348;

        for ($bit = 0x8000; $bit > 0x8; $bit >>= 1) {
            $sum += (self::table()[$year - 1900] & $bit) ? 1 : 0;
        }

        return $sum + self::leapDays($year);
    }

    /**
     * 公历 → 儒略日序数（纯整数运算，不受时区与夏令时影响）
     */
    public static function julian(int $year, int $month, int $day): int
    {
        $a = intdiv(14 - $month, 12);
        $y = $year + 4800 - $a;
        $m = $month + 12 * $a - 3;

        return $day
            + intdiv(153 * $m + 2, 5)
            + 365 * $y
            + intdiv($y, 4)
            - intdiv($y, 100)
            + intdiv($y, 400)
            - 32045;
    }

    /**
     * 公历日期 → 农历
     *
     * @return array{year:int,month:int,day:int,is_leap:bool}|null
     */
    public static function ymd(int $year, int $month, int $day): ?array
    {
        if ($year < 1900 || $year > 2100) {
            return null;
        }

        $offset = self::julian($year, $month, $day) - self::EPOCH;

        if ($offset < 0) {
            return null;
        }

        $daysOfYear = 0;
        $lunarYear  = 1900;

        for ($y = 1900; $y < 2101 && $offset > 0; $y++) {
            $daysOfYear = self::yearDays($y);
            $offset    -= $daysOfYear;
            $lunarYear  = $y + 1;
        }

        if ($offset < 0) {
            $offset += $daysOfYear;
            $lunarYear--;
        }

        $leap     = self::leapMonth($lunarYear);
        $isLeap   = false;
        $monthDay = 0;
        $i        = 1;

        for (; $i < 13 && $offset > 0; $i++) {
            if ($leap > 0 && $i === $leap + 1 && !$isLeap) {
                $i--;
                $isLeap   = true;
                $monthDay = self::leapDays($lunarYear);
            } else {
                $monthDay = self::monthDays($lunarYear, $i);
            }

            if (true === $isLeap && $i === $leap + 1) {
                $isLeap = false;
            }

            $offset -= $monthDay;
        }

        /* offset 归零且刚算的是闰月时要校正 */
        if (0 === $offset && $leap > 0 && $i === $leap + 1) {
            if ($isLeap) {
                $isLeap = false;
            } else {
                $isLeap = true;
                $i--;
            }
        }

        if ($offset < 0) {
            $offset += $monthDay;
            $i--;
        }

        return [
            'year'    => $lunarYear,
            'month'   => $i,
            'day'     => $offset + 1,
            'is_leap' => $isLeap,
        ];
    }

    /**
     * 农历月份的中文写法，如「正月」「腊月」
     */
    public static function monthName(int $month): string
    {
        $alias = ['正', '二', '三', '四', '五', '六', '七', '八', '九', '十', '冬', '腊'];

        return ($alias[$month - 1] ?? (string) $month) . '月';
    }

    /**
     * 农历日的中文写法，如「初一」「廿三」「三十」
     */
    public static function dayName(int $day): string
    {
        $digits = ['', '一', '二', '三', '四', '五', '六', '七', '八', '九', '十'];

        if (10 === $day) {
            return '初十';
        }

        if (20 === $day) {
            return '二十';
        }

        if (30 === $day) {
            return '三十';
        }

        $prefix = ['初', '十', '廿', '卅'][intdiv($day, 10)] ?? '';

        return $prefix . ($digits[$day % 10] ?? '');
    }

    /**
     * 干支纪年与生肖
     *
     * @return array{ganzhi:string,animal:string}
     */
    public static function ganzhi(int $lunarYear): array
    {
        $gan     = ['甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸'];
        $zhi     = ['子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥'];
        $animals = ['鼠', '牛', '虎', '兔', '龙', '蛇', '马', '羊', '猴', '鸡', '狗', '猪'];

        return [
            'ganzhi' => $gan[($lunarYear - 4) % 10] . $zhi[($lunarYear - 4) % 12],
            'animal' => $animals[($lunarYear - 4) % 12],
        ];
    }

    /**
     * 顶栏时间条要用的一整套信息
     *
     * 时分秒交给页面 JS 每秒刷新；日期与农历按站点时区在服务端算好。
     *
     * @param int $offsetSeconds 站点时区偏移（秒），取自 Typecho 的 timezone 选项
     * @return array
     */
    public static function now(int $offsetSeconds): array
    {
        $sign = $offsetSeconds >= 0 ? '+' : '-';

        try {
            $zone = new \DateTimeZone($sign . gmdate('H:i', abs($offsetSeconds)));
        } catch (\Exception $e) {
            $zone = new \DateTimeZone('Asia/Shanghai');
        }

        $now  = new \DateTime('now', $zone);
        $ymd  = self::ymd((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'));
        $week = ['日', '一', '二', '三', '四', '五', '六'][(int) $now->format('w')];

        $info = [
            'clock'  => $now->format('H:i:s'),
            'date'   => $now->format('Y') . '年' . $now->format('n') . '月' . $now->format('j') . '日',
            'week'   => '星期' . $week,
            'lunar'  => '',
            'ganzhi' => '',
            'animal' => '',
            'term'   => '',
        ];

        if ($ymd) {
            $gz = self::ganzhi($ymd['year']);

            $info['lunar']  = ($ymd['is_leap'] ? '闰' : '') . self::monthName($ymd['month'])
                . self::dayName($ymd['day']);
            $info['ganzhi'] = $gz['ganzhi'] . '年';
            $info['animal'] = $gz['animal'];
        }

        return $info;
    }
}
