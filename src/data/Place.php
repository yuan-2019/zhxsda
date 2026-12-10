<?php
/**
 * zhxsda · data/Place —— 归属地与天气
 *
 * 只取数，不拼 HTML。取 IP、查城市、查天气，全部带文件缓存与超时兜底；
 * 拿不到就逐级退，最坏返回空结构，页面上那格自己会空着。
 *
 * @package zhxsda
 */

namespace Zhxs\Data;

use Zhxs\Kernel\Cache;
use Zhxs\Kernel\Config;
use Zhxs\Kernel\Http;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Place
{
    /** WMO 天气代码表，只做一次转换 */
    private const WMO = [
        0  => '晴', 1 => '晴间多云', 2 => '多云', 3 => '阴',
        45 => '雾', 48 => '雾凇',
        51 => '毛毛雨', 53 => '毛毛雨', 55 => '毛毛雨',
        56 => '冻雨', 57 => '冻雨',
        61 => '小雨', 63 => '中雨', 65 => '大雨',
        66 => '冻雨', 67 => '冻雨',
        71 => '小雪', 73 => '中雪', 75 => '大雪', 77 => '雪粒',
        80 => '阵雨', 81 => '阵雨', 82 => '强阵雨',
        85 => '阵雪', 86 => '阵雪',
        95 => '雷阵雨', 96 => '雷阵雨伴冰雹', 99 => '雷阵雨伴冰雹',
    ];

    /**
     * WMO 天气代码转中文
     *
     * @param int $code
     * @return string
     */
    public static function weatherText(int $code): string
    {
        return self::WMO[$code] ?? '';
    }

    /**
     * IP → 城市名（只查外网，不碰缓存）
     *
     * 先 pconline（省份、城市都是中文），失败再退 ipapi.co（城市名是英文）。
     *
     * @param string $ip
     * @return string
     */
    public static function ipCity(string $ip): string
    {
        $city = '';

        $raw = Http::get('https://whois.pconline.com.cn/ipJson.jsp?ip=' . urlencode($ip) . '&json=true', 3);

        if ($raw !== null) {
            $utf8 = @iconv('GBK', 'UTF-8//IGNORE', $raw);
            $json = json_decode(trim((string) $utf8), true);

            /* 这个接口认不出 IPv6 时不会报错，而是回请求方自己的地址。
             * 不核对 ip 字段的话，访客的顶栏会显示服务器的城市（石家庄）。 */
            $echo = is_array($json) ? trim((string) ($json['ip'] ?? '')) : '';

            if (is_array($json) && ($echo === '' || $echo === $ip)) {
                $pro  = trim((string) ($json['pro'] ?? ''));
                $name = trim((string) ($json['city'] ?? ''));

                if ($name !== '') {
                    $city = $name;
                } elseif ($pro !== '') {
                    /* 直辖市只有省份字段 */
                    $city = $pro;
                }
            }
        }

        if ($city === '') {
            $raw  = Http::get('https://ipapi.co/' . $ip . '/json/', 3);
            $json = $raw !== null ? json_decode($raw, true) : null;

            if (is_array($json) && !empty($json['city'])) {
                $city = (string) $json['city'];
            }
        }

        return $city;
    }

    /**
     * 只读缓存里的「访客城市」：给页面渲染用，绝不发请求
     *
     * @param string $ip
     * @return array|null
     */
    public static function cached(string $ip): ?array
    {
        if ($ip === '' || Cache::dir() === '') {
            return null;
        }

        $cached = Cache::get('city-' . $ip);

        /* 兼容旧缓存：以前存的是 ['name' => 城市] 或带 addr 的数组 */
        if (is_array($cached) && isset($cached['name']) && !isset($cached['city'])) {
            $cached = ['city' => (string) $cached['name']];
        }

        return is_array($cached) ? $cached : null;
    }

    /**
     * 站点级兜底城市：站长在主题设置里填了「天气城市」就用它
     *
     * 为什么要兜底：IPv6 访客在 pconline 上查不到、ipapi 又常年限流，
     * 顶栏会整块空掉。个人站点只有一个真实城市，兜底比留白更诚实。
     *
     * @return array|null ['city' => string]
     */
    public static function fallbackPlace(): ?array
    {
        $city = trim((string) Config::get('zhxsWeatherCity', ''));

        return $city === '' ? null : ['city' => $city];
    }

    /**
     * 访客所在地：查不到或缓存不可用就返回 null（顶栏按 IP 层降级）
     *
     * 缓存 12 小时，键是 IP；失败标记缓存 10 分钟，避免接口挂掉时每页都在等超时。
     *
     * @return array|null ['city' => string]
     */
    public static function ipPlace(): ?array
    {
        static $done  = false;
        static $place = null;

        if ($done) {
            return $place;
        }

        $done = true;

        /* 缓存不可用就一次外网请求都不发：这是可选功能，不值得让整站等 */
        if (Cache::dir() === '') {
            return $place = null;
        }

        $ip = Http::clientIp();

        if ($ip === '') {
            return $place = null;
        }

        $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        /* 内网/本地访问定位不出东西：只在站长自己填了城市时兜底，不凭空猜 */
        if (!$public) {
            $fallback = trim((string) Config::get('zhxsWeatherCity', ''));

            return $place = ($fallback === '' ? null : ['city' => $fallback]);
        }

        $cached = self::cached($ip);

        if (is_array($cached)) {
            if (!empty($cached['city'])) {
                return $place = ['city' => (string) $cached['city']];
            }

            if (!empty($cached['fail'])) {
                return $place = self::fallbackPlace();
            }
        }

        $city = self::ipCity($ip);

        /* 空值、或只有英文的地名（ipapi 的返回值）都算「地理取不到」 */
        if ($city === '' || preg_match('/\p{Han}/u', $city) !== 1) {
            Cache::set('city-' . $ip, ['fail' => 1], 600);

            return $place = self::fallbackPlace();
        }

        Cache::set('city-' . $ip, ['city' => $city], 43200);

        return $place = ['city' => $city];
    }

    /**
     * 城市 → 当前天气（查不到返回 null）
     *
     * 两级缓存：外层是 IP→城市（见 ipPlace），这里只做 城市→天气，缓存 30 分钟。
     * 失败也写 10 分钟标记，接口挂掉时不会每页都重试。
     *
     * @param string $cityName
     * @return array|null ['city' => string, 'text' => string, 'temp' => string]
     */
    public static function weatherFor(string $cityName): ?array
    {
        if ($cityName === '' || Cache::dir() === '') {
            return null;
        }

        $key    = 'weather-' . $cityName;
        $cached = Cache::get($key);

        if (is_array($cached)) {
            if (isset($cached['temp'])) {
                return $cached;
            }

            if (!empty($cached['fail'])) {
                return null;
            }
        }

        /* 中文城市名 → 经纬度。
         * 该接口对带「市」的名字时灵时不灵（北京市查不到、北京能查到），
         * 还会把「上海市」误配到美国同名地点，所以查完必须核对国家。 */
        $names = [$cityName];

        if (preg_match('/^(.{2,})\s*(市|县|区|地区|盟|州)$/u', $cityName, $m)) {
            $names[] = $m[1];
        }

        $hit = null;

        foreach ($names as $probe) {
            $geo = Http::get(
                'https://geocoding-api.open-meteo.com/v1/search?name=' . urlencode($probe) . '&count=3&language=zh',
                4
            );

            $geoJson = $geo !== null ? json_decode($geo, true) : null;

            if (!is_array($geoJson) || empty($geoJson['results'])) {
                continue;
            }

            foreach ($geoJson['results'] as $row) {
                if (empty($row['latitude']) || empty($row['longitude'])) {
                    continue;
                }

                /* 只认中国的点位，避免同名外国地点把经纬度带偏 */
                if (empty($row['country_code']) || strtoupper($row['country_code']) !== 'CN') {
                    continue;
                }

                $hit = $row;
                break 2;
            }
        }

        if ($hit === null) {
            Cache::set($key, ['fail' => 1], 600);

            return null;
        }

        $forecast = Http::get(
            'https://api.open-meteo.com/v1/forecast?latitude=' . (float) $hit['latitude']
            . '&longitude=' . (float) $hit['longitude']
            . '&current=temperature_2m,weather_code&timezone=auto',
            4
        );

        $forecastJson = $forecast !== null ? json_decode($forecast, true) : null;

        if (!is_array($forecastJson) || !isset($forecastJson['current']['temperature_2m'])) {
            Cache::set($key, ['fail' => 1], 600);

            return null;
        }

        $weather = [
            'city' => $cityName,
            'text' => self::weatherText((int) ($forecastJson['current']['weather_code'] ?? -1)),
            'temp' => round((float) $forecastJson['current']['temperature_2m']) . '°',
        ];

        Cache::set($key, $weather, 1800);

        return $weather;
    }

    /**
     * 异步端点用：完整走一遍 IP → 地理 → 天气，结果按层级返回
     *
     * @return array
     */
    public static function json(): array
    {
        $out = [
            'level' => 'none',
            'ip'    => '',
            'city'  => '',
            'text'  => '',
            'temp'  => '',
        ];

        if (Config::get('zhxsWeatherOn', '0') !== '1') {
            return $out;
        }

        $ip = Http::clientIp();

        if ($ip === '') {
            return $out;
        }

        $out['ip']    = $ip;
        $out['level'] = 'ip';

        $place = self::ipPlace();

        if (!is_array($place) || empty($place['city'])) {
            return $out;
        }

        $out['level'] = 'place';
        $out['city']  = (string) $place['city'];

        $weather = self::weatherFor($out['city']);

        if (is_array($weather) && isset($weather['temp'])) {
            $out['level'] = 'weather';
            $out['text']  = (string) $weather['text'];
            $out['temp']  = (string) $weather['temp'];
        }

        return $out;
    }
}
