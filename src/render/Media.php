<?php
/**
 * zhxsda · render/Media —— 封面、音频、每日一句
 *
 * 只拼片段，不查库；数据由调用方传入。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

use Zhxs\Kernel\Config;
use Zhxs\Kernel\Text;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Media
{
    /**
     * 顶栏每日一句：设置里每行一句，每次刷新随机取一句
     *
     * @return string
     */
    public static function quote(): string
    {
        $raw = trim((string) Config::get('zhxsQuotes', ''));

        if ($raw === '') {
            return '';
        }

        /* 后台存的老数据把分隔写成字面的 \r\n，不是真换行，先还原 */
        $lines = [];

        foreach (preg_split('/\n/', Text::lines($raw)) as $line) {
            $line = trim($line);

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        if (!$lines) {
            return '';
        }

        return $lines[random_int(0, count($lines) - 1)];
    }

    /**
     * 播放列表：设置里每行「歌名|音频地址」
     *
     * @return array<int,array{name:string,src:string}>
     */
    public static function playlist(): array
    {
        static $memo = null;

        if ($memo !== null) {
            return $memo;
        }

        $list = [];

        foreach (preg_split('/\n/', Text::lines((string) Config::get('zhxsPlaylist', ''))) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $pos  = strpos($line, '|');
            $name = '';
            $src  = '';

            if ($pos === false) {
                $src = $line;
            } else {
                $name = trim(substr($line, 0, $pos));
                $src  = trim(substr($line, $pos + 1));
            }

            if ($src === '') {
                continue;
            }

            if ($name === '') {
                $name = self::audioName($src);
            }

            $list[] = ['name' => $name, 'src' => $src];
        }

        return $memo = $list;
    }

    /**
     * 从音频地址推歌名：取文件名、去掉扩展名，URL 编码的中文还原
     *
     * @param string $src
     * @return string
     */
    public static function audioName(string $src): string
    {
        $path = parse_url($src, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            return _t('未命名');
        }

        $stem = preg_replace('/\.(mp3|wav|ogg|m4a|aac|flac)$/i', '', basename($path));
        $stem = trim(urldecode((string) $stem));

        return $stem !== '' ? $stem : _t('未命名');
    }

    /**
     * 主地址与备用地址
     *
     * 主地址：自定义字段 cover；没填就取正文第一张图。
     * 备用：正文第一张图，供 onerror 换图用。
     * 两者相同、或没有第二张图时，备用为空串。
     *
     * @param \Widget\Base\Contents $content
     * @return array{0:string,1:string}
     */
    public static function coverPair($content): array
    {
        $field  = trim((string) $content->fields->cover);
        $inline = self::firstImage((string) $content->text);

        /* 备用地址固定切到 Pages 图床：B2 整站不可用时，正文首图仍能出图。
           正文里配图仍全部指向 B2，这里只改回退用的那一个地址。 */
        $backup = self::mirrorSwap($inline);

        if ($field !== '' && $backup !== '' && $backup !== $field) {
            return [$field, $backup];
        }

        return [$field !== '' ? $field : $inline, ''];
    }

    /**
     * 按主题设置里的「封面兜底换域」改写地址
     *
     * 设置格式：一行一条「源|目标」，只写域名，可带 scheme。
     * 例如 B2 图床不可用时切到另一家：
     *     gallery.example.com|cftk.example.com
     * 留空表示不做改写，备用地址一律为空。
     *
     * @param string $url
     * @return string
     */
    private static function mirrorSwap(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        $raw = trim((string) Config::get('zhxsCoverMirror', ''));

        if ($raw === '') {
            return '';
        }

        foreach (preg_split('/\n/', Text::lines($raw)) as $line) {
            $line = trim($line);

            if ($line === '' || strpos($line, '|') === false) {
                continue;
            }

            list($from, $to) = array_map('trim', explode('|', $line, 2));

            $from = preg_replace('#^https?:#i', '', $from);
            $to   = preg_replace('#^https?:#i', '', $to);

            if ($from === '' || $to === '') {
                continue;
            }

            $url = str_ireplace('//' . ltrim((string) $from, '/'), '//' . ltrim((string) $to, '/'), $url);
        }

        return $url;
    }

    /**
     * 备用地址属性：只靠 HTML 属性 + 内联 onerror，不挂外置脚本
     *
     * @param array $pair
     * @return string
     */
    public static function coverFallbackAttr(array $pair): string
    {
        $fallback = trim((string) ($pair[1] ?? ''));

        if ($fallback === '' || $fallback === (string) $pair[0]) {
            return '';
        }

        return ' data-cover-fallback="' . htmlspecialchars($fallback) . '"';
    }

    /**
     * 文章页/独立页封面的 onerror：换备用，没有备用就藏掉破图
     *
     * @return string
     */
    public static function coverOnerror(): string
    {
        return "this.onerror=null;var f=this.getAttribute('data-cover-fallback');"
            . "if(f){this.src=f;}else{this.style.visibility='hidden';}";
    }

    /**
     * 列表条目封面专用的 onerror：换备用；都没有就降级成序号占位
     *
     * @return string
     */
    public static function coverOnerrorList(): string
    {
        return "var f=this.getAttribute('data-cover-fallback');"
            . "if(f){this.setAttribute('data-cover-fallback','');this.src=f;return;}"
            . "this.onerror=null;this.style.display='none';"
            . "var n=this.nextElementSibling;if(n){n.style.display='';}"
            . "if(this.parentNode){this.parentNode.classList.add('is-index');}";
    }

    /**
     * 判断一个字符串是不是「像图片地址」
     *
     * 正文里贴代码示例时会出现 `<img src="图片地址">` 这种占位文字，
     * 直接当封面会破图，所以要先过这一道。
     *
     * @param string $src
     * @return bool
     */
    public static function isImageUrl(string $src): bool
    {
        $src = trim($src);

        if ($src === '' || strlen($src) < 4) {
            return false;
        }

        if (preg_match('/[\s<>"\']/u', $src)) {
            return false;
        }

        if (preg_match('/[\x{4e00}-\x{9fa5}]/u', $src)) {
            return false;
        }

        if (preg_match('#^(https?:)?//#i', $src)) {
            return true;
        }

        if (preg_match('#^data:image/#i', $src)) {
            return true;
        }

        if (preg_match('#^(/|\./|\.\./)?\S+\.(jpg|jpeg|png|gif|webp|avif|bmp|svg)(\?|\#|$)#i', $src)) {
            return true;
        }

        return false;
    }

    /**
     * 从正文里扒第一张图
     *
     * 本站正文用引用式写法 `![说明][1]`，地址在文末 `[1]: https://…`，
     * 所以行内、引用、直接贴 <img> 三种都要认，站内相对路径也认。
     *
     * @param string $text
     * @return string 找不到返回空串
     */
    public static function firstImage(string $text): string
    {
        if (preg_match_all('/<img\s[^>]*src\s*=\s*["\']([^"\']+)["\']/iu', $text, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $m) {
                if (self::isImageUrl($m[1])) {
                    return trim($m[1]);
                }
            }
        }

        if (preg_match_all('/!\[[^\]]*\]\(\s*(?:<([^>]+)>|([^)\s]+))\s*(?:["\'][^"\']*["\'])?\)/u', $text, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $m) {
                $src = isset($m[1]) && $m[1] !== '' ? trim($m[1]) : trim((string) ($m[2] ?? ''));

                if (self::isImageUrl($src)) {
                    return $src;
                }
            }
        }

        $defs = [];

        if (preg_match_all('/^\s*\[([^\]]+)\]:\s*([^\s]+)/mu', $text, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $d) {
                $defs[strtolower(trim($d[1]))] = rtrim($d[2]);
            }
        }

        if (!$defs) {
            return '';
        }

        if (preg_match_all('/!\[([^\]]*)\]\[([^\]]*)\]/u', $text, $rr, PREG_SET_ORDER)) {
            foreach ($rr as $r) {
                $key = strtolower(trim($r[2]));

                if ($key === '') {
                    $key = strtolower(trim($r[1]));
                }

                if ($key !== '' && isset($defs[$key]) && self::isImageUrl($defs[$key])) {
                    return $defs[$key];
                }
            }
        }

        /* 没有 ![…][id] 引用时不能随便拿第一条定义顶替：
           文末定义可能指向 PDF、压缩包，当成封面会直接破图 */
        return '';
    }
}
