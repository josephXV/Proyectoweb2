<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'administrador' => ['consultar', 'gestionar-estructura', 'gestionar-produccion'],
            'operario' => ['consultar', 'gestionar-produccion'],
            'consultor' => ['consultar'],
        ];

        foreach ($roles['administrador'] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso]);
        }

        foreach ($roles as $nombre => $permisos) {
            Role::firstOrCreate(['name' => $nombre])->syncPermissions($permisos);

            $usuario = User::firstOrCreate(
                ['email' => "$nombre@pina.test"],
                ['name' => ucfirst($nombre), 'password' => 'password123']
            );

            $usuario->syncRoles($nombre);
        }
    }
}
