<?php
/**
 * zhxsda · src/admin/ShelfTable —— 书柜设置表
 *
 * 后台只留一张表：120 行 = 六排 × 二十格。一行四列——
 * 序号、cid、文章名、右页标签。
 *
 *   右页标签留「不筛标签」→ 翻开这一册，右页是文章自己的章节；
 *   选了一个 tag       → 右页是全站各一级分类里带这个 tag 的篇数。
 *
 * 表本身不存数据：填完由页面脚本拼成 12 个设置项（6 排 cid + 6 排 tag mid），
 * 存回 Typecho 原来的字段里，格式仍是逗号串，前后台口径一致。
 *
 * @package zhxsda
 */

namespace Zhxs\Admin;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

final class ShelfTable
{
    /** 六排：设置项后缀 => 中文名 */
    private const ROWS = [
        'midUp'     => '中屏上排',
        'midDown'   => '中屏下排',
        'leftUp'    => '左屏上排',
        'leftDown'  => '左屏下排',
        'rightUp'   => '右屏上排',
        'rightDown' => '右屏下排',
    ];

    /**
     * 整张表
     *
     * @param array $rows    Shelf::rows() 的六排 cid
     * @param array $tagRows Shelf::tagRows() 的六排 tag mid
     * @param array $titles  cid => 标题
     * @param array $tags    cid => [tagMid => 名字]
     * @return string
     */
    public static function table(array $rows, array $tagRows, array $titles, array $tags): string
    {
        $style = '<style>'
            . '.zhxs-tb{width:100%;border-collapse:collapse;font-size:12px;font-variant-numeric:tabular-nums}'
            . '.zhxs-tb th,.zhxs-tb td{border-bottom:1px solid rgb(236,231,220);padding:3px 6px;text-align:left;vertical-align:middle}'
            . '.zhxs-tb thead th{background:rgb(246,242,233);font-weight:600;color:rgb(92,85,72);position:sticky;top:0;z-index:2}'
            . '.zhxs-tb tr.zhxs-tb-hd th{background:rgb(239,233,220);color:rgb(44,44,44);font-weight:600;padding:6px}'
            . '.zhxs-tb tr.zhxs-tb-hd span{font-weight:400;color:rgb(138,131,120);margin-left:6px}'
            . '.zhxs-tb td.no{width:34px;color:rgb(179,171,158);text-align:right}'
            . '.zhxs-tb td.cid{width:70px}'
            . '.zhxs-tb td.cid input{width:100%;padding:2px 4px;font-size:12px;text-align:center;'
            . 'border:1px solid rgb(216,210,196);background:rgb(255,253,248);border-radius:2px}'
            . '.zhxs-tb td.nm{color:rgb(58,58,58);max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            . '.zhxs-tb td.nm.is-empty{color:rgb(179,171,158)}'
            . '.zhxs-tb td.tg select{width:100%;max-width:220px;padding:2px 4px;font-size:12px;'
            . 'border:1px solid rgb(216,210,196);background:rgb(255,253,248);border-radius:2px}'
            . '.zhxs-tb tr.is-off td.nm,.zhxs-tb tr.is-off td.tg{opacity:.45}'
            . '.zhxs-tb-box{max-height:520px;overflow:auto;border:1px solid rgb(236,231,220);background:rgb(255,253,248)}'
            . '</style>';

        $out = $style . '<div class="zhxs-tb-box"><table class="zhxs-tb">'
            . '<thead><tr><th>#</th><th>cid</th><th>文章</th><th>右页标签</th></tr></thead><tbody>';

        foreach (self::ROWS as $suffix => $label) {
            $cidName = 'zhxsShelf' . ucfirst($suffix);
            $tagName = 'zhxsShelfTag' . ucfirst($suffix);
            $list    = (array) ($rows[$suffix] ?? []);
            $tagList = (array) ($tagRows[$suffix] ?? []);

            $out .= '<tr class="zhxs-tb-hd"><th colspan="4">' . htmlspecialchars($label)
                . '<span>二十格，第 1 格在最左</span></th></tr>';

            for ($i = 0; $i < 20; $i++) {
                $cid    = (int) ($list[$i] ?? 0);
                $tagMid = (int) ($tagList[$i] ?? 0);
                $title  = $cid > 0 ? (string) ($titles[$cid] ?? '') : '';
                $mine   = $cid > 0 ? (array) ($tags[$cid] ?? []) : [];

                $out .= '<tr data-cn="' . $cidName . '" data-tn="' . $tagName . '" data-i="' . $i . '">'
                    . '<td class="no">' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) . '</td>'
                    . '<td class="cid"><input type="text" inputmode="numeric" value="'
                    . ($cid > 0 ? (string) $cid : '') . '"></td>'
                    . '<td class="nm' . ($title === '' ? ' is-empty' : '') . '">'
                    . ($title !== '' ? htmlspecialchars($title) : ($cid > 0 ? '（这篇文章不存在）' : '—'))
                    . '</td>'
                    . '<td class="tg">' . self::select($mine, $tagMid) . '</td>'
                    . '</tr>';
            }
        }

        $out .= '</tbody></table></div>';

        return $out . self::script();
    }

    /**
     * 一格的下拉框：只列这篇文章自己的 tag
     *
     * @param array $mine   tagMid => 名字
     * @param int   $chosen 已保存的 tagMid
     * @return string
     */
    private static function select(array $mine, int $chosen): string
    {
        $out = '<select><option value="0">不筛标签（列章节）</option>';

        foreach ($mine as $mid => $name) {
            $mid = (int) $mid;
            $out .= '<option value="' . $mid . '"' . ($mid === $chosen ? ' selected' : '') . '>'
                . htmlspecialchars((string) $name) . '</option>';
        }

        return $out . '</select>';
    }

    /**
     * 表格 ↔ 十二个设置项
     *
     * 表格只是界面，真正提交的仍是 zhxsShelfXxx（cid 串）与
     * zhxsShelfTagXxx（tag mid 串），两者逐格对齐。
     *
     * @return string
     */
    private static function script(): string
    {
        return '<script>(function(){'
            . 'var tb=document.querySelector(".zhxs-tb");if(!tb){return;}'
            . 'var rows=Array.prototype.slice.call(tb.querySelectorAll("tr[data-cn]"));'
            . 'var field=function(n){return document.querySelector(\'input[name="\'+n+\'"]\');};'
            . 'var sync=function(){'
            . 'var buf={},tbuf={};'
            . 'rows.forEach(function(tr){'
            . 'var cn=tr.getAttribute("data-cn"),tn=tr.getAttribute("data-tn"),i=+tr.getAttribute("data-i");'
            . 'var ci=tr.querySelector("td.cid input"),ts=tr.querySelector("td.tg select");'
            . 'var cid=String(ci?ci.value:"").replace(/[^0-9]/g,"");'
            . 'var tm=ts?String(ts.value).replace(/[^0-9]/g,""):"0";'
            . 'buf[cn]=buf[cn]||[];tbuf[tn]=tbuf[tn]||[];'
            . 'while(buf[cn].length<i){buf[cn].push("");}'
            . 'while(tbuf[tn].length<i){tbuf[tn].push("0");}'
            . 'buf[cn][i]=cid;tbuf[tn][i]=(cid&&tm!=="0")?tm:"0";'
            . 'tr.className=cid?"":"is-off";'
            . '});'
            . 'Object.keys(buf).forEach(function(k){'
            . 'var v=buf[k].slice();while(v.length&&v[v.length-1]===""){v.pop();}'
            . 'var f=field(k);if(f){f.value=v.join(",");}'
            . 'var w=(tbuf[k.replace("zhxsShelf","zhxsShelfTag")]||[]).slice();'
            . 'while(w.length&&(w[w.length-1]==="0"||w[w.length-1]==="")){w.pop();}'
            . 'var g=field(k.replace("zhxsShelf","zhxsShelfTag"));if(g){g.value=w.join(",");}'
            . '});'
            . '};'
            /* cid 改了：标题现查，下拉框清回「不筛」——新文章的 tag 清单得保存后才有 */
            . 'var timers={};'
            . 'var look=function(tr){'
            . 'var ci=tr.querySelector("td.cid input"),nm=tr.querySelector("td.nm");'
            . 'if(!ci||!nm){return;}'
            . 'var cid=String(ci.value).replace(/[^0-9]/g,"");ci.value=cid;'
            . 'var ts=tr.querySelector("td.tg select");if(ts){ts.value="0";}'
            . 'if(!cid){nm.textContent="—";nm.className="nm is-empty";return;}'
            . 'nm.className="nm";nm.textContent="查…";'
            . 'var base=location.href.replace(/\\/admin\\/.*$/,"")+"/";'
            . 'fetch(base+"?zhxs_title="+cid).then(function(r){return r.text();}).then(function(x){'
            . 'x=String(x).trim();nm.textContent=x||"（没找到这篇文章）";'
            . 'nm.className=x?"nm":"nm is-empty";}).catch(function(){nm.textContent="";});'
            . '};'
            . 'tb.addEventListener("input",function(e){'
            . 'var tr=e.target.closest?e.target.closest("tr[data-cn]"):null;if(!tr){return;}'
            . 'if(e.target.tagName==="INPUT"){'
            . 'var k=tr.getAttribute("data-i")+":"+tr.getAttribute("data-cn");'
            . 'window.clearTimeout(timers[k]);'
            . 'timers[k]=window.setTimeout(function(){look(tr);},420);}'
            . 'sync();'
            . '});'
            . 'tb.addEventListener("change",function(e){'
            . 'var tr=e.target.closest?e.target.closest("tr[data-cn]"):null;'
            . 'if(tr&&e.target.tagName==="INPUT"){look(tr);}'
            . 'sync();'
            . '});'
            . 'document.addEventListener("submit",function(){sync();},true);'
            . 'sync();'
            . '})();</script>';
    }
}
