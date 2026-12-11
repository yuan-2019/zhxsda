<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * zhxsda · 主题引导
 *
 * 全站只剩一个代码来源：src/ 下的命名空间类。
 * 这里只做五件事——定版本、挂自动加载、接两个框架钩子、分发端点。
 *
 * @package zhxsda
 */

define('ZHXS_VERSION', 'beta0.2');
define('ZHXS_ROOT', __DIR__);

/* Zhxs\Kernel\Config → src/kernel/Config.php */
require_once ZHXS_ROOT . '/bootstrap/autoload.php';

/* 框架回调：Typecho 1.3 只认全局函数名，这两处是唯一允许存在的全局函数 */
require_once ZHXS_ROOT . '/admin/settings.php';


/* 端点按需装载：只在前台、只对 GET/HEAD 生效。
   后台页面（含 /admin/ 的写操作表单）也加载主题的 functions.php，
   不加这层判断，后台表单提交时只要 URL 上带同名参数就会走进端点、直接 exit。
   没带参数就一个字节都不执行。 */
if (!defined('__TYPECHO_ADMIN__')
    && isset($_SERVER['REQUEST_METHOD'])
    && in_array(strtoupper((string) $_SERVER['REQUEST_METHOD']), array('GET', 'HEAD'), true)) {
    if (isset($_GET['zhxs_title'])) {
        require ZHXS_ROOT . '/endpoint/title.php';
    }

    if (isset($_GET['zhxs_book'])) {
        require ZHXS_ROOT . '/endpoint/book.php';
    }
}

/**
 * 评论列表回调：Typecho 1.3 硬编码按这个函数名找回调
 *
 * Widget\Comments\Archive::threadedCommentsCallback() 里写死的是
 * function_exists('threadedComments')，listComments() 也没有 callback 选项，
 * 所以这个名字必须存在——少了它不会报错，只会静默回退成框架默认的
 * comment-body / comment-author / gravatar 结构，主题样式全部失配。
 *
 * 逻辑仍在 src/render/Comment.php，这里只做转发。
 *
 * @param \Widget\Comments\Archive $comments 当前评论
 * @param \Typecho\Config          $options  单条评论选项
 * @return void
 */
function threadedComments($comments, $options)
{
    \Zhxs\Render\Comment::item($comments, $options);
}

/**
 * 主题初始化：Typecho 在渲染模板前调用一次
 *
 * 两处兜底，都不覆盖后台设置：
 *
 *   1. 后台「每页文章数」为主口径，只在取到明显异常的值（<1 会让 SQL
 *      LIMIT 0 返回空页，>100 会让列表翻很久）时回落到 12。
 *   2. 目录页 ?dir=1 是整站条目清单，不是阅读流，一页 60 条更合用。
 *
 * @param \Widget\Archive $archive 当前归档对象
 * @return void
 */
function themeInit($archive)
{
    $per = (int) $archive->parameter->pageSize;

    if ($per < 1 || $per > 100) {
        $archive->parameter->pageSize = 12;
    }

    if ('1' === (string) $archive->request->get('dir', '')) {
        $archive->parameter->pageSize = 60;
    }
}
