<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssignRoleController extends Controller
{
    public function assign(Request $request)
    {
        $validated = $request->validate([
            "user_id" => ["required", "integer", "exists:users,id"],
            "role_id" => ["required", "integer", "exists:roles,id"],
        ]);

        $user = User::findOrFail($validated["user_id"]);
        $role = Role::findOrFail($validated["role_id"]);
        $oldRoles = $user->roles()->pluck("name")->all();

        $user->roles()->syncWithoutDetaching([$role->id]);
        $newRoles = $user->fresh("roles")->roles->pluck("name")->all();

        try {
            activity("hak akses")
                ->causedBy($request->user())
                ->performedOn($user)
                ->event("role_assigned")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => ["roles" => $oldRoles],
                    "attributes" => ["roles" => $newRoles],
                ])
                ->log("Menetapkan peran {$role->name} untuk pengguna: " . ($user->fullname ?: $user->email));
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "Role assigned successfully",
                "user" => $user->load("roles"),
            ],
            Response::HTTP_OK,
        );
    }

    public function remove(Request $request)
    {
        $validated = $request->validate([
            "user_id" => ["required", "integer", "exists:users,id"],
            "role_id" => ["required", "integer", "exists:roles,id"],
        ]);

        $user = User::findOrFail($validated["user_id"]);
        $role = Role::find($validated["role_id"]);
        $oldRoles = $user->roles()->pluck("name")->all();

        $user->roles()->detach($validated["role_id"]);
        $newRoles = $user->fresh("roles")->roles->pluck("name")->all();

        try {
            activity("hak akses")
                ->causedBy($request->user())
                ->performedOn($user)
                ->event("role_removed")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => ["roles" => $oldRoles],
                    "attributes" => ["roles" => $newRoles],
                ])
                ->log("Menghapus peran " . ($role?->name ?? $validated["role_id"]) . " dari pengguna: " . ($user->fullname ?: $user->email));
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "Role removed successfully",
                "user" => $user->load("roles"),
            ],
            Response::HTTP_OK,
        );
    }

    public function listUserRoles(int $userId)
    {
        $user = User::with("roles")->findOrFail($userId);
        return response()->json($user->roles, Response::HTTP_OK);
    }
}
