<?php
/**
 * zhxsda · kernel/Count —— 字数与阅读时间
 *
 * 列表页要给每篇算字数和阅读时间，一篇一次 Markdown 渲染太贵，
 * 所以按 cid + modified 落盘缓存，改文章自动换键。
 * 子目录与访客 IP 缓存分开：那层的清理规则是「超 400 删到 300」，
 * 八百多篇字数文件放进去会被反复削掉，等于白算。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Count
{
    /** 字数缓存目录，null 表示尚未探测 */
    private static ?string $dir = null;

    /**
     * 正文字数与阅读时间（现算）
     *
     * 不能直接数原文：`![描述][1]`、文末 `[1]: https://…` 与 markdown 符号
     * 会带进一批页面并不显示的汉字，实测同一篇比正文页多 5%–6%。
     * 正文页数的是渲染结果，列表也必须走同一口径，否则同一条目两处两个数。
     *
     * @param string $text 正文原文
     * @param int    $cid  仅用于缓存键
     * @param int    $modified 仅用于缓存键
     * @return array{chars:int,minutes:int}
     */
    public static function cached(int $cid, int $modified, string $text): array
    {
        $dir = self::dir();

        if ($cid <= 0 || $dir === '') {
            return self::plain($text);
        }

        $file = $dir . DIRECTORY_SEPARATOR . md5('chars-' . $cid . '-' . $modified) . '.json';
        $raw  = @file_get_contents($file);

        if (is_string($raw)) {
            $data = json_decode($raw, true);

            /* 只认缓存里的字数：分钟数由当前「阅读速度」现算，
               站长改了速度不会留下旧分钟数 */
            if (
                is_array($data) && isset($data['chars'], $data['expire'])
                && (int) $data['expire'] > time()
            ) {
                $chars = (int) $data['chars'];

                return array('chars' => $chars, 'minutes' => Text::minutes($chars));
            }
        }

        $stats = self::plain($text);

        File::write($file, json_encode(array(
            'expire' => time() + 180 * 86400,
            'chars'  => $stats['chars'],
        ), JSON_UNESCAPED_UNICODE));

        self::gc($dir);

        return $stats;
    }

    /**
     * 现算：Markdown 渲染后交给 Text::stats
     *
     * @param string $text
     * @return array{chars:int,minutes:int}
     */
    public static function plain(string $text): array
    {
        if (trim($text) === '') {
            return array('chars' => 0, 'minutes' => 1);
        }

        return Text::stats(\Utils\Markdown::convert($text));
    }

    /**
     * 字数缓存子目录
     *
     * @return string 不可用时为空串
     */
    public static function dir(): string
    {
        if (self::$dir !== null) {
            return self::$dir;
        }

        return self::$dir = Cache::sub('chars');
    }

    /**
     * 清理：只删过期的，不按数量删
     *
     * @param string $dir
     * @return void
     */
    public static function gc(string $dir): void
    {
        if (mt_rand(1, 50) !== 1 || !is_dir($dir)) {
            return;
        }

        foreach ((array) @glob($dir . DIRECTORY_SEPARATOR . '*.json') as $file) {
            $raw  = @file_get_contents($file);
            $data = is_string($raw) ? json_decode($raw, true) : null;

            if (!is_array($data) || empty($data['expire']) || (int) $data['expire'] < time()) {
                @unlink($file);
            }
        }
    }
}
