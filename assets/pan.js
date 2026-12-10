/* zhxsda · 横向平移
   页面比窗口宽时（走廊在右侧），按住空白处左右拖动即可平移，像拖桌面一样。
   原先内联在 index.php，随书架脚本一起外置。只依赖 document，不需要重绑。 */
/* 页面比窗口宽时（走廊在右侧），按住空白处左右拖动即可平移，像拖桌面一样 */
(function () {
    var doc = document.documentElement;
    var down = false, moved = false, sx = 0, sl = 0, lock = null, raf = 0;

    function over() { return doc.scrollWidth - doc.clientWidth; }
    function sync() {
        if (over() > 2) { doc.classList.add('zhxs-pan-ready'); }
        else { doc.classList.remove('zhxs-pan-ready'); }
    }
    sync();
    window.addEventListener('resize', sync);
    window.addEventListener('scroll', function () {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(sync);
    });

    function blocked(el) {
        if (!el || !el.closest) { return true; }
        /* 书柜、翻屏条、链接和表单都留给原生的点击/翻页手势 */
        return !!el.closest('a, button, input, textarea, select, [role="slider"], .zhxs-bank, .zhxsp-desk, [data-nopan]');
    }

    document.addEventListener('pointerdown', function (e) {
        if (over() <= 2) { return; }
        if (e.pointerType === 'mouse' && e.button !== 0) { return; }
        if (blocked(e.target)) { return; }
        lock = e.target;
        down = true; moved = false;
        sx = e.clientX; sl = window.scrollX;
        doc.classList.add('zhxs-panning');
    });

    document.addEventListener('pointermove', function (e) {
        if (!down) { return; }
        var dx = e.clientX - sx;
        if (!moved && Math.abs(dx) < 6) { return; }
        moved = true;
        window.scrollTo(sl - dx, window.scrollY);
        e.preventDefault();
    }, { passive: false });

    function end() {
        if (!down) { return; }
        down = false;
        doc.classList.remove('zhxs-panning');
        if (moved && lock) {
            /* 拖动结束时吞掉这次 click，避免误触链接 */
            var swallow = function (ev) { ev.stopPropagation(); ev.preventDefault(); };
            document.addEventListener('click', swallow, { capture: true, once: true });
            setTimeout(function () { document.removeEventListener('click', swallow, true); }, 0);
        }
        lock = null;
    }

    document.addEventListener('pointerup', end);
    document.addEventListener('pointercancel', end);
})();
