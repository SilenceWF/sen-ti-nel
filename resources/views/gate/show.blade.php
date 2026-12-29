@extends('layouts.app', ['title' => __('gate.nav.gate').' · '.$site->name])

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl">{{ $site->name }} · {{ local_date(today_local()) }}</h1>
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

<section class="card mt-4">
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
                <span class="ms-auto flex gap-2">
                    <button class="btn-primary" name="direction" value="in">{{ __('gate.arrived') }}</button>
                    <button class="btn" name="direction" value="out">{{ __('gate.left') }}</button>
                </span>
            </form>
        @endforeach
        <details class="mt-3" @if ($matches->isEmpty() && $open->isEmpty()) open @endif>
            <summary class="cursor-pointer font-bold">{{ __('gate.not_on_list') }}</summary>
            @include('gate._walkin', ['typed' => $plate])
        </details>
    @else
        <details class="mt-3">
            <summary class="cursor-pointer font-bold">{{ __('gate.visitor_without_car') }}</summary>
            @include('gate._walkin', ['typed' => ''])
        </details>
    @endif
</section>

<nav class="mt-6 flex flex-wrap gap-1" aria-label="{{ __('gate.loadings') }}">
    @foreach ($tabs as $t)
        <a href="{{ route('gate', ['tab' => $t]) }}" @class(['chip', '!bg-header !text-white' => $tab === $t])>{{ __('gate.tabs.'.$t) }}</a>
    @endforeach
    <a href="{{ route('gate', ['tab' => $tab]) }}" class="btn-ghost btn-sm ms-auto">{!! icon_svg('refresh-cw', 'size-4') !!}{{ __('gate.refresh') }}</a>
</nav>
<div class="card mt-2 overflow-x-auto !p-0">
    <table class="table-clean text-sm">
        <thead><tr>
            @foreach (['aa', 'code', 'town', 'carrier', 'plate', 'company', 'seller', 'picker', 'weight', 'pallets', 'parcels', 'proexo', 'timolo', 'document'] as $h)
                @continue($h === 'picker' && $tab !== 'all')
                <th>{{ $h === 'town' && $tab === 'city' ? __('gate.columns.route') : __('gate.columns.'.$h) }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @php($section = '')
            @php($cols = $tab === 'all' ? 14 : 13)
            @forelse ($orders as $o)
                @if ($o->section !== $section)
                    @php($section = $o->section)
                    <tr><th colspan="{{ $cols }}" class="!text-center">{{ $section }}</th></tr>
                @endif
                @php($last = $o->visits->last())
                <tr>
                    <td class="tabular-nums">{{ $loop->iteration }}</td>
                    <td class="whitespace-nowrap">{{ $o->code }}@if ($o->note)<span title="{{ $o->note }}" class="ms-1 inline-block align-middle text-ok">{!! icon_svg('message-square-text', 'size-4') !!}</span><span class="sr-only">{{ $o->note }}</span>@endif</td>
                    <td>{{ $o->town }}</td>
                    <td>{{ $o->carrier }}</td>
                    <td class="whitespace-nowrap">
                        @if ($last)
                            <b class="font-mono">{{ $last->plate }}</b>
                            <div class="text-xs text-muted tabular-nums">
                                @if ($last->arrived_at){{ __('gate.in') }} {{ local_dt($last->arrived_at, 'H:i') }}@endif
                                @if ($last->left_at){{ __('gate.out') }} {{ local_dt($last->left_at, 'H:i') }}@endif
                            </div>
                            @if (! $last->left_at)
                                <form method="POST" action="{{ route('gate.close', $last) }}">@csrf<input type="hidden" name="tab" value="{{ $tab }}"><button class="btn btn-sm">{{ __('gate.left') }}</button></form>
                            @endif
                        @else
                            <form method="POST" action="{{ route('gate.record') }}" class="flex gap-1">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $o->id }}"><input type="hidden" name="direction" value="in"><input type="hidden" name="tab" value="{{ $tab }}">
                                <input name="plate" value="{{ $o->plate }}" class="field !w-32 !py-1 font-mono uppercase" maxlength="40" required autocomplete="off" aria-label="{{ __('gate.fields.plate') }} {{ $o->code }}">
                                <button class="btn-primary btn-sm">{{ __('gate.arrived') }}</button>
                            </form>
                        @endif
                    </td>
                    <td>{{ $o->company }}</td>
                    <td>{{ $o->seller }}</td>
                    @if ($tab === 'all')<td>{{ $o->picker }}</td>@endif
                    <td class="tabular-nums">{{ $o->weight }}</td>
                    <td class="tabular-nums">{{ $o->pallets }}</td>
                    <td class="tabular-nums">{{ $o->parcels }}</td>
                    <td @class(['text-center', 'bg-bad/25' => $o->proexo !== '' && $o->proexo !== '0'])>{{ $o->proexo !== '' && $o->proexo !== '0' ? '•' : '' }}</td>
                    <td class="bg-ok/20">{{ $o->timolo }}</td>
                    <td>{{ $o->document_no }}</td>
                </tr>
            @empty
                <tr><td colspan="14" class="text-muted">{{ __($feedOn ? 'gate.no_orders' : 'gate.no_feed') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-2">
    <section class="card">
        <h2 class="text-xl">{{ __('gate.nav.onsite') }} ({{ $onSite->count() }})</h2>
        <ul class="mt-2 divide-y divide-line">@forelse ($onSite as $v) @include('gate._entry') @empty <li class="text-muted">{{ __('gate.nobody') }}</li>@endforelse</ul>
    </section>
    <section class="card">
        <h2 class="text-xl">{{ __('gate.away') }} ({{ $away->count() }})</h2>
        <ul class="mt-2 divide-y divide-line">@forelse ($away as $v) @include('gate._entry') @empty <li class="text-muted">{{ __('gate.nobody') }}</li>@endforelse</ul>
    </section>
</div>
<section class="card mt-4">
    <h2 class="text-xl">{{ __('gate.recent') }}</h2>
    @include('log._table', ['visits' => $recent, 'withSite' => false])
</section>
@endsection

@push('scripts')
<script>
    setInterval(() => {
        const busy = document.activeElement?.matches('input:not([name=plate]), select, textarea')
            || [...document.querySelectorAll('input[type=text], input:not([type])')].some(i => i.value !== i.defaultValue);
        if (! busy && ! document.hidden) location.reload();
    }, 90000);
</script>
@endpush
