<?php
/**
 * zhxsda · render/Place —— 顶栏的归属地/天气块
 *
 * 页面首屏不查外网：先输出占位，前端再取 weather.php 补上，
 * 外网抖动不会拖慢首屏。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

use Zhxs\Data\Place as PlaceData;
use Zhxs\Kernel\Cache;
use Zhxs\Kernel\Config;
use Zhxs\Kernel\Http;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Place
{
    /**
     * 定位块的数据：页面渲染时只读缓存，绝不发请求
     *
     * 层级按可得性往上取：天气 > 地理 > IP > 空。
     * pending 为真时由前端异步取一次。
     *
     * @return array{level:string,ip:string,city:string,text:string,temp:string,pending:bool}
     */
    public static function block(): array
    {
        $empty = [
            'level'   => 'none',
            'ip'      => '',
            'city'    => '',
            'text'    => '',
            'temp'    => '',
            'pending' => false,
        ];

        if ((string) Config::get('zhxsWeatherOn', '0') !== '1') {
            return $empty;
        }

        $ip = Http::clientIp();

        if ($ip === '') {
            return $empty;
        }

        $block          = $empty;
        $block['level'] = 'ip';
        $block['ip']    = $ip;

        $cached = PlaceData::cached($ip);

        /* 查不到（IPv6 在 pconline 上无记录、ipapi 又限流）时退回站长配置的城市：
         * 个人站点只有一个真实城市，顶栏空着不如给准确的常住地。
         * 同时保留 pending，前端还会再试一次真值，查到了就换掉。 */
        $fallback = trim((string) Config::get('zhxsWeatherCity', ''));

        if (!is_array($cached) || empty($cached['city'])) {
            if ($fallback === '') {
                /* 既没缓存也没兜底：先显示 IP，前端渲染完再升级 */
                $block['pending'] = !is_array($cached);

                return $block;
            }

            $block['level'] = 'place';
            $block['city']  = $fallback;
            $block['pending'] = true;

            $weather = Cache::get('weather-' . $fallback);

            if (is_array($weather) && isset($weather['temp'])) {
                $block['level'] = 'weather';
                $block['text']  = (string) $weather['text'];
                $block['temp']  = (string) $weather['temp'];
            }

            return $block;
        }

        $block['level'] = 'place';
        $block['city']  = (string) $cached['city'];

        $weather = Cache::get('weather-' . $block['city']);

        if (is_array($weather) && isset($weather['temp'])) {
            $block['level'] = 'weather';
            $block['text']  = (string) $weather['text'];
            $block['temp']  = (string) $weather['temp'];
        } else {
            /* 城市有了但天气缓存过期：前端补一次，不阻塞本次渲染 */
            $block['pending'] = true;
        }

        return $block;
    }
}
