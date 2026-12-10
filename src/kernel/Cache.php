<?php
/**
 * zhxsda · kernel/Cache —— 文件缓存
 *
 * 所有缓存落在系统临时目录，按站点根目录 md5 分家，同机两站不串读。
 * 目录不可写时统一返回空串：调用方据此彻底跳过外网请求，
 * 而不是每页挂在那里等超时。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Cache
{
    /** 缓存根目录，null 表示尚未探测 */
    private static ?string $dir = null;

    /** 子目录缓存（chars 等） */
    private static array $sub = [];

    /**
     * 缓存根目录
     *
     * @return string 不可用时为空串
     */
    public static function dir(): string
    {
        if (self::$dir !== null) {
            return self::$dir;
        }

        $root = __TYPECHO_ROOT_DIR__;
        $base = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR
            . 'zhxs-cache-' . substr(md5($root), 0, 8);

        if (!is_dir($base) && !@mkdir($base, 0755, true) && !is_dir($base)) {
            return self::$dir = '';
        }

        return self::$dir = is_writable($base) ? $base : '';
    }

    /**
     * 子目录（不存在则建）
     *
     * @param string $name
     * @return string 不可用时为空串
     */
    public static function sub(string $name): string
    {
        if (isset(self::$sub[$name])) {
            return self::$sub[$name];
        }

        $base = self::dir();

        if ($base === '') {
            return self::$sub[$name] = '';
        }

        $sub = $base . DIRECTORY_SEPARATOR . $name;

        if (!is_dir($sub) && !@mkdir($sub, 0755, true) && !is_dir($sub)) {
            return self::$sub[$name] = '';
        }

        return self::$sub[$name] = is_writable($sub) ? $sub : '';
    }

    /**
     * 缓存文件路径
     *
     * @param string $key
     * @return string
     */
    public static function path(string $key): string
    {
        $dir = self::dir();

        return $dir === '' ? '' : $dir . DIRECTORY_SEPARATOR . md5('zhxs-' . $key) . '.json';
    }

    /**
     * 读缓存
     *
     * @param string $key
     * @return mixed|null
     */
    public static function get(string $key)
    {
        if (self::dir() === '') {
            return null;
        }

        $file = self::path($key);

        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);

        if (!is_string($raw)) {
            return null;
        }

        $data = json_decode($raw, true);

        if (!is_array($data) || !isset($data['expire']) || $data['expire'] < time()) {
            return null;
        }

        return $data['value'] ?? null;
    }

    /**
     * 写缓存
     *
     * 走 File::write 的临时文件 + rename：读者要么看到旧的、要么看到新的，
     * 不会读到写了一半的 JSON（LOCK_EX 只管写入方互斥，管不了不加锁的读者）。
     *
     * @param string $key
     * @param mixed  $value
     * @param int    $ttl 秒
     * @return void
     */
    public static function set(string $key, $value, int $ttl = 1800): void
    {
        $dir = self::dir();

        if ($dir === '') {
            return;
        }

        File::write(self::path($key), (string) json_encode([
            'expire' => time() + $ttl,
            'value'  => $value,
        ], JSON_UNESCAPED_UNICODE));

        self::gc($dir);
    }

    /**
     * 顺手清理过期缓存
     *
     * 按小概率扫一次目录，删掉过期与损坏的，不整目录清空——
     * 整清会让全部访客同时回源。文件数超上限时按最久未更新的
     * 删到 300 条。
     *
     * @param string $dir
     * @return void
     */
    public static function gc(string $dir): void
    {
        if (mt_rand(1, 40) !== 1 || !is_dir($dir)) {
            return;
        }

        $files = @glob($dir . DIRECTORY_SEPARATOR . '*.json');

        if (!is_array($files)) {
            return;
        }

        $now   = time();
        $alive = [];

        foreach ($files as $file) {
            $raw  = @file_get_contents($file);
            $data = is_string($raw) ? json_decode($raw, true) : null;

            if (!is_array($data) || !isset($data['expire']) || (int) $data['expire'] < $now) {
                @unlink($file);
                continue;
            }

            $alive[] = [$file, (int) @filemtime($file)];
        }

        if (count($alive) > 400) {
            usort($alive, static function ($a, $b) {
                return $a[1] === $b[1] ? 0 : ($a[1] < $b[1] ? -1 : 1);
            });

            $drop = count($alive) - 300;

            for ($i = 0; $i < $drop; $i++) {
                @unlink($alive[$i][0]);
            }
        }
    }
}
