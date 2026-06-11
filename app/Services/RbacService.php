<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Support\Facades\DB;

class RbacService
{
    public function updateRolePermissions(Role $role, array $permissionIds): void
    {
        DB::transaction(function () use ($role, $permissionIds) {
            $role->permissions()->sync($permissionIds);
        });
    }
}
