<?php
/**
 * zhxsda · view/Single —— 文章页与独立页共用的正文准备
 *
 * 正文必须先抓成字符串（要补标题 id、去重复标题、给表格套滚动壳），
 * 直接 content() 出去就没机会处理。两套模板共用这一处，避免改一处漏一处。
 *
 * @package zhxsda
 */

namespace Zhxs\View;

use Zhxs\Kernel\Text;
use Zhxs\Render\Media;
use Zhxs\Render\Toc;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Single
{
    /**
     * 一次备齐正文、目录、封面、字数
     *
     * @param \Widget\Archive $w
     * @return array{body:string,toc:array,hasToc:bool,pair:array,cover:string,stats:array,dropcap:bool}
     */
    public static function prepare($w): array
    {
        ob_start();
        $w->content();
        $body = (string) ob_get_clean();

        [$body, $toc] = Toc::prepare($body, (string) $w->title);

        /* 正文配图：地址编码、补尺寸、外包原图链接（图片站要能点开看大图） */
        $body = Media::contentImages($body);

        $pair = Media::coverPair($w);

        return [
            'body'    => $body,
            'toc'     => $toc,
            'hasToc'  => count($toc) >= 2,
            'pair'    => $pair,
            'cover'   => $pair[0],
            'stats'   => \Zhxs\Kernel\Text::stats($body),
            /* 首字下沉只在正文第一块就是段落时启用：很多条目开头是提示框或表格，
               这时下沉会掉在文中，看着像错版 */
            'dropcap' => (bool) preg_match('/^<p[\s>]/i', ltrim($body)),
        ];
    }

    /**
     * 页眉章名：文章所属的最后一个分类（父在前子在后，最后一个最具体）
     *
     * @param \Widget\Archive $w
     * @param string          $fallback 没有分类时的退路，通常是站名
     * @return string
     */
    public static function chapter($w, string $fallback = ''): string
    {
        $name = '';

        foreach ((array) $w->categories as $cat) {
            if (isset($cat['name']) && $cat['name'] !== '') {
                $name = (string) $cat['name'];
            }
        }

        return $name !== '' ? $name : $fallback;
    }

    /**
     * 目录列表：带锚点，h1 加 is-h1 标记
     *
     * @param array $toc
     * @return void
     */
    public static function tocList(array $toc): void
    {
        ?><ol class="zhxs-toc-list">
        <?php foreach ($toc as $item): ?>
            <li class="zhxs-toc-item<?php echo $item['level'] === 1 ? ' is-h1' : ''; ?>">
                <a href="#<?php echo htmlspecialchars($item['id']); ?>"><?php echo htmlspecialchars($item['text']); ?></a>
            </li>
        <?php endforeach; ?>
    </ol>
<?php
    }
}
