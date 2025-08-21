<?php

namespace Database\Seeders\User;

use App\Models\User\Permission;
use App\Models\User\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create or find roles
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        $user = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'api']);

        $permissionsConfig = config('permissions');

        // Flatten all permission values
        $allPermissions = collect($permissionsConfig)->flatten()->all();
        $admin->syncPermissions($allPermissions);

        // Get all non-user and non-role permissions for normal users
        $userPermissions = collect($permissionsConfig)
            ->except(['users', 'roles','activity_logs','settings']) // exclude these groups
            ->flatten()
            ->values()
            ->all();

        $user->syncPermissions($userPermissions);
    }
}
