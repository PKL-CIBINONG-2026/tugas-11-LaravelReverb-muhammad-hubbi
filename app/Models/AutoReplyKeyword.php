<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoReplyKeyword extends Model
{
    protected $fillable = ['auto_reply_id', 'keyword'];

    protected function casts(): array
    {
        return ['auto_reply_id' => 'integer'];
    }

    public function autoReply(): BelongsTo
    {
        return $this->belongsTo(AutoReply::class);
    }
}
