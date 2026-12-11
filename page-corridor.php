<?php
/**
 * 怀旧书架
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/*
 * 三段横向书架，每段两层。格子与文章的对应关系按索引轴取：
 * 轴分类里的文章 ∩ 本轴标签，一个值一篇，不写死 cid、不认 slug。
 * 轴的定义与取数在 src/data/Axis.php 与 src/data/AxisShelves.php。
 * 后台正文不在此模板输出。
 */

/* —— 年代分段：三段、每段两层，区间读主题设置，未设置时用内置默认 —— */
$cbtPlan   = \Zhxs\Data\CorridorBands::axis();
$cbtFrom   = $cbtPlan['from'];
$cbtTo     = $cbtPlan['to'];
$cbtPanels = $cbtPlan['panels'];

/* —— 值 => 文章 cid：轴分类 ∩ 本轴标签，一个值只留一篇 —— */
$cbtCell     = \Zhxs\Data\AxisShelves::map();
$cbtAxisSlug = \Zhxs\Data\Axis::catSlug();

$cbtValues  = array_keys($cbtCell);
$cbtNumeric = \Zhxs\Data\Axis::numeric($cbtValues);

/* 非数值轴（语言、地区、体裁…）：只画有值的格，一段两层，每层 20 格 */
$cbtPanelsWide = array();

if (!$cbtNumeric) {
    $cbtByRow   = array_chunk($cbtValues, 20);

    foreach (array_chunk($cbtByRow, 2) as $cbtTwo) {
        $cbtFirst  = $cbtTwo[0];
        $cbtSecond = isset($cbtTwo[1]) ? $cbtTwo[1] : array();
        $cbtLast   = $cbtSecond ? end($cbtSecond) : end($cbtFirst);

        $cbtPanelsWide[] = array(
            \Zhxs\Data\Axis::label($cbtFirst[0]) . ' — ' . \Zhxs\Data\Axis::label($cbtLast),
            $cbtFirst,
            $cbtSecond,
        );
    }
}

$cbtTotal    = $cbtNumeric ? ($cbtTo - $cbtFrom + 1) : count($cbtValues);
$cbtCount    = count($cbtCell);
$cbtPanelN   = $cbtNumeric ? count($cbtPanels) : count($cbtPanelsWide);
$cbtSpanText = $cbtNumeric ? ($cbtFrom . ' — ' . $cbtTo) : _t('共 %d 个值', count($cbtValues));
$cbtUnitText = $cbtNumeric ? _t('一格一年') : _t('一格一值');

/* 没有年代轴（或轴上的文章还没归类）时这页没有东西可画：
   与其输出「0 格 · 0 本」的空壳，不如直说这页在等什么。 */
$cbtEmpty    = !$cbtValues;

/* 本页专属样式表：登记给 header.php，由它在 <head> 里输出 */
\Zhxs\View\Chrome::useCss('src/page/corridor.css');

$this->need('header.php');
?>

<div class="zhxs-shell">
<?php $this->need('sidebar.php'); ?>
<main class="zhxs-main zhxs-single">
<div class="zhxs-single-body">

<section class="cbt" data-panels="<?php echo max(1, (int) $cbtPanelN); ?>">
  <p class="zhxs-crumb"><a href="<?php $this->options->siteUrl(); ?>"><?php _e('首页'); ?></a><span>/</span><?php echo \Zhxs\Kernel\Text::escape($this->title); ?></p>
  <header class="cbt-hd">
    <div class="cbt-hd-main">
      <h1 class="cbt-title"><?php echo \Zhxs\Kernel\Text::escape($this->title); ?></h1>
      <div class="cbt-seal"><?php _e('忆'); ?></div>
      <div class="cbt-hd-meta"><?php if ($cbtEmpty): ?><?php _e('尚未配置年代轴'); ?><?php else: ?><b><?php echo $cbtTotal; ?></b> <?php _e('格'); ?> · <b><?php echo $cbtCount; ?></b> <?php _e('本'); ?><br><?php echo $cbtSpanText; ?> · <?php echo $cbtUnitText; ?><?php endif; ?></div>
    </div>
    <div class="cbt-rule"></div>
  </header>

<?php if ($cbtEmpty): ?>
  <p class="zhxs-empty"><?php _e('这个站还没有设置年代轴：后台「怀旧书架」里选一个轴分类、填好轴上的值，这篇页面才会有书架可看。'); ?></p>
<?php else: ?>
  <div class="cbt-stage">
    <div class="cbt-track" id="cbt-track">
<?php if ($cbtNumeric): ?>
      <?php foreach ($cbtPanels as $panel): ?>
      <section class="cbt-panel">
        <?php
        $cbtRows = array(array($panel[1], $panel[2]), array($panel[3], $panel[4]));
        foreach ($cbtRows as $r):
        ?>
        <div class="cbt-row">
          <div class="cbt-rlab"><?php echo $r[0] . ' — ' . $r[1]; ?></div>
          <div class="cbt-books">
            <?php for ($cbtVal = $r[0]; $cbtVal <= $r[1]; $cbtVal++): ?>
              <?php if (isset($cbtCell[$cbtVal])): ?>
            <a class="cbt-sp cbt-has" href="<?php echo \Typecho\Common::url('archives/' . $cbtCell[$cbtVal], $this->options->index); ?>"><span class="cbt-yr"><?php echo \Zhxs\Data\Axis::label($cbtVal); ?></span></a>
              <?php else: ?>
            <div class="cbt-sp cbt-empty"><span class="cbt-yr"><?php echo \Zhxs\Data\Axis::label($cbtVal); ?></span></div>
              <?php endif; ?>
            <?php endfor; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </section>
      <?php endforeach; ?>
<?php else: ?>
      <?php foreach ($cbtPanelsWide as $panel): ?>
      <section class="cbt-panel">
        <?php foreach (array($panel[1], $panel[2]) as $cbtRow): ?>
        <?php if ($cbtRow): ?>
        <div class="cbt-row">
          <div class="cbt-rlab"><?php echo htmlspecialchars($panel[0]); ?></div>
          <div class="cbt-books">
            <?php foreach ($cbtRow as $cbtOne): ?>
            <a class="cbt-sp cbt-has" href="<?php echo \Typecho\Common::url('archives/' . $cbtCell[$cbtOne], $this->options->index); ?>"><span class="cbt-yr"><?php echo htmlspecialchars(\Zhxs\Data\Axis::label($cbtOne)); ?></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
      </section>
      <?php endforeach; ?>
<?php endif; ?>
    </div>
  </div>

  <nav class="cbt-nav">
    <button class="cbt-arrow" id="cbt-prev" type="button" aria-label="<?php _e('上一段'); ?>">‹</button>
    <div class="cbt-dots" id="cbt-dots"></div>
    <button class="cbt-arrow" id="cbt-next" type="button" aria-label="<?php _e('下一段'); ?>">›</button>
  </nav>

  <footer class="cbt-ft">
    <a href="<?php echo \Typecho\Common::url($cbtAxisSlug !== '' ? 'category/' . urlencode($cbtAxisSlug) : '', $this->options->index); ?>"><?php _e('怀旧年代篇'); ?></a>
  </footer>
<?php endif; ?>
  <?php /* 本模板不输出后台正文：页面内容完全由书架渲染，正文留作记录/备注 */ ?>
</section>

</div>
</main>
</div>

<?php /* 本页专属样式与脚本已外置：src/page/corridor.css、assets/corridor.js */ ?>

<script src="<?php echo htmlspecialchars(\Zhxs\View\Chrome::assetUrl($this->options, 'assets/corridor.js')); ?>"></script>

<?php $this->need('footer.php'); ?>
