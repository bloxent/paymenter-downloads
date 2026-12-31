<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One key. Unreadable in the database. */
class Key extends Model
{
    protected $table = 'ext_bloxent_downloads_keys';

    protected $guarded = [];

    protected $casts = ['code' => 'encrypted', 'given_at' => 'datetime', 'seen_at' => 'datetime'];

    protected $hidden = ['code'];

    public function set(): BelongsTo
    {
        return $this->belongsTo(Set::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }
}
