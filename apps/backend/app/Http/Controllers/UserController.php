<?php

namespace App\Http\Controllers;

use App\Mail\UserInvite;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with("roles")->latest()->get();
        return response()->json($users, Response::HTTP_OK);
    }

    public function show(int $id)
    {
        $user = User::with("roles")->find($id);

        if (!$user) {
            return response()->json(
                ["message" => "User not found."],
                Response::HTTP_NOT_FOUND,
            );
        }

        return response()->json(
            [
                "user" => [
                    "id" => $user->id,
                    "fullname" => $user->fullname,
                    "username" => $user->username,
                    "email" => $user->email,
                    "roles" => $user->roles->pluck("name")->all(),
                    "created_at" => $user->created_at,
                    "updated_at" => $user->updated_at,
                ],
            ],
            Response::HTTP_OK,
        );
    }

    public function update(Request $request, int $id)
    {
        $user = User::with("roles")->find($id);

        if (!$user) {
            return response()->json(
                ["message" => "User not found."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = [
            "fullname" => $user->fullname,
            "username" => $user->username,
            "email" => $user->email,
            "roles" => $user->roles->pluck("name")->all(),
        ];

        $validated = $request->validate([
            "fullname" => ["nullable", "string", "max:100"],
            "name" => ["nullable", "string", "max:100"],
            "username" => ["nullable", "string", "min:3", "max:30", Rule::unique("users", "username")->ignore($id)->withoutTrashed()],
            "email" => ["nullable", "email", "max:255", Rule::unique("users", "email")->ignore($id)->withoutTrashed()],
            "role_id" => ["nullable"],
            "role" => ["nullable"],
        ]);

        if (array_key_exists("fullname", $validated) || array_key_exists("name", $validated)) {
            $user->fullname = $validated["fullname"] ?? ($validated["name"] ?? null);
        }
        if (array_key_exists("username", $validated)) {
            $user->username = !empty($validated["username"]) ? $validated["username"] : null;
        }
        if (array_key_exists("email", $validated) && !empty($validated["email"])) {
            $user->email = $validated["email"];
        }
        $user->save();

        $roleInput = $validated["role_id"] ?? ($validated["role"] ?? $request->input("role"));
        if ($roleInput !== null) {
            if (is_numeric($roleInput)) {
                $role = Role::find((int) $roleInput);
            } else {
                $role = Role::whereRaw("LOWER(name) = ?", [strtolower(trim($roleInput))])->first();
            }
            if ($role) {
                $user->roles()->sync([$role->id]);
            }
        }

        try {
            activity("user")
                ->causedBy($request->user())
                ->performedOn($user)
                ->event("updated")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                    "attributes" => [
                        "fullname" => $user->fullname,
                        "username" => $user->username,
                        "email" => $user->email,
                        "roles" => $user->roles->pluck("name")->all(),
                    ],
                ])
                ->log("Memperbarui data pengguna: " . ($user->fullname ?: $user->email));
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "User updated successfully.",
                "user" => $user->load("roles"),
            ],
            Response::HTTP_OK,
        );
    }

    public function destroy(Request $request, int $id)
    {
        $user = User::with("roles")->find($id);

        if (!$user) {
            return response()->json(
                ["message" => "User not found."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $oldAttributes = [
            "fullname" => $user->fullname,
            "username" => $user->username,
            "email" => $user->email,
            "roles" => $user->roles->pluck("name")->all(),
        ];
        $name = $user->fullname ?: $user->email;

        $user->roles()->detach();
        $user->delete();

        try {
            activity("user")
                ->causedBy($request->user())
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "old" => $oldAttributes,
                ])
                ->log("Menghapus akun pengguna: " . $name);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "User deleted successfully."],
            Response::HTTP_OK,
        );
    }

    public function invite(Request $request)
    {
        $validation = $request->validate([
            "email" => ["required", "email", "max:255"],
            "role" => ["required"],
            "inviter" => ["nullable", "integer", "exists:users,id"],
        ]);

        if (User::withoutTrashed()->where("email", $validation["email"])->exists()) {
            return response()->json(
                ["message" => "Pengguna dengan email ini sudah terdaftar."],
                Response::HTTP_CONFLICT,
            );
        }

        $roleInput = $validation["role"];
        if (is_numeric($roleInput)) {
            $role = Role::find((int) $roleInput);
        } else {
            $role = Role::whereRaw("LOWER(name) = ?", [strtolower(trim($roleInput))])->first();
        }

        if (!$role) {
            $role = Role::whereRaw("LOWER(name) = 'user'")->first() ?? Role::first();
        }

        $roleId = $role ? $role->id : 1;
        $inviterId = $validation["inviter"] ?? $request->user()?->id ?? 1;

        $expire = CarbonImmutable::now()->add(1, "day");
        $id = str()->random(64);

        $invitation = Invitation::create([
            "id" => $id,
            "email" => $validation["email"],
            "invited_by" => (int) $inviterId,
            "role_id" => (int) $roleId,
            "expire_at" => $expire,
        ]);

        try {
            Mail::to($validation["email"])->queue(new UserInvite($id));
        } catch (\Throwable $e) {
            // Mail logged
        }

        try {
            activity("invitations")
                ->causedBy($request->user())
                ->performedOn($invitation)
                ->event("created")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "email" => $validation["email"],
                    "role_id" => $roleId,
                ])
                ->log("Mengirim undangan email ke: " . $validation["email"]);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "Invitation has been sent.",
                "invitation_id" => $id,
                "activation_url" => url("/activate/" . $id),
            ],
            Response::HTTP_OK,
        );
    }

    public function validateInvitation(Request $request)
    {
        $token = $request->input("id") ?: $request->input("token");

        if (!$token) {
            return response()->json(
                ["message" => "Invitation token is required."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $invitation = Invitation::where("id", $token)
            ->where("expire_at", ">", CarbonImmutable::now())
            ->first();

        if (!$invitation) {
            return response()->json(
                ["message" => "Invitation is invalid or expired."],
                Response::HTTP_NOT_FOUND,
            );
        }

        return response()->json(
            [
                "valid" => true,
                "email" => $invitation->email,
                "role_id" => $invitation->role_id,
            ],
            Response::HTTP_OK,
        );
    }

    public function acceptInvitation(Request $request, ?string $invitationId = null)
    {
        $token = $invitationId ?: $request->input("id") ?: $request->input("token");

        if (!$token) {
            return response()->json(
                ["message" => "Token undangan wajib disertakan."],
                Response::HTTP_BAD_REQUEST,
            );
        }

        $invitation = Invitation::where("id", $token)
            ->where("expire_at", ">", CarbonImmutable::now())
            ->whereNull("accepted_at")
            ->first();

        if (!$invitation) {
            return response()->json(
                ["message" => "Invitation is invalid or expired."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $hasConfirmation = $request->has("password_confirmation");
        $validation = $request->validate([
            "password" => [
                "required",
                "string",
                Password::min(8)->mixedCase()->numbers(),
                ...($hasConfirmation ? ["confirmed"] : []),
            ],
            "fullname" => ["nullable", "string", "max:100"],
            "name" => ["nullable", "string", "max:100"],
            "username" => [
                "nullable",
                "string",
                "min:5",
                "max:30",
            ],
        ]);

        $fullname = $request->input("fullname")
            ?: $request->input("name")
            ?: explode("@", $invitation->email)[0];

        $username = $request->input("username")
            ?: explode("@", $invitation->email)[0];

        $user = User::withTrashed()->where("email", $invitation->email)->first();

        if ($user && !$user->trashed()) {
            return response()->json(
                ["message" => "User already exists."],
                Response::HTTP_CONFLICT,
            );
        }

        if ($user && $user->trashed()) {
            $user->restore();
            $user->update([
                "username" => $username,
                "fullname" => $fullname,
                "password" => $validation["password"],
            ]);
        } else {
            $user = User::create([
                "username" => $username,
                "fullname" => $fullname,
                "email" => $invitation->email,
                "password" => $validation["password"],
            ]);
        }

        UserRole::firstOrCreate([
            "user_id" => (int) $user->id,
            "role_id" => (int) $invitation->role_id,
        ]);

        $invitation->update(["accepted_at" => CarbonImmutable::now()]);

        try {
            activity("invitations")
                ->causedBy($user)
                ->performedOn($invitation)
                ->event("accepted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "user_id" => (int) $user->id,
                ])
                ->log("Pengguna mengaktifkan akun dan bergabung ke sistem");
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            [
                "message" => "Invitation accepted. You can now login.",
                "user" => [
                    "id" => $user->id,
                    "email" => $user->email,
                    "fullname" => $user->fullname,
                ],
            ],
            Response::HTTP_OK,
        );
    }
}
