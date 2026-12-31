<?php

namespace Paymenter\Extensions\Others\BloxentDownloads;

use App\Helpers\NotificationHelper;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentDownloads\Models\File;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Version;

/** Which files somebody may load. */
class Shelf
{
    private static function sells(File $file, Service $service): bool
    {
        return in_array((int) $service->product_id, array_map(intval(...), $file->products ?? []), true);
    }

    private static function opens(File $file, Service $service): bool
    {
        return $service->status === Service::STATUS_ACTIVE || ($file->keeps && $service->status === Service::STATUS_CANCELLED && self::paid($service));
    }

    /** What was never paid, or was paid back, is not kept. */
    private static function paid(Service $service): bool
    {
        return $service->invoices()->where('invoices.status', 'paid')->whereHas('transactions', fn ($query) => $query->whereColumn('refunded_amount', '<', 'amount'))->exists();
    }

    /** @return Collection<int, File> with only the versions this person may have */
    public static function files(User $user, ?Service $only = null): Collection
    {
        $services = $only ? collect([$only]) : Service::where('user_id', $user->id)->whereIn('status', [Service::STATUS_ACTIVE, Service::STATUS_CANCELLED])->get();

        return File::where('is_on', true)->with('versions')->orderBy('sort')->orderBy('id')->get()->map(function (File $file) use ($services): ?File {
            $mine = $services->filter(fn (Service $one): bool => self::sells($file, $one) && self::opens($file, $one));
            if ($mine->isEmpty()) {
                return null;
            }
            $versions = $file->versions->filter(fn (Version $version): bool => $mine->contains(fn (Service $one): bool => self::reaches($file, $version, $one)));

            return $versions->isEmpty() ? null : $file->setRelation('versions', $versions->values());
        })->filter()->values();
    }

    /** New versions for so many days after buying. What was there when it was bought is always theirs. */
    private static function reaches(File $file, Version $version, Service $service): bool
    {
        $until = match (true) {
            $service->status !== Service::STATUS_ACTIVE => $service->updated_at,
            $file->updates_days === null => null,
            default => $service->created_at->copy()->addDays($file->updates_days),
        };

        return $until === null || $version->created_at->lte($until) || $version->id === $file->versions->last()?->id;
    }

    public static function may(User $user, Version $version): bool
    {
        return self::files($user)->contains(fn (File $file): bool => $file->versions->contains('id', $version->id));
    }

    public static function loaded(User $user, Version $version): void
    {
        // Parts of one loading come as many requests.
        if (! DB::table('ext_bloxent_downloads_loads')->where(['version_id' => $version->id, 'user_id' => $user->id])->where('at', '>', now()->subMinutes(10))->exists()) {
            DB::table('ext_bloxent_downloads_loads')->insert(['version_id' => $version->id, 'user_id' => $user->id, 'at' => now()]);
            Version::whereKey($version->id)->increment('loads');
        }
    }

    /** @return Collection<int, int> */
    public static function buyers(Version $version): Collection
    {
        return User::whereIn('id', Service::where('status', Service::STATUS_ACTIVE)->whereIn('product_id', $version->file->products ?? [])->select('user_id'))->pluck('id');
    }

    public static function tell(Version $version): int
    {
        if (! Version::whereKey($version->id)->whereNull('told_at')->update(['told_at' => now()])) {
            return 0;
        }
        $sent = 0;
        foreach (self::buyers($version)->chunk(100) as $some) {
            foreach (User::whereIn('id', $some)->get() as $user) {
                if (self::may($user, $version)) {
                    NotificationHelper::sendNotification('bxdownloads_new', ['what' => $version->file->name, 'version' => $version->name, 'notes' => (string) $version->notes], $user);
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
