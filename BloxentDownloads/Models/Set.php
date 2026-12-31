<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Keys of one kind: given to us as a list, or made by us. */
class Set extends Model
{
    protected $table = 'ext_bloxent_downloads_sets';

    protected $guarded = [];

    protected $casts = ['products' => 'array', 'adds_stock' => 'boolean', 'seats' => 'integer', 'low' => 'integer'];

    public function keys(): HasMany
    {
        return $this->hasMany(Key::class);
    }
}
