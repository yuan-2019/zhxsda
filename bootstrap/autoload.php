<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * zhxsda · bootstrap/autoload —— 命名空间自动加载
 *
 * 约定：Zhxs\Kernel\Cache → src/kernel/Cache.php，Zhxs\Data\Shelf → src/data/Shelf.php
 * 即：全部新代码在 src/ 下，除最后一段外目录名一律小写，类名即文件名。
 *
 * 边界就是 src 与其余目录：src 里是重构后的代码，外面是待迁移的旧代码。
 * 每迁完一个功能，外面的旧文件删掉一层，src 里多一层。
 *
 * 只用 spl_autoload_register，不引入 composer，不给主题加任何外部依赖。
 *
 * @package zhxsda
 */

spl_autoload_register(function ($class) {
    if (strncmp($class, 'Zhxs\\', 5) !== 0) {
        return;
    }

    $parts = explode('\\', substr($class, 5));
    $leaf  = array_pop($parts);
    $dir   = $parts ? strtolower(implode('/', $parts)) . '/' : '';
    $path  = ZHXS_ROOT . '/src/' . $dir . $leaf . '.php';

    if (is_file($path)) {
        require_once $path;
    }
});
