<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Table("preferences")]
class Preference extends Model
{
    protected $fillable = ["key", "value", "type"];

    protected $appends = ["url"];

    public function getUrlAttribute(): ?string
    {
        if ($this->type !== "image" || !$this->value) {
            return null;
        }

        if (Str::startsWith($this->value, ["http://", "https://", "/"])) {
            return $this->value;
        }

        return Storage::disk("public")->url($this->value);
    }
}
