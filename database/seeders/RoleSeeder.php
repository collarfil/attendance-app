<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            [
                'name' => 'Super Administrator',
                'slug' => 'super-admin',
                'description' => 'Has full access to all system features',
                'is_default' => false,
                'permissions' => ['*'] // All permissions
            ],
            [
                'name' => 'Administrator',
                'slug' => 'admin',
                'description' => 'Can manage users and system settings',
                'is_default' => false,
                'permissions' => [
                    'view-users', 'create-users', 'edit-users', 'delete-users',
                    'view-roles', 'create-roles', 'edit-roles',
                    'view-attendance', 'manage-attendance', 'export-attendance',
                    'view-logs', 'process-logs', 'delete-logs',
                    'view-dashboard', 'view-reports', 'generate-reports'
                ]
            ],
            [
                'name' => 'Lecturer',
                'slug' => 'lecturer',
                'description' => 'Can view and manage attendance for their courses',
                'is_default' => true,
                'permissions' => [
                    'view-attendance', 'manage-attendance', 'export-attendance',
                    'view-dashboard', 'view-reports'
                ]
            ],
            [
                'name' => 'Viewer',
                'slug' => 'viewer',
                'description' => 'Can only view attendance data',
                'is_default' => false,
                'permissions' => [
                    'view-attendance', 'view-dashboard'
                ]
            ],
        ];

        foreach ($roles as $roleData) {
            $role = Role::create([
                'name' => $roleData['name'],
                'slug' => $roleData['slug'],
                'description' => $roleData['description'],
                'is_default' => $roleData['is_default'],
            ]);

            if ($roleData['permissions'] === ['*']) {
                // Assign all permissions
                $permissions = Permission::all();
                $role->permissions()->sync($permissions);
            } else {
                // Assign specific permissions
                $permissions = Permission::whereIn('slug', $roleData['permissions'])->get();
                $role->permissions()->sync($permissions);
            }
        }
    }
}