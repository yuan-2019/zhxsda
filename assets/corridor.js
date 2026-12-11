/* 走廊页（page-corridor.php）专属脚本。
   原先内联在模板的 <script> 里，2026-12-10 外置；
   只在选用「怀旧书架」模板的页面加载。 */
(function(){
  /* 运行时拼出来的中文从页脚注入的 window.ZHXSP_I18N 取，取不到用中文兜底；
     文案本体在 src/kernel/I18n.php。点击时才取，所以不依赖脚本装载顺序 */
  function ui(key, dft) {
    var t = window.ZHXSP_I18N || {};
    return typeof t[key] === 'string' && t[key] !== '' ? t[key] : dft;
  }

  var root  = document.querySelector('.cbt');
  var track = document.getElementById('cbt-track');
  var dots  = document.getElementById('cbt-dots');

  /* 模板改了、脚本还在缓存里混用时不至于整页报错 */
  if (!root || !track || !dots) { return; }

  /* 段数由模板决定（data-panels）：年代轴三段，非数值轴按值的多少分，
     写死 3 会让「共 N 屏」的翻页与位移都对不上 */
  var n = parseInt(root.getAttribute('data-panels'), 10);
  if (!(n > 0)) { n = 3; }

  var step = 100 / n;
  var i = Math.min(1, n - 1), dragging = false, startX = 0, dx = 0, swiped = false, lastSwipe = false;

  for (var k = 0; k < n; k++) {
    var d = document.createElement('span');
    d.className = 'cbt-dot' + (k === i ? ' cbt-on' : '');
    d.setAttribute('data-k', k);
    dots.appendChild(d);
    d.addEventListener('click', function () { go(parseInt(this.getAttribute('data-k'), 10)); });
  }

  function paint() {
    track.style.transform = 'translateX(' + (-i * step) + '%)';
    for (var j = 0; j < dots.children.length; j++) {
      dots.children[j].className = 'cbt-dot' + (j === i ? ' cbt-on' : '');
    }
  }
  function go(k) { if (k < 0 || k > n - 1) return; i = k; paint(); }

  var btnPrev = document.getElementById('cbt-prev');
  var btnNext = document.getElementById('cbt-next');

  if (btnPrev) { btnPrev.addEventListener('click', function () { go(i - 1); }); }
  if (btnNext) { btnNext.addEventListener('click', function () { go(i + 1); }); }
  track.addEventListener('pointerdown', function (e) {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    dragging = true; swiped = false; startX = e.clientX; dx = 0;
    track.style.transition = 'none';
  });
  track.addEventListener('pointermove', function (e) {
    if (!dragging) return;
    dx = e.clientX - startX;
    if (Math.abs(dx) > 8) { swiped = true; }
    track.style.transform = 'translateX(calc(' + (-i * step) + '% + ' + dx + 'px))';
  });
  function end() {
    if (!dragging) return;
    dragging = false; track.style.transition = '';
    if (Math.abs(dx) > 60) { dx < 0 ? go(i + 1) : go(i - 1); } else { paint(); }
    lastSwipe = swiped; swiped = false; dx = 0;
  }
  track.addEventListener('pointerup', end);
  track.addEventListener('pointercancel', end);
  track.addEventListener('pointerleave', end);

  /* 只在没有焦点在输入框时接管方向键 */
  document.addEventListener('keydown', function (e) {
    var t = e.target, tag = t && t.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) return;
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === 'ArrowLeft') { go(i - 1); e.preventDefault(); }
    else if (e.key === 'ArrowRight') { go(i + 1); e.preventDefault(); }
  });

  /* 点击书脊：抽出 → 封面翻开 → 进文章；拖拽松手不触发，Esc 或点遮罩可取消 */
  var busy = false, veil = null, bk = null, curSp = null, tOpen = 0, tJump = 0, tGuard = 0;

  function cleanup() {
    clearTimeout(tOpen); clearTimeout(tJump); clearTimeout(tGuard);
    if (veil && veil.parentNode) veil.parentNode.removeChild(veil);
    if (bk && bk.parentNode) bk.parentNode.removeChild(bk);
    if (curSp) curSp.classList.remove('cbt-pull');
    veil = bk = curSp = null; busy = false;
    document.removeEventListener('keydown', onEsc, true);
  }
  function onEsc(e) { if (e.key === 'Escape') { e.preventDefault(); cleanup(); } }

  function openBook(sp) {
    var href = sp.getAttribute('href');
    if (!href || busy) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      window.location.href = href;
      return;
    }
    busy = true; curSp = sp;
    var txt = sp.querySelector('.cbt-yr') ? sp.querySelector('.cbt-yr').textContent : '';
    sp.classList.add('cbt-pull');
    veil = document.createElement('div');
    veil.className = 'cbt-veil';
    bk = document.createElement('div');
    bk.className = 'cbt-bk';
    bk.innerHTML = '<div class="cbt-bk-page"><span class="cbt-pg-line"></span><span class="cbt-pg-rule"></span>' +
                   '<span class="cbt-stamp"><span>朝</span><span>花</span><span>夕</span><span>拾</span></span></div>' +
                   '<div class="cbt-bk-leaf"><div class="cbt-bk-back"></div>' +
                   '<div class="cbt-bk-front"><span class="cbt-cv-yr"></span></div></div>';
    bk.querySelector('.cbt-pg-line').textContent = ui('corAbout', '关于') + txt + ui('corYearMem', '年的回忆');
    bk.querySelector('.cbt-cv-yr').textContent = txt;
    (root || document.body).appendChild(veil);
    (root || document.body).appendChild(bk);
    requestAnimationFrame(function () {
      veil.classList.add('on');
      bk.classList.add('on');
    });
    tOpen = setTimeout(function () { if (bk) bk.classList.add('open'); }, 380);
    tJump = setTimeout(function () {
      window.location.href = href;
      tGuard = setTimeout(cleanup, 1500);   /* 跳转被拦下时自动还原，不把页面卡死 */
    }, 1420);
    veil.addEventListener('click', cleanup);
    document.addEventListener('keydown', onEsc, true);
  }

  var links = document.querySelectorAll('.cbt-sp.cbt-has');
  for (var q = 0; q < links.length; q++) {
    links[q].addEventListener('click', function (e) {
      if (lastSwipe) { lastSwipe = false; e.preventDefault(); return; }
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.button && e.button !== 0)) return;
      e.preventDefault();
      openBook(this);
    });
  }
})();
