{{-- The loading list, as on the old sheet. --}}
@php($query = ['date' => $isToday ? null : $day->toDateString()])
<nav class="mt-6 flex flex-wrap items-center gap-1 print:hidden" aria-label="{{ __('gate.loadings') }}">
    @foreach ($tabs as $t)
        <a href="{{ route('gate', array_filter($query + ['tab' => $t])) }}" @class(['chip', '!bg-header !text-white' => $tab === $t])>{{ __('gate.tabs.'.$t) }}</a>
    @endforeach
    @if ($tab === 'city')
        <form method="GET" x-data @change="$el.submit()" class="ms-2">
            <input type="hidden" name="tab" value="city">
            @unless ($isToday)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endunless
            <select name="route" class="field !w-48 !py-1" aria-label="{{ __('gate.filter') }}">
                <option value="">{{ __('gate.no_filter') }}</option>
                @foreach ($routes as $r)<option value="{{ $r }}" @selected($route === $r)>{{ $r }}</option>@endforeach
                <option value="-" @selected($route === '-')>{{ __('gate.no_route') }}</option>
            </select>
        </form>
    @endif
    <span class="ms-auto flex flex-wrap gap-1">
        @if ($tab !== 'production')
            @php($idle = $orders->where('timolo', '')->map(fn ($o) => $o->code.'\\,')->implode(''))
            <button type="button" class="btn btn-sm" x-data="{ done: false }" @click="copyText(@js($idle)); done = true">
                {!! icon_svg('copy', 'size-4') !!}<span x-show="! done">{{ __('gate.copy_open') }}</span><span x-show="done" x-cloak>{{ __('gate.copied') }}</span>
            </button>
            @if ($canEdit)<button class="btn btn-sm" form="to-production">+ {{ __('gate.tabs.production') }}</button>@endif
        @endif
        <button type="button" class="btn-ghost btn-sm" x-data @click="window.print()">{!! icon_svg('printer', 'size-4') !!}{{ __('gate.print') }}</button>
        <a href="{{ route('gate', array_filter($query + ['tab' => $tab, 'route' => $route])) }}" class="btn-ghost btn-sm">{!! icon_svg('refresh-cw', 'size-4') !!}{{ __('gate.refresh') }}</a>
    </span>
</nav>
<div class="hidden print:block">
    <pre class="font-sans">{{ setting('company.letterhead') }}</pre>
    <h2 class="text-xl">{{ loc(setting('company.loading_title')) ?: __('gate.loadings') }} · {{ __('gate.tabs.'.$tab) }} · {{ local_date($day) }}</h2>
</div>
<form id="to-production" method="POST" action="{{ route('gate.production') }}">@csrf<input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="date" value="{{ $query['date'] }}"></form>

<div class="card mt-2 overflow-x-auto !p-0 print:!overflow-visible">
@if ($tab === 'production')
    <table class="table-clean text-sm">
        <thead><tr><th>{{ __('gate.columns.aa') }}</th><th>{{ __('gate.columns.code') }}</th><th>{{ __('gate.columns.days') }}</th><th>{{ __('gate.columns.company') }}</th><th>{{ __('gate.columns.weight') }}</th><th class="print:hidden"></th></tr></thead>
        <tbody>
            @forelse ($production as $p)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $p->code }}</td><td><b>{{ $p->days() }}</b></td><td>{{ $p->company }}</td><td>{{ $p->weight }}</td>
                    <td class="print:hidden">@if ($canEdit)<form method="POST" action="{{ route('gate.production.done', $p) }}">@csrf<input type="hidden" name="tab" value="production"><button class="btn-ghost btn-sm">{{ __('ui.remove') }}</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">{{ __('gate.nobody') }}</td></tr>
            @endforelse
        </tbody>
    </table>
@else
    @php($columns = ['aa', 'code', 'town', 'carrier', 'plate', 'company', 'seller', 'picker', 'weight', 'pallets', 'parcels', 'proexo', 'timolo', 'document'])
    @php($columns = $tab === 'all' ? $columns : array_values(array_diff($columns, ['picker'])))
    <table class="table-clean table-fit print:text-[9px]">
        <thead><tr>@foreach ($columns as $h)<th>{{ $h === 'town' && $tab === 'city' ? __('gate.columns.route') : __('gate.columns.'.$h) }}</th>@endforeach</tr></thead>
        <tbody>
            @php($section = '')
            @forelse ($orders as $o)
                @if ($o->section !== $section)
                    @php($section = $o->section)
                    <tr><th colspan="{{ count($columns) }}" class="!text-center">{{ \Illuminate\Support\Facades\Lang::has('gate.sections.'.$section) ? __('gate.sections.'.$section) : $section }}</th></tr>
                @endif
                @php($last = $o->visits->last())
                @php($form = 'row-'.$o->id)
                <tr>
                    <td class="tabular-nums whitespace-nowrap">
                        @if ($canEdit)<input type="checkbox" name="orders[]" value="{{ $o->id }}" form="to-production" class="me-1 accent-[var(--brand)] print:hidden" aria-label="{{ $o->code }}">@endif{{ $loop->iteration }}
                    </td>
                    <td>{{ $o->code }}@if ($o->note)<span title="{{ $o->note }}" class="ms-1 inline-block align-middle text-ok">{!! icon_svg('message-square-text', 'size-4') !!}</span><span class="sr-only">{{ $o->note }}</span>@endif</td>
                    <td title="{{ $o->town }}">{{ $tab === 'city' ? $o->route : $o->town }}</td>
                    <td>
                        @if ($canEdit)
                            <input form="{{ $form }}" name="carrier" value="{{ $o->carrier }}" class="field !min-w-40 print:!border-0 print:!p-0" maxlength="120" aria-label="{{ __('gate.columns.carrier') }} {{ $o->code }}">
                        @else{{ $o->carrier }}@endif
                    </td>
                    <td class="whitespace-nowrap">
                        @if ($canEdit)
                            <form id="{{ $form }}" method="POST" action="{{ route('gate.edit', $o) }}" class="flex items-center gap-0.5">
                                @csrf
                                <input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="date" value="{{ $query['date'] }}">
                                <input type="hidden" name="route" value="{{ $route }}"><input type="hidden" name="order_id" value="{{ $o->id }}">
                                <input name="plate" value="{{ $o->plate ?: $last?->plate }}" class="field !w-24 font-mono uppercase print:!border-0 print:!p-0" maxlength="40" autocomplete="off" aria-label="{{ __('gate.fields.plate') }} {{ $o->code }}">
                                <button class="btn-ghost btn-sm print:hidden" title="{{ __('ui.save') }}" aria-label="{{ __('ui.save') }} {{ $o->code }}">{!! icon_svg('check', 'size-4') !!}</button>
                                @if ($canGate && ! $last)
                                    <button class="btn-primary btn-sm print:hidden" formaction="{{ route('gate.record') }}" name="direction" value="in">{{ __('gate.arrived') }}</button>
                                @elseif ($canGate && $last && ! $last->left_at && $last->site_id === $site->id)
                                    <button class="btn btn-sm print:hidden" formaction="{{ route('gate.close', $last) }}">{{ __('gate.left') }}</button>
                                @endif
                            </form>
                        @else<b class="font-mono">{{ $o->plate }}</b>@endif
                        @if ($last)
                            <div class="text-xs text-muted tabular-nums">
                                @if ($last->arrived_at){{ __('gate.in') }} {{ local_dt($last->arrived_at, 'H:i') }}@endif
                                @if ($last->left_at){{ __('gate.out') }} {{ local_dt($last->left_at, 'H:i') }}@endif
                            </div>
                        @endif
                    </td>
                    <td x-data="{ address: false }">
                        @if ($o->address)<button type="button" class="me-1 align-middle text-muted print:hidden" @click="address = !address" aria-label="{{ __('gate.address') }}">{!! icon_svg('arrow-up-down', 'size-3') !!}</button>@endif
                        <span x-show="! address">{{ $o->company }}</span><span x-show="address" x-cloak>{{ $o->address }}</span>
                    </td>
                    <td>{{ $o->seller }}</td>
                    @if ($tab === 'all')<td>{{ $o->picker }}</td>@endif
                    <td class="tabular-nums">{{ $o->weight }}</td>
                    <td class="tabular-nums">{{ $o->pallets }}</td>
                    <td class="tabular-nums">{{ $o->parcels }}</td>
                    <td @class(['text-center', 'bg-bad/25' => $o->proexo])>{{ $o->proexo ? '•' : '' }}</td>
                    <td @class(['bg-ok/30' => $o->timolo])><span class="sr-only">{{ $o->timolo ? __('gate.invoiced') : '' }}</span></td>
                    <td>{{ $o->document_no }}</td>
                </tr>
            @empty
                @if ($feedDue)
                    {{-- Nothing copied yet for this day: rows take shape while the ERP answers. --}}
                    @for ($i = 0; $i < 6; $i++)
                        <tr aria-hidden="true">@foreach ($columns as $h)<td><span class="skeleton"></span></td>@endforeach</tr>
                    @endfor
                    <tr class="sr-only"><td colspan="{{ count($columns) }}">{{ __('gate.loading') }}</td></tr>
                @else
                    <tr><td colspan="{{ count($columns) }}" class="text-muted">{{ __($feedOn ? ($isToday ? 'gate.no_orders' : 'gate.no_orders_day') : 'gate.no_feed') }}</td></tr>
                @endif
            @endforelse
        </tbody>
    </table>
@endif
</div>
@if (setting('company.loading_footer'))
    <div class="mt-4 hidden whitespace-pre-line text-[10px] print:block">{{ loc(setting('company.loading_footer')) }}</div>
@endif
