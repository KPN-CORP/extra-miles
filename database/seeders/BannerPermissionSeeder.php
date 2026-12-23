<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: safe to re-run.
 *
 * Same approach as WellnessPermissionSeeder: the Role/Permission classes come
 * from config/permission.php (the `sys_permission` models), and Permission
 * stamps this app's domain_id on create.
 */
class BannerPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionClass = app(PermissionRegistrar::class)->getPermissionClass();
        $roleClass = app(PermissionRegistrar::class)->getRoleClass();
        $guard = config('auth.defaults.guard');

        $permissionClass::updateOrCreate(
            ['name' => 'viewmenubanner', 'guard_name' => $guard],
            [
                'group' => 'Banner',
                'label' => 'Menu Banner',
            ]
        );

        foreach (['superadmin', 'admin'] as $roleName) {
            $role = $roleClass::where('name', $roleName)->first();

            if ($role) {
                $role->givePermissionTo('viewmenubanner');
                $this->command?->info("Granted banner permission to role: {$roleName}");
            } else {
                $this->command?->warn("Role not found, skipped: {$roleName}");
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
