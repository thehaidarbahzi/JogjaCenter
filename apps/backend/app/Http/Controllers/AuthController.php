<?php

namespace App\Http\Controllers;

use App\Mail\ResetPassword;
use App\Models\User;
use App\Models\UserReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            "email" => ["required_without:username", "nullable", "email"],
            "username" => ["required_without:email", "nullable", "string"],
            "password" => ["required", "string"],
        ]);

        $attemptCredentials = array_filter(
            $credentials,
            fn($value) => $value !== null && $value !== "",
        );

        if (Auth::guard("web")->attempt($attemptCredentials)) {
            $user = Auth::guard("web")->user();

            activity("auth")
                ->causedBy($user)
                ->log("User logged into the system");

            $token = $user->createToken("api");

            return response()->json(
                [
                    "token" => $token->plainTextToken,
                    "user" => [
                        "id" => $user->id,
                        "email" => $user->email,
                        "username" => $user->username,
                        "fullname" => $user->fullname,
                        "roles" => $user->roles->pluck("name")->all(),
                    ],
                ],
                Response::HTTP_OK,
            );
        }

        return response()->json(
            ["message" => "Autentikasi gagal. Email/username atau password salah."],
            Response::HTTP_UNAUTHORIZED,
        );
    }

    public function generateReset(Request $request)
    {
        $validation = $request->validate([
            "email" => ["required", "email"],
        ]);

        $user = User::where("email", $validation["email"])->first();

        if (!$user) {
            return response()->json(
                ["message" => "Akun dengan email tersebut tidak ditemukan."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $code = random_int(100000000, 999999999);
        $token = str()->random(64);
        $expire = CarbonImmutable::now()->add(1, "hour");

        UserReset::where("user_id", $user->id)->delete();

        $reset = UserReset::create([
            "id" => str()->random(64),
            "user_id" => $user->id,
            "token" => $token,
            "code" => $code,
            "expire_at" => $expire,
        ]);

        try {
            Mail::to($validation["email"])->queue(
                new ResetPassword((int) $code),
            );
        } catch (\Throwable $e) {
            // Mail logged
        }

        activity("auth")
            ->causedBy($user)
            ->performedOn($reset)
            ->event("reset_requested")
            ->withProperties([
                "ip" => $request->ip(),
                "device" => $request->userAgent() ?? "Web Browser",
            ])
            ->log("Meminta kode reset password untuk email: " . $validation["email"]);

        return response()->json(
            [
                "message" => "Verification code has been sent.",
                "token" => $token,
                "code" => $code,
            ],
            Response::HTTP_OK,
        );
    }

    public function validateReset(Request $request)
    {
        $code = $request->input("code");
        $token = $request->input("token") ?? $request->input("id");

        if (!$code || !$token) {
            return response()->json(
                ["message" => "Kode verifikasi dan token wajib diisi."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $reset = UserReset::where("code", (int) $code)
            ->where(function ($q) use ($token) {
                $q->where("token", $token)->orWhere("id", $token);
            })
            ->where("expire_at", ">", CarbonImmutable::now())
            ->first();

        if (!$reset) {
            return response()->json(
                ["message" => "Kode verifikasi tidak valid atau telah kedaluwarsa."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $newToken = str()->random(64);
        $reset->update([
            "token" => $newToken,
            "expire_at" => CarbonImmutable::now()->add(15, "minutes"),
        ]);

        return response()->json(
            [
                "message" => "Code verified successfully.",
                "token" => $newToken,
            ],
            Response::HTTP_OK,
        );
    }

    public function resetUser(Request $request)
    {
        $validation = $request->validate([
            "password" => [
                "required",
                "string",
                Password::min(8)->mixedCase()->numbers(),
            ],
        ]);

        $token = $request->input("token") ?? $request->input("id") ?? $request->bearerToken();

        if (!$token) {
            return response()->json(
                ["message" => "Token reset password wajib disertakan."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $reset = UserReset::where(function ($q) use ($token) {
                $q->where("token", $token)->orWhere("id", $token);
            })
            ->where("expire_at", ">", CarbonImmutable::now())
            ->first();

        if (!$reset) {
            return response()->json(
                ["message" => "Sesi reset password tidak valid atau telah kedaluwarsa."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $user = User::find($reset->user_id);

        if (!$user) {
            return response()->json(
                ["message" => "User tidak ditemukan."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $user->update([
            "password" => $validation["password"],
        ]);

        $reset->delete();

        activity("auth")
            ->causedBy($user)
            ->performedOn($user)
            ->event("password_reset")
            ->withProperties([
                "ip" => $request->ip(),
                "device" => $request->userAgent() ?? "Web Browser",
            ])
            ->log("Berhasil memperbarui password pengguna");

        return response()->json(
            ["message" => "Password berhasil diubah."],
            Response::HTTP_OK,
        );
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            try {
                activity("auth")
                    ->causedBy($user)
                    ->withProperties([
                        "ip" => $request->ip(),
                        "device" => $request->userAgent() ?? "Web Browser",
                    ])
                    ->log("Pengguna logout dari sistem");
            } catch (\Throwable $e) {
                // activity logging fallback
            }

            $user->currentAccessToken()?->delete();
        }

        return response()->json(
            ["message" => "Logout berhasil."],
            Response::HTTP_OK,
        );
    }
}
