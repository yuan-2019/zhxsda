<?php
/**
 * zhxsda · data/Archive —— 归档名、盘点、年份分组
 *
 * 把 Typecho 的归档对象翻成页面要用的数字。
 * 首页只摆三样东西：一个名字、一排年份、一份分类清单，末尾几条最近入档。
 * 所有数字都从库里现算，不写死在模板里；哪个年份没有档案就如实留空。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Config;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Archive
{
    /**
     * 档案馆名称（主区大标题）
     *
     * @param string $fallback 没填设置时退回的名字（一般传站点标题）
     * @return string
     */
    public static function name(string $fallback = ''): string
    {
        $name = trim((string) Config::get('zhxsArchiveName', ''));

        return $name !== '' ? $name : $fallback;
    }

    /**
     * 是否是「盘点」分类
     *
     * 盘点不是普通子分类：它挂在每个一级分类下面，slug 统一以 -pandian 结尾，
     * 左栏把它提出来当第一行入口，子分类列表里不重复出现，首页分类总览也不列它。
     *
     * @param string $slug
     * @return bool
     */
    public static function isPandian(string $slug): bool
    {
        return substr($slug, -8) === '-pandian';
    }

}
