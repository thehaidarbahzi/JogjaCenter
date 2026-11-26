<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::all();
        return response()->json($roles, Response::HTTP_OK);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            "name" => ["required", "string", "max:15", "unique:roles,name"],
        ]);

        $role = Role::create($validated);

        try {
            activity("hak akses")
                ->causedBy($request->user())
                ->performedOn($role)
                ->event("created")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "attributes" => $role->toArray(),
                ])
                ->log("Menambahkan role baru: " . $role->name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json($role, Response::HTTP_CREATED);
    }

    public function show(Role $role)
    {
        return response()->json($role, Response::HTTP_OK);
    }
}
