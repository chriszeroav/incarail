<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const GUARD = 'api';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionEnum::values() as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
        }

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => self::GUARD])
            ->syncPermissions(PermissionEnum::values());

        Role::firstOrCreate(['name' => 'viewer', 'guard_name' => self::GUARD])
            ->syncPermissions([
                PermissionEnum::CompetitionsView->value,
                PermissionEnum::TeamsView->value,
                PermissionEnum::PlayersView->value,
            ]);
    }
}
