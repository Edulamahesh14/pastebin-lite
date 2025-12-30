<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run()
    {
        // Create roles if they don't exist
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $projectManager = Role::firstOrCreate(['name' => 'project-manager']);
        $user = Role::firstOrCreate(['name' => 'user']);

        // Create permissions if they don't exist
        $manageUsers = Permission::firstOrCreate(['name' => 'manage users']);
        $manageProjects = Permission::firstOrCreate(['name' => 'manage projects']);

        // Assign permissions to roles
        $admin->givePermissionTo($manageUsers);
        $projectManager->givePermissionTo($manageProjects);
    }
}
