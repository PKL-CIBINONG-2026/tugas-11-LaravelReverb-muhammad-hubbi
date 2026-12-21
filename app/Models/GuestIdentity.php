<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuestIdentity extends Model
{
    protected $fillable = ['uuid', 'guest_name', 'last_seen_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GuestSession::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function blockingRecords(): HasMany
    {
        return $this->hasMany(BlockedGuest::class);
    }
}
