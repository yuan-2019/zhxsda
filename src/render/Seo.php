<?php
/**
 * zhxsda · head 接管与结构化数据
 *
 * Typecho 的 header() 只给单页 canonical、归档页 description 恒为空，
 * 这里把它的输出接住，按当前路由补上缺的部分；核心已经给过的绝不重复输出。
 *
 * 站点根地址取自核心输出的 og:url —— 那是 Typecho 自己按 options 算的地址；
 * 不用 $_SERVER['HTTP_HOST']，那个可以伪造，拼进 canonical 等于把假地址当正本。
 *
 * @package zhxsda
 */

namespace Zhxs\Render;

class Seo
{
    /**
     * 列表页收集到的条目（供 ItemList 用），一页最多 40 条
     *
     * @var array<int,array{name:string,url:string}>
     */
    private static $items = [];

    /**
     * 接管 <head>：输出核心那份，再补 canonical / description / JSON-LD / theme-color
     *
     * @param \Widget\Archive $archive 当前归档对象，在 header.php 里就是 $this
     */
    public static function head($archive): void
    {
        ob_start();
        $archive->header();
        $core = self::escapeLinkTitles((string) ob_get_clean());

        $hasCanonical = false !== stripos($core, 'rel="canonical"');
        $hasDesc      = false !== stripos($core, 'name="description"');
        $isSearch     = $archive->is('search');
        /* 404 页：状态码已是 404，这里补 noindex 且不给 canonical——
           不存在的地址不该对外声称自己是正本。判定用 404.php 定义的常量：
           模板渲染时 http_response_code() 还没落 404，取不到。 */
        $isMissing = defined('ZHXS_IS_404');
        $siteTitle = self::siteTitle($core);
        $base      = self::base($core, $archive);
        $lines     = [];

        if (!$hasCanonical && !$isSearch && !$isMissing) {
            $canonical = self::canonical($archive, $base);

            if ('' !== $canonical) {
                $lines[] = '<link rel="canonical" href="'
                    . htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') . '" />';
            }
        }

        if (!$hasDesc && !$isMissing) {
            $desc = self::description($archive, $siteTitle);

            if ('' !== $desc) {
                $lines[] = '<meta name="description" content="'
                    . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '" />';
            }
        }

        /* 单页缩略图：分享出去没有图等于白转发。取封面（自定义字段或正文首图），
           相对地址按站点根补全；data URI 不给，那种地址塞进 meta 只会污染整份 head */
        if (!$isMissing && ($archive->is('post') || $archive->is('page'))) {
            $ogImage = self::ogImage($archive, $base);

            if ('' !== $ogImage) {
                $lines[] = '<meta property="og:image" content="'
                    . htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') . '" />';
                $lines[] = '<meta name="twitter:image" content="'
                    . htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') . '" />';
            }
        }

        if ($isSearch || $isMissing) {
            $lines[] = '<meta name="robots" content="noindex, follow" />';
        }

        if ($archive->is('post')) {
            $ld = self::articleJsonld($archive, $siteTitle);

            if ('' !== $ld) {
                $lines[] = '<script type="application/ld+json">' . $ld . '</script>';
            }
        }

        /* 首页补 WebSite（带站内搜索入口）。目录页 ?dir=1 也走 index 模板，
           但它是全站条目清单，不是站点门面，所以不给 WebSite。 */
        if ($archive->is('index') && '1' !== (string) $archive->request->get('dir', '')) {
            $ld = self::websiteJsonld($base, $siteTitle);

            if ('' !== $ld) {
                $lines[] = '<script type="application/ld+json">' . $ld . '</script>';
            }
        }

        /* 深色模式：地址栏/状态栏底色跟着走。auto 给两条带 media 的交给系统；
           锁定亮/暗时只给一条，并同步 color-scheme，让表单控件与滚动条一起切。 */
        $scheme = strtolower(trim((string) \Zhxs\Kernel\Config::get('zhxsScheme', 'auto')));

        if ('dark' === $scheme) {
            $lines[] = '<meta name="theme-color" content="#1b1a18" />';
            $lines[] = '<meta name="color-scheme" content="dark" />';
        } elseif ('light' === $scheme) {
            $lines[] = '<meta name="theme-color" content="#f6f3ec" />';
            $lines[] = '<meta name="color-scheme" content="light" />';
        } else {
            $lines[] = '<meta name="theme-color" content="#f6f3ec" media="(prefers-color-scheme: light)" />';
            $lines[] = '<meta name="theme-color" content="#1b1a18" media="(prefers-color-scheme: dark)" />';
            $lines[] = '<meta name="color-scheme" content="light dark" />';
        }

        echo $core . "\n" . implode("\n", $lines) . "\n";
    }

    /**
     * 单页缩略图：封面（自定义字段 cover 或正文首图），补成绝对地址
     *
     * 相对地址一律按站点根拼，不用请求头里的 Host——那个可以伪造。
     */
    public static function ogImage($archive, string $base): string
    {
        $pair = Media::coverPair($archive);
        $src  = trim((string) ($pair[0] ?? ''));

        if ('' === $src || 0 === stripos($src, 'data:')) {
            return '';
        }

        if (preg_match('#^https?://#i', $src)) {
            return $src;
        }

        return rtrim($base, '/') . '/' . ltrim($src, '/');
    }

    /**
     * 转义 <link title="…"> 里的标题
     *
     * 核心 header() 把文章标题原样塞进 RSS/ATOM 那三条 <link title="…">，
     * 标题里只要有一个 `<b>` 或裸引号就会把属性冲掉。这里只动 title 属性，
     * 且保留 `&raquo;` 之类既有实体（见 Text::escapeKeepEntities()），
     * 保证普通页面与核心输出逐字节一致。
     *
     * @param string $html 核心 header() 的输出
     * @return string
     */
    private static function escapeLinkTitles(string $html): string
    {
        return (string) preg_replace_callback(
            '~(<link\b[^>]*?\btitle=")([^"]*)(")~i',
            static function (array $m): string {
                return $m[1] . \Zhxs\Kernel\Text::escapeKeepEntities($m[2]) . $m[3];
            },
            $html
        );
    }

    /**
     * 站点根地址（协议 + 主机 + 端口），不含路径
     */
    public static function base(string $core, $archive): string
    {
        if (preg_match('#property="og:url" content="([^"]*)"#', $core, $match)) {
            $parts = parse_url(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'));

            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                return $parts['scheme'] . '://' . $parts['host']
                    . (empty($parts['port']) ? '' : ':' . $parts['port']);
            }
        }

        return rtrim((string) $archive->request->getRequestRoot(), '/');
    }

    /**
     * 站点名，取自核心输出的 og:site_name
     */
    public static function siteTitle(string $core): string
    {
        if (preg_match('#property="og:site_name" content="([^"]*)"#', $core, $match)) {
            return trim(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'));
        }

        return '';
    }

    /**
     * 自指 canonical
     *
     * 分页与目录页各自指向自己（第 2 页指第 2 页），不能统一指回第 1 页，
     * 否则第 2 页以后会被判为重复页而不单独收录。
     */
    public static function canonical($archive, string $base): string
    {
        $base = rtrim($base, '/');
        $uri  = (string) $archive->request->getRequestUri();

        if ('' === $uri) {
            return $base . '/';
        }

        $parts = explode('?', $uri, 2);
        $path  = $parts[0];

        /* /index.php 与 /index.php/ 就是首页本尊，统一写成根路径，
           免得 / 与 /index.php 各当一次正本 */
        if ('/index.php' === $path || '/index.php/' === $path) {
            $path = '/';
        }

        $query = isset($parts[1]) ? self::query($parts[1]) : '';

        return $base . $path . ('' === $query ? '' : '?' . $query);
    }

    /**
     * 只保留会影响页面内容、且主题自己生成的查询参数
     *
     * 其余（utm_*、_ 时间戳、随机串）一律丢掉，否则同一页会有无数种 canonical 写法。
     */
    public static function query(string $query): string
    {
        parse_str($query, $params);

        $out = [];

        /* dir/page/mid 是 Typecho 自己的参数；tag/cat/p 是书索引的两条路
           （首页 ?tag=&cat=&p=）。少了后者，标签清单页的 canonical 会退回首页。 */
        foreach (['dir', 'page', 'mid', 'tag', 'cat', 'p'] as $key) {
            if (isset($params[$key]) && '' !== (string) $params[$key]) {
                $out[$key] = (string) $params[$key];
            }
        }

        return http_build_query($out, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * 页面描述：核心只在单页给，这里补首页与各归档页
     */
    public static function description($archive, string $siteTitle): string
    {
        $title = trim($siteTitle);

        if ($archive->is('index')) {
            return $title . ' · 文章归档';
        }

        $at = self::heading((string) ($archive->archiveTitle ?? ''));

        /* 标签、日期这类归档在 Typecho 里没有 archiveTitle，
           补一个人能看懂的类型标签，免得整页描述只剩站点名 */
        if ('' === $at) {
            $labels = [
                'category' => '分类归档',
                'tag'      => '标签归档',
                'date'     => '日期归档',
                'author'   => '作者归档',
            ];

            foreach ($labels as $type => $label) {
                if ($archive->is($type)) {
                    $at = $label;
                    break;
                }
            }
        }

        if ('' === $at) {
            return $title;
        }

        return $at . ('' === $title ? '' : '｜' . $title);
    }

    /**
     * 文章页的 Article 结构化数据
     *
     * 作者名不猜内部属性：把主题已经在用的 $archive->author() 输出抓下来去标签，
     * 结构化数据里的名字就和页面上显示的一定一致。
     *
     * 编码带 JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT：
     * 标题里出现 </script> 会写成 \u003C，不会提前闭合脚本块。
     */
    public static function articleJsonld($archive, string $siteTitle): string
    {
        $title = self::flatten((string) $archive->title);
        $url   = (string) $archive->permalink;

        if ('' === $title || '' === $url) {
            return '';
        }

        ob_start();
        $archive->author();
        $author = self::flatten((string) ob_get_clean());

        if ('' === $author) {
            $author = trim($siteTitle);
        }

        $published = (int) $archive->created;
        $modified  = (int) $archive->modified;
        $plain     = self::flatten((string) $archive->content);

        $data = [
            '@context'         => 'https://schema.org',
            '@type'            => 'Article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'headline'         => mb_substr($title, 0, 110, 'UTF-8'),
            'datePublished'    => \Zhxs\Kernel\Url::iso8601($published),
            'dateModified'     => \Zhxs\Kernel\Url::iso8601($modified > 0 ? $modified : $published),
            'author'           => ['@type' => 'Person', 'name' => $author],
            'publisher'        => ['@type' => 'Organization', 'name' => trim($siteTitle)],
            'description'      => mb_substr($plain, 0, 200, 'UTF-8'),
            'inLanguage'       => 'zh-CN',
        ];

        return self::json($data);
    }

    /**
     * 首页的 WebSite 结构化数据（带站内搜索入口）
     *
     * 搜索地址照顶栏表单来：<站点根>/?s=关键词。rewrite 开关两种情况下都认这条路。
     */
    public static function websiteJsonld(string $base, string $siteTitle): string
    {
        $base = rtrim($base, '/');

        if ('' === $base) {
            return '';
        }

        $name = trim($siteTitle);

        $data = [
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            'name'            => '' !== $name ? $name : $base,
            'url'             => $base . '/',
            'inLanguage'      => 'zh-CN',
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $base . '/?s={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return self::json($data);
    }

    /**
     * 列表页顺手收集条目（供 ItemList 用）
     *
     * 为什么在列表条目里收集、不另查一次库：header 阶段文章游标还没开始遍历，
     * 那时拿不到当页条目；而条目渲染是所有列表页共用的，跟着它走天然覆盖
     * 分类 / 标签 / 搜索 / 日期 / 作者 / 目录页，且不需要任何额外查询。
     */
    public static function collect($title, $url): void
    {
        $title = self::flatten((string) $title);
        $url   = trim((string) $url);

        if ('' === $title || '' === $url) {
            return;
        }

        // 一页最多收 40 条：正常每页远小于这个量，超出的不硬塞
        if (count(self::$items) >= 40) {
            return;
        }

        self::$items[] = ['name' => $title, 'url' => $url];
    }

    /**
     * 当前路由是不是「文章列表」页
     */
    public static function isListRoute($archive): bool
    {
        foreach (['category', 'tag', 'date', 'author'] as $type) {
            if ($archive->is($type)) {
                return true;
            }
        }

        /* 搜索页除了 is('search')，再看一眼请求里的 s——实测 is('search')
           在这套环境下不一定成立，而搜索页地址必然带 ?s=，别的路由不会出现。 */
        if ($archive->is('search') || '' !== (string) $archive->request->get('s', '')) {
            return true;
        }

        // 目录页（?dir=1）走 index 模板，也是一份列表
        return $archive->is('index') && '1' === (string) $archive->request->get('dir', '');
    }

    /**
     * 列表页的 ItemList 结构化数据
     *
     * 返回空串：不是列表页，或这一页渲染了不到两条（一条谈不上「列表」）。
     */
    public static function itemList($archive): string
    {
        if (!self::isListRoute($archive)) {
            return '';
        }

        if (count(self::$items) < 2) {
            return '';
        }

        $elements = [];

        foreach (self::$items as $i => $item) {
            $elements[] = [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'url'      => $item['url'],
                'name'     => $item['name'],
            ];
        }

        $name = self::heading((string) ($archive->archiveTitle ?? ''));

        $data = [
            '@context'        => 'https://schema.org',
            '@type'           => 'ItemList',
            'name'            => '' !== $name ? $name : '文章列表',
            'numberOfItems'   => count($elements),
            'itemListElement' => $elements,
        ];

        return '<script type="application/ld+json">' . self::json($data) . '</script>';
    }

    /**
     * JSON-LD 统一编码：不转义中文与斜杠，转义尖括号与引号
     */
    private static function json(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    /**
     * 去标签、压空白
     */
    private static function flatten(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($html)));
    }

    /**
     * 归档标题类文本：压空白后把 » 换成中点，再去掉首尾的「· 」
     */
    private static function heading(string $html): string
    {
        $text = str_replace('»', '·', self::flatten($html));

        return trim($text, ' ·');
    }
}
