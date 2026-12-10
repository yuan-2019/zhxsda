/* zhxsda · 前台脚本。文案由 footer.php 内联注入的 window.ZHXSP_I18N 提供 */
(function () {
    /* 界面文案由 footer.php 以 window.ZHXSP_I18N 注入，取不到就用中文兜底 */
    var I18N = window.ZHXSP_I18N || {};
    var COPY_TEXT = I18N.copy || '复制链接';
    var COPIED_TEXT = I18N.copied || '已复制';
    var COLLAPSE_TEXT = I18N.collapse || '收起';
    /* 夜间模式按钮（站名后面那个小圆钮）：
       三态循环 跟随系统 → 亮色 → 暗色；读者自己的选择存本机，优先于后台那个默认值。
       localStorage 不可用时退到内存变量，点击当次仍然生效，只是刷新后回到默认 */
    (function () {
        var btn = document.getElementById('zhxs-scheme');

        if (!btn) {
            return;
        }

        var root  = document.documentElement;
        var ORDER = ['auto', 'light', 'dark'];
        var mem   = null;

        var ICON = {
            auto:  '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 3.4v17.2a8.6 8.6 0 0 0 0-17.2z" fill="currentColor"/></svg>',
            light: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.6" fill="currentColor"/><path d="M12 1.8v2.6M12 19.6v2.6M1.8 12h2.6M19.6 12h2.6M4.6 4.6l1.9 1.9M17.5 17.5l1.9 1.9M19.4 4.6l-1.9 1.9M6.5 17.5l-1.9 1.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
            dark:  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 9.79 9.79z" fill="currentColor"/></svg>'
        };

        var LABEL = I18N.scheme || {
            auto:  '跟随系统，点一下变亮色',
            light: '亮色，点一下变暗色',
            dark:  '暗色，点一下回到跟随系统'
        };

        var COLOR = { light: '#f6f3ec', dark: '#1b1a18' };

        var read = function () {
            if (mem) {
                return mem;
            }

            try {
                var v = localStorage.getItem('zhxsScheme');
                return (v === 'light' || v === 'dark' || v === 'auto') ? v : 'auto';
            } catch (e) {
                return 'auto';
            }
        };

        /* 手机地址栏那条颜色跟着走：跟随系统时给两条带 media 的，锁定时给一条 */
        var paintMeta = function (state) {
            var old = document.querySelectorAll('meta[name="theme-color"]');

            Array.prototype.forEach.call(old, function (m) {
                m.parentNode.removeChild(m);
            });

            var add = function (color, media) {
                var m = document.createElement('meta');
                m.setAttribute('name', 'theme-color');
                m.setAttribute('content', color);

                if (media) {
                    m.setAttribute('media', media);
                }

                document.head.appendChild(m);
            };

            if (state === 'auto') {
                add(COLOR.light, '(prefers-color-scheme: light)');
                add(COLOR.dark, '(prefers-color-scheme: dark)');
            } else {
                add(COLOR[state]);
            }
        };

        var apply = function (state) {
            if (state === 'light' || state === 'dark') {
                root.setAttribute('data-theme', state);
            } else {
                var def = root.getAttribute('data-theme-default');

                if (def === 'light' || def === 'dark') {
                    root.setAttribute('data-theme', def);
                } else {
                    root.removeAttribute('data-theme');
                }
            }

            btn.innerHTML = ICON[state];
            btn.setAttribute('title', LABEL[state]);
            btn.setAttribute('aria-label', LABEL[state]);
            btn.setAttribute('aria-pressed', state === 'dark' ? 'true' : 'false');
            paintMeta(state);
        };

        btn.hidden = false;
        btn.innerHTML = ICON[read()];
        btn.setAttribute('title', LABEL[read()]);
        btn.setAttribute('aria-label', LABEL[read()]);

        btn.addEventListener('click', function () {
            var next = ORDER[(ORDER.indexOf(read()) + 1) % 3];
            mem = next;

            try {
                localStorage.setItem('zhxsScheme', next);
            } catch (e) {}

            apply(next);
        });
    })();

    /* 顶栏时钟：服务端给出初始时间，之后按浏览器本地时间每秒走动 */
    var clock = document.getElementById('zhxs-clock');

    if (clock) {
        var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
        var tick = function () {
            var d = new Date();
            clock.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        };
        tick();
        setInterval(tick, 1000);
    }

    /* 顶栏定位块：页面画完再补一次 IP → 地理 → 天气。
       服务端只读缓存，所以第三方接口慢或挂都不影响首字节；
       取不到就保留原有内容（IP 或城市），不重试、不报错 */
    (function () {
        var block = document.querySelector('.zhxs-place[data-zhxs-weather]');

        if (!block || typeof window.fetch !== 'function') {
            return;
        }

        var url = block.getAttribute('data-zhxs-weather');

        var paint = function (data) {
            if (!data || !data.level || data.level === 'none' || data.level === 'ip') {
                return;
            }

            block.removeAttribute('data-zhxs-weather');

            var wrap = document.createElement('span');
            wrap.className = 'zhxs-place-weather';

            var city = document.createElement('span');
            city.className = 'zhxs-weather-city';
            city.textContent = data.city || '';
            wrap.appendChild(city);

            if (data.level === 'weather') {
                if (data.text) {
                    var txt = document.createElement('span');
                    txt.className = 'zhxs-weather-text';
                    txt.textContent = data.text;
                    wrap.appendChild(txt);
                }

                var temp = document.createElement('b');
                temp.className = 'zhxs-weather-temp';
                temp.textContent = data.temp || '';
                wrap.appendChild(temp);
            }

            block.textContent = '';
            block.appendChild(wrap);
        };

        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(paint)
            .catch(function () {});
    })();

    /* 分类块里「＋N」：点开把其余子分类以浮层盖在下面几块之上，块高和栅格都不变。
       这段会被 PJAX 反复调用（换了 main 就要重绑），按钮打 data 标记防重复绑定 */
    var openedGate = null;

    var closeGate = function () {
        if (!openedGate) {
            return;
        }

        openedGate.classList.remove('is-expanded');
        var btn = openedGate.querySelector('[data-zhxs-more]');

        if (btn) {
            btn.setAttribute('aria-expanded', 'false');
        }

        openedGate = null;
    };

    var bindGates = function () {
        closeGate();

        Array.prototype.forEach.call(document.querySelectorAll('[data-zhxs-more]'), function (btn) {
            if (btn.dataset.zhxsGateBound) {
                return;
            }

            var gate = btn.closest('.zhxs-gate');

            if (!gate) {
                return;
            }

            btn.dataset.zhxsGateBound = '1';

            btn.addEventListener('click', function (e) {
                e.preventDefault();

                var wasOpen = gate.classList.contains('is-expanded');
                closeGate();

                if (!wasOpen) {
                    gate.classList.add('is-expanded');
                    btn.setAttribute('aria-expanded', 'true');
                    openedGate = gate;
                }
            });
        });
    };

    /* 点浮层外面、或按 Esc 就收起来：只绑一次，作用于当前展开的那块 */
    document.addEventListener('click', function (e) {
        if (openedGate && !openedGate.contains(e.target)) {
            closeGate();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeGate();
        }
    });

    /* 侧栏播放器：曲目来自侧栏里那段 JSON，播放/暂停/上一首/下一首 */
    (function () {
        var player = document.querySelector('[data-zhxs-player]');

        if (!player) {
            return;
        }

        var listNode = player.querySelector('[data-zhxs-list]');
        var list = [];

        try {
            list = JSON.parse(listNode.textContent || '[]');
        } catch (e) {
            list = [];
        }

        if (!list.length) {
            return;
        }

        var titleEl = player.querySelector('[data-zhxs-title]');
        var toggle = player.querySelector('[data-zhxs-toggle]');
        var audio = new Audio();
        var index = 0;

        audio.preload = 'none';

        var paint = function () {
            var playing = !audio.paused && !audio.ended;
            /* 按钮是图标：播放为三角，暂停为两条竖线 */
            toggle.textContent = playing ? '❚❚' : '▶';
            toggle.classList.toggle('is-playing', playing);
        };

        var load = function (i, autoplay) {
            index = (i + list.length) % list.length;
            audio.src = list[index].src;
            titleEl.textContent = list[index].name;

            if (autoplay) {
                audio.play().catch(function () {});
            }
        };

        audio.addEventListener('play', paint);
        audio.addEventListener('pause', paint);
        audio.addEventListener('ended', function () { load(index + 1, true); });

        load(0, false);

        toggle.addEventListener('click', function () {
            if (!audio.src) {
                load(index, true);
                return;
            }

            if (audio.paused) {
                audio.play().catch(function () {});
            } else {
                audio.pause();
            }
        });

        player.querySelector('[data-zhxs-prev]').addEventListener('click', function () {
            load(index - 1, !audio.paused);
        });

        player.querySelector('[data-zhxs-next]').addEventListener('click', function () {
            load(index + 1, !audio.paused);
        });
    })();

    /* 复制链接：同样要能被 PJAX 反复调用，按键打 data 标记防重复 */
    var bindCopy = function () {
        Array.prototype.forEach.call(document.querySelectorAll('[data-zhxs-copy]'), function (btn) {
            if (btn.dataset.zhxsCopyBound) {
                return;
            }

            btn.dataset.zhxsCopyBound = '1';

            btn.addEventListener('click', function () {
                var text = btn.getAttribute('data-zhxs-copy');
                var done = function () {
                    var old = btn.textContent;
                    btn.textContent = COPIED_TEXT;
                    setTimeout(function () { btn.textContent = old; }, 1400);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done, function () { window.prompt(COPY_TEXT, text); });
                } else {
                    window.prompt(COPY_TEXT, text);
                }
            });
        });
    };

    /* 页面内会随 main 一起被替换的那部分绑定，统一在这里重跑；
       PJAX 换页后调用 window.__zhxsBind() 即可，不重载整个脚本、不动侧栏播放器 */
    var bindDynamic = function () {
        bindGates();
        bindCopy();
    };

    bindDynamic();
    window.__zhxsBind = bindDynamic;
})();

/* 左栏分类折叠（2026-11-30）：点分类名展开「目录 / 盘点 / 子分类」，一次只开一个。
   没有脚本、或后台把折叠设成「全部展开」时，面板常驻可见——样式表只在 .is-fold 下才隐藏 */
(function () {
    if (window.__zhxsFoldBound) {
        return;
    }

    window.__zhxsFoldBound = true;

    var navOf = function () {
        return document.querySelector('.zhxs-side-nav');
    };

    /* PJAX 换页后 a 上的 is-active / is-parent 会被同步，整组的 is-open 不会，这里重建一遍 */
    var syncOpen = function () {
        var nav = navOf();

        if (!nav) {
            return;
        }

        if (nav.getAttribute('data-zhxs-sidefold') === '1') {
            nav.classList.add('is-fold');
        }

        Array.prototype.forEach.call(nav.querySelectorAll('.zhxs-side-item.is-open'), function (x) {
            x.classList.remove('is-open');
        });

        Array.prototype.forEach.call(nav.querySelectorAll('.zhxs-side-item'), function (item) {
            var a = item.querySelector('a[data-zhxs-fold]');

            if (!a) {
                return;
            }

            if (a.classList.contains('is-active') || a.classList.contains('is-parent')) {
                item.classList.add('is-open');
            }
        });
    };

    document.addEventListener('click', function (e) {
        var nav = navOf();

        if (!nav || !nav.classList.contains('is-fold')) {
            return;
        }

        var a = e.target.closest ? e.target.closest('a[data-zhxs-fold]') : null;

        if (!a || !nav.contains(a)) {
            return;
        }

        var item = a.parentNode;

        if (!item || !item.classList.contains('zhxs-side-item')) {
            return;
        }

        var wasOpen = item.classList.contains('is-open');

        Array.prototype.forEach.call(nav.querySelectorAll('.zhxs-side-item.is-open'), function (x) {
            x.classList.remove('is-open');
        });

        if (!wasOpen) {
            item.classList.add('is-open');
        }

        e.preventDefault();
    }, false);

    syncOpen();

    var oldBind = window.__zhxsBind;

    window.__zhxsBind = function () {
        if (typeof oldBind === 'function') {
            oldBind();
        }

        syncOpen();
    };
})();

/* 左栏目录柜的指针（2026-12-01）：一枚铜三角，跟着「打开的那一格 / 正指着的那一格」走。
   指针以列表为定位基准，整页滚动时它跟着列表一起走，不会错位 */
(function () {
    if (window.__zhxsPtrBound) {
        return;
    }

    window.__zhxsPtrBound = true;

    var listOf = function () {
        var nav = document.querySelector('.zhxs-side-nav');
        return nav ? nav.querySelector('.zhxs-side-list') : null;
    };

    var ptr = null;

    var ensure = function () {
        var list = listOf();

        if (!list) {
            return null;
        }

        var old = list.querySelector('.zhxs-side-pointer');

        if (ptr && ptr.parentNode === list) {
            return ptr;
        }

        if (old) {
            old.parentNode.removeChild(old);
        }

        ptr = document.createElement('span');
        ptr.className = 'zhxs-side-pointer';
        ptr.setAttribute('aria-hidden', 'true');
        list.appendChild(ptr);

        return ptr;
    };

    /* 指哪一格就指哪一行：一级抽屉、抽开后的子分类行都算数。
       位置用与列表的矩形差来算，不受各层 offsetParent 影响 */
    var place = function (row) {
        var p = ensure();
        var list = listOf();

        if (!p || !list) {
            return;
        }

        if (!row) {
            p.classList.remove('is-on');
            return;
        }

        var lr = list.getBoundingClientRect();
        var rr = row.getBoundingClientRect();
        var lead = Math.max(0, Math.round(rr.left - lr.left));

        p.style.top = Math.round(rr.top - lr.top + rr.height / 2) + 'px';
        p.style.setProperty('--lead', lead + 'px');
        p.classList.add('is-on');
    };

    var rowOf = function (target) {
        if (!target || !target.closest) {
            return null;
        }

        return target.closest('.zhxs-side-kids li, .zhxs-side-item');
    };

    var openItem = function () {
        var list = listOf();
        return list ? list.querySelector('.zhxs-side-item.is-open') : null;
    };

    window.__zhxsPtrSync = function () {
        place(openItem());
    };

    document.addEventListener('pointerover', function (e) {
        var list = listOf();

        if (!list) {
            return;
        }

        var row = rowOf(e.target);

        if (row && list.contains(row)) {
            place(row);
        }
    }, false);

    document.addEventListener('pointerout', function (e) {
        var list = listOf();

        if (!list) {
            return;
        }

        var row = rowOf(e.target);

        if (!row || !list.contains(row)) {
            return;
        }

        /* 还在这一格里面挪（行 → 托盘 → 子分类行）就交给 pointerover 接着指，
           真离开这一格才退回「打开的那一格」 */
        var item = row.closest('.zhxs-side-item');

        if (e.relatedTarget && item && item.contains(e.relatedTarget)) {
            return;
        }

        place(openItem());
    }, false);

    document.addEventListener('click', function () {
        window.setTimeout(function () { place(openItem()); }, 0);
    }, false);

    window.addEventListener('resize', function () { place(openItem()); });
    window.addEventListener('load', function () { place(openItem()); });

    /* PJAX 换页会重画左栏，指针要重新挂到新的列表上、重新对齐打开的那一格 */
    var oldBind = window.__zhxsBind;

    window.__zhxsBind = function () {
        if (typeof oldBind === 'function') {
            oldBind();
        }

        window.setTimeout(function () { place(openItem()); }, 0);
    };

    place(openItem());
})();

