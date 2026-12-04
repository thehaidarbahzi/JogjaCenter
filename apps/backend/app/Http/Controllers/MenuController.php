<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireRole;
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
        ], [
            "name.max" => "Nama kategori maksimal 100 karakter.",
            "description.max" => "Deskripsi kategori maksimal 1000 karakter.",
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
        ], [
            "name.max" => "Nama kategori maksimal 100 karakter.",
            "description.max" => "Deskripsi kategori maksimal 1000 karakter.",
        ]);

        $menu = Menu::find($validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $menu->toArray();

        $updateData = collect($validation)
            ->only(["name", "visibility"])
            ->filter(fn($val) => $val !== null)
            ->all();

        if (array_key_exists("description", $validation)) {
            $updateData["description"] = $validation["description"] ?? "";
        }

        $menu->update($updateData);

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
            "force" => ["sometimes", "boolean"],
        ]);

        $menu = Menu::find((int) $validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $dashboardCount = $menu->contents()->count();
        $force = $request->boolean("force");

        if ($dashboardCount > 0 && !$force) {
            return response()->json(
                [
                    "message" => "Kategori \"{$menu->name}\" masih memiliki {$dashboardCount} dashboard terkait.",
                    "requires_confirmation" => true,
                    "dashboard_count" => $dashboardCount,
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $oldAttributes = $menu->toArray();
        $menuName = $menu->name;

        \Illuminate\Support\Facades\DB::transaction(function () use ($menu, $dashboardCount) {
            if ($dashboardCount > 0) {
                $menu->contents()->delete();
            }
            $menu->delete();
        });

        try {
            activity("kategori")
                ->causedBy($request->user())
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                    "deleted_dashboards" => $dashboardCount,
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
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        if ($id !== null && $id !== "") {
            $menu = Menu::with([
                "contents" => function ($query) use ($user, $canViewDrafts) {
                    if (!$user) {
                        $query->where("visibility", "public");
                    } elseif (!$canViewDrafts) {
                        $query->whereIn("visibility", ["public", "private"]);
                    }
                },
            ])->find((int) $id);

            if (!$menu) {
                return response()->json(
                    ["message" => "Menu not found."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            if ($menu->visibility === "off" && !$canViewDrafts) {
                return response()->json(
                    ["message" => "Forbidden: Kategori tidak tersedia."],
                    Response::HTTP_FORBIDDEN,
                );
            }

            if ($menu->visibility === "private" && !$user) {
                return response()->json(
                    ["message" => "Unauthorized: Autentikasi diperlukan untuk mengakses kategori privat."],
                    Response::HTTP_UNAUTHORIZED,
                );
            }

            return response()->json(
                ["data" => $menu],
                Response::HTTP_OK,
            );
        }

        if (!$user) {
            $menus = Menu::with([
                "contents" => function ($query) {
                    $query->where("visibility", "public");
                },
            ])
                ->where("visibility", "public")
                ->get();
        } elseif (!$canViewDrafts) {
            $menus = Menu::with([
                "contents" => function ($query) {
                    $query->whereIn("visibility", ["public", "private"]);
                },
            ])
                ->whereIn("visibility", ["public", "private"])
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
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        if (!$user) {
            $menus = Menu::with([
                "contents" => function ($query) {
                    $query->where("visibility", "public");
                },
            ])
                ->where("visibility", "public")
                ->get();
        } elseif (!$canViewDrafts) {
            $menus = Menu::with([
                "contents" => function ($query) {
                    $query->whereIn("visibility", ["public", "private"]);
                },
            ])
                ->whereIn("visibility", ["public", "private"])
                ->get();
        } else {
            $menus = Menu::with("contents")->get();
        }

        return response()->json($menus, Response::HTTP_OK);
    }

    public function fetchById(Request $request, int $id)
    {
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        $menu = Menu::with([
            "contents" => function ($query) use ($user, $canViewDrafts) {
                if (!$user) {
                    $query->where("visibility", "public");
                } elseif (!$canViewDrafts) {
                    $query->whereIn("visibility", ["public", "private"]);
                }
            },
        ])->find($id);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu not found."],
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($menu->visibility === "off" && !$canViewDrafts) {
            return response()->json(
                ["message" => "Forbidden: Kategori tidak tersedia."],
                Response::HTTP_FORBIDDEN,
            );
        }

        if ($menu->visibility === "private" && !$user) {
            return response()->json(
                ["message" => "Unauthorized: Autentikasi diperlukan untuk mengakses kategori privat."],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        return response()->json($menu, Response::HTTP_OK);
    }
}
