/* zhxsda · 无刷新翻页：只换 main，侧栏（含播放器）原地保留。
   播放器在 aside 里，aside 不重建 → 音频实例和播放进度都不会断。
   出问题在地址后加 ?no-pjax=1 即可退回整页刷新。 */
(function () {
    'use strict';

    if (window.__zhxsPjaxLoaded) {
        return;
    }

    /* 兜底开关：整页刷新模式（?no-pjax=1）。必须在打标记之前判断 */
    if (/(?:^|[?&])no-pjax(?:=|&|$)/i.test(window.location.search)) {
        return;
    }

    window.__zhxsPjaxLoaded = true;

    var MAIN = 'main.zhxs-main';
    var ASIDE = 'aside.zhxs-side';
    var busy = false;
    var pending = null;

    var hasHash = function (href) {
        return href.indexOf('#') > -1;
    };

    /* 哪些链接不走 PJAX：外链、锚点、后台、评论动作、feed、静态资源…… */
    var skip = function (a) {
        var href = a.getAttribute('href');

        if (!href || href.charAt(0) === '#') {
            return true;
        }

        if (a.hasAttribute('data-no-pjax') || a.getAttribute('rel') === 'external') {
            return true;
        }

        if (a.target && a.target !== '' && a.target !== '_self') {
            return true;
        }

        if (a.hasAttribute('download')) {
            return true;
        }

        if (/^(mailto:|tel:|javascript:)/i.test(href)) {
            return true;
        }

        var u;

        try {
            u = new URL(href, window.location.href);
        } catch (e) {
            return true;
        }

        if (u.origin !== window.location.origin) {
            return true;
        }

        if (hasHash(href)) {
            return true;
        }

        if (u.pathname === window.location.pathname && u.search === window.location.search) {
            return true;
        }

        if (/^\/(admin|action|panel)\//.test(u.pathname) || u.pathname === '/install.php') {
            return true;
        }

        if (/^\/feed/.test(u.pathname) || /^\/(usr|var)\//.test(u.pathname)) {
            return true;
        }

        if (/\.(xml|rss|atom|json|zip|png|jpe?g|gif|webp|svg|ico|mp3|m4a|flac|ogg|wav|mp4|webm|pdf)$/i.test(u.pathname)) {
            return true;
        }

        return false;
    };

    /* head 里的地址类元信息：canonical、og:url、description 这些，翻页后要跟着换，
       否则分享出去还是上一页的摘要。只改已存在的同名节点，不新造标签 */
    var HEAD_MAP = [
        ['link[rel="canonical"]', 'href'],
        ['meta[name="description"]', 'content'],
        ['meta[property="og:url"]', 'content'],
        ['meta[property="og:title"]', 'content'],
        ['meta[property="og:description"]', 'content'],
        ['meta[name="twitter:title"]', 'content'],
        ['meta[name="twitter:description"]', 'content']
    ];

    var syncHead = function (doc) {
        HEAD_MAP.forEach(function (pair) {
            var fresh = doc.querySelector(pair[0]);

            if (!fresh) {
                return;
            }

            var val = fresh.getAttribute(pair[1]);

            if (val === null || val === '') {
                return;
            }

            var cur = document.querySelector(pair[0]);

            if (cur) {
                if (cur.getAttribute(pair[1]) !== val) {
                    cur.setAttribute(pair[1], val);
                }
            }
        });
    };

    /* 侧栏要跟着当前页变的是分类的 is-active / is-parent，其余结构不动。
       关键：同一个分类地址在侧栏里有两份节点——宽屏的列表项 .zhxs-side-link，
       和窄屏的胶囊 .zhxs-chip（后者只是 display:none，仍留在 DOM 里）。
       以前拿 href 当唯一键、整串 className 覆盖，后遍历到的胶囊类名会盖掉列表项，
       于是一点分类，宽屏下的目录整排变成胶囊。现在按类型分开配对，只同步状态类。 */
    var syncAside = function (doc) {
        var next = doc.querySelector(ASIDE);
        var now = document.querySelector(ASIDE);

        if (!next || !now) {
            return;
        }

        var STATES = ['is-active', 'is-parent', 'is-empty'];

        var syncKind = function (sel) {
            var fresh = {};

            Array.prototype.forEach.call(next.querySelectorAll(sel), function (a) {
                var key = a.getAttribute('href');

                if (!key) {
                    return;
                }

                (fresh[key] = fresh[key] || []).push(a);
            });

            Array.prototype.forEach.call(now.querySelectorAll(sel), function (a) {
                var key = a.getAttribute('href');
                var peer = key ? fresh[key] : null;

                if (!peer || !peer.length) {
                    return;
                }

                STATES.forEach(function (s) {
                    if (peer[0].classList.contains(s)) {
                        a.classList.add(s);
                    } else {
                        a.classList.remove(s);
                    }
                });

                if (peer[0].getAttribute('aria-current') === 'page') {
                    a.setAttribute('aria-current', 'page');
                } else {
                    a.removeAttribute('aria-current');
                }
            });
        };

        syncKind('a.zhxs-side-link');
        syncKind('a.zhxs-chip');
    };

    var apply = function (doc, url, pop) {
        var next = doc.querySelector(MAIN);
        var now = document.querySelector(MAIN);

        if (!next || !now) {
            window.location.assign(url);
            return;
        }

        /* 主区带「会执行的」脚本时整页刷新：异步插进来的 script 不会执行，
           与其半残不如换页。

           但 type="application/json" / "ld+json" 只是数据载体，不含代码，
           要放行——首页书架的数据块 zhxs-book-data 就是这一类。2026-12-03
           起首页的交互脚本已外置到 assets/，main 里只剩这个数据块，
           首页因此可以走无刷新翻页。 */
        var liveScript = false;

        Array.prototype.forEach.call(next.querySelectorAll('script'), function (s) {
            /* data-zhxs-once：只在整页加载时跑一次的定位脚本（书架初始落到中屏）。
               它必须内联在书架后面，才能早于首次绘制执行；而 pjax 换页时
               innerHTML 插进来的脚本本来就不会执行，代价由 settle() 补齐，
               没必要为它放弃无刷新翻页。 */
            if (s.hasAttribute('data-zhxs-once')) {
                return;
            }

            var t = (s.getAttribute('type') || '').toLowerCase().split(';')[0].trim();

            if (t !== 'application/json' && t !== 'application/ld+json') {
                liveScript = true;
            }
        });

        if (liveScript) {
            window.location.assign(url);
            return;
        }

        syncAside(doc);
        syncHead(doc);
        now.parentNode.replaceChild(next, now);

        if (doc.title) {
            document.title = doc.title;
        }

        try {
            if (pop) {
                /* 后退/前进已经由浏览器改好地址 */
                void 0;
            } else {
                window.history.pushState({ zhxs: 1 }, '', url);
            }
        } catch (e) {}

        if (!pop) {
            window.scrollTo(0, 0);
        }

        if (typeof window.__zhxsBind === 'function') {
            window.__zhxsBind();
        }
    };

    var navigate = function (url, pop) {
        if (busy) {
            /* 加载途中又点了一下：记住最后一次，等这批完成再走，避免点击被吞 */
            pending = [url, pop];
            return;
        }

        busy = true;

        /* 8 秒还拿不到就退回整页跳转，别让导航卡死 */
        var ctrl = typeof AbortController === 'function' ? new AbortController() : null;
        var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 8000) : null;

        var done = function () {
            if (timer) {
                clearTimeout(timer);
            }

            busy = false;

            if (pending) {
                var next = pending;
                pending = null;
                navigate(next[0], next[1]);
            }
        };

        fetch(url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
            .then(function (res) {
                var type = res.headers.get('content-type') || '';

                if (!res.ok || type.indexOf('text/html') === -1) {
                    throw new Error('not html');
                }

                return res.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                apply(doc, url, pop);
                done();
            })
            .catch(function () {
                done();
                window.location.assign(url);
            });
    };

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }

        var a = e.target.closest ? e.target.closest('a[href]') : null;

        if (!a || skip(a)) {
            return;
        }

        e.preventDefault();
        navigate(a.href, false);
    });

    window.addEventListener('popstate', function () {
        navigate(window.location.href, true);
    });

    /* 供页面里其他脚本跳转时复用（目前没用到，留着好接线） */
    window.__zhxsNavigate = function (url) {
        navigate(url, false);
    };
})();
