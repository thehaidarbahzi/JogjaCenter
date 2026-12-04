<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireRole;
use App\Models\MenuContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MenuContentController extends Controller
{
    public function add(Request $request)
    {
        $validation = $request->validate([
            "name" => ["required", "string", "max:255", "unique:menu_contents,name"],
            "description" => ["nullable", "string", "max:1000"],
            "superset_id" => ["required", "string", "max:36"],
            "superset_connection_id" => ["nullable", "integer", "exists:supersets,id"],
            "menu_id" => ["required", "integer", "exists:menus,id"],
            "visibility" => ["required", "in:public,private,off"],
        ], [
            "name.max" => "Judul dashboard maksimal 255 karakter.",
            "description.max" => "Deskripsi dashboard maksimal 1000 karakter.",
            "superset_id.max" => "ID dashboard Superset maksimal 36 karakter.",
        ]);

        $validation["description"] = $validation["description"] ?? "";

        $content = MenuContent::create($validation);

        try {
            activity("dashboard")
                ->causedBy($request->user())
                ->performedOn($content)
                ->event("created")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "attributes" => $content->toArray(),
                ])
                ->log("Menambahkan dashboard baru: " . $content->name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "Menu Content added successfully."],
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
                "max:255",
                Rule::unique("menu_contents", "name")->ignore((int) $request->input("id")),
            ],
            "description" => [
                "sometimes",
                "nullable",
                "string",
                "max:1000",
            ],
            "superset_id" => [
                "sometimes",
                "nullable",
                "string",
                "max:36",
            ],
            "superset_connection_id" => [
                "sometimes",
                "nullable",
                "integer",
                "exists:supersets,id",
            ],
            "menu_id" => [
                "sometimes",
                "nullable",
                "integer",
                "exists:menus,id",
            ],
            "visibility" => [
                "sometimes",
                "nullable",
                "in:public,private,off",
            ],
        ], [
            "name.max" => "Judul dashboard maksimal 255 karakter.",
            "description.max" => "Deskripsi dashboard maksimal 1000 karakter.",
            "superset_id.max" => "ID dashboard Superset maksimal 36 karakter.",
        ]);

        $menu = MenuContent::find($validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu Content does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $menu->toArray();

        $updateData = collect($validation)
            ->only([
                "name",
                "superset_id",
                "menu_id",
                "visibility",
            ])
            ->filter(fn($val) => $val !== null)
            ->all();

        if (array_key_exists("description", $validation)) {
            $updateData["description"] = $validation["description"] ?? "";
        }

        if (array_key_exists("superset_connection_id", $validation)) {
            $updateData["superset_connection_id"] = $validation["superset_connection_id"];
        }

        $menu->update($updateData);

        try {
            activity("dashboard")
                ->causedBy($request->user())
                ->performedOn($menu)
                ->event("updated")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                    "attributes" => $menu->fresh()->toArray(),
                ])
                ->log("Memperbarui dashboard: " . $menu->name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json([
            "message" => "Menu Content updated successfully.",
        ]);
    }

    public function delete(Request $request)
    {
        $validation = $request->validate([
            "id" => ["required"],
        ]);

        $menu = MenuContent::find((int) $validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu Content does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $menu->toArray();
        $menuName = $menu->name;

        $menu->delete();

        try {
            activity("dashboard")
                ->causedBy($request->user())
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                ])
                ->log("Menghapus dashboard: " . $menuName);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json([
            "message" => "Menu Content deleted successfully.",
        ]);
    }

    public function show(Request $request, ?string $id = null)
    {
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        if ($id !== null && $id !== "") {
            $content = MenuContent::with(["menu", "supersetConnection:id,host,username"])->find((int) $id);

            if (!$content) {
                return response()->json(
                    ["message" => "Menu Content not found."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            $isOff = $content->visibility === "off" || $content->menu?->visibility === "off";
            $isPrivate = $content->visibility === "private" || $content->menu?->visibility === "private";

            if ($isOff && !$canViewDrafts) {
                return response()->json(
                    ["message" => "Forbidden: Dashboard tidak tersedia."],
                    Response::HTTP_FORBIDDEN,
                );
            }

            if ($isPrivate && !$user) {
                return response()->json(
                    ["message" => "Unauthorized: Autentikasi diperlukan untuk mengakses dashboard privat."],
                    Response::HTTP_UNAUTHORIZED,
                );
            }

            return response()->json(
                ["data" => $content],
                Response::HTTP_OK,
            );
        }

        if (!$user) {
            $contents = MenuContent::with(["menu", "supersetConnection:id,host,username"])
                ->where("visibility", "public")
                ->whereHas("menu", fn($q) => $q->where("visibility", "public"))
                ->get();
        } elseif (!$canViewDrafts) {
            $contents = MenuContent::with(["menu", "supersetConnection:id,host,username"])
                ->whereIn("visibility", ["public", "private"])
                ->whereHas("menu", fn($q) => $q->whereIn("visibility", ["public", "private"]))
                ->get();
        } else {
            $contents = MenuContent::with(["menu", "supersetConnection:id,host,username"])->get();
        }

        return response()->json(
            ["data" => $contents],
            Response::HTTP_OK,
        );
    }

    public function fetchAll(Request $request)
    {
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        if (!$user) {
            $contents = MenuContent::with(["menu", "supersetConnection:id,host,username"])
                ->where("visibility", "public")
                ->whereHas("menu", fn($q) => $q->where("visibility", "public"))
                ->get();
        } elseif (!$canViewDrafts) {
            $contents = MenuContent::with(["menu", "supersetConnection:id,host,username"])
                ->whereIn("visibility", ["public", "private"])
                ->whereHas("menu", fn($q) => $q->whereIn("visibility", ["public", "private"]))
                ->get();
        } else {
            $contents = MenuContent::with(["menu", "supersetConnection:id,host,username"])->get();
        }

        return response()->json($contents, Response::HTTP_OK);
    }

    public function fetchById(Request $request, int $id)
    {
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        $content = MenuContent::with(["menu", "supersetConnection:id,host,username"])->find($id);

        if (!$content) {
            return response()->json(
                ["message" => "Menu Content not found."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $isOff = $content->visibility === "off" || $content->menu?->visibility === "off";
        $isPrivate = $content->visibility === "private" || $content->menu?->visibility === "private";

        if ($isOff && !$canViewDrafts) {
            return response()->json(
                ["message" => "Forbidden: Dashboard tidak tersedia."],
                Response::HTTP_FORBIDDEN,
            );
        }

        if ($isPrivate && !$user) {
            return response()->json(
                ["message" => "Unauthorized: Autentikasi diperlukan untuk mengakses dashboard privat."],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        return response()->json($content, Response::HTTP_OK);
    }

    public function fetchByMenuId(Request $request, int $id)
    {
        $contents = MenuContent::where("menu_id", $id)->get();

        return response()->json($contents, Response::HTTP_OK);
    }
}
