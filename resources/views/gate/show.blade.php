@extends('layouts.app', ['title' => __('gate.nav.gate').' · '.$site->name])

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl">{{ $site->name }} · {{ local_date($day) }}</h1>
    <form method="GET" x-data @change="$el.submit()" class="print:hidden">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="date" name="date" value="{{ $day->toDateString() }}" class="field !w-auto" aria-label="{{ __('gate.date') }}">
    </form>
    @if ($sites->count() > 1)
        <form method="GET" x-data @change="$el.submit()">
            <select name="site" class="field !w-auto" aria-label="{{ __('gate.fields.site') }}">
                @foreach ($sites as $s)<option value="{{ $s->id }}" @selected($s->id === $site->id)>{{ $s->name }}</option>@endforeach
            </select>
        </form>
    @endif
</div>

@error('plate')<p class="mt-3 rounded-xl bg-bad/10 p-3 font-semibold text-bad" role="alert">{{ $message }}</p>@enderror
@if ($feedOn && ! $feedOk)<p class="mt-3 rounded-xl bg-bad/10 p-3 font-semibold text-bad" role="alert">{{ __('gate.feed_down') }}</p>@endif

<section class="card mt-4 print:hidden">
    <form method="GET" action="{{ route('gate') }}" class="flex flex-wrap gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input name="plate" value="{{ $plate }}" class="field max-w-md !text-3xl font-mono uppercase" placeholder="{{ __('gate.fields.plate') }}" aria-label="{{ __('gate.fields.plate') }}" autocomplete="off" @if ($plate === '') autofocus @endif>
        <button class="btn-primary">{!! icon_svg('search', 'size-5') !!}{{ __('ui.search') }}</button>
        @if ($plate !== '')<a href="{{ route('gate', ['tab' => $tab]) }}" class="btn-ghost">{{ __('ui.cancel') }}</a>@endif
    </form>

    @if ($plate !== '')
        @if ($open->isNotEmpty())<ul class="mt-3 divide-y divide-line">@foreach ($open as $v) @include('gate._entry') @endforeach</ul>@endif
        @foreach ($matches as $o)
            <form method="POST" action="{{ route('gate.record') }}" class="mt-3 flex flex-wrap items-center gap-3 rounded-xl bg-soft p-3">
                @csrf
                <input type="hidden" name="order_id" value="{{ $o->id }}"><input type="hidden" name="plate" value="{{ $plate }}"><input type="hidden" name="tab" value="{{ $tab }}">
                <b>{{ $o->code }}</b> <span>{{ collect([$o->company, $o->town, $o->carrier])->filter()->implode(' · ') }}</span>
                @if ($canGate)<span class="ms-auto flex gap-2">
                    <button class="btn-primary" name="direction" value="in">{{ __('gate.arrived') }}</button>
                    <button class="btn" name="direction" value="out">{{ __('gate.left') }}</button>
                </span>@endif
            </form>
        @endforeach
        @if ($canGate)
            <details class="mt-3" @if ($matches->isEmpty() && $open->isEmpty()) open @endif>
                <summary class="cursor-pointer font-bold">{{ __('gate.not_on_list') }}</summary>
                @include('gate._walkin', ['typed' => $plate])
            </details>
        @endif
    @elseif ($canGate)
        <details class="mt-3">
            <summary class="cursor-pointer font-bold">{{ __('gate.visitor_without_car') }}</summary>
            @include('gate._walkin', ['typed' => ''])
        </details>
    @endif
</section>

@include('gate._list')

<div class="mt-6 grid gap-4 lg:grid-cols-2 print:hidden">
    <section class="card">
        <h2 class="text-xl">{{ __('gate.nav.onsite') }} ({{ $onSite->count() }})</h2>
        <ul class="mt-2 divide-y divide-line">@forelse ($onSite as $v) @include('gate._entry') @empty <li class="text-muted">{{ __('gate.nobody') }}</li>@endforelse</ul>
    </section>
    <section class="card">
        <h2 class="text-xl">{{ __('gate.away') }} ({{ $away->count() }})</h2>
        <ul class="mt-2 divide-y divide-line">@forelse ($away as $v) @include('gate._entry') @empty <li class="text-muted">{{ __('gate.nobody') }}</li>@endforelse</ul>
    </section>
</div>
<section class="card mt-4 print:hidden">
    <h2 class="text-xl">{{ __('gate.recent') }}</h2>
    @include('log._table', ['visits' => $recent, 'withSite' => false])
</section>
@endsection

@push('scripts')
<script>
    setInterval(() => {
        const busy = document.activeElement?.matches('input:not([name=plate]), select, textarea')
            || [...document.querySelectorAll('input[type=text], input:not([type])')].some(i => i.value !== i.defaultValue);
        if (! busy && ! document.hidden && ! document.querySelector('input[name="orders[]"]:checked')) location.reload();
    }, 90000);
</script>
@endpush
