<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Models;

use Illuminate\Database\Eloquent\Model;

/** A computer or server a key is used on. */
class Machine extends Model
{
    protected $table = 'ext_bloxent_downloads_machines';

    protected $guarded = [];

    protected $casts = ['last_at' => 'datetime'];
}
