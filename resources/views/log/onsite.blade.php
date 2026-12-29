@extends('layouts.app', ['title' => __('gate.nav.onsite')])

@section('content')
<h1 class="text-3xl">{{ __('gate.nav.onsite') }}</h1>
@forelse ($sites as $site)
    <section class="card mt-4">
        <h2 class="text-xl">{{ $site->name }} ({{ $visits->get($site->id)?->count() ?? 0 }})</h2>
        @include('log._table', ['visits' => $visits->get($site->id, collect()), 'withSite' => false])
    </section>
@empty
    <p class="card mt-4">{{ __('gate.no_site') }}</p>
@endforelse
<section class="card mt-4">
    <h2 class="text-xl">{{ __('gate.away') }} ({{ $away->count() }})</h2>
    @include('log._table', ['visits' => $away, 'withSite' => true])
</section>
@endsection
