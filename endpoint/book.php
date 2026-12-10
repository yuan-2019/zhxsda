<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * zhxsda · endpoint/book
 *
 * 首页翻书数据：?zhxs_book=1 返回一段 JS 赋值（window.__zhxsBook = {...}），
 * 不渲染页面。数据与 index.php 里 Shelf::data() 同源，只是不再内联进 HTML。
 *
 * 缓存口径：地址带 v=数据哈希，数据一变地址就变，所以这里可以给长缓存；
 * 同时发 ETag，浏览器回访时走 304，省一次 30 KB 传输。
 *
 * @package zhxsda
 */

if (isset($_GET['zhxs_book'])) {
    $zhxsBkData = \Zhxs\Render\Shelf::data();
    $zhxsBkJson = json_encode(
        array('b' => $zhxsBkData['books']['by'], 'o' => $zhxsBkData['books']['order']),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    if (!is_string($zhxsBkJson)) {
        $zhxsBkJson = '{}';
    }

    $zhxsBkBody = 'window.__zhxsBook=' . $zhxsBkJson . ';';
    $zhxsBkTag  = '"' . substr(md5($zhxsBkBody), 0, 20) . '"';

    header('Content-Type: application/javascript; charset=UTF-8');
    header('Cache-Control: public, max-age=2592000');
    header('ETag: ' . $zhxsBkTag);
    /* 不写 Content-Length：nginx 可能再压一次，长度由响应链自己算 */

    $zhxsBkIn = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) : '';

    if ($zhxsBkIn !== '' && $zhxsBkIn === $zhxsBkTag) {
        /* 不能只写 http_response_code(304)：Typecho 引导时开了两层输出缓冲，
           缓冲被 flush 时状态会被写回 200，实测响应仍是 200（PHP 自报已是 304）。
           先清掉缓冲再显式发状态行才有效。 */
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('HTTP/1.1 304 Not Modified');
        exit;
    }

    echo $zhxsBkBody;
    exit;
}
