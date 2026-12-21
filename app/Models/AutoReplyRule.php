<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutoReplyRule extends Model
{
    protected $fillable = ['name', 'response', 'priority', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'priority' => 'integer'];
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(AutoReplyKeyword::class);
    }
}
