<?php
/**
 * 可选：把全站文章的字数一次算完并写入字数缓存
 *
 * 只在命令行里跑，网页访问一律 404。列表页本身会惰性填充，
 * 不跑这个也能用，只是每篇文章第一次被列出来时要多花几毫秒。
 *
 * 用法（必须用 Web 服务的属主身份，否则缓存目录写不进去，等于白跑）：
 *     sudo -u www-data php warm.php
 *
 * @package zhxs
 */

if (PHP_SAPI !== 'cli') {
    header('HTTP/1.1 404 Not Found');

    exit;
}

$zhxsRoot = dirname(__FILE__);

for ($i = 0; $i < 6 && !file_exists($zhxsRoot . '/config.inc.php'); $i++) {
    $zhxsRoot = dirname($zhxsRoot);
}

if (!file_exists($zhxsRoot . '/config.inc.php')) {
    fwrite(STDERR, "找不到 config.inc.php，这个脚本要放在主题目录里跑\n");

    exit(1);
}

require_once $zhxsRoot . '/config.inc.php';
require_once dirname(__FILE__) . '/functions.php';

if (\Zhxs\Kernel\Count::dir() === '') {
    fwrite(STDERR, "缓存目录不可写：当前用户写不了 " . sys_get_temp_dir() . "，请用 www-data 身份运行\n");

    exit(1);
}

$db    = \Typecho\Db::get();
$total = 0;
$done  = 0;
$start = microtime(true);

$total = (int) $db->fetchObject($db->select('COUNT(*) AS n')->from('table.contents')
    ->where('table.contents.type = ?', 'post')
    ->where('table.contents.status = ?', 'publish'))->n;

echo "待处理 {$total} 篇\n";

for ($offset = 0; $offset < $total; $offset += 100) {
    $rows = $db->fetchAll($db->select('table.contents.cid', 'table.contents.text', 'table.contents.modified')
        ->from('table.contents')
        ->where('table.contents.type = ?', 'post')
        ->where('table.contents.status = ?', 'publish')
        ->order('table.contents.cid', \Typecho\Db::SORT_ASC)
        ->offset($offset)
        ->limit(100));

    foreach ($rows as $row) {
        \Zhxs\Kernel\Count::cached($row['cid'], $row['modified'], (string) $row['text']);
        $done++;
    }

    echo "  {$done}/{$total}\n";
}

$cost = microtime(true) - $start;

printf("完成：%d 篇，耗时 %.2f 秒，缓存目录 %s\n", $done, $cost, \Zhxs\Kernel\Count::dir());
