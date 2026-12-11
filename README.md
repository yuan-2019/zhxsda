# 朝花夕拾档案版 · zhxsda

一套按 Typecho 1.2–1.3 主题规范写的「档案馆」主题：首页不是时间线，而是一座书柜。

![首页：书架、分类行与左栏](docs/img/home-full.png)

![点开一本书：左页书名，右页按分类列篇数](docs/img/book-open.png)

主题不建表、不改表结构、不依赖插件；页面内容全部来自 `typecho_contents / metas / relationships / options` 与主题设置，模板里不写死文章、分类或 cid。

- **演示**：<https://blog.ouzo.dpdns.org>（书架、开书层、走廊页都在线上跑着）
- **下载**：仓库 `beta0.3` 标签的源码包，或 `git clone` 后把 `zhxsda` 目录放进 `usr/themes/`
- **兼容**：Typecho 1.2.1 – 1.3.0
- **PHP**：7.4 – 8.3
- **目录名**：必须是 `zhxsda`（主题标识与设置项 `theme:zhxsda` 同名，改名会读不到设置）
- **许可证**：MIT，见 `LICENSE`

## 界面构成

- **书架**：三屏横滑，每屏上下两排、每排 20 格，共 120 格；每排右端可放置顶册，六屏位置合计 6 个置顶位。
- **分类行**：4 列 × 3 行，一级分类各占一本深色书脊（两位编号 + 篇数），下面挂子类书脊；没有文章的类显示灰书脊。
- **最近更新**：最下面一排，按发布时间取满。
- **开书层**：点书脊打开。左页竖排书名与上一册/下一册，右页是本册的目录——按「本书 mid ∩ 所选分类 ∩ 标签」列出各分类篇数，点一行就进对应的筛选列表；没配规则的书退回「柜上相邻八册」，带章节的书直接列章节。
- **左栏**：简介卡、每日一句、CD 机播放列表、分类树（编号/条数/折叠/盘点入口/年代入口）、站点统计。
- **走廊页**（可选）：`page-corridor.php`，按年代分段的书脊墙，适合年代型内容站。没设年代轴时这一页只给一段说明，不画空格子。

## 安装

1. 整个目录放到 `usr/themes/zhxsda/`。
2. 后台「控制台 → 外观」启用「朝花夕拾档案版」。
3. 「设置外观」按五段填；全空也能跑，只是书柜是空的。

更细的部署与迁移步骤见 [`docs/安装与设置.md`](docs/安装与设置.md)。

## 后台设置（五段）

顶部是一条「设置目录」，直达五段；下方一张只读「当前状态」卡（书柜 N/120、置顶 N/6、分类行 N 个、容器分类 N 个）。

| 段 | 关键项 | 说明 |
| --- | --- | --- |
| 一、书柜 | 三屏提示文字、书柜格位表、六排 cid、每排标签、置顶 6 册 | 一张表管全部 120 格：填 cid、回显文章名、给这一排选右页要用的标签。整排可粘贴 20 个 cid 或一键清空；全空的排折叠成一行；置顶框填 cid 后自动回显书名 |
| 二、分类与侧栏 | 本站简介、每日一句、播放列表、统计开关与项目、分类顺序/隐藏/编号/条数、盘点入口、年代入口、折叠 | 分类顺序与隐藏按缩略名或 mid 写；编号按左栏实际顺序生成 01、02…；分类条数为「含子分类并去重」的已发布篇数 |
| 三、站点标识与页脚 | 副标题、语言代码、Logo、Favicon、页脚文字、RSS 入口、夜间模式 | 纯展示；Logo 留空时左栏不出图 |
| 四、首页与列表 | 档案馆名称、容器分类缩略名、摘要字数、阅读速度、阅读量计数、走廊页年代分段、封面兜底换域 | 容器分类只用来挂文章（默认 `archive,catalog,years`），首页分类行与右页面板都跳过；开启阅读量计数会写 `typecho_fields`；年代分段一行一段 `段标题\|一上\|一下\|二上\|二下`，留空用内置 1949–2049；兜底换域一行一条 `源域名\|目标域名`，留空不改写 |
| 五、顶栏与外链 | 天气开关、备用城市、信任反向代理头 | 天气走公开接口，关掉则整块不请求；备用城市用于取不到访客 IP 时兜底 |

## 书架与开书层怎么工作

- 每一格只认 cid。`0` 或空＝空册；同一 cid 可以出现在多格。
- 一排可以带一个标签：翻开这一排的书时，右页按「全站各一级分类 ∩ 该标签」列篇数，点进去就是 `/?tag=<tagMid>&cat=<catMid>`。
- 不带标签时，右页列这本书自己的章节（有 `<!-- more -->` 分节或标题分节）或相邻八册。
- 置顶六格既可以手填 cid，也可以在文章自定义字段里写 `pin = 1`。

## 目录结构

| 路径 | 作用 |
| --- | --- |
| `functions.php` | 入口：版本常量、自动加载、`themeInit()` 分页兜底、`threadedComments()` 转发、端点分发 |
| `src/kernel/` | 纯函数层：`Config`（读设置）、`Text`（转义/摘要/换行归一）、`Url`、`Cache`（临时文件原子写）、`Count`、`Lunar`、`Http`、`I18n`、`File` |
| `src/data/` | 取数层：`Shelf`（书架与分类行）、`BookIndex`（开书层右页）、`Metas`（分类树/侧栏配置）、`Posts`、`Archive`、`Stats`、`Place`、`Axis`、`CorridorBands`（走廊页年代分段） |
| `src/render/` | 片段渲染：`Shelf`、`Media`（封面/音频/每日一句）、`Entry`、`Seo`、`Pager`、`Toc`、`Comment`、`Corridor` |
| `src/view/` | 页面装配：`Home`、`Listing`、`Single`、`Side`、`Chrome` |
| `src/admin/` | 后台设置页与书架格位表 |
| `src/css/` | 13 个样式分片，按文件名顺序拼成根目录 `style.css`（构建脚本不入库，见下） |
| `assets/` | 前端脚本：`shelf.js`（书架与开书层）、`pan.js`（走廊拖动）、`app.js`（全站交互）、`pjax.js`（局部刷新） |
| `bootstrap/autoload.php` | 命名空间自动加载 |
| `endpoint/title.php` | `?zhxs_title=<cid>` 只读接口，给后台表格回显书名 |
| `weather.php` | 顶栏天气与 IP 归属地异步端点 |
| `warm.php` | 【可选】命令行预热全站字数缓存，网页访问返回 404；不跑也能用，只是首次列表慢几毫秒 |
| 根目录模板 | `index.php`（首页与 `?dir=1` 目录）、`post.php`、`page.php`、`category.php`、`archive.php`、`404.php`、`comments.php`、`header.php`、`footer.php`、`sidebar.php` |
| `page-corridor.php` | 【可选】走廊页，删掉不影响其余模板 |
| `screenshot.png` | 后台外观页缩略图，800×600，替换同名文件即可 |

主题元信息写在 `index.php` 文件头的注释里（Typecho 只读 `index.php`，不读 `style.css`）：`@package` 显示为外观名，其余 `@author` `@link` `@version` `@since` 对应作者、主页、版本、起始版本，注释里 `@` 之前的正文即外观描述。

`style.css` 是 `src/css/` 下 13 个分片按文件名顺序拼接的产物，改样式请改分片再拼，不要直接改 `style.css`。拼接与部署脚本不入本仓库——它们带着本机与服务器的连接参数，掺进来就成了凭据泄漏。

## 缓存与端点

- 索引底表、年表等落在系统临时目录 `/tmp/zhxs-cache-*`，有效期 10 分钟；改设置或改文章后想立刻生效：`rm -rf /tmp/zhxs-cache-*`。
- 缓存写入走「临时文件 + rename」，并发读不会读到半截 JSON。
- 列表每页条数跟后台设置；`?dir=1` 目录页固定 60 条。

## 已知限制

- 后台的格位表与设置表靠 JS 拼回隐藏字段，禁用 JS 时不可编辑。
- 分类只展开一层子级；三级分类不参与「勾大类含子类」。
- 开书层右页不分页，条数多时靠页内滚动。
- 天气依赖公开接口，接口不可用时整块不显示，不影响页面其余部分。
- 密码保护的文章不进书架、目录页、分类计数与站点统计（标题、摘要都不出现）；想让它出现在列表里，只能取消密码。这一点与 Typecho 默认「列表可见、正文拦截」不同，是有意收口。
- 带密码的独立页面同样不进顶栏页面导航，也不回 `?zhxs_title=`（直访是 403）。
- `?dir=1&page=` 越界由 Typecho 核心在渲染前判掉，返回 404；主题内部的页码夹取因此不会生效。
- 分类行固定 4 列 × 3 行共 12 格，一级分类不足 12 个时后面的格子留空木板；超过 12 个只显示前 12 个。
- 走廊页依赖年代轴（轴分类 + 形如 `1981年` 的轴标签）；没有轴时页面只给说明。
- 图片站方向：列表封面用 `object-fit: cover` 填满方框，瘦长图与全景会被裁切，看全图要点进文章。
- 作者在 Markdown 里写文件名带空格（`with space (1).jpg`）时 Markdown 本身解析失败，正文那行仍是原文；主题只会按扩展名把封面补出来，正文里的图出不来。要出图请写成 `%20` 或直接用 `<img>`。
- 正文图的灯箱是主题自带的轻量实现（无缩放、无左右切换）；要完整看图库体验仍建议配独立相册插件。

## 版本记录

- `beta0.5`：图片站方向。不碰版式骨架与书架/开书层的产品结构，只让图更好使。
  - 列表封面 `object-fit: contain → cover`：方框不再给瘦长图留白，全景不再压成一条线。
  - 正文配图：`decoding="async"`、非首图 `loading="lazy"`、本地图按 `getimagesize` 补 `width/height`，滚动不再整页跳；处理放在 `Toc::prepare()` 之后，目录锚点不受影响。
  - 地址规范化：新增 `Media::normalizeUrl()`，非 ASCII 与空格转百分号编码（已是 `%XX` 的段跳过）；`<img src>`、封面字段、Markdown 三种来源共用。中文文件名现在能出封面，摘要里不再残留 `.jpg)`。
  - `Media::firstImage()` 加一条宽松分支：地址带空格导致 Markdown 失效时，按扩展名再捞一次，只为让封面出得来。
  - `Seo`：文章页/独立页输出 `og:image` 与 `twitter:image`（封面或正文首图补成绝对地址，`data:` 直接不给）。
  - 正文图外包 `<a class="zhxs-img-link">` 指向原图，配套 CSS 与 `app.js` 里约 60 行的灯箱（点图全屏、ESC 或点击关闭、不引第三方库；监听挂 document，pjax 换页不重绑）。
- `beta0.4`：二次审阅的两处收口，不动版式与数据口径。
  - `endpoint/title.php`：`pass('administrator')` 少传第二个参数。游客时核心做法是 `redirect` 到首页再 `exit`，异常接不住，注释里「游客只回公开标题」那条分支永远走不到，游客一问就被 302 弹回首页。改为 `pass('administrator', true)`：游客 200 拿公开标题、密码内容回空串，管理员照旧能回密码文章的标题。
  - `Metas::pages()`：顶栏页面导航原先只筛 `type=page` + `publish`，带密码的独立页面标题照样列出（页面直访却是 403）。补 `(password IS NULL OR password = '')`。
- `beta0.3`：通用性修复。在一台没有年代轴的干净 Typecho 1.3（SQLite）上验证过，只动三处口径与一处版式。
  - 开书层：`.zhxs-book-spread.is-flipped .zhxs-book-leaf` 原先只写在 `@media (max-width:900px)` 里，900px 以上封面永不翻走，右页目录被整页盖住——桌面点开书只剩一张绿封面。规则提到基础层（`rotateY(-180deg)`），移动端仍用原来的 `-172deg + opacity:0` 淡出。1440 / 967 / 760 三档实测通过。
  - 目录页 `?dir=1`：不再借 Typecho 核心列表，改走 `BookIndex::listing(0, 0, $page, 60)`（`tagMid=0` 表示不限标签），密码文章连同计数一起排除，与书架、统计同为「可见篇数」。行装配收进 `BookIndex::entry()`，标签页与本页共用。
  - 走廊页：轴为空时输出「尚未配置年代轴」的说明，不再渲染 `0 格 · 0 本` 的空壳；有轴时原样输出（临时灌 6 个年份回归过）。
- `beta0.2`：三份外部审阅逐条回源核验后的全量修复，只动口径与实现，视觉与版式不变（8 页 × 8 宽度几何 A/B 一致）。
  - 密码文章：取数层原先直连 `contents`/`relationships`，绕过 Typecho 展示层的密码拦截——`Posts::byCids()`、`BookIndex` 的归组与 `listing()`、`Metas::catCidSets()`、站点统计，以及 `endpoint/title.php`（游客只回非加密标题，管理员才回加密文章），全部补上 `password` 过滤。
  - 正确性：主题设置键统一取 `basename(ZHXS_ROOT)`（原先读 `data` 恒空，“站点统计全不勾选”失效）；`Config::get()` 改为新键优先、空则回退 `LEGACY` 旧键；`Shelf` 的日期改用站点时区；`BookIndex::groups()` 的分类归属改与书脊同口径；首页分类计数改走 `Metas::catTotal()`（含子类去重）；`BookIndex::listUrl()` 用 `Config::index()` 拼站点根；字数缓存只存 `chars`、时长现算；`?dir` 判据收紧为 `'1'`；阅读量改 SQL 原子自增。
  - 前端：`shelf.js` 把开书层抽成 `bindBook()`（空引用守卫、监听先摘后挂、document 监听去重），书柜补 `data-book-src`，pjax 换回首页时按需现取翻书数据；`corridor.js` 段数改读 `data-panels`，位移按 `100/n`；`Seo` 查询参数白名单；404 搜索表单改 GET；删掉 `app.js` 里失效的门牌开关。
  - 加固：`I18n::json()` 加 `JSON_HEX_*`；`Text::summary()` 摘要扫描不再提前中断；`AxisShelves` 去掉 MySQL 专有 `REGEXP`，改取 cid 后 PHP 匹配（SQLite 下同样可用）；pandian 判断统一走 `Archive::isPandian()`；端点分发限定前台 `GET/HEAD`；后台六册文案与实现对齐。
- `beta0.1`：仓库与版本序列都从这一版另起，仓库只有一个提交。
  - 结构：`src/kernel` 纯函数、`src/data` 取数、`src/render` 片段、`src/view` 装配；根目录只留框架按名字查找的全局函数。
  - 样式：`style.css` 由 `src/css/` 13 个分片按文件名顺序拼接而成，逐字校验；114,072 字符、719 条规则。
  - 已含修复：评论回调 `threadedComments()` 缺失导致评论区回退框架默认结构；评论表单缺 `_` 防垃圾令牌导致提交被静默打回；左栏站训兜底读 null 报警；开书层右页分类行取 `g.u` 得 `undefined` 跳 404（数据键名是 `url`）；首屏书架第一排空书脊闪现（改为 `Shelf.php` 就地输出内联定位脚本，早于首绘）。
  - 已含加固：标题与归档名输出转义、feed `<link title>` 转义、缓存改临时文件 + `rename` 原子写、`Stats::unserialize` 传 `['allowed_classes' => false]`。

## 许可

MIT。农历数据来自 [overtrue/chinese-calendar](https://github.com/overtrue/chinese-calendar)（MIT）。
