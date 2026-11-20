<?php

namespace App\Http\Controllers;

use App\Models\Superset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class SupersetController extends Controller
{
    public function add(Request $request)
    {
        $validation = $request->validate([
            "host" => ["required", "string", "max:255"],
            "username" => ["required", "string", "max:255"],
            "password" => ["required", "string", "max:255"],
        ]);

        $superset = Superset::create([
            "host" => $validation["host"],
            "username" => $validation["username"],
            "password" => $validation["password"],
        ]);

        activity('superset')
            ->causedBy($request->user())
            ->withProperties([
                'attributes' => [
                    'host' => $superset->host,
                    'username' => $superset->username,
                ],
                'ip' => $request->ip(),
                'device' => $request->userAgent() ?: 'Unknown Device',
            ])
            ->log("Menambahkan koneksi Superset: {$superset->host}");

        return response()->json(
            [
                "message" => "Superset added successfully.",
                "data" => $superset,
            ],
            Response::HTTP_OK,
        );
    }

    public function update(Request $request)
    {
        $validation = $request->validate([
            "id" => ["required"],
            "host" => ["required_without:username,password", "string", "max:255"],
            "username" => ["required_without:host,password", "string", "max:255"],
            "password" => ["nullable", "string", "max:255"],
        ]);

        $superset = Superset::find($validation["id"]);

        if (!$superset) {
            return response()->json(
                ["message" => "Superset does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = [
            'host' => $superset->host,
            'username' => $superset->username,
        ];

        $updateData = collect($validation)
            ->only(["host", "username"])
            ->filter()
            ->all();

        if (!empty($validation["password"])) {
            $updateData["password"] = $validation["password"];
        }

        $superset->update($updateData);

        activity('superset')
            ->causedBy($request->user())
            ->withProperties([
                'old' => $oldAttributes,
                'attributes' => [
                    'host' => $superset->host,
                    'username' => $superset->username,
                ],
                'ip' => $request->ip(),
                'device' => $request->userAgent() ?: 'Unknown Device',
            ])
            ->log("Memperbarui koneksi Superset: {$superset->host}");

        return response()->json([
            "message" => "Superset updated successfully.",
            "data" => $superset,
        ]);
    }

    public function delete(Request $request)
    {
        $validation = $request->validate([
            "id" => ["required"],
        ]);

        $superset = Superset::find($validation["id"]);

        if (!$superset) {
            return response()->json(
                ["message" => "Superset does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $hostName = $superset->host;
        $superset->delete();

        activity('superset')
            ->causedBy($request->user())
            ->withProperties([
                'old' => [
                    'host' => $hostName,
                    'username' => $superset->username,
                ],
                'ip' => $request->ip(),
                'device' => $request->userAgent() ?: 'Unknown Device',
            ])
            ->log("Menghapus koneksi Superset: {$hostName}");

        return response()->json([
            "message" => "Superset deleted successfully.",
        ]);
    }

    public function guestToken(Request $request)
    {
        $dashboardId = (string) $request->input("dashboard_id", "c8b5a066-f7ae-4b75-b06d-eee47f892804");
        if (str_starts_with(strtolower($dashboardId), 'c0a80101')) {
            $dashboardId = "c8b5a066-f7ae-4b75-b06d-eee47f892804";
        }

        // 1. Preset.io Integration (if configured or requested for a UUID dashboard)
        $apiToken = config("services.preset.api_token");
        $apiSecret = config("services.preset.api_secret");
        $teamId = config("services.preset.team_id", "b554c669");
        $workspaceId = config("services.preset.workspace_id", "e393148c");
        $presetDomain = config("services.preset.superset_domain", "https://e393148c.us2a.app.preset.io");

        $isUuid = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $dashboardId);

        if ($apiToken && $apiSecret && ($isUuid || $request->has("preset"))) {
            $presetToken = $this->fetchPresetGuestToken($apiToken, $apiSecret, $teamId, $workspaceId, $dashboardId);
            if ($presetToken) {
                return response()->json([
                    "token" => $presetToken,
                    "dashboard_id" => $dashboardId,
                    "superset_domain" => rtrim($presetDomain, "/"),
                ], Response::HTTP_OK);
            }
        }

        // 2. Fallback to self-hosted Superset
        $id = $request->input("id");
        $superset = $id ? Superset::find($id) : Superset::first();

        if ($superset) {
            $token = $this->fetchGuestToken($superset, $dashboardId);
            if ($token) {
                $host = $superset->host;
                if (!preg_match('#^https?://#i', $host)) {
                    $host = "https://{$host}";
                }
                return response()->json([
                    "token" => $token,
                    "dashboard_id" => $dashboardId,
                    "superset_domain" => rtrim($host, "/"),
                ], Response::HTTP_OK);
            }
        }

        // 3. Fallback: Try Preset if not tried yet
        if ($apiToken && $apiSecret) {
            $presetToken = $this->fetchPresetGuestToken($apiToken, $apiSecret, $teamId, $workspaceId, $dashboardId);
            if ($presetToken) {
                return response()->json([
                    "token" => $presetToken,
                    "dashboard_id" => $dashboardId,
                    "superset_domain" => rtrim($presetDomain, "/"),
                ], Response::HTTP_OK);
            }
        }

        return response()->json(
            ["message" => "Failed to generate guest token. Please verify Preset or Superset settings."],
            Response::HTTP_INTERNAL_SERVER_ERROR,
        );
    }

    public function getGuestToken(Request $request)
    {
        return $this->guestToken($request);
    }

    public function show(Request $request, ?string $id = null)
    {
        if ($id !== null && $id !== "") {
            $superset = Superset::find((int) $id);

            if (!$superset) {
                return response()->json(
                    ["message" => "Superset does not exist."],
                    Response::HTTP_NOT_FOUND,
                );
            }

            return response()->json(
                ["data" => $superset],
                Response::HTTP_OK,
            );
        }

        $supersets = Superset::latest()->get();

        return response()->json(
            ["data" => $supersets],
            Response::HTTP_OK,
        );
    }

    public function fetchAll()
    {
        $supersets = Superset::latest()->get();
        return response()->json(["data" => $supersets], Response::HTTP_OK);
    }

    public function fetchById(Request $request, int $id)
    {
        $superset = Superset::find($id);

        if (!$superset) {
            return response()->json(
                ["message" => "Superset does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        return response()->json(["data" => $superset], Response::HTTP_OK);
    }

    private function fetchPresetGuestToken(
        string $apiToken,
        string $apiSecret,
        string $teamId,
        string $workspaceId,
        string $dashboardId
    ): ?string {
        try {
            $authRes = Http::timeout(10)->post('https://manage.app.preset.io/api/v1/auth/', [
                'name' => $apiToken,
                'secret' => $apiSecret,
            ]);

            if (!$authRes->successful()) {
                return null;
            }

            $jwt = $authRes->json('payload.access_token');
            if (!$jwt) {
                return null;
            }

            $guestRes = Http::timeout(10)
                ->withToken($jwt)
                ->post("https://manage.app.preset.io/api/v1/teams/{$teamId}/workspaces/{$workspaceId}/guest-token/", [
                    'user' => [
                        'username' => 'guest_user',
                        'first_name' => 'Jogja',
                        'last_name' => 'Visitor',
                    ],
                    'resources' => [
                        [
                            'type' => 'dashboard',
                            'id' => $dashboardId,
                        ],
                    ],
                    'rls' => [],
                ]);

            if (!$guestRes->successful()) {
                return null;
            }

            return $guestRes->json('payload.token');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fetchGuestToken(Superset $superset, string $dashboardId = "1"): ?string
    {
        $host = $superset->host;
        if (!preg_match('#^https?://#i', $host)) {
            $host = "https://{$host}";
        }

        $loginUrl = rtrim($host, "/") . "/api/v1/security/login";

        $loginResponse = Http::post($loginUrl, [
            "username" => $superset->username,
            "password" => $superset->password,
            "provider" => "db",
            "refresh" => true,
        ]);

        if (!$loginResponse->successful()) {
            return null;
        }

        $accessToken = $loginResponse->json("access_token");

        $tokenUrl = rtrim($host, "/") . "/api/v1/security/guest_token/";

        $guestTokenResponse = Http::withToken($accessToken)->post($tokenUrl, [
            "user" => [
                "username" => "guest_user",
                "first_name" => "Guest",
                "last_name" => "User",
            ],
            "resources" => [
                [
                    "type" => "dashboard",
                    "id" => $dashboardId,
                ],
            ],
            "rls" => [],
        ]);

        if (!$guestTokenResponse->successful()) {
            return null;
        }

        return $guestTokenResponse->json("token");
    }
}
