<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * zhxsda · 框架回调
 *
 * Typecho 的主题设置入口是一个写死的全局函数名 themeConfig，
 * 全站只保留这一个全局函数，其余一律在 src/ 的类里。
 *
 * @package zhxsda
 */

/**
 * 主题设置表单：Typecho 在后台「控制台 → 外观」里调用
 *
 * @param \Typecho\Widget\Helper\Form $form
 * @return void
 */
function themeConfig($form)
{
    \Zhxs\Admin\Settings::form($form);
}
