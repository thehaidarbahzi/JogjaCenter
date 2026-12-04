<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Table("users")]
class User extends Authenticatable
{
    use HasApiTokens, SoftDeletes;

    protected $fillable = ["email", "username", "fullname", "password"];

    protected $hidden = ["password"];

    protected $appends = ["name"];

    protected $casts = [
        "password" => "hashed",
    ];

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            if ($user->isForceDeleting()) {
                return;
            }

            $suffix = ".del.{$user->id}." . time();
            $updates = [];

            if ($user->email && !str_contains($user->email, ".del.{$user->id}.")) {
                $updates["email"] = mb_substr($user->email, 0, 200) . $suffix;
            }
            if ($user->username && !str_contains($user->username, "_del_{$user->id}_")) {
                $updates["username"] = mb_substr($user->username, 0, 14) . "_del_{$user->id}_" . time();
            }

            if ($updates !== []) {
                $user->forceFill($updates)->saveQuietly();
            }
        });
    }

    public function getNameAttribute(): ?string
    {
        return $this->fullname;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, "user_roles");
    }
}
