<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<?php define('ZHXS_IS_404', true); /* 给 functions.php 的 SEO 函数用：本页输出 noindex、不给 canonical */ ?>
<?php $this->need('header.php'); ?>

<div class="zhxs-shell">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main zhxs-404">
    <p class="zhxs-hero-kicker">404</p>
    <h1 class="zhxs-hero-title"><?php _e('这一页不在了'); ?></h1>
    <p class="zhxs-hero-sub"><?php _e('地址可能被改过，或者内容已经被删除。'); ?></p>

    <form class="zhxs-404-search" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
        <label class="zhxs-404-search-label" for="zhxs-404-s"><?php _e('搜索站内内容'); ?></label>
        <input id="zhxs-404-s" type="search" name="s" placeholder="<?php _e('输入关键词'); ?>">
        <button type="submit" class="zhxs-404-search-btn"><?php _e('搜索'); ?></button>
    </form>

    <p class="zhxs-404-links">
        <a href="<?php $this->options->siteUrl(); ?>"><?php _e('回到首页'); ?></a>
    </p>
</main>
</div>

<?php $this->need('footer.php'); ?>
