<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Http\Request;

class RbacController extends Controller
{
    public function __construct(private RbacService $rbacService) {}

    public function index()
    {
        $roles = Role::with('permissions')->get();
        $permissions = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');

        return view('admin.rbac.roles', compact('roles', 'permissions'));
    }

    public function updatePermissions(Request $request, Role $role)
    {
        if ($role->name === 'admin') {
            return back()->withErrors(['error' => 'Admin role permissions cannot be modified.']);
        }

        $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $this->rbacService->updateRolePermissions($role, $request->input('permissions', []));

        return back()->with('success', 'Role permissions updated successfully.');
    }
}
