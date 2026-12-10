<?php
/**
 * zhxsda · view/Chrome —— 页头页尾的公共数据
 *
 * 模板只负责把这里算好的值印出来，不自己判断设置、不自己拼版本号。
 * 所有方法都返回数据，不输出 HTML（唯一例外是脚本地址这类纯字符串）。
 *
 * @package zhxsda
 */

namespace Zhxs\View;

use Zhxs\Data\Metas;
use Zhxs\Kernel\Config;
use Zhxs\Render\Place;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Chrome
{
    /**
     * 本页额外要加载的样式表（相对主题根）
     *
     * Typecho 的 need() 是在方法作用域里 include 模板，模板里的局部变量传不进
     * header.php，所以页面专属样式走这里登记，由 header.php 统一输出。
     *
     * @var array<int,string>
     */
    private static array $pageCss = [];

    /**
     * 登记一张页面专属样式表（须在 need('header.php') 之前调用）
     *
     * @param string $file 相对主题根的路径，如 src/page/corridor.css
     * @return void
     */
    public static function useCss(string $file): void
    {
        if (!in_array($file, self::$pageCss, true)) {
            self::$pageCss[] = $file;
        }
    }

    /**
     * 已登记的页面专属样式表
     *
     * @return array<int,string>
     */
    public static function pageCss(): array
    {
        return self::$pageCss;
    }

    /**
     * 夜间模式的默认值与 <html> 属性
     *
     * 后台设置的只是「访客第一次来时的默认值」。auto 时不写属性，
     * 交给 style.css 里的 prefers-color-scheme；light/dark 写进 <html>，
     * 页面一解析就是最终配色，不会先白后黑。
     *
     * @return array{value:string,attr:string}
     */
    public static function scheme(): array
    {
        $value = strtolower(trim((string) Config::get('zhxsScheme', 'auto')));

        if (in_array($value, ['light', 'dark'], true)) {
            return [
                'value' => $value,
                'attr'  => ' data-theme="' . $value . '" data-theme-default="' . $value . '"',
            ];
        }

        return ['value' => $value, 'attr' => ''];
    }

    /**
     * 浏览器图标：填了才输出，按扩展名给 type
     *
     * @return array{url:string,type:string}|null
     */
    public static function favicon(): ?array
    {
        $url = trim((string) Config::get('zhxsFavicon', ''));

        if ($url === '') {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);
        $ext  = strtolower((string) pathinfo($path ?: $url, PATHINFO_EXTENSION));
        $map  = [
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'ico'  => 'image/x-icon',
            'gif'  => 'image/gif',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];

        return ['url' => $url, 'type' => $map[$ext] ?? ''];
    }

    /**
     * 带文件时间戳的资源地址：文件一改地址就变，绕过浏览器与 CDN 的旧缓存
     *
     * @param \Widget\Options $options
     * @param string          $file 相对主题根的路径，如 style.css、assets/app.js
     * @param bool            $stamp 是否追加 ?v=文件时间
     * @return string
     */
    public static function assetUrl($options, string $file, bool $stamp = true): string
    {
        $url = (string) $options->themeUrl($file, (string) $options->theme);

        if (!$stamp) {
            return $url;
        }

        $path = ZHXS_ROOT . '/' . $file;

        return $url . '?v=' . (is_file($path) ? (string) filemtime($path) : '1');
    }

    /**
     * 顶栏导航：后台的独立页面
     *
     * @return array
     */
    public static function nav(): array
    {
        return Metas::pages();
    }

    /**
     * 顶栏定位块
     *
     * @return array
     */
    public static function place(): array
    {
        return Place::block();
    }

    /**
     * 定位块升级端点：前端页面画完再取一次，不占首字节
     *
     * @param \Widget\Options $options
     * @return string
     */
    public static function placeApi($options): string
    {
        return self::assetUrl($options, 'weather.php', false);
    }
}
