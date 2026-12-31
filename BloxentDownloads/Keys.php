<?php

namespace Paymenter\Extensions\Others\BloxentDownloads;

use App\Helpers\NotificationHelper;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentDownloads\Models\File;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Key;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Set;

/** Keys: put in, made, and given to services. */
class Keys
{
    /** The same key is found without reading it. Only the shop can make this. */
    public static function hash(string $code): string
    {
        return hash_hmac('sha256', Str::upper(trim($code)), (string) config('app.key'));
    }

    /**
     * A list, one key on each line.
     *
     * @return array{int, int} new ones, and how many we had
     */
    public static function add(Set $set, string $list): array
    {
        $codes = collect(preg_split('/\R/', $list))->map(fn (string $one): string => trim($one))->filter()->unique();
        $new = DB::transaction(function () use ($set, $codes): int {
            $new = 0;
            foreach ($codes->chunk(500) as $some) {
                $had = Key::whereIn('hash', $some->map(self::hash(...)))->pluck('hash')->flip();
                foreach ($some as $code) {
                    if (! isset($had[self::hash($code)])) {
                        $new += Key::firstOrCreate(['hash' => self::hash($code)], ['set_id' => $set->id, 'code' => $code])->wasRecentlyCreated ? 1 : 0;
                    }
                }
            }
            if ($new && $set->adds_stock) {
                foreach (Product::whereIn('id', $set->products ?? [])->lockForUpdate()->get() as $product) {
                    $product->update(['stock' => (int) $product->stock + $new]);
                }
            }

            return $new;
        });
        // Who waited gets theirs now.
        self::rest();

        return [$new, $codes->count() - $new];
    }

    /** Without letters that look alike. */
    private static function make(): string
    {
        return collect(range(1, 5))->map(fn (): string => collect(range(1, 5))->map(fn (): string => 'ABCDEFGHJKMNPQRSTVWXYZ23456789'[random_int(0, 29)])->join(''))->join('-');
    }

    /** Gives a service what is missing. One key for each piece that was bought. */
    public static function give(Service $service): int
    {
        if ($service->status !== Service::STATUS_ACTIVE || ! $service->user_id) {
            return 0;
        }
        $given = DB::transaction(function () use ($service): int {
            Service::whereKey($service->id)->lockForUpdate()->first();
            $given = 0;
            foreach (Set::all()->filter(fn (Set $set): bool => in_array((int) $service->product_id, array_map(intval(...), $set->products ?? []), true)) as $set) {
                $to = ['service_id' => $service->id, 'user_id' => $service->user_id, 'state' => 'given', 'given_at' => now()];
                for ($i = Key::where(['set_id' => $set->id, 'service_id' => $service->id])->count(); $i < max(1, min(500, (int) $service->quantity)); $i++) {
                    if ($set->kind === 'made') {
                        $code = self::make();
                        Key::create($to + ['set_id' => $set->id, 'code' => $code, 'hash' => self::hash($code)]);
                    } elseif ($free = Key::where(['set_id' => $set->id, 'state' => 'free'])->orderBy('id')->lockForUpdate()->first()) {
                        $free->update($to);
                    } else {
                        break;
                    }
                    $given++;
                }
            }

            return $given;
        });
        if ($given) {
            NotificationHelper::sendNotification('bxdownloads_ready', ['what' => $service->product?->name], $service->user);
        }

        return $given;
    }

    /** @return int keys that active services still wait for */
    public static function wanted(Set $set): int
    {
        if ($set->kind === 'made' || ! $set->products) {
            return 0;
        }

        return Service::where('status', Service::STATUS_ACTIVE)->whereIn('product_id', $set->products)->get(['id', 'quantity'])->sum(fn (Service $one): int => max(0, max(1, min(500, (int) $one->quantity)) - Key::where(['set_id' => $set->id, 'service_id' => $one->id])->count()));
    }

    /** Services that came while no key was there. The oldest first. */
    public static function rest(): int
    {
        $given = 0;
        $products = Set::all()->flatMap(fn (Set $set): array => $set->products ?? [])->unique()->values();
        foreach (Service::where('status', Service::STATUS_ACTIVE)->whereIn('product_id', $products)->orderBy('id')->lazyById(200) as $service) {
            $given += self::give($service);
        }

        return $given;
    }

    /** A letter for services that only have files. Those with keys got one already. */
    public static function ready(Service $service): void
    {
        self::give($service) || ! File::where('is_on', true)->get()->contains(fn (File $file): bool => in_array((int) $service->product_id, array_map(intval(...), $file->products ?? []), true) && $file->versions()->exists())
            || NotificationHelper::sendNotification('bxdownloads_ready', ['what' => $service->product?->name], $service->user);
    }
}
