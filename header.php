<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE html>
<?php
/* 夜间模式：这里的设置只是「访客第一次来时的默认值」，读者点顶栏按钮后以他的选择为准。
   auto 时不写属性，交给 style.css 里的 prefers-color-scheme；
   light/dark 时把属性写进 <html>，页面一解析就是最终配色，不会先白后黑。
   data-theme-default 记下后台这个默认值：读者把按钮切回「跟随系统」时要落回它。 */
$zhxsSchemeAttr = \Zhxs\View\Chrome::scheme()['attr'];
?>
<html lang="<?php echo htmlspecialchars((string) \Zhxs\Kernel\Config::get('zhxsLang', 'zh-CN')); ?>"<?php echo $zhxsSchemeAttr; ?>>
<head>
    <meta charset="<?php $this->options->charset(); ?>">
    <?php /* 读者自己的选择存在本机，必须赶在第一次绘制之前套用，否则会先亮一下再变暗 */ ?>
    <script>try{var zs=localStorage.getItem('zhxsScheme'),zt=document.documentElement;if(zs==='light'||zs==='dark'){zt.setAttribute('data-theme',zs);}else if(zs==='auto'){var zd=zt.getAttribute('data-theme-default');if(zd){zt.setAttribute('data-theme',zd);}else{zt.removeAttribute('data-theme');}}}catch(e){}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php ob_start(); $this->archiveTitle('', '', ' - '); echo \Zhxs\Kernel\Text::escape(ob_get_clean()); ?><?php echo \Zhxs\Kernel\Text::escape($this->options->title); ?></title>
    <?php /* 带版本号的 CSS 地址：文件一改版本号就变，绕过浏览器和 CDN 的旧缓存 */ $zhxsCssUrl = \Zhxs\View\Chrome::assetUrl($this->options, 'style.css'); ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($zhxsCssUrl); ?>">
    <?php
    /* 页面专属样式表：模板在 need('header.php') 之前用 Chrome::useCss() 登记，
       这里按登记顺序输出。只影响那一个页面，不并入 style.css */
    foreach (\Zhxs\View\Chrome::pageCss() as $zhxsOneCss) {
        echo '    <link rel="stylesheet" href="'
            . htmlspecialchars(\Zhxs\View\Chrome::assetUrl($this->options, (string) $zhxsOneCss))
            . '">' . "\n";
    }
    ?>
    <?php
    /* 浏览器图标：后台填了 zhxsFavicon 才输出。
       按扩展名给 type，省得浏览器靠嗅探；同时给 apple-touch-icon，iPhone 加到桌面时也用它 */
    $zhxsFavicon = \Zhxs\View\Chrome::favicon();

    if ($zhxsFavicon !== null) {
        ?>
        <link rel="icon" href="<?php echo htmlspecialchars($zhxsFavicon['url']); ?>"<?php echo $zhxsFavicon['type'] !== '' ? ' type="' . $zhxsFavicon['type'] . '"' : ''; ?>>
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($zhxsFavicon['url']); ?>">
        <?php
    }
    ?>
    <?php \Zhxs\Render\Seo::head($this); /* 接管核心 header()，补 canonical/description/JSON-LD/theme-color；改回 $this->header(); 即回滚 */ ?>
</head>
<body>
<?php
$zhxsNow       = \Zhxs\Kernel\Lunar::now((int) $this->options->timezone);
$zhxsNav       = \Zhxs\View\Chrome::nav();
/* 顶栏定位块：渲染时只读缓存（天气 > 地理 > IP > 空），
   需要升级时给前端一个端点地址，页面画完再单独取，不占首字节 */
$zhxsPlace     = \Zhxs\View\Chrome::place();
$zhxsPlaceApi  = \Zhxs\View\Chrome::placeApi($this->options);
?>
<header class="zhxs-top">
    <div class="zhxs-top-inner">

        <nav class="zhxs-nav" aria-label="<?php _e('站点导航'); ?>">
            <a class="zhxs-nav-link<?php echo $this->is('index') ? ' is-home' : ''; ?>" href="<?php $this->options->siteUrl(); ?>"><?php _e('首页'); ?></a>
            <?php foreach ($zhxsNav as $zhxsPage): ?>
                <a class="zhxs-nav-link" href="<?php echo htmlspecialchars($zhxsPage['url']); ?>"><?php echo htmlspecialchars($zhxsPage['title']); ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="zhxs-clockzone">
            <span class="zhxs-dt-clock" id="zhxs-clock"><?php echo $zhxsNow['clock']; ?></span>
            <div class="zhxs-dt">
                <span class="zhxs-dt-day"><?php echo $zhxsNow['date']; ?>&nbsp;&nbsp;<?php echo $zhxsNow['week']; ?></span>
                <?php if ($zhxsNow['lunar'] !== ''): ?>
                    <span class="zhxs-dt-lunar"><?php _e('农历'); ?> <?php echo $zhxsNow['lunar']; ?>&nbsp;&nbsp;<?php echo $zhxsNow['ganzhi']; ?><?php echo $zhxsNow['animal']; ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="zhxs-tools">
            <?php /* 定位块是一个固定位置的内容块，内容按可得性往上取：
                   有天气显示「城市 现象 温度」，没有天气显示城市，城市也取不到显示 IP，都没有就不输出。
                   渲染阶段只读缓存，需要升级时把端点地址交给前端（data-zhxs-weather），
                   页面画完再取一次，所以第三方接口慢/挂都不影响首字节。
                   IP 是否可信由 zhxsTrustProxy 决定：站点在 Cloudflare 隧道后面时必须开启，
                   否则 REMOTE_ADDR 是 127.0.0.1，城市永远取不到 */ ?>
            <?php if ($zhxsPlace['level'] !== 'none'): ?>
            <div class="zhxs-place"<?php echo $zhxsPlace['pending'] ? ' data-zhxs-weather="' . htmlspecialchars($zhxsPlaceApi) . '"' : ''; ?> title="<?php _e('按访客 IP 定位'); ?>">
                <?php if ($zhxsPlace['level'] === 'weather'): ?>
                <span class="zhxs-place-weather">
                    <span class="zhxs-weather-city"><?php echo htmlspecialchars($zhxsPlace['city']); ?></span>
                    <?php if ($zhxsPlace['text'] !== ''): ?>
                        <span class="zhxs-weather-text"><?php echo htmlspecialchars($zhxsPlace['text']); ?></span>
                    <?php endif; ?>
                    <b class="zhxs-weather-temp"><?php echo htmlspecialchars($zhxsPlace['temp']); ?></b>
                </span>
                <?php elseif ($zhxsPlace['level'] === 'place'): ?>
                <span class="zhxs-place-weather">
                    <span class="zhxs-weather-city"><?php echo htmlspecialchars($zhxsPlace['city']); ?></span>
                </span>
                <?php else: ?>
                <span class="zhxs-place-ip"><?php echo htmlspecialchars($zhxsPlace['ip']); ?></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <form class="zhxs-search" method="get" action="<?php $this->options->siteUrl(); ?>" role="search">
                <label class="zhxs-search-label" for="zhxs-s"><?php _e('搜索'); ?></label>
                <input id="zhxs-s" type="search" name="s" placeholder="<?php _e('站点内容'); ?>" aria-label="<?php _e('搜索'); ?>">
            </form>

            <?php /* 模板里本来就有 $this->user，不用再 alloc 一次用户组件 */ ?>
            <?php $zhxsUser = $this->user; ?>
            <div class="zhxs-account">
                <?php if ($zhxsUser->hasLogin()): ?>
                    <span class="zhxs-account-name"><?php echo htmlspecialchars((string) $zhxsUser->screenName); ?></span>
                    <span class="zhxs-account-dot">·</span>
                    <a class="zhxs-account-link" href="<?php echo htmlspecialchars($this->options->logoutUrl); ?>"><?php _e('退出'); ?></a>
                <?php else: ?>
                    <span class="zhxs-account-guest"><?php _e('访客'); ?></span>
                    <span class="zhxs-account-dot">·</span>
                    <a class="zhxs-account-link" href="<?php echo htmlspecialchars($this->options->loginUrl); ?>"><?php _e('登录'); ?></a>
                    <?php if ($this->options->allowRegister): ?>
                        <span class="zhxs-account-dot">·</span>
                        <a class="zhxs-account-link zhxs-account-register" href="<?php echo htmlspecialchars($this->options->registerUrl); ?>"><?php _e('注册'); ?></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</header>
