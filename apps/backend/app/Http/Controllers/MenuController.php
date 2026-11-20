<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MenuController extends Controller
{
    public function add(Request $request)
    {
        $validation = $request->validate([
            "name" => ["required", "string", "max:100", "unique:menus,name"],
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
            "id" => ["required"],
            "name" => [
                "sometimes",
                "nullable",
                "string",
                "max:100",
                Rule::unique("menus", "name")->ignore((int) $request->input("id")),
            ],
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
            "id" => ["required"],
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

        return response()->json([
            "message" => "Menu deleted successfully.",
        ]);
    }

    public function show(Request $request, ?string $id = null)
    {
        if ($id !== null && $id !== "") {
            $menu = Menu::with("contents")->find((int) $id);

            if (!$menu) {
                return response()->json(
                    ["message" => "Menu not found."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            return response()->json(
                ["data" => $menu],
                Response::HTTP_OK,
            );
        }

        $isPublic = !auth("sanctum")->check();

        if ($isPublic) {
            $menus = Menu::with([
                "contents" => function ($query) {
                    $query->where("visibility", "public");
                },
            ])
                ->where("visibility", "public")
                ->get();
        } else {
            $menus = Menu::with("contents")->get();
        }

        return response()->json(
            ["data" => $menus],
            Response::HTTP_OK,
        );
    }

    public function fetchAll(Request $request)
    {
        $isPublic = !auth("sanctum")->check();

        if ($isPublic) {
            $menus = Menu::with([
                "contents" => function ($query) {
                    $query->where("visibility", "public");
                },
            ])
                ->where("visibility", "public")
                ->get();
        } else {
            $menus = Menu::with("contents")->get();
        }

        return response()->json($menus, Response::HTTP_OK);
    }

    public function fetchById(Request $request, int $id)
    {
        $menu = Menu::with("contents")->find($id);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu not found."],
                Response::HTTP_NOT_FOUND,
            );
        }

        return response()->json($menu, Response::HTTP_OK);
    }
}
