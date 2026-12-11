/* zhxsda · 书架交互
   ------------------------------------------------------------
   原先内联在 index.php（478 行），2026-12-03 外置。外置的理由不是体积，
   是 pjax：zhxs-pjax.js 检测到目标 main 里含 <script> 就退回整页刷新，
   所以只要这段还内联，首页永远是整页跳转。

   外置后 main 里没有脚本，首页重新可走无刷新翻页；代价是换页后要重新
   绑定，因此整段包进 bind()，并按 app.js 的约定串到 window.__zhxsBind。
   每个节点都在 bind() 里现查，不用闭包缓存，换页后自然指向新 DOM。 */
(function () {
    'use strict';

    /* 运行时拼出来的中文（按钮名、单位词）从页脚注入的 window.ZHXSP_I18N 取，
       取不到就用中文兜底。文案本体在 src/kernel/I18n.php */
    function ui(key, dft) {
        var t = window.ZHXSP_I18N || {};
        return typeof t[key] === 'string' && t[key] !== '' ? t[key] : dft;
    }

    /* 拖动结束后的 60ms 抑制窗口：整柜横滑与开书层共用，所以放在模块作用域 */
    var suppress = false;

    /* document 级拖动监听只留一份：pjax 每次换页都会重新 bind，
       不摘掉旧的就会越叠越多（pointermove 尤其明显） */
    var docMove = null;
    var docEnd = null;

    function bind() {
        /* ———— 一、46 册整块横滑（一条容器，三屏整屏吸附） ———— */
        var wall  = document.querySelector('.zhxs-bank');
        var books = document.querySelector('.zhxs-books');
        var pages = books ? Array.prototype.slice.call(books.querySelectorAll('.zhxs-page')) : [];
        var moved = false, down = false, startX = 0, startLeft = 0, dx = 0, userTouched = false;

        function stepW() {
            if (pages.length) { return pages[0].offsetWidth; }
            return books ? Math.max(1, books.clientWidth) : 1;
        }

        function curIdx() {
            return books ? Math.round(books.scrollLeft / Math.max(1, stepW())) : 0;
        }

        function goTo(i) {
            if (!books || !pages.length) { return; }
            i = Math.max(0, Math.min(pages.length - 1, i));
            books.scrollLeft = i * stepW();
            paintBar();
        }

        function settle() {
            if (!books || !pages.length) { return; }
            var sc = pages[1] || pages[0];
            books.scrollLeft = sc.offsetLeft;
            paintBar();
        }

        if (books) {
            settle();

            /* 竖着滚也当横滑，别让读者去够滚动条 */
            books.addEventListener('wheel', function (e) {
                if (Math.abs(e.deltaY) <= Math.abs(e.deltaX)) { return; }
                e.preventDefault();
                userTouched = true;
                books.scrollLeft += e.deltaY;
            }, { passive: false });

            books.addEventListener('pointerdown', function (e) {
                if (e.pointerType === 'mouse' && e.button !== 0) { return; }
                down = true; moved = false; userTouched = true;
                startX = e.clientX; startLeft = books.scrollLeft; dx = 0;
            });

            if (docMove) { document.removeEventListener('pointermove', docMove); }

            docMove = function (e) {
                if (!down) { return; }
                dx = e.clientX - startX;
                if (!moved && Math.abs(dx) > 8) {
                    moved = true;
                    books.style.scrollSnapType = 'none';
                    books.classList.add('is-dragging');
                }
                if (moved) { books.scrollLeft = startLeft - dx; }
            };

            document.addEventListener('pointermove', docMove);

            function endDrag(e) {
                if (!down) { return; }
                down = false;

                if (books.classList.contains('is-dragging')) {
                    books.classList.remove('is-dragging');
                    books.style.scrollSnapType = '';
                    goTo(curIdx());
                    suppress = true;
                    window.setTimeout(function () { suppress = false; }, 60);
                    return;
                }

                /* 没拖动 = 点书脊：开书 */
                if (e && e.target && wall) {
                    var hit = e.target.closest ? e.target.closest('a[data-cid]') : null;
                    if (hit && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey) {
                        e.preventDefault();
                        openBook(parseInt(hit.getAttribute('data-cid'), 10), hit);
                        suppress = true;
                        window.setTimeout(function () { suppress = false; }, 60);
                    }
                }
            }

            if (docEnd) {
                document.removeEventListener('pointerup', docEnd);
                document.removeEventListener('pointercancel', docEnd);
            }

            docEnd = endDrag;

            document.addEventListener('pointerup', docEnd);
            document.addEventListener('pointercancel', docEnd);

            /* 松手吸附到最近整屏 */
            var snapT = null;
            books.addEventListener('scroll', function () {
                paintBar();
                if (down) { return; }
                window.clearTimeout(snapT);
                snapT = window.setTimeout(function () { goTo(curIdx()); }, 110);
            });
        }

        if (wall) {
            wall.addEventListener('click', function (e) {
                if (suppress) { e.preventDefault(); e.stopPropagation(); }
            }, true);
        }

        /* 字体/图片加载会改变页宽，读者没动过才再校一次；已经滑走的不拽回中屏 */
        window.setTimeout(function () { if (!userTouched) { settle(); } }, 600);

        /* ———— 一·五、中板滑块 ———— */
        var bar = document.querySelector('.zhxs-slidebar');
        var thumb = bar ? bar.querySelector('.zhxs-slidebar-thumb') : null;
        var PAGE_N = pages.length || 3;

        var BAR_LABELS = (function () {
            var el = document.querySelector('.zhxs-bank');
            if (!el) { return []; }
            try { return JSON.parse(el.getAttribute('data-labels') || '[]'); } catch (e) { return []; }
        })();

        function paintBar() {
            if (!thumb) { return; }
            var i = curIdx();
            thumb.style.left = (i * (100 / PAGE_N)) + '%';
            if (bar) {
                bar.setAttribute('aria-valuenow', String(i + 1));
                bar.setAttribute('aria-valuetext', BAR_LABELS[i] || String(i + 1));
            }
        }

        paintBar();

        /* 键盘也能翻屏：焦点在滑块上时左右键各走一格，Home/End 到两端 */
        if (bar) {
            bar.addEventListener('keydown', function (e) {
                userTouched = true;
                if (e.key === 'ArrowLeft') {
                    e.preventDefault(); goTo(curIdx() - 1);
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault(); goTo(curIdx() + 1);
                } else if (e.key === 'Home') {
                    e.preventDefault(); goTo(0);
                } else if (e.key === 'End') {
                    e.preventDefault(); goTo(PAGE_N - 1);
                }
            });
        }

        if (thumb && books) {
            var dragging = false, bDragX = 0, bStart = 0;

            thumb.addEventListener('pointerdown', function (e) {
                dragging = true; userTouched = true;
                bDragX = e.clientX; bStart = books.scrollLeft;
                thumb.style.transition = 'none';
                thumb.setPointerCapture && thumb.setPointerCapture(e.pointerId);
                books.style.scrollSnapType = 'none';
                e.preventDefault();
            });

            thumb.addEventListener('pointermove', function (e) {
                if (!dragging) { return; }
                var span = Math.max(1, bar.clientWidth - thumb.offsetWidth);
                var d = (e.clientX - bDragX) / span * (PAGE_N - 1) * stepW();
                books.scrollLeft = bStart + d;
            });

            function endBar(e) {
                if (!dragging) { return; }
                dragging = false;
                thumb.style.transition = '';
                books.style.scrollSnapType = '';
                var box = thumb.getBoundingClientRect();
                if (e && Math.abs(e.clientX - bDragX) <= 6) {
                    goTo(curIdx() + (e.clientX < box.left + box.width / 2 ? -1 : 1));
                } else {
                    goTo(curIdx());
                }
            }

            thumb.addEventListener('pointerup', endBar);
            thumb.addEventListener('pointercancel', endBar);
        }

        /* 二、抽出翻开（骨架与绑定见 bindBook；pjax 换回首页时由它自己补数据） */
        bindBook();
    }

    /**
     * 首页书柜的数据块
     *
     * endpoint/book.php 输出 window.__zhxsBook。整页加载时 defer 顺序保证它已就绪；
     * pjax 换回首页时这段不重跑，数据缺席——那就按 .zhxs-bank 上的 data-book-src
     * 现取一次，取到后只重跑开书层（整柜横滑那层不必重建）。
     */
    var fetching = false;

    function loadBookData(retry) {
        var wall = document.querySelector('.zhxs-bank');
        var src  = wall ? wall.getAttribute('data-book-src') : '';

        if (!src || fetching || !window.fetch) { return; }

        fetching = true;

        window.fetch(src, { credentials: 'same-origin' }).then(function (r) {
            return r.text();
        }).then(function (txt) {
            var hit = txt.match(/\{[\s\S]*\}/);

            if (!hit) { return; }

            var data = JSON.parse(hit[0]);

            if (!data || !data.b || !Object.keys(data.b).length) { return; }

            window.__zhxsBook = data;
            retry();
        })['catch'](function () {
            /* 取不到就当没有：书脊仍按 <a href> 整页跳转，不影响阅读 */
        }).then(function () {
            fetching = false;
        });
    }

    function bindBook() {
        /* ———— 二、抽出翻开：一册一篇，只认 cid 与分类 ———— */
        var wall = document.querySelector('.zhxs-bank');

        /* 文章页、目录页没有书架：这一层整个跳过，别往下摸 wall */
        if (!wall) { return; }

        var SHELF = {}, POOL = [];

        try {
            var rawBook = window.__zhxsBook || {};
            SHELF = rawBook.b || {};
            POOL  = rawBook.o || [];
        } catch (err) { SHELF = {}; POOL = []; }

        if (!Object.keys(SHELF).length) {
            loadBookData(bindBook);
            return;
        }

        var book = null, spread = null, listEl = null, lastCell = null;
        var openCid = 0, pool = [], poolIdx = 0, indexMode = false, chapterMode = false, navIdx = -1;

        /* 拼进 innerHTML 的数据一律转义：分类名来自后台，含 < 会破版 */
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        function el(tag, cls, html) {
            var n = document.createElement(tag);
            if (cls) { n.className = cls; }
            if (html != null) { n.innerHTML = html; }
            return n;
        }

        /* 骨架只搭一次：左页内衬 + 右页目录 + 一层封面活页 */
        function buildBook() {
            book = el('div', 'zhxs-book');
            book.id = 'zhxs-book';

            var veil = el('div', 'zhxs-book-veil');
            var stage = el('div', 'zhxs-book-stage');
            spread = el('div', 'zhxs-book-spread');

            var pgL = el('div', 'zhxs-book-pg is-left');

            var pgR = el('div', 'zhxs-book-pg is-right');
            var hd = el('div', 'zhxs-book-hd', '<b></b><span></span><em class="zhxs-book-wc"></em>');
            listEl = el('ul', 'zhxs-book-list');
            var ft = el('div', 'zhxs-book-ft');

            var bPrev = el('button', '', '‹');
            bPrev.type = 'button';
            var bBack = el('button', 'is-back', ui('shelfBack', '放回'));
            bBack.type = 'button';
            var bNext = el('button', '', '›');
            bNext.type = 'button';
            ft.appendChild(bPrev);
            ft.appendChild(bBack);
            ft.appendChild(bNext);

            pgR.appendChild(hd);
            pgR.appendChild(listEl);
            pgR.appendChild(ft);

            var leaf = el('div', 'zhxs-book-leaf');
            leaf.innerHTML =
                '<div class="zhxs-book-back">'
                + '<div class="zhxs-book-bk-yr"></div>'
                + '<div class="zhxs-book-bk-rule"></div>'
                + '<div class="zhxs-book-seal"><span>朝</span><span>花</span><span>夕</span><span>拾</span></div>'
                + '<div class="zhxs-book-nav">'
                + '<a class="zhxs-book-step is-prev" href="#"><i>&#8249; ' + ui('shelfPrev', '上一篇') + '</i><b></b></a>'
                + '<a class="zhxs-book-step is-next" href="#"><i>' + ui('shelfNext', '下一篇') + ' &#8250;</i><b></b></a>'
                + '</div>'
                + '</div>'
                + '<div class="zhxs-book-front"><span class="zhxs-book-cover-yr"></span></div>';

            spread.appendChild(pgL);
            spread.appendChild(pgR);
            spread.appendChild(leaf);
            stage.appendChild(spread);
            book.appendChild(veil);
            book.appendChild(stage);
            document.body.appendChild(book);

            veil.addEventListener('click', closeBook);
            /* 书页以外的任何地方（遮罩、舞台留白、左右空白）点一下都合书 */
            stage.addEventListener('click', function (e) {
                if (spread.contains(e.target)) { return; }
                closeBook();
            });
            bBack.addEventListener('click', closeBook);
            bPrev.addEventListener('click', function () { shiftEntry(-1); });
            bNext.addEventListener('click', function () { shiftEntry(1); });

            Array.prototype.forEach.call(leaf.querySelectorAll('.zhxs-book-step'), function (a) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (a.classList.contains('is-off')) { return; }
                    shiftEntry(Number(a.getAttribute('data-step')) || 0);
                });
            });

            /* 目录里点任何一条：先把书合上，再跳过去 */
            listEl.addEventListener('click', function (e) {
                var a = e.target.closest ? e.target.closest('a') : null;
                if (!a) { return; }
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.button && e.button !== 0)) { return; }
                e.preventDefault();
                var href = a.href;
                closeBook();
                window.setTimeout(function () { window.location.href = href; }, 430);
            });
        }

        /* 书架整柜的排列顺序，右页从这里取相邻八册 */
        function poolOf(cid) {
            return SHELF[cid] ? POOL : [];
        }

        function render(cid) {
            var it = SHELF[cid];
            if (!it) { return; }

            openCid = cid;
            /* 这一格选了 tag：右页是大分类清单（各分类里带这个 tag 的篇数）；
               没选 tag：右页是这篇文章自己的章节；两者都没有才退回柜上相邻八册 */
            indexMode = !!(it.g && it.g.length);
            chapterMode = !!(it.h && it.h.length);
            pool = indexMode ? [] : poolOf(cid);
            poolIdx = 0;

            for (var i = 0; i < pool.length; i++) {
                if (pool[i].i === cid) { poolIdx = i; break; }
            }

            if (!pool.length) {
                pool = [{ i: cid, t: it.t, u: it.u }];
                poolIdx = 0;
            }

            /* 左页的上一篇/下一篇：按整柜书架的摆放顺序走，和右页是不是索引目录无关 */
            navIdx = -1;
            for (var q = 0; q < POOL.length; q++) {
                if (POOL[q].i === cid) { navIdx = q; break; }
            }

            var title = it.t || '';
            var len = title.length;

            var bk = spread.querySelector('.zhxs-book-bk-yr');
            bk.textContent = title;
            bk.style.fontSize = len <= 3 ? '2.5rem' : (len === 4 ? '2.05rem' : (len === 5 ? '1.7rem' : (len === 6 ? '1.45rem' : (len === 7 ? '1.25rem' : '1.1rem'))));

            var cov = spread.querySelector('.zhxs-book-cover-yr');
            cov.textContent = title;
            cov.style.fontSize = len <= 4 ? '1.7rem' : (len <= 6 ? '1.35rem' : '1.05rem');

            var hd = spread.querySelector('.zhxs-book-hd');
            hd.querySelector('b').textContent = title;
            hd.querySelector('span').textContent = (it.d || '') + (it.c ? ' · ' + it.c : '');
            var wc = hd.querySelector('.zhxs-book-wc');
            if (wc) { wc.textContent = it.w ? (it.w + ' ' + ui('shelfWords', '字') + ' · ' + ui('shelfAbout', '约') + ' ' + it.m + ' ' + ui('shelfMin', '分钟')) : ''; }

            listEl.innerHTML = '';

            if (indexMode) {
                /* 第一条路：每个一级分类一行（年代索引固定第一行），右列是这个分类里带该 tag 的篇数 */
                (it.g || []).forEach(function (g) {
                    var zero = !g.count;
                    var li = el('li', zero ? 'is-grp is-zero' : 'is-grp');
                    var node;

                    if (zero) {
                        node = el('span', 'zhxs-grp is-off', '<span class="gn">' + esc(g.name) + '</span><span class="gc"><b>0</b> ' + ui('shelfUnit', '篇') + '</span>');
                    } else {
                        node = el('a', 'zhxs-grp', '<span class="gn">' + esc(g.name) + '</span><span class="gc"><b>' + g.count + '</b> ' + ui('shelfUnit', '篇') + '</span>');
                        node.href = g.url;
                    }

                    li.appendChild(node);
                    listEl.appendChild(li);
                });
            } else if (chapterMode) {
                /* 第二条路：这本书自己的章节，点一节就进文章 */
                it.h.forEach(function (h, idx) {
                    var li = el('li', idx === 0 ? 'is-cur' : '');
                    var a  = el('a', '', '<span class="no">' + String(idx + 1).padStart(2, '0') + '</span><span class="nm">' + esc(h.t) + '</span>');
                    a.href = it.u;
                    li.appendChild(a);
                    listEl.appendChild(li);
                });
            } else {
                /* 既没选 tag 又没有章节：退回柜上相邻八册 */
                var n = 8;
                var start = Math.max(0, Math.min(poolIdx - Math.floor(n / 2), pool.length - n));

                for (var k = start; k < Math.min(pool.length, start + n); k++) {
                    var row = pool[k];
                    var li = el('li', row.i === cid ? 'is-gist is-cur' : '');
                    var no = row.i === cid ? ui('shelfNow', '今') : String(k - start + 1).padStart(2, '0');
                    var a = el('a', '', '<span class="no">' + no + '</span><span class="nm">' + esc(row.t) + '</span>');
                    a.href = row.u;
                    li.appendChild(a);
                    listEl.appendChild(li);
                }
            }

            var bPrev = spread.querySelector('.zhxs-book-ft button:first-child');
            var bNext = spread.querySelector('.zhxs-book-ft button:last-child');
            var navPrev = spread.querySelector('.zhxs-book-step.is-prev');
            var navNext = spread.querySelector('.zhxs-book-step.is-next');

            var prevBook = navIdx > 0 ? POOL[navIdx - 1] : null;
            var nextBook = navIdx >= 0 && navIdx < POOL.length - 1 ? POOL[navIdx + 1] : null;

            bPrev.textContent = prevBook ? '‹ ' + prevBook.t : '‹';
            bPrev.disabled = !prevBook;
            bNext.textContent = nextBook ? nextBook.t + ' ›' : '›';
            bNext.disabled = !nextBook;

            [[navPrev, prevBook, -1], [navNext, nextBook, 1]].forEach(function (pair) {
                var node = pair[0], target = pair[1], step = pair[2];
                if (!node) { return; }
                node.classList.toggle('is-off', !target);
                node.querySelector('b').textContent = target ? target.t : (step < 0 ? ui('shelfFirst', '已是首册') : ui('shelfLast', '已是末册'));
                node.setAttribute('data-step', String(step));
            });
        }

        /* 连按左右键时按「累计目标」走，且只保留最后一个定时器：不会丢步，也不会两次渲染打架 */
        var shiftTimer = null, shiftTarget = -1;

        function shiftEntry(step) {
            /* 索引模式下右页不翻，但左页的上一篇/下一篇仍按柜上顺序换册 */
            var list = indexMode ? POOL : pool;
            var base = indexMode ? navIdx : (shiftTarget >= 0 ? shiftTarget : poolIdx);
            var j = base + step;
            if (j < 0 || j >= list.length) { return; }

            shiftTarget = j;
            var pg = spread.querySelector('.zhxs-book-pg.is-right');
            pg.style.transition = 'opacity .18s';
            pg.style.opacity = '0';
            window.clearTimeout(shiftTimer);
            shiftTimer = window.setTimeout(function () {
                render(list[j].i);
                pg.style.opacity = '1';
                shiftTarget = -1;
            }, 160);
        }

        function openBook(cid, cell) {
            if (!book) { buildBook(); }
            if (!SHELF[cid]) { return; }

            lastCell = cell || null;
            render(cid);
            book.classList.add('is-on');
            document.body.classList.add('zhxs-book-lock');

            window.requestAnimationFrame(function () {
                book.classList.add('is-open');
                window.setTimeout(function () { spread.classList.add('is-flipped'); }, 120);
            });

            document.addEventListener('keydown', onKey, true);
        }

        function closeBook() {
            if (!book) { return; }
            spread.classList.remove('is-flipped');
            book.classList.remove('is-open');
            document.removeEventListener('keydown', onKey, true);
            window.clearTimeout(shiftTimer);
            shiftTarget = -1;
            document.body.classList.remove('zhxs-book-lock');
            window.setTimeout(function () {
                if (book && !book.classList.contains('is-open')) { book.classList.remove('is-on'); }
            }, 420);
            if (lastCell && lastCell.focus) {
                lastCell.focus({ preventScroll: true });
                lastCell = null;
            }
        }

        function onKey(e) {
            if (!book || !book.classList.contains('is-on')) { return; }
            if (e.key === 'Escape') { e.preventDefault(); closeBook(); }
            else if (e.key === 'ArrowLeft') { e.preventDefault(); shiftEntry(-1); }
            else if (e.key === 'ArrowRight') { e.preventDefault(); shiftEntry(1); }
        }

        /* 点书脊：先翻书，href 只作无脚本时的退路。
           取数回来后 bindBook 会再跑一遍，旧监听先摘掉，免得到时候一次点击开两回书 */
        if (wall.__zhxsBookClick) {
            wall.removeEventListener('click', wall.__zhxsBookClick);
        }

        wall.__zhxsBookClick = function (e) {
            if (suppress) { return; }
            var a = e.target.closest ? e.target.closest('a[data-cid]') : null;
            if (!a) { return; }
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.button && e.button !== 0)) { return; }
            e.preventDefault();
            openBook(parseInt(a.getAttribute('data-cid'), 10), a);
        };

        wall.addEventListener('click', wall.__zhxsBookClick);
    }

    bind();

    /* 与 app.js / 侧栏脚本同一套链式约定：不覆盖别人的 bind，只在后面追加 */
    var prev = window.__zhxsBind;
    window.__zhxsBind = function () {
        if (typeof prev === 'function') { prev(); }
        bind();
    };
})();
