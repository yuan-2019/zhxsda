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

    /* 只有后台里登着管理员时才回密码文章的标题：这个口子对游客是公开的，
       不然任何 cid 都能被问出受保护文章的真实标题。
       第二个参数必须给 true：游客时 pass() 默认会 redirect 到首页并 exit，
       异常接不住，公开标题这条分支就永远走不到 */
    $zhxsAdmin = false;

    try {
        $zhxsAdmin = \Widget\User::alloc()->pass('administrator', true);
    } catch (\Throwable $zhxsE) {
        $zhxsAdmin = false;
    }

    if ($zhxsTc > 0) {
        try {
            $zhxsTd  = \Typecho\Db::get();
            $zhxsSel = $zhxsTd->select('title')->from('table.contents')
                ->where('cid = ?', $zhxsTc)
                ->where('status = ?', 'publish')
                ->limit(1);

            if (!$zhxsAdmin) {
                $zhxsSel->where('password IS NULL OR password = ?', '');
            }

            $zhxsTr = $zhxsTd->fetchRow($zhxsSel);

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
