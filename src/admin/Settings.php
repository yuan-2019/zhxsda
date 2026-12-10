<?php
/**
 * zhxsda · src/admin/Settings —— 设置表单
 *
 * 函数体从 admin/settings.php 原样搬来，只改了名字与作用域：
 * 这里全是静态方法，不碰 $this，调用点仍走 admin/settings.php 里的兼容壳。
 *
 * @package zhxsda
 */

namespace Zhxs\Admin;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class Settings
{
    /**
     * 主题设置页的分组标题
     *
     * @return mixed
     */
    public static function section($id, $title, $desc)
    {

    $box = new \Typecho\Widget\Helper\Layout('div', [
        'style' => 'margin:28px 0 6px;padding-top:14px;border-top:1px solid #e3ddce',
    ]);

    $box->html('<h3 id="' . htmlspecialchars($id) . '"'
        . ' style="margin:0 0 4px;font-size:14px;font-weight:600;letter-spacing:.08em;color:#2c2c2c">'
        . htmlspecialchars($title) . '</h3>'
        . '<p style="margin:0;font-size:12px;line-height:1.7;color:#8a8378">'
        . htmlspecialchars($desc) . '</p>');

    return $box;
    }

    /**
     * 主题设置表单
     *
     * 只做编排：目录 → 概览 → 五个分区 → 版面微调 → 统一挂 id。
     * 每块的具体内容在同名的私有方法里，顺序就是后台读到的顺序，
     * 调顺序请改本方法里的调用次序，不要改私有方法内部。
     *
     * @param \Typecho\Widget\Helper\Form $form
     * @return void
     */
    public static function form($form)
    {
    $zhxsGroups = self::groups();

    $form->addItem(self::navBox($zhxsGroups));
    $form->addItem(self::overviewNote());

    self::shelfSection($form);
    self::sideSection($form);
    self::basicSection($form);
    self::homeSection($form);
    self::headSection($form);

    $form->addItem(self::layoutNote());

    /* 给每个输入项挂一个可预测的 id，顶部目录的 #zhxs-it-xxx 才能落到具体那一格。
       Typecho 默认的 id 带自增序号，每次渲染都变，锚点跳不准 */
    foreach ($form->getInputs() as $zhxsIn) {
        $zhxsIn->setAttribute('id', 'zhxs-it-' . $zhxsIn->name);
    }
    }

    /**
     * 顶部目录的分组表：调序、改名、增删条目只改这里
     *
     * 条目数由数组自动统计，每个条目跳到对应输入框的 name 锚点
     * （Typecho 会把输入框 id 渲染成同名）。想临时不列某一项，
     * 把它的那一行注释掉即可，表单本身不受影响。
     *
     * @return array
     */
    private static function groups(): array
    {
    $zhxsCfgGroups = array(
        array(
            'id'    => 'zhxs-sec-shelf',
            'no'    => '一',
            'title' => _t('书柜'),
            'items' => array(
                array('zhxsShelfLabels', _t('三屏提示文字'), 'zhxs-it-zhxsShelfLabels'),
                array('zhxsShelfTable', _t('书柜格位表'), 'zhxs-tb-anchor'),
                array('zhxsShelfMidUp', _t('中屏上排 cid'), 'zhxs-it-zhxsShelfMidUp'),
                array('zhxsShelfTagMidUp', _t('中屏上排 标签'), 'zhxs-it-zhxsShelfTagMidUp'),
                array('zhxsShelfPin1', _t('置顶第 1 册')),
                array('zhxsShelfPin2', _t('置顶第 2 册')),
                array('zhxsShelfPin3', _t('置顶第 3 册')),
                array('zhxsShelfPin4', _t('置顶第 4 册')),
                array('zhxsShelfPin5', _t('置顶第 5 册')),
                array('zhxsShelfPin6', _t('置顶第 6 册')),
            ),
        ),
        array(
            'id'    => 'zhxs-sec-side',
            'no'    => '二',
            'title' => _t('分类与侧栏'),
            'items' => array(
                array('zhxsIntro', _t('本站简介')),
                array('zhxsQuotes', _t('每日一句')),
                array('zhxsPlaylist', _t('播放列表')),
                array('zhxsShowStats', _t('站点统计开关')),
                array('zhxsStatsItems', _t('统计显示哪几项')),
                array('zhxsSideOrder', _t('分类顺序')),
                array('zhxsSideHide', _t('不显示的分类')),
                array('zhxsSideNo', _t('分类编号')),
                array('zhxsSideCount', _t('分类条数')),
                array('zhxsSidePanels', _t('盘点入口')),
                array('zhxsSideEra', _t('年代入口')),
                array('zhxsSideFold', _t('分类折叠')),
            ),
        ),
        array(
            'id'    => 'zhxs-sec-basic',
            'no'    => '三',
            'title' => _t('站点标识与页脚'),
            'items' => array(
                array('zhxsTagline', _t('站点副标题')),
                array('zhxsLang', _t('页面语言代码')),
                array('zhxsLogo', _t('站点 Logo')),
                array('zhxsFavicon', _t('浏览器图标')),
                array('zhxsFooterText', _t('页脚文字')),
                array('zhxsRss', _t('页脚 RSS 入口')),
                array('zhxsScheme', _t('夜间模式')),
            ),
        ),
        array(
            'id'    => 'zhxs-sec-home',
            'no'    => '四',
            'title' => _t('首页与列表'),
            'items' => array(
                array('zhxsArchiveName', _t('档案馆名称')),
                array('zhxsContainerCats', _t('容器分类缩略名')),
                array('zhxsExcerptLen', _t('摘要字数')),
                array('zhxsReadSpeed', _t('阅读速度')),
                array('zhxsCountViews', _t('阅读量计数')),
            ),
        ),
        array(
            'id'    => 'zhxs-sec-head',
            'no'    => '五',
            'title' => _t('顶栏与外链'),
            'items' => array(
                array('zhxsWeatherOn', _t('顶栏天气')),
                array('zhxsWeatherCity', _t('天气备用城市')),
                array('zhxsTrustProxy', _t('信任反向代理头')),
            ),
        ),
    );

    return $zhxsCfgGroups;
    }

    /**
     * 顶部目录条
     *
     * @param array $zhxsCfgGroups self::groups() 的结果
     * @return mixed
     */
    private static function navBox(array $zhxsCfgGroups)
    {
    $zhxsCfgTotal = 0;

    foreach ($zhxsCfgGroups as $zhxsG) {
        $zhxsCfgTotal += count($zhxsG['items']);
    }

    /* 目录：一行式，不再铺整块清单 */
    $nav = new \Typecho\Widget\Helper\Layout('div', [
        'style' => 'margin:0 0 14px;padding:10px 14px;border-left:2px solid #c8492f;'
            . 'background:#faf7f0;font-size:12px;line-height:1.8;color:#5c5548',
    ]);

    $zhxsNavHtml = '<div style="display:flex;flex-wrap:wrap;gap:2px 18px;align-items:baseline">'
        . '<strong style="font-size:13px;letter-spacing:.08em;color:#2c2c2c">' . _t('设置目录') . '</strong>'
        . '<span style="color:#a8a094">' . sprintf(_t('共 %d 项'), $zhxsCfgTotal) . '</span>';

    foreach ($zhxsCfgGroups as $zhxsG) {
        $zhxsNavHtml .= '<a href="#' . htmlspecialchars($zhxsG['id']) . '"'
            . ' style="color:#2f4858;font-weight:600;text-decoration:none">'
            . htmlspecialchars($zhxsG['no'] . '、' . $zhxsG['title'])
            . ' <span style="color:#b3ab9e;font-weight:400">' . count($zhxsG['items']) . '</span></a>';
    }

    $zhxsNavHtml .= '</div>';
    $nav->html($zhxsNavHtml);

    return $nav;

    }

    /**
     * 概览：只读统计，直接读设置与库，不写任何东西
     *
     * @return mixed
     */
    private static function overviewNote()
    {
    /* 概览：只读统计，直接读设置与库，不写任何东西 */
    $zhxsOvSlots = 0;
    $zhxsOvFilled = 0;

    foreach (array('zhxsShelfMidUp', 'zhxsShelfMidDown', 'zhxsShelfLeftUp',
                 'zhxsShelfLeftDown', 'zhxsShelfRightUp', 'zhxsShelfRightDown') as $zhxsOvName) {
        $zhxsOvRaw = preg_split('/[,，、\s]+/', trim((string) \Zhxs\Kernel\Config::get($zhxsOvName, '')), -1, PREG_SPLIT_NO_EMPTY);

        for ($zhxsOvI = 0; $zhxsOvI < 20; $zhxsOvI++) {
            $zhxsOvSlots++;

            if (isset($zhxsOvRaw[$zhxsOvI]) && (int) $zhxsOvRaw[$zhxsOvI] > 0) {
                $zhxsOvFilled++;
            }
        }
    }

    $zhxsOvPins = 0;

    for ($zhxsOvP = 1; $zhxsOvP <= 6; $zhxsOvP++) {
        if ((int) \Zhxs\Kernel\Config::get('zhxsShelfPin' . $zhxsOvP, 0) > 0) {
            $zhxsOvPins++;
        }
    }

    $zhxsOvTags = 0;

    foreach (\Zhxs\Data\Shelf::tagRows() as $zhxsOvTagRow) {
        foreach ($zhxsOvTagRow as $zhxsOvTag) {
            if ((int) $zhxsOvTag > 0) {
                $zhxsOvTags++;
            }
        }
    }

    $zhxsOvCont = count(\Zhxs\Kernel\Config::containerSlugs());

    $zhxsOvCell = 'display:inline-block;margin:0 22px 4px 0;font-size:12px;color:#5c5548';

    return self::note(
        '<div style="margin:0 0 16px;padding:10px 14px;border:1px solid #e3ddce;background:#fffdf8">'
        . '<div style="font-size:12px;color:#8a8378;margin:0 0 6px">当前状态</div>'
        . '<span style="' . $zhxsOvCell . '">书柜 <b>' . $zhxsOvFilled . '</b> / ' . $zhxsOvSlots . ' 格</span>'
        . '<span style="' . $zhxsOvCell . '">置顶 <b>' . $zhxsOvPins . '</b> / 6</span>'
        . '<span style="' . $zhxsOvCell . '">右页选标签 <b>' . $zhxsOvTags . '</b> 格</span>'
        . '<span style="' . $zhxsOvCell . '">容器分类 <b>' . $zhxsOvCont . '</b> 个</span>'
        . '<span style="font-size:11px;color:#a8a094">改动后点页面底部「保存设置」；缓存 10 分钟自动过期</span>'
        . '</div>'
    );

    }

    /**
     * 一、书柜：格位表、置顶六册、六排 cid 与标签
     *
     * @param \Typecho\Widget\Helper\Form $form
     * @return void
     */
    private static function shelfSection($form): void
    {
    /* ---------- 一、书柜 ---------- */
    $form->addItem(self::section(
        'zhxs-sec-shelf',
        _t('一、书柜'),
        _t('一张表管全部 120 格：填 cid、看文章名、选这一格右页要用的标签。标签留「不筛标签」＝翻开后列这篇文章的章节；选了标签＝列全站各大分类里带这个标签的篇数。')
    ));

    /* 三屏标签：只影响翻屏滑块的提示文字，与内容无关；默认「左屏 / 中屏 / 右屏」 */
    $shelfLabels = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsShelfLabels',
        null,
        '左屏,中屏,右屏',
        _t('三屏提示文字'),
        _t('三项用逗号分隔，只改翻屏提示文字，不参与筛选')
    );
    $form->addInput($shelfLabels);

    /* 六排 cid 与六排 tag 仍是普通设置项（逗号串），界面统一由下面这张表编辑 */
    $zhxsShelfRows  = \Zhxs\Data\Shelf::rows();
    $zhxsShelfTags  = \Zhxs\Data\Shelf::tagRows();
    $zhxsShelfPool  = \Zhxs\Data\Shelf::pool($zhxsShelfRows);
    $zhxsShelfNames = array();

    foreach (\Zhxs\Data\Shelf::items($zhxsShelfPool) as $zhxsOneCid => $zhxsOneItem) {
        $zhxsShelfNames[(int) $zhxsOneCid] = (string) $zhxsOneItem['title'];
    }

    $zhxsShelfOwnTags = \Zhxs\Data\BookIndex::tags($zhxsShelfPool);

    /* 名称 => 显示名；cid 与 tag 两套设置项，界面上藏起来，只由表格写值 */
    $zhxsEraInputs = array(
        'zhxsShelfMidUp'       => _t('中屏上排 cid'),
        'zhxsShelfMidDown'     => _t('中屏下排 cid'),
        'zhxsShelfLeftUp'      => _t('左屏上排 cid'),
        'zhxsShelfLeftDown'    => _t('左屏下排 cid'),
        'zhxsShelfRightUp'     => _t('右屏上排 cid'),
        'zhxsShelfRightDown'   => _t('右屏下排 cid'),
        'zhxsShelfTagMidUp'    => _t('中屏上排 标签'),
        'zhxsShelfTagMidDown'  => _t('中屏下排 标签'),
        'zhxsShelfTagLeftUp'   => _t('左屏上排 标签'),
        'zhxsShelfTagLeftDown' => _t('左屏下排 标签'),
        'zhxsShelfTagRightUp'  => _t('右屏上排 标签'),
        'zhxsShelfTagRightDown' => _t('右屏下排 标签'),
    );

    $zhxsHidden = array();

    foreach (array_keys($zhxsEraInputs) as $zhxsEraKey) {
        $zhxsHidden[] = '#zhxs-it-' . $zhxsEraKey;
    }

    $form->addItem(self::note(
        '<style>' . implode(',', $zhxsHidden) . '{display:none}</style>'
        . '<div id="zhxs-tb-anchor"></div>'
    ));

    foreach ($zhxsEraInputs as $zhxsEraName => $zhxsEraLabel) {
        $eraInput = new \Typecho\Widget\Helper\Form\Element\Text(
            $zhxsEraName,
            null,
            '',
            $zhxsEraLabel,
            _t('由上面的表格自动写入，不必手改')
        );
        $form->addInput($eraInput);
    }

    $form->addItem(self::note(\Zhxs\Admin\ShelfTable::table(
        $zhxsShelfRows,
        $zhxsShelfTags,
        $zhxsShelfNames,
        $zhxsShelfOwnTags
    )));

    /* ---------- 一（续）、书架置顶 ---------- */
    $form->addItem(self::note(
        '<h4 style="margin:14px 0 2px;font-size:13px;font-weight:600;color:#2c2c2c">置顶六册</h4>'
        . '<p style="margin:0;font-size:12px;color:#8a8378">最右一列，上排 1–3、下排 4–6；留空即不出现在该格，六格全空时回落到 pin 字段。</p>'
    ));

    $form->addItem(self::note(
        '<style>#zhxs-it-zhxsShelfPin1,#zhxs-it-zhxsShelfPin2,#zhxs-it-zhxsShelfPin3,'
        . '#zhxs-it-zhxsShelfPin4,#zhxs-it-zhxsShelfPin5,#zhxs-it-zhxsShelfPin6'
        . '{display:inline-block;width:31%;vertical-align:top;margin:0 1.5% 10px 0}</style>'
    ));

    for ($zhxsPinSlot = 1; $zhxsPinSlot <= 6; $zhxsPinSlot++) {
        $pinInput = new \Typecho\Widget\Helper\Form\Element\Text(
            'zhxsShelfPin' . $zhxsPinSlot,
            null,
            '',
            _t('置顶第' . $zhxsPinSlot . ' 册'),
            _t('填一个 cid，留空则该格不出现')
        );
        $form->addInput($pinInput);
    }

    /* 填了 cid 就把书名贴在说明后面，省得回前台核对 */
    $form->addItem(self::note(
        '<script>(function(){'
        . 'var base=location.href.replace(/\/admin\/.*$/,"")+"/";'
        . '[1,2,3,4,5,6].forEach(function(i){'
        . 'var box=document.getElementById("zhxs-it-zhxsShelfPin"+i);if(!box){return;}'
        . 'var inp=box.querySelector("input[type=text]"),desc=box.querySelector(".description");'
        . 'if(!inp||!desc){return;}'
        . 'var tip=document.createElement("span");tip.style.cssText="margin-left:8px;color:#2f4858";desc.appendChild(tip);'
        . 'var last="";'
        . 'var look=function(){var cid=String(inp.value).replace(/\D/g,"");'
        . 'if(!cid){tip.textContent="";last="";return;}if(cid===last){return;}last=cid;tip.textContent="查…";'
        . 'fetch(base+"?zhxs_title="+cid).then(function(r){return r.text();}).then(function(x){'
        . 'x=String(x).trim();tip.textContent=x?("→ "+x):"（没找到这篇文章）";}).catch(function(){tip.textContent="";});};'
        . 'inp.addEventListener("change",look);inp.addEventListener("blur",look);look();});'
        . '})();</script>'
    ));

    }

    /**
     * 二、分类与侧栏
     *
     * @param \Typecho\Widget\Helper\Form $form
     * @return void
     */
    private static function sideSection($form): void
    {
    /* ---------- 二、分类与侧栏 ---------- */
    $form->addItem(self::section('zhxs-sec-side', _t('二、分类与侧栏'), _t('左栏的内容块与分类树；分类顺序、隐藏、编号都按本站在用填写')));

    $intro = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsIntro',
        null,
        '',
        _t('本站简介'),
        _t('写在左侧栏简介卡里，支持换行；留空则显示站点描述')
    );
    $form->addInput($intro);

    $quotes = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsQuotes',
        null,
        '',
        _t('每日一句'),
        _t('每行一句，显示在左侧栏副标题下面，每次刷新随机换一句；留空则不显示')
    );
    $form->addInput($quotes);

    $playlist = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsPlaylist',
        null,
        '',
        _t('播放列表'),
        _t('每行一首，格式：歌名|音频地址。例：'
            . '花火|/usr/uploads/music/huahuo.mp3。填了两首以上即出现上一首/下一首；留空则不显示播放器')
    );
    $form->addInput($playlist);

    $showStats = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsShowStats',
        ['1' => _t('显示'), '0' => _t('隐藏')],
        '1',
        _t('左侧栏站点统计'),
        _t('整块显示或隐藏；显示时具体包含哪几项由下面的复选框决定。'
            . '数字全部从库里现算并缓存 10 分钟')
    );
    $form->addInput($showStats);

    $statsItems = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'zhxsStatsItems',
        [
            'days'     => _t('运行天数'),
            'posts'    => _t('文章数'),
            'views'    => _t('阅读次数'),
            'comments' => _t('评论数'),
        ],
        ['days', 'posts', 'views', 'comments'],
        _t('站点统计显示哪几项'),
        _t('勾选要露出的项；一项都不勾选时整块不输出。阅读次数合计为 0 时即便勾选也不显示')
    );
    $form->addInput($statsItems);

    /* 左栏目录：顺序、隐藏、编号、条数、盘点入口、年代入口、折叠方式。
       这些只控制「怎么列」，分类名、链接、条数、子类层级全部从分类表现算，
       不在设置里重复抄一遍，免得文章增删换类后两处不一致 */
    $form->addItem(self::note(
        '<h4 style="margin:16px 0 2px;font-size:13px;font-weight:600;color:#2c2c2c">分类树</h4>'
    ));

    $sideOrder = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsSideOrder',
        null,
        '',
        _t('左栏分类顺序'),
        _t('一行一个一级分类的 mid 或缩略名，按填写顺序从上往下排；没写到的排在后面。'
            . '留空则按分类表原顺序。子分类不用写，自动挂在父分类下面')
    );
    $form->addInput($sideOrder);

    $sideHide = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsSideHide',
        null,
        '',
        _t('左栏不显示的分类'),
        _t('填 mid 或缩略名，多个用逗号分隔。这些一级分类不出现在左栏，'
            . '文章照常归类，只是导航里不列')
    );
    $form->addInput($sideHide);

    $sideNo = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsSideNo',
        ['1' => _t('显示'), '0' => _t('隐藏')],
        '1',
        _t('左栏分类编号'),
        _t('一级分类名前加 01、02 这样的两位编号，按左栏实际顺序生成，不是分类 mid')
    );
    $form->addInput($sideNo);

    $sideCount = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsSideCount',
        ['1' => _t('显示'), '0' => _t('隐藏')],
        '1',
        _t('左栏分类条数'),
        _t('分类行右侧的已发布文章数，含子分类并去重；0 条的分类灰显但仍然列出')
    );
    $form->addInput($sideCount);

    $sidePanels = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsSidePanels',
        null,
        '',
        _t('左栏盘点入口'),
        _t('一行一条：先写分类的 mid 或缩略名，空格，再写盘点文章的地址；标签默认「盘点」。'
            . '要换名字就写成「mid 年度盘点|地址」。例：3 盘点|/archives/900/ 。'
            . '没写的分类只显示「目录」一行，不显示盘点')
    );
    $form->addInput($sidePanels);

    $sideEra = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsSideEra',
        null,
        '',
        _t('左栏年代入口'),
        _t('目录标题下面那一行，格式「1981—2020|地址」；留空则不显示这一行')
    );
    $form->addInput($sideEra);

    $sideFold = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsSideFold',
        ['1' => _t('点击展开'), '0' => _t('全部展开')],
        '1',
        _t('左栏分类折叠'),
        _t('点击展开：默认只列一级分类，点分类名展开子分类和目录/盘点链接，一次只开一个；'
            . '全部展开：子分类常驻可见，适合分类少的站')
    );
    $form->addInput($sideFold);

    }

    /**
     * 三、站点标识与页脚
     *
     * @param \Typecho\Widget\Helper\Form $form
     * @return void
     */
    private static function basicSection($form): void
    {
    /* ---------- 四、站点标识与页脚 ---------- */
    $form->addItem(self::section('zhxs-sec-basic', _t('三、站点标识与页脚'), _t('站名周边的字与图，以及页脚那行字')));

    $tagline = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsTagline',
        null,
        '',
        _t('站点副标题'),
        _t('显示在左侧栏站名下方，留空则不显示')
    );
    $form->addInput($tagline);

    $lang = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsLang',
        null,
        'zh-CN',
        _t('页面语言代码'),
        _t('写进 <html lang="…">，例如 zh-CN、zh-TW、en；留空按 zh-CN')
    );
    $form->addInput($lang);

    $logo = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsLogo',
        null,
        '',
        _t('站点 Logo'),
        _t('填图片地址（站内相对路径或完整 URL），显示在左侧栏站名左边；留空则不显示')
    );
    $form->addInput($logo);

    $favicon = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsFavicon',
        null,
        '',
        _t('浏览器图标（favicon）'),
        _t('填图片地址（站内相对路径或完整 URL），例如 /usr/uploads/icon.png 或 favicon.svg；'
            . '按扩展名自动带上 type，同时输出 apple-touch-icon。'
            . '留空则不输出图标标签，交给 Typecho 或站点根目录的默认图标')
    );
    $form->addInput($favicon);

    $footerText = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsFooterText',
        null,
        '',
        _t('页脚文字'),
        _t('显示在页脚，可留空')
    );
    $form->addInput($footerText);

    /* 页脚 RSS 入口：feed 由 Typecho 核心提供（/feed/，分类页自动指向该分类的 feed），
       这里只控制页脚那枚小图标是否出现，不影响 <head> 里的 alternate 发现链接 */
    $rss = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsRss',
        ['1' => _t('显示'), '0' => _t('隐藏')],
        '1',
        _t('页脚 RSS 订阅入口'),
        _t('在页脚版权行显示一枚 RSS 小图标，点开即全站 feed；'
            . '隐藏只去掉这个图标，<head> 里的订阅发现链接仍然保留，浏览器和阅读器照样能订阅')
    );
    $form->addInput($rss);

    /* 夜间模式：这里只是「访客第一次来时的默认值」，读者在前台点站名后面那个小圆钮后以他的选择为准 */
    $scheme = new \Typecho\Widget\Helper\Form\Element\Radio(
        'zhxsScheme',
        [
            'auto'  => _t('跟随系统'),
            'light' => _t('始终亮色'),
            'dark'  => _t('始终暗色'),
        ],
        'auto',
        _t('夜间模式'),
        _t('作为访客第一次访问时的默认值；读者点了站名后面的按钮后，以读者自己的选择为准（记在他本机）。'
            . '暗色用暖黑底 #1b1a18 配米白字 #e8e3d7，正文对比度 13.58:1；只换配色与描边，不改版面尺寸')
    );
    $form->addInput($scheme);

    }

    /**
     * 四、首页与列表
     *
     * @param \Typecho\Widget\Helper\Form $form
     * @return void
     */
    private static function homeSection($form): void
    {
    /* ---------- 五、首页与列表 ---------- */
    $form->addItem(self::section('zhxs-sec-home', _t('四、首页与列表'), _t('首页主区大标题上的名字')));

    /* 主区大标题：与左侧栏站名分开。左栏写短名（朝花夕拾），主区写正式名（怀旧档案馆） */
    $archiveName = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsArchiveName',
        null,
        '怀旧档案馆',
        _t('档案馆名称'),
        _t('显示在首页主区的大标题上，跟左侧栏的站名是两个名字，可以不一样；留空则用站点标题')
    );
    $form->addInput($archiveName);

    /* 容器分类：只用来挂文章的分类，首页分类行与右页索引面板都不列出它们 */
    $containerCats = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsContainerCats',
        null,
        'archive,catalog,years',
        _t('容器分类缩略名'),
        _t('逗号分隔。这些分类只是用来把文章归类挂住，首页的分类行和右页索引面板都会跳过；'
            . '没有这类分类就留空')
    );
    $form->addInput($containerCats);

    /* ---------- 五（续）、条目与阅读量 ---------- */
    $form->addItem(self::note(
        '<h4 style="margin:16px 0 2px;font-size:13px;font-weight:600;color:#2c2c2c">列表与阅读量</h4>'
    ));

    $excerptLen = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsExcerptLen',
        null,
        '110',
        _t('列表摘要字数'),
        _t('列表条目里那段摘要截取多少个汉字，留空按 110')
    );
    $form->addInput($excerptLen);

    $readSpeed = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsReadSpeed',
        null,
        '400',
        _t('阅读速度（字/分钟）'),
        _t('用来把字数换算成「预计 N 分钟」。中文一般 350–500，留空按 400')
    );
    $form->addInput($readSpeed);

    $countViews = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsCountViews',
        ['1' => _t('开启'), '0' => _t('关闭')],
        '0',
        _t('阅读量计数'),
        _t('开启后每打开一次文章页就给该文的 views 字段 +1（会写 typecho_fields）；'
            . '关闭时只显示已有数值，不再累加。缓存插件、爬虫多的站建议关闭')
    );
    $form->addInput($countViews);

    /* 走廊页（怀旧书架）的年代分段：一行一段，五个字段用竖线隔开 */
    $corridorBands = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsCorridorBands',
        null,
        '',
        _t('走廊页年代分段'),
        _t('一行一段，格式「段标题|第一层起|第一层止|第二层起|第二层止」，'
            . '例：1981 — 2020|1981|2000|2001|2020。段标题可留空，自动写成「起 — 止」。'
            . '留空则用内置默认（1949–2049 三段两层）')
    );
    $form->addInput($corridorBands);

    /* 封面兜底换域：主地址挂掉时换成另一个图床的同一张图 */
    $coverMirror = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'zhxsCoverMirror',
        null,
        '',
        _t('封面兜底换域'),
        _t('一行一条「源域名|目标域名」，只写域名即可，例：gallery.example.com|cftk.example.com。'
            . '用途是主图床整站不可用时，正文首图仍有一个备胎地址。留空表示不做改写')
    );
    $form->addInput($coverMirror);

    }

    /**
     * 五、顶栏与外链
     *
     * @param \Typecho\Widget\Helper\Form $form
     * @return void
     */
    private static function headSection($form): void
    {
    /* ---------- 六、顶栏与外链 ---------- */
    $form->addItem(self::section('zhxs-sec-head', _t('五、顶栏与外链'), _t('顶栏天气与访客定位；不想要外部请求就关掉天气')));

    $weatherOn = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsWeatherOn',
        ['1' => _t('开启'), '0' => _t('关闭')],
        '0',
        _t('顶栏天气'),
        _t('开启后服务端会在每次页面请求时向外部接口查城市和气温（有缓存，冷缓存首次会多花 1–3 秒）；'
            . '关闭则不请求任何外部接口，顶栏不显示天气。中国大陆境外服务器或不想引入第三方请求时建议关闭')
    );
    $form->addInput($weatherOn);

    $weatherCity = new \Typecho\Widget\Helper\Form\Element\Text(
        'zhxsWeatherCity',
        null,
        '',
        _t('天气备用城市'),
        _t('顶栏天气按访客 IP 定位；本地或内网访问取不到 IP 位置时用这个城市兜底，例如：芜湖。留空则取不到位置时不显示天气')
    );
    $form->addInput($weatherCity);

    $trustProxy = new \Typecho\Widget\Helper\Form\Element\Select(
        'zhxsTrustProxy',
        ['1' => _t('信任'), '0' => _t('不信任')],
        '0',
        _t('信任反向代理头'),
        _t('只有站点确实位于 Cloudflare 或自己的反向代理后面时才开启。'
            . '开启后按 CF-Connecting-IP、X-Forwarded-For 取访客 IP；'
            . '直连访问时不要开，否则访客可以伪造请求头')
    );
    $form->addInput($trustProxy);

    }

    /**
     * 版面微调：短字段两列排、几个文本框的高度
     *
     * @return mixed
     */
    private static function layoutNote()
    {
    /* 短字段两列排，省纵向空间；只作用于明确的短项，长文本项仍是整行 */
    return self::note(
        '<style>'
        . '#zhxs-it-zhxsLang,#zhxs-it-zhxsArchiveName,#zhxs-it-zhxsRss,#zhxs-it-zhxsScheme,'
        . '#zhxs-it-zhxsShowStats,#zhxs-it-zhxsStatsItems,#zhxs-it-zhxsExcerptLen,'
        . '#zhxs-it-zhxsReadSpeed,#zhxs-it-zhxsCountViews,#zhxs-it-zhxsWeatherOn,'
        . '#zhxs-it-zhxsWeatherCity,#zhxs-it-zhxsTrustProxy,#zhxs-it-zhxsSideNo,'
        . '#zhxs-it-zhxsSideCount,#zhxs-it-zhxsSideFold'
        . '{display:inline-block;width:49%;vertical-align:top;margin:0 0 4px}'
        . '#zhxs-idx-body tr[data-cid] td{padding:2px 4px}#zhxs-it-zhxsIntro textarea{height:84px}#zhxs-it-zhxsQuotes textarea{height:110px}#zhxs-it-zhxsPlaylist textarea{height:84px}#zhxs-it-zhxsSideOrder textarea{height:84px}#zhxs-it-zhxsSidePanels textarea{height:84px}'
        . '</style>'
    );

    }

    /**
     * 后台一块原样 HTML 的说明
     *
     * @return mixed
     */
    public static function note($html)
    {

    $box = new \Typecho\Widget\Helper\Layout('div', [
        'style' => 'margin:8px 0 4px;font-size:12px;line-height:1.7;color:#8a8378',
    ]);

    $box->html($html);

    return $box;
    }
}
