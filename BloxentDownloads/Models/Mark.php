<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The mark in the copy of one person. */
class Mark extends Model
{
    protected $table = 'ext_bloxent_downloads_marks';

    protected $guarded = ['id'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
