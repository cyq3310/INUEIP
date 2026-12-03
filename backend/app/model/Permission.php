<?php
declare(strict_types=1);

namespace app\model;

use think\facade\Db;
use think\Model;

class Permission extends Model
{
    protected $name               = 'permission';
    protected $autoWriteTimestamp = 'datetime';

    /** 已移交 InuWiki 自建权限系统的平台标记 */
    public const RETIRED_PLATFORM = 'kb';
    /** 知识库权限码前缀与菜单顶点：兼容未执行平台校正迁移的存量库 */
    public const RETIRED_CODE_PREFIX = 'kb:';
    public const RETIRED_MENU_CODE   = 'system:kb';

    /** AI Skill 默认能力：登录后即可使用，不再展示/分配（兼容未执行迁移的存量库） */
    public const DEFAULT_CAPABILITY_CODES = [
        'ai-skill:create',
        'ai-skill:parse-zip',
        'ai-skill:like',
        'ai-skill:stats',
        'ai-skill:categories',
    ];

    /**
     * 不再展示、分配、复制的权限 id 集合。
     * - 已移交 WIKI：以 code 判定为主，兼容 platform 未校正的存量库
     * - AI Skill 默认能力：无论迁移是否执行，都从权限菜单中隐藏
     */
    public static function retiredIds(): array
    {
        $ids = array_map('intval', Db::name('permission')
            ->whereRaw(
                '(code LIKE ? OR code = ? OR platform = ?)',
                [self::RETIRED_CODE_PREFIX . '%', self::RETIRED_MENU_CODE, self::RETIRED_PLATFORM]
            )
            ->column('id'));

        $defaultIds = array_map('intval', Db::name('permission')
            ->whereIn('code', self::DEFAULT_CAPABILITY_CODES)
            ->column('id'));

        return array_values(array_unique(array_merge($ids, $defaultIds)));
    }
}
