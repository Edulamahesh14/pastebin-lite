<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UserController extends Controller
{
    // List all users with roles & permissions
    public function index()
    {
        $users = User::with('roles', 'permissions')->get();
        return response()->json($users);
    }

    // Assign a role to a user
    public function assignRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name'
        ]);

        $user->syncRoles($request->role); // replace existing roles
        return response()->json([
            'message' => "Role '{$request->role}' assigned to user '{$user->name}'",
            'user' => $user->load('roles')
        ]);
    }

    // Assign a permission to a user
    public function assignPermission(Request $request, User $user)
    {
        $request->validate([
            'permission' => 'required|string|exists:permissions,name'
        ]);

        $user->givePermissionTo($request->permission);
        return response()->json([
            'message' => "Permission '{$request->permission}' assigned to user '{$user->name}'",
            'user' => $user->load('permissions')
        ]);
    }
}
