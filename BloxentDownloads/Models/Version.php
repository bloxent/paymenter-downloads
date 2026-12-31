<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** One version of a file. Lies where no web address leads. */
class Version extends Model
{
    protected $table = 'ext_bloxent_downloads_versions';

    protected $guarded = [];

    protected $casts = ['told_at' => 'datetime', 'size' => 'integer'];

    public const string FOLDER = 'bxdownloads';

    /** For what is too large to send through the browser. */
    public const string INBOX = 'bxdownloads/in';

    protected static function booted(): void
    {
        static::saving(function (Version $one): void {
            if ($one->isDirty('path') && Storage::disk('local')->exists($one->path)) {
                $one->forceFill(['size' => Storage::disk('local')->size($one->path), 'sha256' => hash_file('sha256', Storage::disk('local')->path($one->path)), 'called' => $one->called ?: basename($one->path)]);
            }
        });
        static::deleted(function (Version $one): void {
            if (str_starts_with($one->path, self::FOLDER.'/') && ! self::where('path', $one->path)->exists()) {
                Storage::disk('local')->delete($one->path);
            }
        });
    }

    /** What a file is called on our disk: nobody can guess it, nothing runs it, and its own name can be read back. */
    public static function keep(string $name): string
    {
        $name = trim(preg_replace('/[\p{C}<>:"|?*]+/u', '', basename(str_replace('\\', '/', mb_scrub($name)))), ' .') ?: 'file';

        return Str::random(20).'-'.mb_strcut($name, max(0, strlen($name) - 180)).'.file';
    }

    public static function name(string $path): string
    {
        return preg_replace('/^[A-Za-z0-9]{20}-|\.file$/', '', basename($path));
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function large(): string
    {
        return $this->size >= 1048576 ? round($this->size / 1048576, 1).' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
