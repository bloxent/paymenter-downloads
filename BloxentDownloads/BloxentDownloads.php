<?php

namespace Paymenter\Extensions\Others\BloxentDownloads;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use App\Livewire\Services\Show;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentDownloads\Livewire\Mine;
use Paymenter\Extensions\Others\BloxentDownloads\Models\File;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Key;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Mark;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Set;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Version;
use Throwable;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Downloads',
    description: 'Sell files with versions and the name of the buyer inside, keys from a list and licenses for your own programs, with a signed answer to whoever asks.',
    version: '1.1.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-downloads',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cGF0aCBkPSJNMzYgMTJINzJMMTAyIDQyVjEwNGExMiAxMiAwIDAgMS0xMiAxMkgzNmExMiAxMiAwIDAgMS0xMi0xMlYyNGExMiAxMiAwIDAgMSAxMi0xMloiIGZpbGw9IiM4RTg3RTAiLz48cGF0aCBkPSJNNzIgMTJMMTAyIDQySDgyYTEwIDEwIDAgMCAxLTEwLTEwWiIgZmlsbD0iIzU3NTE5OSIvPjxwYXRoIGQ9Ik02MyA1MlY5ME00NiA3NUw2MyA5Mkw4MCA3NSIgc3Ryb2tlPSIjRjJBQjYyIiBzdHJva2Utd2lkdGg9IjExIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiIGZpbGw9Im5vbmUiLz48L3N2Zz4=',
)]
class BloxentDownloads extends Extension
{
    private const string PATH = 'extensions/Others/BloxentDownloads/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'menu', 'type' => 'checkbox', 'label' => 'In the menu of people who have something', 'default' => true, 'required' => false],
            ['name' => 'asks', 'type' => 'number', 'label' => 'How often one address may ask about licenses, each minute', 'default' => 60, 'min_value' => 1, 'max_value' => 6000, 'required' => false],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxdownloads', __DIR__.'/resources/views');
        Lang::addNamespace('bxdownloads', __DIR__.'/lang');
        Livewire::component('bxdownloads.mine', Mine::class);
        foreach ([File::class, Version::class, Set::class, Key::class] as $one) {
            Gate::policy($one, DownloadsPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxdownloads.view' => 'View files, keys and who has them', 'admin.bxdownloads.update' => 'Change files and versions, put in, read and block keys']);

        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/account/downloads', Mine::class)->name('bxdownloads.mine');
            Route::get('/account/downloads/{version}', function (Request $request, Version $version) {
                abort_unless(Shelf::may($request->user(), $version) && Storage::disk('local')->exists($version->path), 404);
                try {
                    $path = Marks::copy($request->user(), $version);
                } catch (Throwable $e) {
                    report($e);
                    abort(503, __('bxdownloads::t.later'));
                }
                Shelf::loaded($request->user(), $version);

                return response()->download($path, $version->called, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
            })->whereNumber('version')->middleware('throttle:60,1,bxdownloads-load')->name('bxdownloads.load');
        });
        Route::middleware('throttle:'.max(1, (int) ($this->config('asks') ?: 60)).',1,bxdownloads-check')->post('/api/licenses/check', License::class)->name('bxdownloads.check');

        Event::listen('navigation.dashboard', fn (): ?array => ($this->config('menu') ?? true) && Auth::check() && $this->has(Auth::user()) ? ['name' => __('bxdownloads::t.menu'), 'route' => 'bxdownloads.mine', 'icon' => 'ri-download-2', 'priority' => 25] : null);
        // At the end of the page of a service, in every theme.
        on('render', fn ($component) => $component instanceof Show && Auth::check() ? function (string $html, callable $replace) use ($component): void {
            $service = $component->service;
            $at = strrpos($html, '</');
            if ($at !== false && $service->user_id === Auth::id() && (Key::where('service_id', $service->id)->exists() || Shelf::files(Auth::user(), $service)->isNotEmpty())) {
                $replace(substr($html, 0, $at).view('bxdownloads::on-service', ['service' => $service])->render().substr($html, $at));
            }
        } : null);

        // Whoever makes a service active: a payment, the team or another extension.
        Event::listen('eloquent.saved: '.Service::class, function (Service $service): void {
            if ($service->status === Service::STATUS_ACTIVE && ($service->wasRecentlyCreated || $service->wasChanged('status'))) {
                $first = $service->wasRecentlyCreated || $service->getOriginal('status') === Service::STATUS_PENDING || ($service->getPrevious()['status'] ?? null) === Service::STATUS_PENDING;
                DB::afterCommit(fn () => $first ? Keys::ready($service) : Keys::give($service));
            }
        });
        if (app()->runningInConsole()) {
            Schedule::call(fn () => Marks::sweep())->name('bxdownloads-sweep')->hourly()->withoutOverlapping(30)->onOneServer();
            Schedule::call(fn () => Keys::rest())->name('bxdownloads-rest')->everyFifteenMinutes()->withoutOverlapping(30)->onOneServer();
        }

        Event::listen('bxguard.data', fn (User $user): array => ['downloads' => ['keys' => Key::where('user_id', $user->id)->with('set')->get()->map(fn (Key $one): array => ['of' => $one->set->name, 'given' => $one->given_at?->toIso8601String(), 'opened' => $one->seen_at?->toIso8601String()])->all(), 'loaded' => DB::table('ext_bloxent_downloads_loads')->where('user_id', $user->id)->count(), 'copies made for you' => Mark::where('user_id', $user->id)->get(['what', 'created_at'])->toArray()]]);
        Event::listen('bxguard.forget', function (User $user): void {
            Key::where('user_id', $user->id)->update(['user_id' => null, 'state' => 'blocked']);
            Mark::where('user_id', $user->id)->update(['user_id' => null, 'service_id' => null]);
            DB::table('ext_bloxent_downloads_loads')->where('user_id', $user->id)->update(['user_id' => null]);
        });
    }

    private function has(User $user): bool
    {
        return Key::where('user_id', $user->id)->exists() || Shelf::files($user)->isNotEmpty();
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
        Storage::disk('local')->makeDirectory(Version::INBOX);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
