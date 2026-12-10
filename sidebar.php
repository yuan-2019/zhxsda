<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>

<?php
/**
 * 左侧栏：一座柜
 *
 * 上段是相框（昼夜开关 / 标识 / 朝花夕拾 / 简介 / 每日一句 / CD 机播放器），
 * 中缝一条横档，下段是年代条与站点统计。
 * 分类清单不在这里——分类已经在主区第三排做成 12 个档案盒，左栏再列一遍就是重复。
 */

/* 朝花夕拾是作者署名，不是站名；站名在主区 h1 与页脚。
   相框、CD 机、年代条、分类清单的取数都在 view/Side，这里只接过来用 */
$zhxsSide = \Zhxs\View\Side::data($this);

$zhxsSideAuthor   = $zhxsSide['author'];
$zhxsSideHintHtml = $zhxsSide['hintHtml'];
$zhxsSideLogo     = $zhxsSide['logo'];
$zhxsSideQuote    = $zhxsSide['quote'];
$zhxsSideList     = $zhxsSide['list'];
$zhxsSideTree     = $zhxsSide['tree'];
$zhxsSideActive   = $zhxsSide['active'];
$zhxsSideCfg      = $zhxsSide['cfg'];
$zhxsSideTops     = $zhxsSide['tops'];
?>

<aside class="zhxs-side zhxsp-side<?php echo $zhxsSide['shelf'] ? ' is-shelf' : ''; ?>">

    <div class="zhxsp-stand">
        <?php /* 昼夜开关压在相框右上角，点一下循环「跟随系统 → 亮色 → 暗色」，没有 JS 时不显示 */ ?>
        <button type="button" class="zhxs-scheme zhxsp-scheme" id="zhxs-scheme" hidden
                aria-label="<?php _e('夜间模式'); ?>" title="<?php _e('夜间模式'); ?>"></button>

        <div class="zhxsp-glass">
            <div class="zhxsp-badge">
                <?php if ($zhxsSideLogo !== ''): ?>
                    <img src="<?php echo htmlspecialchars($zhxsSideLogo); ?>" alt="<?php echo htmlspecialchars($zhxsSideAuthor); ?>">
                <?php else: ?>
                    <svg viewBox="0 0 80 80" width="76" height="76" aria-hidden="true">
                        <circle cx="40" cy="40" r="36" fill="none" stroke="#9a7a45" stroke-width="1.4"/>
                        <circle cx="40" cy="40" r="30" fill="none" stroke="#9a7a45" stroke-width=".6" opacity=".7"/>
                        <rect x="26" y="28" width="7.5" height="25" fill="#9a7a45" opacity=".9"/>
                        <rect x="36.5" y="24" width="7.5" height="29" fill="#9a7a45"/>
                        <rect x="47" y="28" width="7.5" height="25" fill="#9a7a45" opacity=".9"/>
                        <rect x="24" y="55" width="32" height="1.8" fill="#9a7a45" opacity=".78"/>
                    </svg>
                <?php endif; ?>
            </div>

            <div class="zhxsp-sign"><i></i><span><?php echo htmlspecialchars($zhxsSideAuthor); ?></span></div>

            <div class="zhxsp-rule"></div>

            <?php if ($zhxsSideHintHtml !== ''): ?>
                <p class="zhxsp-intro"><?php echo $zhxsSideHintHtml; ?></p>
            <?php endif; ?>

            <?php if ($zhxsSideQuote !== ''): ?>
                <p class="zhxsp-quote" title="<?php _e('每日一句'); ?>">
                    <span class="zhxsp-qtext"><?php echo htmlspecialchars($zhxsSideQuote); ?></span>
                </p>
            <?php endif; ?>

        </div>
    </div>

    <?php /* 柜面：CD 机摆在柜子顶板上，顶板再压住下面的抽屉柜 */ ?>
    <div class="zhxsp-face">
    <?php if ($zhxsSideList): ?>
        <section class="zhxs-player zhxsp-deck" data-zhxs-player>
            <span class="zhxsp-tray" aria-hidden="true"></span>
            <span class="zhxsp-slot" aria-hidden="true"></span>
            <div class="zhxsp-cdp">
                <span class="zhxsp-song" data-zhxs-title><?php echo htmlspecialchars($zhxsSideList[0]['name']); ?></span>
                <div class="zhxsp-keys">
                    <button type="button" class="zhxs-player-btn is-primary zhxsp-key" data-zhxs-toggle aria-label="<?php _e('播放或暂停'); ?>">&#9654;</button>
                    <button type="button" class="zhxs-player-btn is-ghost zhxsp-key" data-zhxs-prev aria-label="<?php _e('上一首'); ?>">&#8249;</button>
                    <button type="button" class="zhxs-player-btn is-ghost zhxsp-key" data-zhxs-next aria-label="<?php _e('下一首'); ?>">&#8250;</button>
                </div>
            </div>
            <script type="application/json" data-zhxs-list><?php echo json_encode(
                $zhxsSideList,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ); ?></script>
        </section>
    <?php else: ?>
        <?php /* 没有配置播放列表：机子照样摆着，屏上显示「无CD」，按键置灰 */ ?>
        <section class="zhxs-player zhxsp-deck is-nocd" aria-label="<?php _e('播放器'); ?>">
            <span class="zhxsp-tray" aria-hidden="true"></span>
            <span class="zhxsp-slot" aria-hidden="true"></span>
            <div class="zhxsp-cdp">
                <span class="zhxsp-song"><?php _e('无CD'); ?></span>
                <div class="zhxsp-keys">
                    <button type="button" class="zhxs-player-btn is-primary zhxsp-key" disabled aria-label="<?php _e('播放或暂停'); ?>">&#9654;</button>
                    <button type="button" class="zhxs-player-btn is-ghost zhxsp-key" disabled aria-label="<?php _e('上一首'); ?>">&#8249;</button>
                    <button type="button" class="zhxs-player-btn is-ghost zhxsp-key" disabled aria-label="<?php _e('下一首'); ?>">&#8250;</button>
                </div>
            </div>
        </section>
    <?php endif; ?>
    </div>

    <div class="zhxsp-crossbar" aria-hidden="true"></div>

    <?php /* 年代条：左右两个键跟主区书架同一套分页，翻的是同一屏 */ ?>


    <nav class="zhxs-side-nav zhxsp-cab" aria-label="<?php _e('全部分类'); ?>" data-zhxs-sidefold="<?php echo $zhxsSideCfg['fold'] ? '1' : '0'; ?>">

        <div class="zhxs-side-cab">
        <?php if ($zhxsSideCfg['era']): ?>
            <a class="zhxs-side-era" href="<?php echo $zhxsSideCfg['era']['url'] !== '' ? htmlspecialchars($zhxsSideCfg['era']['url']) : '#'; ?>">
                <span><?php _e('年代'); ?></span>
                <?php
                /* 设置里写的标签若只是「年代」两个字就不重复输出，右边留空 */
                $zhxsSideEraLabel = trim((string) $zhxsSideCfg['era']['label']);

                if ($zhxsSideEraLabel !== '' && $zhxsSideEraLabel !== _t('年代')):
                    ?>
                    <em><?php echo htmlspecialchars($zhxsSideEraLabel); ?></em>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <div class="zhxs-side-scroll">
            <ul class="zhxs-side-list">
                <?php
                /* 一级分类一行：点名字展开「目录 / 盘点 / 子分类」。
                   分类名仍是分类页链接（href 留给 PJAX 同步高亮），折叠开启时点击改为展开，
                   要进分类页走面板里的「目录」。空分类灰显但不隐藏。 */
                $zhxspSideNo = 0;

                foreach ($zhxsSideTops as $zhxsSideMid):
                    $zhxspSideNo++;
                    $zhxsSideCat    = $zhxsSideTree['all'][$zhxsSideMid];
                    $zhxsSideKids   = $zhxsSideTree['children'][$zhxsSideMid] ?? [];
                    $zhxsSideTotal  = \Zhxs\Data\Metas::catTotal($zhxsSideMid, $zhxsSideTree);

                    /* 盘点分类从这个列表里摘出来，单独占「目录 盘点」那一行的第二格；
                       其余子分类照常往下排，避免左侧栏出现两个「盘点」 */
                    $zhxsSidePandian  = null;
                    $zhxsSideKidList  = [];

                    foreach ($zhxsSideKids as $zhxsSideKidMid) {
                        $zhxsSideKidCat = $zhxsSideTree['all'][$zhxsSideKidMid];

                        if (\Zhxs\Data\Archive::isPandian($zhxsSideKidCat['slug'])) {
                            $zhxsSidePandian = $zhxsSideKidCat;
                        } else {
                            $zhxsSideKidList[] = $zhxsSideKidMid;
                        }
                    }
                    $zhxsSideSelf   = isset($zhxsSideActive['self'][$zhxsSideMid]);
                    $zhxsSideParent = isset($zhxsSideActive['parents'][$zhxsSideMid]);
                    $zhxsSideOpen   = $zhxsSideSelf || $zhxsSideParent || !$zhxsSideCfg['fold'];
                    $zhxsSidePanel  = $zhxsSideCfg['panels'][(string) $zhxsSideMid]
                        ?? ($zhxsSideCfg['panels'][$zhxsSideCat['slug']] ?? null);

                    $zhxsSideCls = 'zhxs-side-link';

                    if ($zhxsSideSelf) {
                        $zhxsSideCls .= ' is-active';
                    } elseif ($zhxsSideParent) {
                        $zhxsSideCls .= ' is-parent';
                    }

                    if ($zhxsSideTotal < 1) {
                        $zhxsSideCls .= ' is-empty';
                    }
                    ?>
                    <li class="zhxs-side-item<?php echo $zhxsSideOpen ? ' is-open' : ''; ?>">
                        <a class="<?php echo $zhxsSideCls; ?>"
                            href="<?php echo htmlspecialchars($zhxsSideCat['permalink']); ?>"
                            data-zhxs-fold
                            <?php if ($zhxsSideSelf): ?>aria-current="page"<?php endif; ?>>
                            <span class="zhxs-side-label"><?php if ($zhxsSideCfg['no']): ?><span class="zhxs-side-no"><?php echo sprintf('%02d', $zhxspSideNo); ?></span><?php endif; ?><span class="zhxs-side-label-text"><?php echo htmlspecialchars($zhxsSideCat['name']); ?></span></span>
                            <?php if ($zhxsSideCfg['count']): ?><span class="zhxs-side-count"><?php echo $zhxsSideTotal; ?></span><?php endif; ?>
                        </a>

                        <div class="zhxs-side-fold">
                            <div class="zhxs-side-acts">
                                <a href="<?php echo htmlspecialchars($zhxsSideCat['permalink']); ?>"><?php _e('目录'); ?></a>
                                <?php if ($zhxsSidePandian): ?>
                                    <a class="zhxs-side-pin" href="<?php echo htmlspecialchars($zhxsSidePandian['permalink']); ?>"><?php _e('盘点'); ?></a>
                                <?php endif; ?>
                            </div>

                            <?php if ($zhxsSideKidList): ?>
                                <ul class="zhxs-side-kids">
                                    <?php foreach ($zhxsSideKidList as $zhxsKidMid): ?>
                                        <?php $zhxsKid = $zhxsSideTree['all'][$zhxsKidMid]; ?>
                                        <li>
                                            <a href="<?php echo htmlspecialchars($zhxsKid['permalink']); ?>">
                                                <span><?php echo htmlspecialchars($zhxsKid['name']); ?></span>
                                                <?php if ($zhxsSideCfg['count']): ?><span class="zhxs-side-kid-count"><?php echo \Zhxs\Data\Metas::catTotal($zhxsKidMid, $zhxsSideTree); ?></span><?php endif; ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        </div>

        <?php
        /* 窄屏专用：分类树换成一条可横向滑动的分类胶囊，避免手机上滑过整页才看到分类 */
        ?>
        <div class="zhxs-side-chips">
            <?php foreach ($zhxsSideTops as $zhxsChipMid): ?>
                <?php
                $zhxsChip      = $zhxsSideTree['all'][$zhxsChipMid];
                $zhxsChipTotal = \Zhxs\Data\Metas::catTotal($zhxsChipMid, $zhxsSideTree);

                /* 空分类不进胶囊条：与统计块「0 不显示」同一口径 */
                if ($zhxsChipTotal < 1) {
                    continue;
                }

                $zhxsChipOn   = isset($zhxsSideActive['self'][$zhxsChipMid]) || isset($zhxsSideActive['parents'][$zhxsChipMid]);
                $zhxsChipCls  = 'zhxs-chip' . ($zhxsChipOn ? ' is-active' : '');
                ?>
                <a class="<?php echo $zhxsChipCls; ?>" href="<?php echo htmlspecialchars($zhxsChip['permalink']); ?>"><?php echo htmlspecialchars($zhxsChip['name']); ?><b><?php echo $zhxsChipTotal; ?></b></a>
            <?php endforeach; ?>
        </div>
    </nav>

    <?php
    /* 站点统计：数字都在库里现算（缓存 10 分钟）。
       整块由「左侧栏站点统计」开关控制，露哪几行由复选框 zhxsStatsItems 决定；
       阅读次数为 0 时不显示那行——没开阅读量计数的站不该出现一个 0 */
    $zhxsStatsData = \Zhxs\View\Side::stats();
    $zhxsShowStats = $zhxsStatsData['show'];
    ?>

    <?php if ($zhxsShowStats): ?>
        <?php $zhxsStatsRows = $zhxsStatsData['rows']; ?>

        <?php if ($zhxsStatsRows): ?>
            <div class="zhxsp-desk">
                <section class="zhxs-side-stats zhxsp-cal">
                    <h2><?php _e('统计'); ?></h2>
                    <ul class="zhxs-stats-list">
                        <?php foreach ($zhxsStatsRows as $zhxsStatsRow): ?>
                            <li>
                                <span class="zhxs-stats-label"><?php echo htmlspecialchars($zhxsStatsRow[0]); ?></span>
                                <span class="zhxs-stats-value"><?php echo htmlspecialchars($zhxsStatsRow[1]); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <div class="zhxsp-desk-top" aria-hidden="true"></div>
                <div class="zhxsp-desk-legs" aria-hidden="true"></div>
            </div>
        <?php endif; ?>
    <?php endif; ?>


    <script>
    (function () {
        'use strict';

        /* 年代条两个键交给首页书架的分页器；不在首页时点了不响应 */
        var bind = function (sel, dir) {
            Array.prototype.forEach.call(document.querySelectorAll(sel), function (btn) {
                btn.addEventListener('click', function () {
                    if (typeof window.__zhxsShelfNav === 'function') {
                        window.__zhxsShelfNav(dir);
                    }
                });
            });
        };

        bind('[data-zhxs-shelf-prev]', -1);
        bind('[data-zhxs-shelf-next]', 1);
    })();
    </script>

</aside>
