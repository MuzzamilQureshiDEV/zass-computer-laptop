@extends('layouts.store')
@section('robots', 'noindex, nofollow')

@section('title', 'Saved items | '.$settings['store_name'])

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
<div class="container" style="padding-bottom:56px" data-wishlist-page>
    <div class="page-top">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Saved items</span></nav>
        <h1 class="page-title">Saved items</h1>
        <p style="margin:6px 0 0;color:var(--muted)">Saved on this device. Tap the heart on any product to add or remove it.</p>
    </div>

    @if ($products->isEmpty())
        <div class="empty-state">
            {!! \App\Support\Art::svg('laptop') !!}
            <h2>Nothing saved yet</h2>
            <p>Tap the heart on a laptop or part to keep it here for later.</p>
            <a href="{{ route('shop') }}" class="btn btn--primary">Browse products <svg class="ic"><use href="#i-arrow"/></svg></a>
        </div>
    @else
        <div class="grid">
            @foreach ($products as $p) @include('store.partials.card', ['p' => $p]) @endforeach
        </div>
    @endif
</div>
@endsection
