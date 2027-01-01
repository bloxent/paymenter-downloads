<?php

namespace Paymenter\Extensions\Others\BloxentDownloads;

use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Mark;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Version;
use RuntimeException;
use ZipArchive;

/** Every buyer gets a copy of their own: with their name in it, and with a mark that tells whose it was. */
class Marks
{
    private const string FOLDER = Version::FOLDER.'/marked';

    public const string NOTE = 'your-copy.txt';

    public const string TEXT = "This copy was made for %%BUYER%%.\nOrder %%ORDER%%, %%DATE%%\nMark %%MARK%%\n\nPlease do not pass it on.";

    private const array ZIPS = ['zip', 'jar', 'mcaddon', 'mcpack', 'mcworld', 'mrpack', 'umod'];

    private const array TEXTS = ['txt', 'md', 'yml', 'yaml', 'json', 'json5', 'toml', 'ini', 'cfg', 'conf', 'properties', 'xml', 'html', 'css', 'js', 'mjs', 'ts', 'php', 'lua', 'py', 'cs', 'java', 'kt', 'sk', 'sh', 'bat', 'ps1', 'lang', 'mcmeta', 'mcfunction', 'blade'];

    /** Larger ones would keep the shop busy for too long. They go out as they are. */
    private const int MOST = 524288000;

    private const int TEXT_MOST = 2097152;

    private const int ENTRIES = 20000;

    private static function ends(string $name): string
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }

    /** Why this version goes out without a mark; null when it gets one. */
    public static function why(Version $version): ?string
    {
        return match (true) {
            ! $version->file->marks => 'off',
            ! in_array($ends = self::ends($version->called), [...self::ZIPS, ...self::TEXTS], true) => 'kind',
            $version->size > (in_array($ends, self::ZIPS, true) ? self::MOST : self::TEXT_MOST) => 'large',
            default => null,
        };
    }

    public static function of(User $user, Version $version): Mark
    {
        return Mark::firstWhere(['version_id' => $version->id, 'user_id' => $user->id]) ?? Mark::createOrFirst(['version_id' => $version->id, 'user_id' => $user->id], [
            'code' => 'bx'.collect(range(1, 20))->map(fn (): string => 'abcdefghjkmnpqrstuvwxyz23456789'[random_int(0, 30)])->join(''),
            'what' => Str::limit($version->file->name.' '.$version->name, 155),
            'service_id' => Service::where('user_id', $user->id)->whereIn('product_id', $version->file->products ?? [])->orderByRaw("status = 'active' desc")->latest('id')->value('id'),
        ]);
    }

    /** What stands for what. A name is a name, never a piece of code: it may end up between two quotes. */
    private static function words(Mark $mark): array
    {
        $name = trim(preg_replace('/[^\p{L}\p{M}\p{N} ._-]+/u', '', mb_substr((string) $mark->user?->name, 0, 80))) ?: 'a customer';
        $order = (string) ($mark->service?->order_id ?? $mark->service_id ?? '-');
        $own = ['%%BUYER%%' => $name, '%%ORDER%%' => $order, '%%DATE%%' => $mark->created_at->toDateString(), '%%MARK%%' => $mark->code, '%%SHOP%%' => url('/')];

        // The ones that files made for other marketplaces carry already.
        return $own + ['%%__USER__%%' => (string) $mark->user_id, '%%__USERNAME__%%' => $name, '%%__NONCE__%%' => $mark->code, '%%__TIMESTAMP__%%' => (string) $mark->created_at->timestamp, '%%__RESOURCE__%%' => (string) $mark->version?->file_id, '%%__VERSION__%%' => (string) $mark->version?->name];
    }

    /** The way to the copy of this person. Made once a day, so that a loading that stopped can go on. */
    public static function copy(User $user, Version $version): string
    {
        $disk = Storage::disk('local');
        $from = $disk->path($version->path);
        if (self::why($version)) {
            return $from;
        }
        $mark = self::of($user, $version)->setRelation('version', $version)->setRelation('user', $user);
        $words = self::words($mark);
        $note = strtr(trim((string) $version->file->mark_text) ?: self::TEXT, $words);
        $to = self::FOLDER."/$mark->code-".substr(hash('sha256', json_encode([$version->sha256, $version->called, $words, $note])), 0, 16).'.file';
        $disk->makeDirectory(self::FOLDER);

        return Cache::lock("bxdownloads.copy.$mark->code", 300)->block(60, function () use ($disk, $from, $to, $version, $words, $note, $mark): string {
            if ($disk->exists($to)) {
                return $disk->path($to);
            }
            $part = $disk->path("$to.part");
            try {
                if (! copy($from, $part)) {
                    throw new RuntimeException('The copy could not be written. Is the disk full?');
                }
                in_array(self::ends($version->called), self::ZIPS, true) ? self::zip($part, $words, $note, $mark->code) : self::text($part, self::ends($version->called), $words, $mark->code);
                rename($part, $disk->path($to));
            } finally {
                is_file($part) && unlink($part);
            }

            return $disk->path($to);
        });
    }

    private static function zip(string $path, array $words, string $note, string $code): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('This is no zip that can be opened.');
        }
        for ($i = 0, $many = min($zip->numFiles, self::ENTRIES); $i < $many; $i++) {
            $one = $zip->statIndex($i);
            if (! $one || $one['size'] < 8 || $one['size'] > self::TEXT_MOST || ($one['encryption_method'] ?? 0) || ! in_array(self::ends($one['name']), self::TEXTS, true)) {
                continue;
            }
            $was = $zip->getFromIndex($i);
            if (is_string($was) && str_contains($was, '%%') && ($now = strtr($was, $words)) !== $was) {
                $zip->addFromString($one['name'], $now);
            }
        }
        $zip->addFromString(self::NOTE, $note."\n");
        $zip->setCommentName(self::NOTE, $code);
        $zip->setArchiveComment(trim($zip->getArchiveComment()."\n$code"));
        if (! $zip->close()) {
            throw new RuntimeException('The copy could not be written. Is the disk full?');
        }
    }

    private static function text(string $path, string $ends, array $words, string $code): void
    {
        $was = file_get_contents($path);
        $now = strtr($was, $words);
        // Where a line of its own does no harm. Other kinds carry the mark where you put %%MARK%%.
        if (! str_contains($now, $code) && in_array($ends, ['txt', 'md', 'yml', 'yaml', 'toml', 'ini', 'cfg', 'conf', 'properties', 'lua', 'py', 'cs', 'java', 'kt', 'sk'], true)) {
            $line = match ($ends) {
                'txt' => $code, 'md' => "<!-- $code -->", 'lua' => "-- $code", 'cs', 'java', 'kt' => "// $code", 'ini' => "; $code", default => "# $code"
            };
            $now = rtrim($now, "\r\n")."\n$line\n";
        }
        file_put_contents($path, $now);
    }

    /** Whose copy is this? Looks into a file, or into a text somebody sent. @return Collection<int, Mark> */
    public static function find(?string $path, ?string $text = null): Collection
    {
        $codes = self::codes((string) $text);
        if ($path && is_file($path)) {
            $left = 64 * 1048576;
            $file = fopen($path, 'rb');
            $last = '';
            while (! feof($file)) {
                $piece = $last.fread($file, 1048576);
                $codes = [...$codes, ...self::codes($piece)];
                $last = substr($piece, -32);
            }
            fclose($file);
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::RDONLY) === true) {
                for ($i = 0, $many = min($zip->numFiles, self::ENTRIES); $i < $many && $left > 0; $i++) {
                    $one = $zip->statIndex($i);
                    $codes = [...$codes, ...self::codes((string) $zip->getCommentIndex($i))];
                    if ($one && $one['size'] <= self::TEXT_MOST && ! ($one['encryption_method'] ?? 0) && in_array(self::ends($one['name']), self::TEXTS, true)) {
                        $left -= $one['size'];
                        $codes = [...$codes, ...self::codes((string) $zip->getFromIndex($i, self::TEXT_MOST))];
                    }
                }
                $zip->close();
            }
        }

        return $codes ? Mark::whereIn('code', array_slice(array_unique($codes), 0, 500))->with(['user', 'version.file', 'service'])->get() : collect();
    }

    /** @return list<string> */
    private static function codes(string $in): array
    {
        return preg_match_all('/bx[a-hjkmnp-z2-9]{20}/', $in, $found) ? array_values(array_unique($found[0])) : [];
    }

    /** Copies are made anew when somebody asks. */
    public static function sweep(): int
    {
        $disk = Storage::disk('local');
        $old = collect($disk->files(self::FOLDER))->filter(fn (string $one): bool => $disk->lastModified($one) < now()->subDay()->timestamp);

        return $old->each(fn (string $one) => $disk->delete($one))->count();
    }
}
