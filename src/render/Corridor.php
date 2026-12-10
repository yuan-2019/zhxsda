<?php
/**
 * zhxsda · render/Corridor —— 柜体右侧的走廊
 *
 * 一点透视线稿，纯装饰：aria-hidden，不可聚焦、不可点。
 * 这里的每根线都由 \Zhxs\Render\Corridor\Scene 给出，本文件只负责
 * 把它们印成 SVG；不要在这里改数字，也不要为了「代码好看」重排元素。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

use Zhxs\Render\Corridor\Scene;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Corridor
{
    /**
     * 输出走廊
     *
     * @return void
     */
    public static function render(): void
    {
        $v = Scene::all();

        /* 线稿本体在 corridor/scene.svg.php：一段纯 SVG，只读 $v。
           （文件名不能叫 scene.php —— 在大小写不敏感的文件系统上会和
           类文件 Scene.php 撞名，2026-12-10 踩过这个坑。）
           本方法只负责取坐标、把模板 include 进来。 */
        require __DIR__ . '/corridor/scene.svg.php';

        echo "
    ";
    }
}
