<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table("supersets")]
class Superset extends Model
{
    protected $fillable = ["host", "username", "password"];

    protected $hidden = ["password"];

    public function dashboards(): HasMany
    {
        return $this->hasMany(MenuContent::class, "superset_connection_id");
    }
}
