<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutoReply extends Model
{
    protected $fillable = ['response', 'is_active', 'priority'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'priority' => 'integer'];
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(AutoReplyKeyword::class);
    }
}
