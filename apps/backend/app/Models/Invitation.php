<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table("invitations", keyType: "string", incrementing: false)]
class Invitation extends Model
{
    protected $fillable = [
        "id",
        "email",
        "invited_by",
        "role_id",
        "expire_at",
        "accepted_at",
    ];

    protected $casts = [
        "expire_at" => "datetime",
        "accepted_at" => "datetime",
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, "role_id");
    }
}
