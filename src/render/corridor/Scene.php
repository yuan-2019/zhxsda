<?php
/**
 * zhxsda · render/corridor/Scene —— 走廊的全部几何
 *
 * 一点透视盒子的六个面、两条走边、五道砖缝、一扇门。
 * 这里是**唯一的数字来源**：Corridor 只负责把这里的数印成 SVG，
 * 任何线条要动都改这一处，不要再回 SVG 里找数字。
 *
 * 关键约束（改之前先读）：
 *   1. 左墙脚线过近端 (14, 1544.5) 与左灭点 (172.2, 661.3)，尽头墙底因此抬到 796.4；
 *   2. 天花板两条接缝在图面上保持等宽 35 / 35，**不**跟灭点；
 *   3. 右墙上下沿、地板远近边、砖缝两端都由右灭点（260.93, 661.3）派生，
 *      超出画布的延长值只用来把面铺满，不参与交点判断。
 *
 * @package zhxsda
 */

namespace Zhxs\Render\Corridor;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Scene
{
    /* ---- 画布与透视基准 ---- */
    public const W        = 2400;
    public const H        = 1600;
    public const HORIZON  = 661.3;
    public const VP_LEFT  = 172.2;
    public const VP_RIGHT = 260.93;

    /* ---- 入口方框（观察者所站的近端切口） ---- */
    public const IN_LEFT   = 14;
    public const IN_RIGHT  = 440;
    public const IN_TOP    = 0;
    public const IN_BOTTOM = 1600;
    /** 左墙脚线的近端高度（左墙壁厚收口处） */
    public const IN_FOOT   = 1544.5;

    /* ---- 出口方框（尽头墙） ---- */
    public const OUT_LEFT  = 148;
    public const OUT_RIGHT = 340;
    public const OUT_TOP   = 560;

    /* ---- 地板 / 天花板近边 ---- */
    public const FLOOR_LEFT = 3.9;
    public const CEIL_RIGHT = 777.1;

    /* ---- 走边（地面与墙之间的暗色带），只给近端 x 与后端 x ---- */
    public const WALK_L_IN   = 3.9;
    public const WALK_L_OUT  = 52.3;
    public const WALK_L_BACK = 155.5;
    public const WALK_R_OUT  = 725.9;
    public const WALK_R_BACK = 337.4;

    /** 砖缝的深度（y 值），从近到远五道 */
    public const SEAM_Y = [1358.5, 1177.4, 1041.6, 939.7, 863.3];

    /**
     * 全部几何，一次算清
     *
     * @return array
     */
    public static function all(): array
    {
        $outBottom = self::outBottom();

        /* 右墙脚线：过 (OUT_RIGHT, outBottom) 与右灭点 */
        $kRight    = ($outBottom - self::HORIZON) / (self::OUT_RIGHT - self::VP_RIGHT);
        $rightBotX = self::OUT_RIGHT + (self::IN_BOTTOM - $outBottom) / $kRight;
        $rightFarY = $outBottom + $kRight * (self::W - self::OUT_RIGHT);

        /* 右墙上沿：过 (OUT_RIGHT, OUT_TOP) 与右灭点 */
        $kTop = (self::OUT_TOP - self::HORIZON) / (self::OUT_RIGHT - self::VP_RIGHT);
        $rightFarTopY = self::OUT_TOP + $kTop * (self::W - self::OUT_RIGHT);

        return [
            'w'         => self::W,
            'h'         => self::H,
            'horizon'   => self::HORIZON,
            'vpL'       => self::VP_LEFT,
            'vpR'       => self::VP_RIGHT,
            'inL'       => self::IN_LEFT,
            'inR'       => self::IN_RIGHT,
            'inTop'     => self::IN_TOP,
            'inBot'     => self::IN_BOTTOM,
            'inFoot'    => self::IN_FOOT,
            'outL'      => self::OUT_LEFT,
            'outR'      => self::OUT_RIGHT,
            'outTop'    => self::OUT_TOP,
            'outBot'    => $outBottom,
            'rightBotX' => round($rightBotX, 1),
            'rightFarY' => round($rightFarY, 1),
            'rightFarTopY' => round($rightFarTopY, 1),
            'floorL'    => self::FLOOR_LEFT,
            'ceilR'     => self::CEIL_RIGHT,
            'walkLIn'   => self::WALK_L_IN,
            'walkLOut'  => self::WALK_L_OUT,
            'walkLBack' => self::WALK_L_BACK,
            'walkRIn'   => round($rightBotX, 1),
            'walkROut'  => self::WALK_R_OUT,
            'walkRBack' => self::WALK_R_BACK,
            'endW'      => self::OUT_RIGHT - self::OUT_LEFT,
            'endH'      => round($outBottom - self::OUT_TOP, 1),
            'skirtY'    => round($outBottom - 12, 1),
            'doorOut'   => [86.4, 512.3, 121.2, 572.7, 121.2, 946.1, 86.4, 1140.3],
            'doorIn'    => [89.6, 515.4, 119.3, 567.8, 119.3, 956.7, 89.6, 1122.4],
            'doorMid'   => [104.4, 1039.8, 104.4, 541.5],
            /* 砖缝两端都由走边线解出来，保证交点严格落在线上 */
            'seams'     => self::seams($outBottom),
        ];
    }

    /**
     * 左墙脚线在尽头墙左沿处的高度
     *
     * @return float
     */
    private static function outBottom(): float
    {
        $kLeft  = (self::IN_FOOT - self::HORIZON) / (self::IN_LEFT - self::VP_LEFT);
        $outBot = self::HORIZON + $kLeft * (self::OUT_LEFT - self::VP_LEFT);

        return round($outBot, 1);
    }

    /**
     * 五道砖缝：[左端 x, 右端 x, y]
     *
     * 左端在那条左走边外缘线上，右端在右走边内缘线上。
     *
     * @param float $outBottom
     * @return array
     */
    private static function seams(float $outBottom): array
    {
        $rows = [];

        foreach (self::SEAM_Y as $y) {
            $kr = (self::IN_BOTTOM - $outBottom) / (self::WALK_R_OUT - self::WALK_R_BACK);
            $kl = (self::IN_BOTTOM - $outBottom) / (self::WALK_L_OUT - self::WALK_L_BACK);

            $left  = self::WALK_L_OUT + (self::IN_BOTTOM - $y) / abs($kl);
            $right = self::WALK_R_OUT - (self::IN_BOTTOM - $y) / $kr;

            $rows[] = [round($left, 1), round($right, 1), $y];
        }

        return $rows;
    }
}
