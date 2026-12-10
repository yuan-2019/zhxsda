<?php
/**
 * zhxsda · kernel/File —— 原子写
 *
 * 先写同目录临时文件再 rename：同一篇被并发请求时直接写会留下半截 JSON，
 * 解不出来虽无害，但能避免就避免。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class File
{
    /**
     * 原子写
     *
     * @param string $file 目标路径
     * @param string $data 内容
     * @return bool
     */
    public static function write(string $file, string $data): bool
    {
        $tmp = $file . '.' . getmypid() . '.tmp';

        if (@file_put_contents($tmp, $data) === false) {
            return false;
        }

        if (!@rename($tmp, $file)) {
            @unlink($tmp);

            return false;
        }

        return true;
    }
}
