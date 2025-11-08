<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->get();
        
        return response()->json([
            'roles' => $roles
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles',
            'description' => 'nullable|string',
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,id'
        ]);

        try {
            DB::beginTransaction();

            $role = Role::create([
                'name' => $request->name,
                'slug' => \Str::slug($request->name),
                'description' => $request->description,
            ]);

            $role->permissions()->sync($request->permissions);

            DB::commit();

            return response()->json([
                'message' => 'Role created successfully',
                'role' => $role->load('permissions')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to create role: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'description' => 'nullable|string',
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,id'
        ]);

        try {
            DB::beginTransaction();

            $role->update([
                'name' => $request->name,
                'slug' => \Str::slug($request->name),
                'description' => $request->description,
            ]);

            $role->permissions()->sync($request->permissions);

            DB::commit();

            return response()->json([
                'message' => 'Role updated successfully',
                'role' => $role->load('permissions')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to update role: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Role $role)
    {
        if ($role->is_default) {
            return response()->json([
                'error' => 'Cannot delete default role'
            ], 422);
        }

        if ($role->users()->count() > 0) {
            return response()->json([
                'error' => 'Cannot delete role that has users assigned'
            ], 422);
        }

        $role->delete();

        return response()->json([
            'message' => 'Role deleted successfully'
        ]);
    }

    public function getPermissions()
    {
        $permissions = Permission::all()->groupBy('group');
        
        return response()->json([
            'permissions' => $permissions
        ]);
    }
}