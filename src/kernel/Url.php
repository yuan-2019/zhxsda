<?php
/**
 * zhxsda · kernel/Url —— 地址与时间格式
 *
 * 所有链接都经这里生成，禁止在各处手拼字符串：
 * 换固定链接规则时只改这一个文件。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Url
{
    /**
     * 文章路径（交给 Typecho 路由）
     *
     * @param int    $cid
     * @param string $slug
     * @return string
     */
    public static function postPath(int $cid, string $slug = ''): string
    {
        return \Typecho\Router::url('post', array(
            'cid'  => $cid,
            'slug' => $slug,
        ));
    }

    /**
     * 文章绝对地址
     *
     * @param int    $cid
     * @param string $slug
     * @return string
     */
    public static function postUrl(int $cid, string $slug = ''): string
    {
        return \Typecho\Common::url(self::postPath($cid, $slug), (string) Config::index());
    }

    /**
     * 分类路径
     *
     * @param string $slug
     * @return string
     */
    public static function catPath(string $slug): string
    {
        return \Typecho\Router::url('category', array('slug' => $slug));
    }

    /**
     * 分类绝对地址
     *
     * @param string $slug
     * @return string
     */
    public static function catUrl(string $slug): string
    {
        return \Typecho\Common::url(self::catPath($slug), (string) Config::index());
    }

    /**
     * 全站目录页地址：统一走 ?dir=1&page=N
     *
     * 不用 Typecho 的 page/2 路由，是因为那个路由打开的是「首页的第二页」，
     * 而首页不列文章，翻页看不出变化。
     *
     * @param int $page
     * @return string
     */
    public static function dirUrl(int $page = 1): string
    {
        return rtrim((string) Config::siteUrl(), '/') . '/?dir=1&page=' . max(1, $page);
    }

    /**
     * 带站点时区偏移的 ISO 8601
     *
     * Typecho 1.3 只设自己的偏移、不改 PHP 默认时区，直接用 date('c')
     * 会出现「数字是站点本地时间、后缀却是服务器时区」。这里自己拼后缀。
     *
     * @param int $timestamp
     * @return string
     */
    public static function iso8601(int $timestamp): string
    {
        $offset = (int) Config::timezone();
        $date   = (new \Typecho\Date($timestamp))->format('Y-m-d\TH:i:s');
        $sign   = $offset < 0 ? '-' : '+';
        $abs    = abs($offset);

        return sprintf('%s%s%02d:%02d', $date, $sign, intdiv($abs, 3600), intdiv($abs % 3600, 60));
    }
}
