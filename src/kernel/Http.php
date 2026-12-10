<?php
/**
 * zhxsda · kernel/Http —— 访客 IP 与外网取回
 *
 * 只做两件小事：判断访客 IP、发一次超时极短的 GET。
 * 顶栏的归属地与天气靠它，失败一律返回空值，绝不抛异常。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Http
{
    /**
     * 访客真实 IP
     *
     * 转发头只在站长明确声明「站点在反向代理后面」时才采信，
     * 否则任何人都能自己塞一个 CF-Connecting-IP 冒充别的 IP。
     *
     * @return string 取不到时为空串
     */
    public static function clientIp(): string
    {
        if (Config::get('zhxsTrustProxy', '0') === '1') {
            foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP'] as $key) {
                if (empty($_SERVER[$key])) {
                    continue;
                }

                $first = trim(explode(',', (string) $_SERVER[$key])[0]);

                if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP) !== false) {
                    return $first;
                }
            }
        }

        $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

        return $remote !== '' && filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '';
    }

    /**
     * 极简 GET，拿不到就返回 null
     *
     * 有 CA 就用：很多 PHP 没配 curl.cainfo，https 会直接失败。
     *
     * @param string $url
     * @param int    $timeout
     * @return string|null
     */
    public static function get(string $url, int $timeout = 3): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init($url);

        $ca = (string) ini_get('curl.cainfo');

        if ($ca === '') {
            $ca = (string) ini_get('openssl.cafile');
        }

        if ($ca !== '' && is_file($ca)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; zhxs-theme)',
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return ($body !== false && $code === 200) ? (string) $body : null;
    }
}
