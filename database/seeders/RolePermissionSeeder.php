<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            $viewer = ['Access:Panel', 'View:Dashboard'];
            $editor = ['ViewDraft:Book'];
            $admin = ['Publish:Book', 'Restore:Book', 'Moderate:Profile'];
            $superAdmin = ['AssignRoles:User'];

            foreach (['Book', 'Author', 'Publisher'] as $model) {
                array_push($viewer, 'ViewAny:'.$model, 'View:'.$model);
                array_push($editor, 'Create:'.$model, 'Update:'.$model);
                $admin[] = 'Delete:'.$model;
            }

            foreach (['User', 'Role'] as $model) {
                foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $action) {
                    if ($model !== 'Role' || $action !== 'Create') {
                        $superAdmin[] = $action.':'.$model;
                    }
                }
            }

            $editor = [...$viewer, ...$editor];
            $admin = [...$editor, ...$admin];
            $superAdmin = [...$admin, ...$superAdmin];

            foreach ($superAdmin as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            foreach (['viewer' => $viewer, 'editor' => $editor, 'admin' => $admin, 'super_admin' => $superAdmin] as $name => $permissions) {
                Role::query()->updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['is_predefined' => true],
                )->syncPermissions($permissions);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
