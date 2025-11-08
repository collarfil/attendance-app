<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // First, create the permissions and roles
        $this->call([
           
        ]);

        // Create a super admin user
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@bowen.edu.ng',
            'password' => bcrypt('password'),
        ]);

        // Assign super-admin role to this user
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $superAdmin->roles()->attach($superAdminRole->id);
        }

        // Create test user with lecturer role (default)
        $testUser = User::factory()->create([
            'name' => 'Test Lecturer',
            'email' => 'lecturer@bowen.edu.ng',
            'password' => bcrypt('password'),
        ]);

        // Lecturer role will be assigned automatically because it's default
    }
}