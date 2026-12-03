<?php

use think\facade\Db;
use think\migration\Migrator;

/**
 * 移除 AI Skill 默认能力权限点：创建 / 压缩包解析 / 点赞 / 统计查询 / 分类查询
 *
 * 这五项改为登录用户默认能力，不再出现在「分配权限」菜单中，也不再绑定路由中间件。
 * 幂等：按 code 删除权限点与角色关联；down 按原 id 恢复权限点并补回普通用户预授权。
 */
class RemoveAiSkillSelfServicePermissions extends Migrator
{
    private const CODES = [
        'ai-skill:create',
        'ai-skill:parse-zip',
        'ai-skill:like',
        'ai-skill:stats',
        'ai-skill:categories',
    ];

    /** 原始权限行，供 down 回滚时恢复（id 取自 AiSkillSeeder） */
    private const ROWS = [
        ['id' => 85, 'parent_id' => 60, 'name' => 'Skill 创建', 'code' => 'ai-skill:create', 'type' => 'api', 'path' => 'POST /api/skills', 'sort' => 5, 'platform' => 'eip'],
        ['id' => 86, 'parent_id' => 60, 'name' => 'Skill 压缩包解析', 'code' => 'ai-skill:parse-zip', 'type' => 'api', 'path' => 'POST /api/skills/parse-zip', 'sort' => 6, 'platform' => 'eip'],
        ['id' => 87, 'parent_id' => 60, 'name' => 'Skill 点赞', 'code' => 'ai-skill:like', 'type' => 'api', 'path' => 'POST /api/skills/:id/like', 'sort' => 7, 'platform' => 'eip'],
        ['id' => 88, 'parent_id' => 60, 'name' => 'Skill 统计查询', 'code' => 'ai-skill:stats', 'type' => 'api', 'path' => 'GET /api/skills/stats', 'sort' => 8, 'platform' => 'eip'],
        ['id' => 89, 'parent_id' => 60, 'name' => 'Skill 分类查询（门户）', 'code' => 'ai-skill:categories', 'type' => 'api', 'path' => 'GET /api/skills/categories', 'sort' => 9, 'platform' => 'eip'],
    ];

    public function up(): void
    {
        $ids = Db::name('permission')->whereIn('code', self::CODES)->column('id');
        if (!$ids) {
            return;
        }

        Db::name('role_permission')->whereIn('permission_id', $ids)->delete();
        Db::name('permission')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        $now = date('Y-m-d H:i:s');
        foreach (self::ROWS as $row) {
            if (Db::name('permission')->where('code', $row['code'])->find()) {
                continue;
            }
            Db::name('permission')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }

        $ids = Db::name('permission')->whereIn('code', self::CODES)->column('id');
        if (!$ids || !Db::name('role')->where('id', 2)->find()) {
            return;
        }

        $assigned = array_map('intval', Db::name('role_permission')->where('role_id', 2)->column('permission_id'));
        $rows     = [];
        foreach ($ids as $id) {
            if (!in_array((int) $id, $assigned, true)) {
                $rows[] = ['role_id' => 2, 'permission_id' => (int) $id];
            }
        }
        if ($rows) {
            Db::name('role_permission')->insertAll($rows);
        }
    }
}
