<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * zhxsda · endpoint/title
 *
 * 后台回显书名：?zhxs_title=<cid> 返回纯文本，不渲染页面。
 *
 * @package zhxsda
 */

if (isset($_GET['zhxs_title'])) {
    $zhxsTc = (int) $_GET['zhxs_title'];
    $zhxsTt = '';

    if ($zhxsTc > 0) {
        try {
            $zhxsTd = \Typecho\Db::get();
            $zhxsTr = $zhxsTd->fetchRow($zhxsTd->select('title')->from('table.contents')
                ->where('cid = ?', $zhxsTc)
                ->where('status = ?', 'publish')
                ->limit(1));

            if ($zhxsTr) {
                $zhxsTt = (string) $zhxsTr['title'];
            }
        } catch (\Exception $zhxsE) {
            $zhxsTt = '';
        }
    }

    header('Content-Type: text/plain; charset=UTF-8');
    echo $zhxsTt;
    exit;
}
