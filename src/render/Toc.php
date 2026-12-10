<?php
/**
 * zhxsda · render/Toc —— 正文预处理与目录
 *
 * 三件事：去掉与标题重复的首个 h1、给表格套横向滚动壳、抽取 h1/h2 目录。
 * 必须在「正文已经渲染成 HTML」之后做，post.php 与 page.php 共用这一处。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Toc
{
    /**
     * 正文预处理
     *
     * @param string $html  渲染后的正文
     * @param string $title 文章/页面标题
     * @return array{0:string,1:array} [处理后的 HTML, 目录条目]
     */
    public static function prepare(string $html, string $title): array
    {
        $plain = trim(preg_replace('#\s+#u', ' ', strip_tags(preg_replace('#\s+#u', ' ', $title))));

        /* 正文以 "# 标题" 开头时，Markdown 会把它渲染成 <h1>，
           而模板本身已经输出过一次 <h1>，同一页就会出现两遍同名标题。
           只处理正文最开头的这一个，正文中间重复出现不动 */
        if ($plain !== '' && preg_match('#^((?:\s|<!--.*?-->)*)<h1[^>]*>(.*?)</h1>#is', $html, $m, PREG_OFFSET_CAPTURE)) {
            $inner = trim(preg_replace('#\s+#u', ' ', strip_tags($m[2][0])));

            if ($inner === $plain) {
                $html = substr_replace($html, '', $m[1][1], strlen($m[0][0]) - strlen($m[1][0]));
            }
        }

        /* 宽表格在窄屏放不下：套一层可横向滚动的壳，避免右列被裁掉 */
        $html = preg_replace('#<table\b[^>]*>.*?</table>#is', '<div class="zhxs-table-scroll">$0</div>', $html);

        return self::headings($html);
    }

    /**
     * 从渲染后的正文里抓 h1/h2 生成目录，并给没 id 的标题补 id
     *
     * 只吃 h1/h2：长文动辄几十个 h3/h4，三级全进目录就变成一堵墙。
     * h1 只补 id、不进目录，因为正文里的 h1 通常是文章标题本身。
     *
     * @param string $html
     * @return array{0:string,1:array}
     */
    public static function headings(string $html): array
    {
        $items = [];
        $n     = 0;

        $html = preg_replace_callback(
            /* 属性里可能带 ">"（比如 title="a>b"），所以不能简单写 [^>]*，
               要把成对的引号整段吃掉再继续匹配 */
            '#<h([12])((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>(.*?)</h\1>#is',
            static function ($m) use (&$items, &$n) {
                $n++;
                $text = trim(preg_replace('#\s+#u', ' ', strip_tags($m[3])));

                if ($text === '') {
                    return $m[0];
                }

                $attrs = $m[2];
                $id    = 'zhxs-h' . $n;

                if (preg_match('#id=("|\')([^"\']*)\1#i', $attrs, $mm) && $mm[2] !== '') {
                    $id = $mm[2];
                } else {
                    $attrs .= ' id="' . $id . '"';
                }

                if ((int) $m[1] > 1) {
                    $items[] = ['id' => $id, 'text' => $text, 'level' => (int) $m[1]];
                }

                return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
            },
            $html
        );

        return [$html, $items];
    }
}
