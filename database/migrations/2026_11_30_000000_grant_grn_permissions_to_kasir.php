<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Existing databases were seeded before Kasir could receive goods, and the seeder only
 * runs on fresh installs, so the grant is applied here as well.
 */
return new class extends Migration
{
    private array $permissions = ['view grn', 'create grn'];

    public function up(): void
    {
        $kasir = Role::where('name', 'Kasir')->where('guard_name', 'web')->first();
        if (!$kasir) {
            return; // Fresh install: RolePermissionSeeder grants these.
        }

        foreach ($this->permissions as $name) {
            $kasir->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $kasir = Role::where('name', 'Kasir')->where('guard_name', 'web')->first();
        foreach ($this->permissions as $name) {
            if ($kasir && $kasir->hasPermissionTo($name)) {
                $kasir->revokePermissionTo($name);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
