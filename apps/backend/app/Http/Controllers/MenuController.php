<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MenuController extends Controller
{
    public function add(Request $request)
    {
        $validation = $request->validate([
            "name" => ["required", "string", "max:100"],
            "description" => ["nullable", "string", "max:1000"],
            "visibility" => ["required", "in:public,private,off"],
        ]);

        $menu = Menu::create([
            "name" => $validation["name"],
            "description" => $validation["description"] ?? "",
            "visibility" => $validation["visibility"],
        ]);

        try {
            activity("kategori")
                ->causedBy($request->user())
                ->performedOn($menu)
                ->event("created")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "attributes" => $menu->toArray(),
                ])
                ->log("Menambahkan kategori baru: " . $menu->name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "Menu added successfully."],
            Response::HTTP_OK,
        );
    }

    public function update(Request $request)
    {
        $validation = $request->validate([
            "id" => ["required", "string"],
            "name" => ["sometimes", "nullable", "string", "max:100"],
            "description" => ["sometimes", "nullable", "string", "max:1000"],
            "visibility" => [
                "sometimes",
                "nullable",
                "in:public,private,off",
            ],
        ]);

        $menu = Menu::find($validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $menu->toArray();

        $menu->update(
            collect($validation)
                ->only(["name", "description", "visibility"])
                ->filter(fn($val) => $val !== null)
                ->all(),
        );

        try {
            activity("kategori")
                ->causedBy($request->user())
                ->performedOn($menu)
                ->event("updated")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                    "attributes" => $menu->fresh()->toArray(),
                ])
                ->log("Memperbarui kategori: " . $menu->name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json([
            "message" => "Menu updated successfully.",
        ]);
    }

    public function delete(Request $request)
    {
        $validation = $request->validate([
            "id" => ["required", "string"],
        ]);

        $menu = Menu::find((int) $validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $menu->toArray();
        $menuName = $menu->name;

        $menu->delete();

        try {
            activity("kategori")
                ->causedBy($request->user())
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                ])
                ->log("Menghapus kategori: " . $menuName);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "Menu deleted successfully."],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, ?string $id = null)
    {
        $user = $request->user("sanctum");
        $query = Menu::query();

        // Role-based visibility:
        // Visitors (unauthenticated): only public
        // Normal users: public and private
        // Admin / Superadmin: all (including off)
        if (!$user) {
            $query->where("visibility", "public");
        } elseif (!$user->roles->contains(fn($r) => in_array($r->name, ['admin', 'superadmin']))) {
            $query->whereIn("visibility", ["public", "private"]);
        }

        if ($id !== null) {
            $menu = (clone $query)->where("id", (int) $id)->first();

            if (!$menu) {
                return response()->json(
                    ["message" => "Menu does not exist."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            return response()->json(
                ["data" => $menu],
                Response::HTTP_OK,
            );
        }

        return response()->json(["data" => $query->get()], Response::HTTP_OK);
    }
}
