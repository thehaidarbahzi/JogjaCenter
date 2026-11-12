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
            "host" => ["required", "string"],
            "username" => ["required", "string"],
            "password" => ["required", "string"],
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
            "host" => ["required_without:username,password", "string"],
            "username" => ["required_without:host,password", "string"],
            "password" => ["nullable", "string"],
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
                'attributes' => [
                    'host' => $hostName,
                ],
                'ip' => $request->ip(),
                'device' => $request->userAgent() ?: 'Unknown Device',
            ])
            ->log("Menghapus koneksi Superset: {$hostName}");

        return response()->json(
            ["message" => "Superset deleted successfully."],
            Response::HTTP_OK,
        );
    }

    public function show(Request $request, ?string $id = null)
    {
        if ($id != null) {
            $superset = Superset::find($id);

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

        return response()->json(["data" => Superset::orderBy('id', 'desc')->get()], Response::HTTP_OK);
    }

    /**
     * Generate a guest token for embedding a Superset / Preset dashboard.
     */
    public function guestToken(Request $request)
    {
        $dashboardId = $request->input('dashboard_id', 'c8b5a066-f7ae-4b75-b06d-eee47f892804');

        $apiToken = config('services.preset.api_token');
        $apiSecret = config('services.preset.api_secret');
        $teamId = config('services.preset.team_id');
        $workspaceId = config('services.preset.workspace_id');
        $supersetDomain = config('services.preset.superset_domain');

        if (!$apiToken || !$apiSecret) {
            return response()->json([
                'message' => 'Preset credentials are not configured.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // 1. Authenticate with Preset API
            $authRes = Http::timeout(10)->post('https://manage.app.preset.io/api/v1/auth/', [
                'name' => $apiToken,
                'secret' => $apiSecret,
            ]);

            if (!$authRes->successful()) {
                return response()->json([
                    'message' => 'Failed to authenticate with Preset API: ' . $authRes->body(),
                ], Response::HTTP_BAD_GATEWAY);
            }

            $jwt = $authRes->json('payload.access_token');

            // 2. Request Guest Token from Preset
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
                return response()->json([
                    'message' => 'Failed to fetch guest token: ' . $guestRes->body(),
                ], Response::HTTP_BAD_GATEWAY);
            }

            $guestToken = $guestRes->json('payload.token');

            return response()->json([
                'token' => $guestToken,
                'dashboard_id' => $dashboardId,
                'superset_domain' => $supersetDomain,
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Error generating guest token: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
