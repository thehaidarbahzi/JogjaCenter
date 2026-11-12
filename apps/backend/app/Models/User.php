<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Table("users")]
class User extends Authenticatable
{
    use HasApiTokens, LogsActivity, SoftDeletes;

    protected $fillable = ["email", "username", "fullname", "password"];

    protected $hidden = ["password"];

    protected $appends = ["name"];

    protected $casts = [
        "password" => "hashed",
    ];

    public function getNameAttribute(): ?string
    {
        return $this->fullname;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, "user_roles");
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName("users")
            ->logFillable()
            ->logExcept(["password"])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(function (string $eventName): string {
                return match ($eventName) {
                    "created" => "Create User",
                    "updated" => "Update User",
                    "deleted" => "Delete User",
                    default => $eventName,
                };
            });
    }
}
