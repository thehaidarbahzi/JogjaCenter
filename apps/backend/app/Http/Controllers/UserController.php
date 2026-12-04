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
    private function isActorSuperadmin(Request $request): bool
    {
        $actor = $request->user();
        return (bool) ($actor && $actor->roles()->whereRaw("LOWER(name) = 'superadmin'")->exists());
    }

    private function resolveRoleInput($roleInput): ?Role
    {
        if ($roleInput === null || $roleInput === "") {
            return null;
        }
        if (is_numeric($roleInput)) {
            return Role::find((int) $roleInput);
        }
        return Role::whereRaw("LOWER(name) = ?", [strtolower(trim((string) $roleInput))])->first();
    }

    public function index()
    {
        $users = User::with("roles")->latest()->get();
        $activeEmails = $users
            ->pluck("email")
            ->map(fn($e) => strtolower(trim((string) $e)))
            ->all();

        $userItems = $users->map(function ($u) {
            $data = $u->toArray();
            $data["is_invitation"] = false;
            $data["status_invite"] = "Aktif";
            return $data;
        });

        $invitations = Invitation::with("role")
            ->whereNull("accepted_at")
            ->latest()
            ->get()
            ->unique(fn($inv) => strtolower(trim((string) $inv->email)))
            ->reject(fn($inv) => in_array(strtolower(trim((string) $inv->email)), $activeEmails, true));

        $inviteItems = $invitations->map(function ($inv) {
            $isExpired = $inv->expire_at && $inv->expire_at->isPast();
            $roleName = $inv->role?->name ?? "user";
            return [
                "id" => null,
                "invitation_id" => $inv->id,
                "is_invitation" => true,
                "fullname" => explode("@", (string) $inv->email)[0],
                "username" => null,
                "email" => $inv->email,
                "roles" => [
                    ["id" => $inv->role_id, "name" => $roleName],
                ],
                "status_invite" => $isExpired ? "Expired" : "Belum Aktif",
                "expire_at" => $inv->expire_at,
                "created_at" => $inv->created_at,
                "updated_at" => $inv->updated_at,
            ];
        });

        return response()->json(
            $userItems->concat($inviteItems)->values(),
            Response::HTTP_OK,
        );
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

        $actorIsSuperadmin = $this->isActorSuperadmin($request);
        $targetIsSuperadmin = $user->roles->contains(fn($r) => strtolower(trim($r->name)) === "superadmin");

        if (!$actorIsSuperadmin && $targetIsSuperadmin) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat mengubah akun Superadmin."],
                Response::HTTP_FORBIDDEN,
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
            "username" => ["nullable", "string", "min:5", "max:30", Rule::unique("users", "username")->ignore($id)->withoutTrashed()],
            "email" => ["nullable", "email", "max:255", Rule::unique("users", "email")->ignore($id)->withoutTrashed()],
            "role_id" => ["nullable"],
            "role" => ["nullable"],
        ]);

        $roleInput = $validated["role_id"] ?? ($validated["role"] ?? $request->input("role"));
        $resolvedRole = $this->resolveRoleInput($roleInput);
        if ($resolvedRole && strtolower(trim($resolvedRole->name)) === "superadmin" && !$actorIsSuperadmin) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat menetapkan peran Superadmin."],
                Response::HTTP_FORBIDDEN,
            );
        }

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

        if ($resolvedRole) {
            $user->roles()->sync([$resolvedRole->id]);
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

        if ($request->user() && (int) $request->user()->id === (int) $user->id) {
            return response()->json(
                ["message" => "Forbidden: Anda tidak dapat menghapus akun Anda sendiri."],
                Response::HTTP_FORBIDDEN,
            );
        }

        $actorIsSuperadmin = $this->isActorSuperadmin($request);
        $targetIsSuperadmin = $user->roles->contains(fn($r) => strtolower(trim($r->name)) === "superadmin");

        if (!$actorIsSuperadmin && $targetIsSuperadmin) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat menghapus akun Superadmin."],
                Response::HTTP_FORBIDDEN,
            );
        }

        $oldAttributes = [
            "fullname" => $user->fullname,
            "username" => $user->username,
            "email" => $user->email,
            "roles" => $user->roles->pluck("name")->all(),
        ];
        $name = $user->fullname ?: $user->email;

        $user->tokens()->delete();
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

    public function destroyInvitation(Request $request, string $id)
    {
        $invitation = Invitation::where("id", $id)->whereNull("accepted_at")->first();

        if (!$invitation) {
            return response()->json(
                ["message" => "Undangan tidak ditemukan."],
                Response::HTTP_NOT_FOUND,
            );
        }

        $email = $invitation->email;
        $invitation->delete();

        try {
            activity("invitations")
                ->causedBy($request->user())
                ->event("deleted")
                ->withProperties([
                    "ip" => $request->ip(),
                    "device" => $request->userAgent() ?? "Web Browser",
                    "email" => $email,
                ])
                ->log("Menghapus undangan email: " . $email);
        } catch (\Throwable $e) {
            // activity logging fallback
        }

        return response()->json(
            ["message" => "Invitation deleted successfully."],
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

        $role = $this->resolveRoleInput($validation["role"]);

        if (!$role) {
            $role = Role::whereRaw("LOWER(name) = 'user'")->first() ?? Role::first();
        }

        if ($role && strtolower(trim($role->name)) === "superadmin" && !$this->isActorSuperadmin($request)) {
            return response()->json(
                ["message" => "Forbidden: Hanya Superadmin yang dapat mengundang peran Superadmin."],
                Response::HTTP_FORBIDDEN,
            );
        }

        $roleId = $role ? $role->id : 1;
        $inviterId = $request->user()?->id ?? $validation["inviter"] ?? 1;

        // Replace previous unaccepted invitations for the same email when resending
        Invitation::where("email", $validation["email"])
            ->whereNull("accepted_at")
            ->delete();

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
            ->whereNull("accepted_at")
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

        $user = User::withTrashed()->where("email", $invitation->email)->first();

        if ($user && !$user->trashed()) {
            return response()->json(
                ["message" => "User already exists."],
                Response::HTTP_CONFLICT,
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
                Rule::unique("users", "username")->ignore($user?->id),
            ],
        ]);

        $fullname = $request->input("fullname")
            ?: $request->input("name")
            ?: explode("@", $invitation->email)[0];

        $username = $request->input("username")
            ?: explode("@", $invitation->email)[0];

        $duplicateUsername = User::withTrashed()
            ->where("username", $username)
            ->when($user, fn($q) => $q->where("id", "!=", $user->id))
            ->exists();

        if ($duplicateUsername) {
            return response()->json(
                [
                    "message" => "Username sudah digunakan.",
                    "errors" => ["username" => ["Username sudah digunakan."]],
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY,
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
