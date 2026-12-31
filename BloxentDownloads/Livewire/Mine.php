<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Livewire;

use App\Livewire\Component;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Key;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Machine;
use Paymenter\Extensions\Others\BloxentDownloads\Shelf;

/** Everything of one person, or of one service. */
class Mine extends Component
{
    #[Locked]
    public ?int $service = null;

    /** @var array<int, string> keys that were opened, and only those */
    #[Locked]
    public array $open = [];

    public function mount(?int $service = null): void
    {
        if ($service) {
            Gate::authorize('view', Service::findOrFail($service));
        }
        $this->service = $service;
    }

    private function keys()
    {
        return Key::where('user_id', Auth::id())->where('state', '!=', 'free')->when($this->service, fn ($query) => $query->where('service_id', $this->service));
    }

    public function show(int $id): void
    {
        $key = $this->keys()->where('state', 'given')->findOrFail($id);
        $key->seen_at ?? $key->update(['seen_at' => now()]);
        $this->open[$id] = $key->code;
    }

    public function hide(int $id): void
    {
        unset($this->open[$id]);
    }

    public function leave(int $id): void
    {
        Machine::whereIn('key_id', $this->keys()->select('id'))->whereKey($id)->delete();
        $this->notify(__('bxdownloads::t.left'));
    }

    public function render()
    {
        $view = view('bxdownloads::mine', [
            'files' => Shelf::files(Auth::user(), $this->service ? Service::where('user_id', Auth::id())->find($this->service) ?? new Service : null),
            'keys' => $this->keys()->with(['set', 'service.product', 'machines'])->latest('id')->limit(500)->get(),
        ]);

        return $this->service ? $view : $view->layoutData(['title' => __('bxdownloads::t.menu'), 'sidebar' => true]);
    }
}
