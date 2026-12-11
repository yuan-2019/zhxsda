<?php
/**
 * zhxsda · kernel/Text —— 纯文本工具
 *
 * 书脊竖排、标题清洗、字数统计、摘要压缩、多行设置归一。
 * 全部是纯函数：输入字符串，输出字符串或数组，不查库、不写文件。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Text
{
    /**
     * 竖排书脊文字：逐字拆成 <b>
     *
     * writing-mode 下 flex 居中在部分浏览器不可靠，块级逐字排才居得正。
     *
     * @param string $s
     * @return string 已转义的 <b> 串
     */
    public static function vtext(string $s): string
    {
        $s = trim($s);

        if ($s === '') {
            return '';
        }

        $out = '';

        foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            if (preg_match('/^[\s\x{00A0}\x{3000}]+$/u', $ch)) {
                continue;
            }

            $out .= '<b>' . htmlspecialchars($ch, ENT_QUOTES, 'UTF-8') . '</b>';
        }

        return $out;
    }

    /**
     * 书脊文字：取标题，清掉出版式后缀再截断
     *
     * 顺序：去括号（全/半角/方头）→ 去书名号 → 去空白
     * → 取冒号破折号前的主标题 → 截断加省略号
     *
     * @param string $title
     * @param int    $max
     * @return string
     */
    public static function spineTitle(string $title, int $max = 9): string
    {
        $raw = trim($title);

        $t = preg_replace('/（[^）]*）|\([^)]*\)|【[^】]*】|\[[^\]]*\]/u', '', $raw);
        $t = str_replace(array('《', '》', '〈', '〉', '「', '」'), '', (string) $t);
        $t = preg_replace('/[\s\x{00A0}\x{3000}]+/u', '', $t);
        $t = preg_replace('/[：:—–].*$/u', '', (string) $t);
        $t = trim((string) $t);

        if ($t === '') {
            $t = preg_replace('/[\s\x{00A0}\x{3000}]+/u', '', $raw);
        }

        if (mb_strlen($t, 'UTF-8') > $max) {
            $t = mb_substr($t, 0, $max, 'UTF-8') . '…';
        }

        return $t;
    }

    /**
     * 阅读速度（字/分钟）：留空或非法值退回 400
     *
     * @return int
     */
    public static function readSpeed(): int
    {
        $speed = (int) trim((string) Config::get('zhxsReadSpeed', '400'));

        return $speed > 0 ? $speed : 400;
    }

    /**
     * 列表摘要字数：留空或非法值退回 110
     *
     * @return int
     */
    public static function excerptLen(): int
    {
        $len = (int) trim((string) Config::get('zhxsExcerptLen', '110'));

        return $len > 0 ? $len : 110;
    }

    /**
     * 正文字数与预计阅读时间
     *
     * 中文按字计，连续英文／数字按词计（每词折两个字），不足一分钟按一分钟。
     *
     * @param string $html
     * @return array{chars:int,minutes:int}
     */
    public static function stats(string $html): array
    {
        $text  = preg_replace('#\s+#u', ' ', strip_tags($html));
        $han   = (int) preg_match_all('#[\x{4e00}-\x{9fa5}]#u', (string) $text, $m1);
        $latin = (int) preg_match_all('#[A-Za-z0-9]+#u', (string) $text, $m2);
        $chars   = $han + $latin * 2;
        $minutes = self::minutes($chars);

        return array('chars' => $chars, 'minutes' => $minutes);
    }

    /**
     * 字数 → 阅读时间（分钟）
     *
     * 单独抽出来：字数可以缓存，分钟数不能——阅读速度是设置项，
     * 改了速度之后缓存里的旧分钟数就成了错数。
     *
     * @param int $chars
     * @return int
     */
    public static function minutes(int $chars): int
    {
        return max(1, (int) ceil($chars / self::readSpeed()));
    }

    /**
     * 把 Markdown 正文压成纯文本摘要
     *
     * 去标题井号、图片、链接、表格行、引用符号；作者手写的「摘要：…」
     * 优先当摘要，只认正文最前 300 字内单独成行的那种写法。
     * 资料类文章（标题 + 表格）会被规则删空，先用首个标题或首行表格兜底。
     *
     * @param string $text
     * @param int    $length
     * @return string
     */
    public static function summary(string $text, int $length = 110): string
    {
        $t = $text;

        $manualBrief = '';
        $head        = mb_substr($t, 0, 300, 'UTF-8');

        foreach (preg_split('/\r\n|\r|\n/', $head) as $line) {
            $line = trim($line);

            if ($line === '' || strpos($line, '<!--') === 0) {
                continue;
            }

            if (preg_match('/^[#>*\-\s]*摘要[:：]\s*(.+)$/u', $line, $mb)) {
                $manualBrief = trim($mb[1]);
                break;
            }

            /* 标题行不算正文，继续往下找；碰到真正的正文行才收手——
               以前这里无条件 break，文章只要开头有个 # 标题，「摘要：」就永远读不到 */
            if (!preg_match('/^#{1,6}\s/u', $line)) {
                break;
            }
        }

        $t = preg_replace('/<!--.*?-->/s', '', $t);

        $fallbackHead = '';
        $fallbackRow  = '';
        $scan         = mb_substr($t, 0, 1200, 'UTF-8');

        foreach (preg_split('/\r\n|\r|\n/', $scan) as $line) {
            $line = trim($line);

            if ($line === '' || strpos($line, '<!--') === 0) {
                continue;
            }

            if ($fallbackHead === '' && preg_match('/^\s{0,3}#{1,6}\s+(.+)$/u', $line, $mh)) {
                $fallbackHead = trim(preg_replace('/\s+#+\s*$/u', '', $mh[1]));
            }

            if ($fallbackRow === '' && substr_count($line, '|') >= 2 && !preg_match('/^[\s|:\-]+$/u', $line)) {
                $cells = array_values(array_filter(array_map('trim', explode('|', trim($line, '|'))), static function ($cell) {
                    return $cell !== '' && !preg_match('/^:?-{2,}:?$/u', $cell);
                }));

                if (count($cells) >= 2) {
                    $fallbackRow = mb_substr(implode('、', array_slice($cells, 0, 3)), 0, 60, 'UTF-8');
                }
            }

            if ($fallbackHead !== '' && $fallbackRow !== '') {
                break;
            }
        }

        $t = preg_replace('/^\s*\[[^\]]+\]:\s*(https?:)?\/\/\S+\s*$/mu', '', $t);
        $t = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', '', $t);
        $t = preg_replace('/!\[[^\]]*\]\[[^\]]*\]/u', '', $t);
        $t = preg_replace('/\[[^\]]*\]\[\d+\]/u', '', $t);
        $t = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $t);
        $t = preg_replace('/^\s{0,3}#{1,6}\s+.*$/mu', '', $t);
        $t = preg_replace('/^\s*[^\n|]*\|[^\n]*\|[^\n]*$/mu', '', $t);
        $t = preg_replace('/^\s{0,3}[>]\s*/mu', '', $t);
        $t = preg_replace('/^[=\-]{3,}\s*$/mu', '', $t);
        $t = strip_tags($t);
        $t = str_replace(['*', '`', '~', '[', ']', '|'], '', $t);
        $t = preg_replace('/\s+/u', ' ', $t);
        $t = trim($t);

        if ($t === '') {
            $t = $fallbackHead !== '' ? $fallbackHead : $fallbackRow;
        }

        if ($t === '') {
            return '';
        }

        if ($manualBrief !== '') {
            $t = $manualBrief;
        }

        if (mb_strlen($t, 'UTF-8') > $length) {
            return mb_substr($t, 0, $length, 'UTF-8') . '…';
        }

        return $t;
    }

    /**
     * 多行设置项归一
     *
     * 后台多行输入经 JSON 存储后，换行常变成字面量 \r\n（反斜杠 + 字母），
     * 直接按真实换行拆分会把整串当成一行。这里先把字面量还原，再统一 LF。
     *
     * @param string $raw 原始设置值
     * @return string 以 \n 分行的文本
     */
    public static function lines(string $raw): string
    {
        $raw = str_replace(array('\r\n', '\r', '\n'), "\n", $raw);

        return str_replace(array("\r\n", "\r"), "\n", $raw);
    }
    /**
     * HTML 文本节点 / 属性值转义
     *
     * Typecho 的 Contents::title() / archiveTitle() 都是原样输出：标题里只要有一个
     * `<b>` 就会变成真标签、把后面的版面顶开，一个引号还会截断 <meta content="…">。
     * 标题由站主自己写，威胁不高，但输出侧该转就转。
     *
     * @param mixed $value 任意可转字符串的值
     * @return string
     */
    public static function escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * 转义但保留已有实体
     *
     * 核心 header() 输出的 <link title="…"> 里混着 `&raquo;` 这类旧实体。
     * 直接用 escape() 会把 & 再转一次、实体解析成字符，等于给每个页面都
     * 制造一处无意义改动。这里只处理裸的 & < > "，已成立的实体原样保留。
     *
     * @param string $html 待转义的 HTML 片段
     * @return string
     */
    public static function escapeKeepEntities(string $html): string
    {
        $html = (string) preg_replace('/&(?!#\d{1,7};|#[xX][0-9a-fA-F]{1,6};|[a-zA-Z][a-zA-Z0-9]{0,31};)/', '&amp;', $html);

        return str_replace(['<', '>', '"'], ['&lt;', '&gt;', '&quot;'], $html);
    }
}