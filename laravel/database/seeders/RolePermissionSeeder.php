<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'membro' => 'Membro',
            'operador' => 'Operador',
            'administrador' => 'Administrador',
            'superadministrador' => 'Superadministrador',
        ];

        $permissions = [
            'membros.ver' => 'Ver membros',
            'membros.editar' => 'Editar membros',
            'quotas.ver' => 'Ver quotas',
            'quotas.registar' => 'Registar quotas',
            'quotas.confirmar' => 'Confirmar quotas',
            'documentos.gerir' => 'Gerir documentos',
            'conteudo.publicar' => 'Publicar conteúdo',
            'administracao.gerir' => 'Gerir administração',
            'auditoria.ver' => 'Ver auditoria',
        ];

        $roleModels = [];
        foreach ($roles as $name => $label) {
            $roleModels[$name] = Role::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $permissionModels = [];
        foreach ($permissions as $name => $label) {
            $permissionModels[$name] = Permission::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $all = array_values(array_map(fn (Permission $p) => $p->id, $permissionModels));
        $roleModels['superadministrador']->permissions()->sync($all);
        $roleModels['administrador']->permissions()->sync($all);
        $roleModels['operador']->permissions()->sync(array_map(
            fn (string $name) => $permissionModels[$name]->id,
            ['membros.ver', 'quotas.ver', 'quotas.registar', 'documentos.gerir', 'auditoria.ver']
        ));
        $roleModels['membro']->permissions()->sync(array_map(
            fn (string $name) => $permissionModels[$name]->id,
            ['membros.ver', 'quotas.ver']
        ));
    }
}
