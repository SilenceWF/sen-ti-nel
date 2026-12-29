<div class="mt-2 overflow-x-auto">
    <table class="table-clean table-stack text-sm">
        <thead><tr>
            @if ($withSite)<th>{{ __('gate.fields.site') }}</th>@endif
            @foreach (['plate', 'kind', 'company', 'reason', 'arrived', 'left'] as $h)<th>{{ __('gate.fields.'.$h) }}</th>@endforeach
        </tr></thead>
        <tbody>
            @forelse ($visits as $v)
                <tr @class(['line-through opacity-50' => $v->cancelled_at])>
                    @if ($withSite)<td data-l="{{ __('gate.fields.site') }}">{{ $v->site->name }}</td>@endif
                    <td data-l="{{ __('gate.fields.plate') }}"><b class="font-mono">{{ $v->plate ?: '—' }}</b>@if ($v->name) <div>{{ $v->name }}</div>@endif</td>
                    <td data-l="{{ __('gate.fields.kind') }}">{{ __('gate.kinds.'.$v->kind) }}</td>
                    <td data-l="{{ __('gate.fields.company') }}">{{ $v->company }}@if ($v->order_code)<div class="text-muted">{{ $v->order_code }}</div>@endif</td>
                    <td data-l="{{ __('gate.fields.reason') }}">{{ $v->reason }}@if ($v->cancelled_at)<div>{{ __('gate.fields.cancelled') }}: {{ $v->cancel_reason }}</div>@endif</td>
                    <td data-l="{{ __('gate.fields.arrived') }}" class="tabular-nums">{{ local_dt($v->arrived_at, 'd/m H:i') }}</td>
                    <td data-l="{{ __('gate.fields.left') }}" class="tabular-nums">{{ local_dt($v->left_at, 'd/m H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">{{ __('gate.log.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
