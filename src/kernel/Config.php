<?php
/**
 * zhxsda · kernel/Config —— 主题设置读取
 *
 * 全站唯一读设置的地方：Options 组件 → 空值回落 → 调用方给的默认值。
 * 其它任何文件都不许直接碰 \Widget\Options::alloc()。
 *
 * @package zhxsda
 */

namespace Zhxs\Kernel;

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

class Config
{
    /**
     * 旧键 → 新键。当前为空，留作 B6 改设置键名时的迁移入口：
     * 读新键为空则回退旧键，写只写新键，旧键保留一版。
     *
     * @var array<string,string>
     */
    const LEGACY = array('zhxsAxisCat' => 'zhxsYearCat');

    /**
     * 读取一个设置项
     *
     * @param string $name    设置键
     * @param mixed  $default 未保存或存空串时的回落值
     * @return mixed
     */
    public static function get($name, $default = null)
    {
        $key   = isset(self::LEGACY[$name]) ? self::LEGACY[$name] : $name;
        $value = self::all()->{$key};

        if ($value === null) {
            return $default;
        }

        if (is_string($value) && trim($value) === '') {
            return $default;
        }

        return $value;
    }

    /**
     * 「容器分类」的缩略名：只用来挂文章、不参与分类行与索引面板的分类
     *
     * @return array<string>
     */
    public static function containerSlugs()
    {
        static $slugs = null;

        if ($slugs !== null) {
            return $slugs;
        }

        $slugs = array();

        foreach (preg_split('/[,，、\s]+/', (string) self::get('zhxsContainerCats', 'archive,catalog,years'), -1, PREG_SPLIT_NO_EMPTY) as $one) {
            $one = trim($one);

            if ($one !== '') {
                $slugs[] = $one;
            }
        }

        return $slugs;
    }

    /**
     * 主题设置组的原始串（未经 Options 解析）
     *
     * 用于区分「键存在但值为 null」和「键从未保存过」——这两种在
     * Config::get() 里都读成默认值，只有原始 JSON 能分开。
     *
     * 注意：历史代码用 basename(__DIR__) 拼这个键，在 data 目录里算出来
     * 就是 'data' 而不是主题名，于是这层区分从来没生效过。这里原样保留，
     * 行为不变；要不要修正在 B6 后台重写时统一决定。
     *
     * @param string $group
     * @return string
     */
    public static function themeRaw(string $group): string
    {
        $value = self::all()->__get('theme:' . $group);

        return is_string($value) ? $value : '';
    }

    /**
     * 站点根地址（末尾无斜杠）
     *
     * 等价于 Options 的 index，但只在这里读。
     *
     * @return string
     */
    public static function index(): string
    {
        return (string) self::all()->index;
    }

    /**
     * 站点地址
     *
     * @return string
     */
    public static function siteUrl(): string
    {
        return (string) self::all()->siteUrl;
    }

    /**
     * 站点时区偏移（秒）
     *
     * @return int
     */
    public static function timezone(): int
    {
        return (int) self::all()->timezone;
    }

    /**
     * Options 组件（取一次，之后复用同一实例）
     *
     * @return \Widget\Options
     */
    private static function all()
    {
        static $options = null;

        if ($options === null) {
            $options = \Widget\Options::alloc();
        }

        return $options;
    }
}
