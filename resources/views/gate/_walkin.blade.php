<form method="POST" action="{{ route('gate.record') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
    @csrf<input type="hidden" name="tab" value="{{ $tab }}">
    @if ($typed !== '')
        <input type="hidden" name="plate" value="{{ $typed }}">
        <select class="field" name="kind" aria-label="{{ __('gate.fields.kind') }}">
            @foreach (\App\Models\Visit::KINDS as $k)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ __('gate.kinds.'.$k) }}</option>@endforeach
        </select>
    @else
        <input type="hidden" name="kind" value="visitor">
    @endif
    <input class="field" name="name" value="{{ old('name') }}" maxlength="120" placeholder="{{ __('gate.fields.name') }}" aria-label="{{ __('gate.fields.name') }}" @required($typed === '')>
    <input class="field" name="company" value="{{ old('company') }}" maxlength="160" placeholder="{{ __('gate.fields.company') }}" aria-label="{{ __('gate.fields.company') }}">
    <input class="field" name="reason" value="{{ old('reason') }}" maxlength="500" placeholder="{{ __('gate.fields.reason_optional') }}" aria-label="{{ __('gate.fields.reason_optional') }}">
    <div class="flex gap-2">
        <button class="btn-primary" name="direction" value="in">{{ __('gate.arrived') }}</button>
        <button class="btn" name="direction" value="out">{{ __('gate.left') }}</button>
    </div>
</form>
