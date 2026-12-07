<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissionId = DB::table('permissions')->where('slug', 'scoreboards.live')->value('id');

        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'Manage Live Scoring',
                'name_bn' => 'লাইভ স্কোরিং ম্যানেজ',
                'slug' => 'scoreboards.live',
                'sort_order' => ((int) DB::table('permissions')->max('sort_order')) + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $superAdminId = DB::table('roles')->where('name', 'Super Admin')->value('id');
        if ($superAdminId) {
            DB::table('role_permission')->updateOrInsert(
                ['role_id' => $superAdminId, 'permission_id' => $permissionId],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'scoreboards.live')->value('id');

        if ($permissionId) {
            DB::table('user_permission')->where('permission_id', $permissionId)->delete();
            DB::table('role_permission')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
