<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireRole;
use App\Models\MenuContent;
use App\Models\Superset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SupersetController extends Controller
{
    public function testConnection(Request $request)
    {
        $validation = $request->validate([
            "host" => ["required", "string", "max:255"],
            "username" => ["nullable", "string", "max:255"],
            "password" => ["nullable", "string", "max:255"],
            "id" => ["nullable"],
        ]);

        $host = trim($validation["host"]);
        if (!preg_match('#^https?://#i', $host)) {
            $host = "https://{$host}";
        }
        $normalizedHost = rtrim($host, "/");

        if (!filter_var($normalizedHost, FILTER_VALIDATE_URL)) {
            return response()->json([
                "message" => "Format URL host Superset tidak valid.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $id = $validation["id"] ?? null;
        $superset = $id ? Superset::find($id) : null;

        $username = !empty($validation["username"]) ? $validation["username"] : ($superset?->username ?? "");
        $password = !empty($validation["password"]) ? $validation["password"] : ($superset?->password ?? "");

        // 1. Preset.io verification (verify both target host reachability & Preset API auth)
        if (str_contains(strtolower($normalizedHost), 'preset.io')) {
            try {
                $hostPing = Http::timeout(8)->get($normalizedHost);
                if ($hostPing->status() === 404 || $hostPing->serverError()) {
                    return response()->json([
                        "message" => "Gagal terhubung ke host Preset.io: Workspace tidak ditemukan atau server bermasalah (HTTP {$hostPing->status()}).",
                    ], Response::HTTP_BAD_REQUEST);
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                return response()->json([
                    "message" => "Gagal terhubung ke host Preset.io: Host tidak dapat dijangkau atau koneksi timed out.",
                ], Response::HTTP_BAD_REQUEST);
            }

            $apiToken = config("services.preset.api_token");
            $apiSecret = config("services.preset.api_secret");

            // If user supplied long token-like credentials, test those
            if (!empty($username) && strlen($username) > 20 && !empty($password) && strlen($password) > 20) {
                $apiToken = $username;
                $apiSecret = $password;
            }

            if (!$apiToken || !$apiSecret) {
                return response()->json([
                    "message" => "Host terdeteksi Preset.io, namun PRESET_API_TOKEN atau PRESET_API_SECRET belum dikonfigurasi.",
                ], Response::HTTP_BAD_REQUEST);
            }

            try {
                $authRes = Http::timeout(8)->post('https://manage.app.preset.io/api/v1/auth/', [
                    'name' => $apiToken,
                    'secret' => $apiSecret,
                ]);

                if (!$authRes->successful()) {
                    return response()->json([
                        "message" => "Gagal terhubung ke Preset.io: Kredensial API tidak valid (HTTP {$authRes->status()}).",
                    ], Response::HTTP_BAD_REQUEST);
                }

                $jwt = $authRes->json('payload.access_token');
                if (!$jwt) {
                    return response()->json([
                        "message" => "Gagal terhubung ke Preset.io: Tidak menerima token otorisasi.",
                    ], Response::HTTP_BAD_REQUEST);
                }

                return response()->json([
                    "message" => "Koneksi ke host Preset.io berhasil diverifikasi dan terhubung.",
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    "message" => "Gagal terhubung ke Preset.io: " . $e->getMessage(),
                ], Response::HTTP_BAD_REQUEST);
            }
        }

        // 2. Standard Apache Superset verification
        if (empty($username) || empty($password)) {
            return response()->json([
                "message" => "Username dan Password wajib diisi untuk menguji koneksi Superset.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $loginUrl = "{$normalizedHost}/api/v1/security/login";

        try {
            $response = Http::timeout(8)->post($loginUrl, [
                "username" => $username,
                "password" => $password,
                "provider" => "db",
                "refresh" => true,
            ]);

            if ($response->successful()) {
                $token = $response->json("access_token");
                if ($token) {
                    return response()->json([
                        "message" => "Koneksi berhasil terhubung dengan host server Superset (Autentikasi valid).",
                    ], Response::HTTP_OK);
                }
            }

            if ($response->status() === 401 || $response->status() === 403) {
                return response()->json([
                    "message" => "Gagal autentikasi: Username atau Password salah untuk host Superset ini.",
                ], Response::HTTP_BAD_REQUEST);
            }

            if ($response->status() === 404) {
                return response()->json([
                    "message" => "Host dapat dijangkau, namun endpoint Superset API (/api/v1/security/login) tidak ditemukan (404).",
                ], Response::HTTP_BAD_REQUEST);
            }

            return response()->json([
                "message" => "Server Superset mengembalikan status HTTP {$response->status()}.",
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                "message" => "Gagal terhubung ke host: Server tidak dapat dijangkau atau koneksi timed out.",
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Throwable $e) {
            return response()->json([
                "message" => "Gagal menguji koneksi: " . $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function add(Request $request)
    {
        if ($request->has("host")) {
            $request->merge(["host" => trim((string) $request->input("host"))]);
        }

        $validation = $request->validate([
            "host" => ["required", "string", "max:255", Rule::unique("supersets", "host")],
            "username" => ["required", "string", "max:255"],
            "password" => ["required", "string", "max:255"],
        ]);

        $superset = Superset::create([
            "host" => $validation["host"],
            "username" => $validation["username"],
            "password" => $validation["password"],
        ]);

        try {
            activity('superset')
                ->causedBy($request->user())
                ->performedOn($superset)
                ->event('created')
                ->withProperties([
                    'attributes' => [
                        'host' => $superset->host,
                        'username' => $superset->username,
                    ],
                    'ip' => $request->ip(),
                    'device' => $request->userAgent() ?: 'Unknown Device',
                ])
                ->log("Menambahkan koneksi Superset: {$superset->host}");
        } catch (\Throwable $e) {
            // activity logging fallback
        }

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
        if ($request->has("host")) {
            $request->merge(["host" => trim((string) $request->input("host"))]);
        }

        $validation = $request->validate([
            "id" => ["required"],
            "host" => [
                "required_without:username,password",
                "string",
                "max:255",
                Rule::unique("supersets", "host")->ignore((int) $request->input("id")),
            ],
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

        try {
            activity('superset')
                ->causedBy($request->user())
                ->performedOn($superset)
                ->event('updated')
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
        } catch (\Throwable $e) {
            // activity logging fallback
        }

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

        try {
            activity('superset')
                ->causedBy($request->user())
                ->event('deleted')
                ->withProperties([
                    'old' => [
                        'host' => $hostName,
                        'username' => $superset->username,
                    ],
                    'ip' => $request->ip(),
                    'device' => $request->userAgent() ?: 'Unknown Device',
                ])
                ->log("Menghapus koneksi Superset: {$hostName}");
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json([
            "message" => "Superset deleted successfully.",
        ]);
    }

    public function guestToken(Request $request)
    {
        $user = $request->user("sanctum") ?? $request->user();
        $canViewDrafts = RequireRole::canViewDraftCatalog($user);

        $rawDashboardId = trim((string) $request->input("dashboard_id", ""));
        $menuContentId = $request->input("menu_content_id");

        $content = null;
        if ($menuContentId !== null && $menuContentId !== "") {
            $content = MenuContent::with("menu")->find((int) $menuContentId);
        } elseif ($rawDashboardId !== "") {
            $content = MenuContent::with("menu")
                ->where("superset_id", $rawDashboardId)
                ->orWhere("superset_id", "like", "%" . $rawDashboardId . "%")
                ->first();
        }

        if ($content) {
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

            $storedSid = (string) ($content->superset_id ?? "");
            if ($storedSid !== "") {
                if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $storedSid, $matches)) {
                    $rawDashboardId = $matches[0];
                } else {
                    $rawDashboardId = $storedSid;
                }
            }
        } else {
            if (!$user) {
                return response()->json(
                    ["message" => "Unauthorized: Autentikasi diperlukan."],
                    Response::HTTP_UNAUTHORIZED,
                );
            }

            if (!$canViewDrafts) {
                return response()->json(
                    ["message" => "Forbidden: Dashboard tidak ditemukan atau akses ditolak."],
                    Response::HTTP_FORBIDDEN,
                );
            }
        }

        if ($rawDashboardId === "") {
            return response()->json(
                ["message" => "ID dashboard Superset wajib disertakan."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $dashboardId = $rawDashboardId;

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

        $loginResponse = Http::timeout(10)->post($loginUrl, [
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

        $guestTokenResponse = Http::timeout(10)->withToken($accessToken)->post($tokenUrl, [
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
