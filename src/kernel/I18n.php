<?php
/**
 * zhxsda · kernel/I18n —— 界面文案
 *
 * 前端脚本要用到的固定文案集中在这里，由页脚一次性注入 window.ZHXSP_I18N。
 * 文案跟着站点语言走，JS 里不写死中文。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class I18n
{
    /**
     * 前端文案表
     *
     * 模板侧的文字走 _e() / _t()（Typecho 的翻译层），这里只管「JS 运行时
     * 才拼出来」的那部分：脚本不能读 PHP 的翻译结果，所以由页脚一次性注入。
     * 新增文案加在这里，脚本侧用 ui('键', '中文兜底') 取。
     *
     * @return array
     */
    public static function table(): array
    {
        return array(
            'copy'     => _t('复制链接'),
            'copied'   => _t('已复制'),
            'collapse' => _t('收起'),
            'scheme'   => array(
                'auto'  => _t('跟随系统，点一下变亮色'),
                'light' => _t('亮色，点一下变暗色'),
                'dark'  => _t('暗色，点一下回到跟随系统'),
            ),
            /* 书架翻书（assets/shelf.js） */
            'shelfBack'   => _t('放回'),
            'shelfPrev'   => _t('上一篇'),
            'shelfNext'   => _t('下一篇'),
            'shelfWords'  => _t('字'),
            'shelfAbout'  => _t('约'),
            'shelfMin'    => _t('分钟'),
            'shelfUnit'   => _t('篇'),
            'shelfNow'    => _t('今'),
            'shelfFirst'  => _t('已是首册'),
            'shelfLast'   => _t('已是末册'),
            /* 走廊页翻书（assets/corridor.js） */
            'corAbout'    => _t('关于'),
            'corYearMem'  => _t('年的回忆'),
        );
    }

    /**
     * 注入用的 JSON 串
     *
     * @return string
     */
    public static function json(): string
    {
        /* HEX_* 这几个旗标把 < > & ' " 全转成 \uXXXX：这段 JSON 直接落在
           <script> 里，文案由后台/翻译文件来，不转义就有闭合标签的风险 */
        return json_encode(self::table(), JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
