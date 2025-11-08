<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            // User Management
            ['name' => 'View Users', 'slug' => 'view-users', 'group' => 'users'],
            ['name' => 'Create Users', 'slug' => 'create-users', 'group' => 'users'],
            ['name' => 'Edit Users', 'slug' => 'edit-users', 'group' => 'users'],
            ['name' => 'Delete Users', 'slug' => 'delete-users', 'group' => 'users'],
            
            // Role Management
            ['name' => 'View Roles', 'slug' => 'view-roles', 'group' => 'roles'],
            ['name' => 'Create Roles', 'slug' => 'create-roles', 'group' => 'roles'],
            ['name' => 'Edit Roles', 'slug' => 'edit-roles', 'group' => 'roles'],
            ['name' => 'Delete Roles', 'slug' => 'delete-roles', 'group' => 'roles'],
            
            // Attendance
            ['name' => 'View Attendance', 'slug' => 'view-attendance', 'group' => 'attendance'],
            ['name' => 'Manage Attendance', 'slug' => 'manage-attendance', 'group' => 'attendance'],
            ['name' => 'Export Attendance', 'slug' => 'export-attendance', 'group' => 'attendance'],
            
            // Logs
            ['name' => 'View Logs', 'slug' => 'view-logs', 'group' => 'logs'],
            ['name' => 'Process Logs', 'slug' => 'process-logs', 'group' => 'logs'],
            ['name' => 'Delete Logs', 'slug' => 'delete-logs', 'group' => 'logs'],
            
            // Dashboard
            ['name' => 'View Dashboard', 'slug' => 'view-dashboard', 'group' => 'dashboard'],
            
            // Reports
            ['name' => 'View Reports', 'slug' => 'view-reports', 'group' => 'reports'],
            ['name' => 'Generate Reports', 'slug' => 'generate-reports', 'group' => 'reports'],
        ];

        foreach ($permissions as $permission) {
            Permission::create($permission);
        }
    }
}