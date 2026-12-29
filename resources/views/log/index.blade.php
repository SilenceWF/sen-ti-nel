@extends('layouts.app', ['title' => __('gate.log.title')])

@section('content')
<h1 class="text-3xl">{{ __('gate.log.title') }}</h1>
<form method="GET" class="mt-4 flex flex-wrap items-end gap-2">
    <label class="label">{{ __('gate.log.from') }}<input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
    <label class="label">{{ __('gate.log.to') }}<input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
    @if ($sites->isNotEmpty())
        <select name="site" class="field !w-auto" aria-label="{{ __('gate.fields.site') }}">
            <option value="">{{ __('gate.log.all_sites') }}</option>
            @foreach ($sites as $s)<option value="{{ $s->id }}" @selected((string) $filters['site'] === (string) $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    @endif
    <select name="kind" class="field !w-auto" aria-label="{{ __('gate.fields.kind') }}">
        <option value="">{{ __('ui.all') }}</option>
        @foreach (\App\Models\Visit::KINDS as $k)<option value="{{ $k }}" @selected($filters['kind'] === $k)>{{ __('gate.kinds.'.$k) }}</option>@endforeach
    </select>
    <input type="search" name="q" value="{{ $filters['q'] }}" class="field max-w-xs" placeholder="{{ __('gate.log.search') }}" aria-label="{{ __('gate.log.search') }}">
    <button class="btn-primary">{{ __('ui.search') }}</button>
    @if (auth()->user()->seesAllSites())
        <a class="btn ms-auto" href="{{ route('log.export', ['format' => 'xlsx'] + request()->query()) }}">Excel</a>
        <a class="btn" href="{{ route('log.export', ['format' => 'pdf'] + request()->query()) }}">PDF</a>
    @endif
</form>
<div class="card mt-4">@include('log._table', ['withSite' => true])</div>
<div class="mt-4">{{ $visits->links() }}</div>
@endsection
