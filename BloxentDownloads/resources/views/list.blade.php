{{-- Files and keys, on the page of everything and on that of one service. --}}
@if ($files->isNotEmpty())
    <section class="bx-box bx-stack"><h2 class="bx-head">{{ __('bxdownloads::t.files') }}</h2>
        <ul class="bx-list">@foreach ($files as $file) @php($new = $file->versions->first())
            <li class="bx-stack" style="gap: .6rem" wire:key="file-{{ $file->id }}">
                <div class="bx-row is-apart"><div class="bx-stack" style="gap: .15rem"><p style="font-weight: 600">{{ $file->name }}</p><p class="bx-quiet"><bdi>{{ $new->name }}</bdi> · <bdi>{{ $new->large() }}</bdi> · {{ $new->created_at->isoFormat('LL') }}</p></div>
                    <a class="bx-link" href="{{ route('bxdownloads.load', $new) }}" download>{{ __('bxdownloads::t.load') }}</a></div>
                @if (! \Paymenter\Extensions\Others\BloxentDownloads\Marks::why($new->setRelation('file', $file))) <p class="bx-quiet">{{ __('bxdownloads::t.yours') }}</p> @endif
                @if ($file->about) <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $file->about }}</p> @endif
                <details><summary>{{ __('bxdownloads::t.versions') }}</summary>
                    <ul class="bx-list" style="margin-top: .75rem">@foreach ($file->versions as $one)
                        <li class="bx-stack" style="gap: .25rem" wire:key="version-{{ $one->id }}"><div class="bx-row is-apart"><bdi style="font-weight: 600">{{ $one->name }}</bdi><a class="bx-link" href="{{ route('bxdownloads.load', $one) }}" download>{{ __('bxdownloads::t.load') }}</a></div>
                            @if ($one->notes) <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $one->notes }}</p> @endif
                            {{-- A copy with a name in it has another sum. --}}
                            @if (\Paymenter\Extensions\Others\BloxentDownloads\Marks::why($one->setRelation('file', $file))) <p class="bx-quiet" dir="ltr" style="overflow-wrap: anywhere">SHA-256 {{ $one->sha256 }}</p> @endif</li>
                    @endforeach</ul></details>
            </li>
        @endforeach</ul></section>
@endif
@if ($keys->isNotEmpty())
    <section class="bx-box bx-stack"><h2 class="bx-head">{{ __('bxdownloads::t.keys') }}</h2>
        <ul class="bx-list">@foreach ($keys as $key)
            <li class="bx-stack" style="gap: .6rem" wire:key="key-{{ $key->id }}">
                <div class="bx-row is-apart"><div class="bx-stack" style="gap: .15rem"><p style="font-weight: 600">{{ $key->set->name }}</p>@if (! $service && $key->service) <p class="bx-quiet"><bdi>{{ $key->service->label }}</bdi></p> @endif</div>
                    @if ($key->state === 'blocked') <span class="bx-state is-bad">{{ __('bxdownloads::t.blocked') }}</span>
                    @elseif (isset($open[$key->id])) <button type="button" class="bx-link" wire:click="hide({{ $key->id }})">{{ __('bxdownloads::t.hide') }}</button>
                    @else <button type="button" class="bx-link" wire:click="show({{ $key->id }})">{{ __('bxdownloads::t.show') }}</button> @endif</div>
                @isset($open[$key->id])
                    <div class="bx-in bx-row is-apart" x-data="{ done: false }"><code dir="ltr" style="overflow-wrap: anywhere; user-select: all; min-width: 0; font-size: 1rem">{{ $open[$key->id] }}</code>
                        <button type="button" class="bx-link" @click="navigator.clipboard?.writeText(@js($open[$key->id])).then(() => { done = true; setTimeout(() => done = false, 2000) })" x-text="done ? @js(__('bxdownloads::t.copied')) : @js(__('bxdownloads::t.copy'))">{{ __('bxdownloads::t.copy') }}</button></div>
                    @if ($key->set->about) <p style="white-space: pre-line; overflow-wrap: anywhere">{{ $key->set->about }}</p> @endif
                @endisset
                @if ($key->set->kind === 'made' && $key->state === 'given' && ($key->set->seats || $key->machines->isNotEmpty()))
                    <p class="bx-quiet">{{ $key->set->seats ? __('bxdownloads::t.seats', ['used' => $key->machines->count(), 'most' => $key->set->seats]) : __('bxdownloads::t.seats_any', ['used' => $key->machines->count()]) }}</p>
                    @foreach ($key->machines as $one) <div class="bx-row is-apart" wire:key="machine-{{ $one->id }}"><span><bdi>{{ $one->name ?: __('bxdownloads::t.machine') }}</bdi> <span class="bx-quiet" style="margin-inline-start: .4rem">{{ $one->last_at->isoFormat('LL') }}</span></span><button type="button" class="bx-link" wire:click="leave({{ $one->id }})" wire:confirm="{{ __('bxdownloads::t.leave_sure') }}">{{ __('bxdownloads::t.leave') }}</button></div> @endforeach
                @endif
            </li>
        @endforeach</ul></section>
@endif
