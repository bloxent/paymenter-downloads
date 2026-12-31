<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Something to load, with all its versions. */
class File extends Model
{
    protected $table = 'ext_bloxent_downloads_files';

    protected $guarded = [];

    protected $casts = ['products' => 'array', 'keeps' => 'boolean', 'is_on' => 'boolean', 'updates_days' => 'integer'];

    public function versions(): HasMany
    {
        return $this->hasMany(Version::class)->latest('id');
    }
}
