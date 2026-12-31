<div @class(['bx', 'bx-page' => ! $service])>
    @include('bxdownloads::kit')
    @if (! $service) <h1 class="bx-title">{{ __('bxdownloads::t.menu') }}</h1> @endif
    @if ($files->isEmpty() && $keys->isEmpty()) <p class="bx-box">{{ __('bxdownloads::t.nothing') }}</p> @else @include('bxdownloads::list') @endif
</div>
