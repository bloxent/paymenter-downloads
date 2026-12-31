<?php

namespace Paymenter\Extensions\Others\BloxentDownloads;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Key;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Machine;

/**
 * Where a program asks whether its key is good.
 *
 * The answer is signed, so nobody between the program and the shop can say yes in our name.
 */
class License
{
    public function __invoke(Request $request): JsonResponse
    {
        $with = $request->validate(['key' => 'required|string|max:200', 'machine' => 'nullable|string|max:200', 'name' => 'nullable|string|max:60', 'nonce' => 'nullable|string|max:100', 'leave' => 'nullable|boolean']);
        $body = json_encode($this->look($with['key'], $with['machine'] ?? null, $with['name'] ?? null, (bool) ($with['leave'] ?? false)) + ['nonce' => $with['nonce'] ?? null, 'at' => now()->toIso8601String()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response()->json(['body' => $body, 'signature' => base64_encode(sodium_crypto_sign_detached($body, base64_decode(Crypt::decryptString(self::pair()->secret))))]);
    }

    /** @return array{valid: bool, reason: ?string, product?: ?string, until?: ?string} */
    private function look(string $code, ?string $machine, ?string $name, bool $leave): array
    {
        $key = Key::where('hash', Keys::hash($code))->whereHas('set', fn ($query) => $query->where('kind', 'made'))->with(['set', 'service'])->first();
        if (! $key) {
            return ['valid' => false, 'reason' => 'unknown'];
        }
        $no = fn (string $why): array => ['valid' => false, 'reason' => $why, 'product' => $key->set->name];
        if ($key->state !== 'given') {
            return $no('blocked');
        }
        if ($key->service?->status !== Service::STATUS_ACTIVE) {
            return $no('ended');
        }
        // We keep no names of computers, only what tells them apart.
        $hash = $machine === null ? null : Keys::hash("machine:$key->id:$machine");
        if ($leave && $hash) {
            Machine::where(['key_id' => $key->id, 'machine' => $hash])->delete();

            return $no('left');
        }
        if ($key->set->seats && ! $hash) {
            return $no('no_machine');
        }
        if ($hash && ! $this->sits($key, $hash, $name)) {
            return $no('full');
        }

        return ['valid' => true, 'reason' => null, 'product' => $key->set->name, 'until' => $key->service->expires_at?->toIso8601String()];
    }

    private function sits(Key $key, string $hash, ?string $name): bool
    {
        return DB::transaction(function () use ($key, $hash, $name): bool {
            Key::whereKey($key->id)->lockForUpdate()->first();
            if ($one = Machine::where(['key_id' => $key->id, 'machine' => $hash])->first()) {
                return $one->update(['last_at' => now()] + ($name ? ['name' => $name] : []));
            }
            $most = $key->set->seats ?: 1000;
            if (Machine::where('key_id', $key->id)->count() >= $most) {
                return false;
            }
            Machine::create(['key_id' => $key->id, 'machine' => $hash, 'name' => $name, 'last_at' => now()]);

            return true;
        });
    }

    /** Made once for every shop. */
    public static function pair(): object
    {
        $table = DB::table('ext_bloxent_downloads_signing');
        if (! $table->exists()) {
            $pair = sodium_crypto_sign_keypair();
            $table->insertOrIgnore(['id' => 1, 'public' => base64_encode(sodium_crypto_sign_publickey($pair)), 'secret' => Crypt::encryptString(base64_encode(sodium_crypto_sign_secretkey($pair)))]);
        }

        return DB::table('ext_bloxent_downloads_signing')->first();
    }
}
