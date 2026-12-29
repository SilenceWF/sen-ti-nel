@extends('layouts.app', ['title' => __('admin.nav.sites')])

@section('content')
@include('admin._nav')
<h1 class="text-3xl">{{ __('admin.nav.sites') }}</h1>
<p class="mt-2 text-muted">{{ __('admin.sites.lead') }}</p>
<div class="card mt-5 max-w-2xl space-y-3">
    @foreach ($sites as $site)
        <form method="POST" action="{{ route('admin.sites.update', $site) }}" class="flex flex-wrap items-center gap-2">
            @csrf @method('PUT')
            <input class="field max-w-xs" name="name" value="{{ $site->name }}" required maxlength="120" aria-label="{{ __('gate.fields.site') }}">
            <label class="chip"><input type="checkbox" name="is_active" value="1" class="accent-[var(--brand)]" @checked($site->is_active)>{{ __('admin.sites.active') }}</label>
            <button class="btn btn-sm">{{ __('ui.save') }}</button>
        </form>
    @endforeach
    <form method="POST" action="{{ route('admin.sites.store') }}" class="flex flex-wrap items-center gap-2 border-t border-line pt-3">
        @csrf
        <input class="field max-w-xs" name="name" required maxlength="120" placeholder="{{ __('admin.sites.new') }}" aria-label="{{ __('admin.sites.new') }}">
        <button class="btn-primary btn-sm">{{ __('ui.add') }}</button>
    </form>
</div>
@endsection
