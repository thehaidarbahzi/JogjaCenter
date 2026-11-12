<?php

namespace App\Http\Controllers;

use App\Models\MenuContent;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MenuContentController extends Controller
{
    public function add(Request $request)
    {
        $validation = $request->validate([
            "name" => ["required", "string", "max:255"],
            "description" => ["nullable", "string", "max:1000"],
            "superset_id" => ["required", "string", "max:1000"],
            "menu_id" => ["required", "integer", "exists:menus,id"],
            "visibility" => ["required", "in:public,private,off"],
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
            "id" => ["required", "string"],
            "name" => [
                "sometimes",
                "nullable",
                "string",
                "max:255",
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
                "max:1000",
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
        ]);

        $menu = MenuContent::find($validation["id"]);

        if (!$menu) {
            return response()->json(
                ["message" => "Menu Content does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $menu->toArray();

        $menu->update(
            collect($validation)
                ->only([
                    "name",
                    "description",
                    "superset_id",
                    "menu_id",
                    "visibility",
                ])
                ->filter(fn($val) => $val !== null)
                ->all(),
        );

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
            "id" => ["required", "string"],
        ]);

        $content = MenuContent::find((int) $validation["id"]);

        if (!$content) {
            return response()->json(
                ["message" => "Menu Content does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = $content->toArray();
        $name = $content->name;

        $content->delete();

        try {
            activity("dashboard")
                ->causedBy($request->user())
                ->performedOn($content)
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                ])
                ->log("Menghapus dashboard: " . $name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "Menu Content deleted successfully."],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, ?string $id = null)
    {
        $user = $request->user("sanctum");
        $query = MenuContent::with("menu");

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
            $content = (clone $query)->where("id", (int) $id)->first();

            if (!$content) {
                return response()->json(
                    ["message" => "Menu Content does not exist."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            return response()->json(
                ["data" => $content],
                Response::HTTP_OK,
            );
        }

        return response()->json(
            ["data" => $query->get()],
            Response::HTTP_OK,
        );
    }
}
