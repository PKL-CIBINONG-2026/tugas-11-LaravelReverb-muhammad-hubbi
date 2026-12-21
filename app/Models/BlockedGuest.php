<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedGuest extends Model
{
    protected $fillable = ['guest_identity_id', 'blocked_by', 'reason', 'type', 'blocked_at', 'expires_at', 'unblocked_by', 'unblocked_at'];

    protected function casts(): array
    {
        return ['blocked_at' => 'datetime', 'expires_at' => 'datetime', 'unblocked_at' => 'datetime'];
    }

    public function guestIdentity(): BelongsTo
    {
        return $this->belongsTo(GuestIdentity::class);
    }

    public function blockingAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function unblockingAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unblocked_by');
    }
}
