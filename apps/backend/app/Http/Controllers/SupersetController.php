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
        $id = $request->input("id");
        $superset = $id ? Superset::find($id) : Superset::first();

        if (!$superset) {
            return response()->json(
                ["message" => "Superset does not exist."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $dashboardId = (string) $request->input("dashboard_id", "1");
        $token = $this->fetchGuestToken($superset, $dashboardId);

        if (!$token) {
            return response()->json(
                ["message" => "Failed to generate guest token."],
                Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        return response()->json([
            "token" => $token,
            "dashboard_id" => $dashboardId,
            "superset_domain" => rtrim($superset->host, "/"),
        ]);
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

    private function fetchGuestToken(Superset $superset, string $dashboardId = "1"): ?string
    {
        $loginUrl = rtrim($superset->host, "/") . "/api/v1/security/login";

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

        $tokenUrl =
            rtrim($superset->host, "/") . "/api/v1/security/guest_token/";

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
