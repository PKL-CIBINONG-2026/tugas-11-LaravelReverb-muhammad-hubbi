<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['uuid', 'conversation_id', 'sender_type', 'sender_id', 'client_message_uuid', 'sequence', 'body'];

    protected function casts(): array
    {
        return ['sequence' => 'integer'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
