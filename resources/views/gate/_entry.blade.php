{{-- One open record with the button that closes it, and the way to strike it through. --}}
<li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2" x-data="{ cancel: false }">
    <b class="font-mono text-lg">{{ $v->plate ?: $v->name }}</b>
    <span class="tag">{{ __('gate.kinds.'.$v->kind) }}</span>
    <span class="text-sm text-muted">{{ collect([$v->plate ? $v->name : null, $v->company, $v->order_code, $v->reason])->filter()->implode(' · ') }}</span>
    <span class="ms-auto text-sm tabular-nums text-muted">{{ local_dt($v->left_at ?: $v->arrived_at, 'd/m H:i') }}</span>
    @if ($canGate)
    <form method="POST" action="{{ route('gate.close', $v) }}">
        @csrf<input type="hidden" name="tab" value="{{ $tab }}">
        <button class="btn-primary btn-sm">{{ __($v->left_at ? 'gate.returned' : 'gate.left') }}</button>
    </form>
    <button type="button" class="btn-ghost btn-sm" @click="cancel = !cancel" :aria-expanded="cancel">{{ __('gate.wrong') }}</button>
    <form method="POST" action="{{ route('gate.cancel', $v) }}" class="flex w-full gap-2" x-show="cancel" x-cloak>
        @csrf<input type="hidden" name="tab" value="{{ $tab }}">
        <input class="field" name="cancel_reason" required maxlength="200" placeholder="{{ __('gate.cancel_why') }}" aria-label="{{ __('gate.cancel_why') }}">
        <button class="btn btn-sm">{{ __('gate.cancel_entry') }}</button>
    </form>
    @endif
</li>
