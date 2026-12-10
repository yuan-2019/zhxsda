<?php
/**
 * 顶栏定位块的异步端点：页面渲染完之后由前端取一次
 *
 * 返回 {level, ip, city, text, temp}，level 取 weather / place / ip / none。
 * 层级按可得性往上取：天气 > 地理 > IP > 空。
 *
 * 只读不写库，结果落在主题自己的文件缓存里。
 * 不接受任何来自 URL 的参数（IP 一律从本次请求取），所以不能被当成查询代理用。
 *
 * @package zhxs
 */

/* 独立于 Typecho 模板上下文运行：直接吃站点 config，不需要完整渲染流程 */
$zhxsRoot = __DIR__;

for ($zhxsUp = 0; $zhxsUp < 5; $zhxsUp++) {
    $zhxsRoot = dirname($zhxsRoot);

    if (is_file($zhxsRoot . '/config.inc.php')) {
        break;
    }
}

if (!is_file($zhxsRoot . '/config.inc.php')) {
    http_response_code(404);
    exit;
}

require_once $zhxsRoot . '/config.inc.php';

if (!defined('__TYPECHO_ROOT_DIR__')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/functions.php';

$zhxsMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($zhxsMethod !== 'GET' && $zhxsMethod !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex');

echo json_encode(\Zhxs\Data\Place::json(), JSON_UNESCAPED_UNICODE);
