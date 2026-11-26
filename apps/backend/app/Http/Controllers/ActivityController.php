<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActivityController extends Controller
{
    public function show(Request $request, ?string $id = null)
    {
        if ($id !== null) {
            $activity = Activity::with(["causer.roles", "subject"])->find((int) $id);

            if (!$activity) {
                return response()->json(
                    ["message" => "Activity log does not exist."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            return response()->json(
                ["data" => $activity],
                Response::HTTP_OK,
            );
        }

        $validation = $request->validate([
            "log_name" => ["nullable", "string"],
            "event" => ["nullable", "string"],
            "causer_id" => ["nullable", "integer"],
            "subject_type" => ["nullable", "string"],
            "search" => ["nullable", "string"],
            "role" => ["nullable", "string"],
            "from" => ["nullable", "date"],
            "to" => ["nullable", "date"],
            "per_page" => ["nullable", "integer", "min:1", "max:100"],
        ]);

        $logNames = null;
        if (!empty($validation["log_name"])) {
            $rawLog = strtolower(trim($validation["log_name"]));
            if (str_contains($rawLog, ",")) {
                $logNames = array_values(array_filter(array_map("trim", explode(",", $rawLog))));
            } else {
                $logNames = match ($rawLog) {
                    "dashboard" => ["dashboard", "kategori", "menus", "menu_contents"],
                    "hak akses" => ["hak akses"],
                    "pengguna", "user" => ["user", "users", "auth", "invitations"],
                    "superset" => ["superset", "supersets"],
                    "preferensi" => ["preferensi", "preferences"],
                    default => [$rawLog],
                };
            }
        }

        $activities = Activity::with(["causer.roles", "subject"])
            ->when(
                $logNames,
                fn ($query, $names) => $query->whereIn("log_name", $names),
            )
            ->when(
                $validation["event"] ?? null,
                fn ($query, $event) => $query->forEvent($event),
            )
            ->when(
                $validation["causer_id"] ?? null,
                fn ($query, $causerId) =>
                    $query->where("causer_id", (int) $causerId),
            )
            ->when(
                $validation["subject_type"] ?? null,
                fn ($query, $subjectType) =>
                    $query->where("subject_type", $subjectType),
            )
            ->when(
                $validation["search"] ?? null,
                function ($query, $search) {
                    $term = "%" . trim($search) . "%";
                    $query->where(function ($q) use ($term) {
                        $q->where("description", "like", $term)
                            ->orWhereHas("causer", function ($cq) use ($term) {
                                $cq->where("fullname", "like", $term)
                                    ->orWhere("email", "like", $term)
                                    ->orWhere("username", "like", $term);
                            });
                    });
                },
            )
            ->when(
                $validation["role"] ?? null,
                function ($query, $role) {
                    $roleNorm = strtolower(str_replace(" ", "", trim($role)));
                    $query->whereHas("causer.roles", function ($rq) use ($roleNorm) {
                        $rq->whereRaw("LOWER(REPLACE(name, ' ', '')) = ?", [$roleNorm]);
                    });
                },
            )
            ->when(
                $validation["from"] ?? null,
                fn ($query, $from) => $query->where("created_at", ">=", $from . " 00:00:00"),
            )
            ->when(
                $validation["to"] ?? null,
                fn ($query, $to) =>
                    $query->where("created_at", "<=", $to . " 23:59:59"),
            )
            ->latest()
            ->paginate($validation["per_page"] ?? 15);

        return response()->json(
            [
                "data" => $activities->items(),
                "meta" => [
                    "current_page" => $activities->currentPage(),
                    "per_page" => $activities->perPage(),
                    "total" => $activities->total(),
                    "last_page" => $activities->lastPage(),
                ],
            ],
            Response::HTTP_OK,
        );
    }
}
