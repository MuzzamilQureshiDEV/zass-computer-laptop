@extends('layouts.store')

@section('title', 'Page not found')

@section('content')
<div class="container narrow" style="padding:48px 16px 72px">
    <div class="empty-state">
        {!! \App\Support\Art::svg('laptop') !!}
        <h2>This page took a coffee break</h2>
        <p>The product may have sold out or moved. Try searching, or browse everything in stock.</p>
        <a href="{{ route('shop') }}" class="btn btn--primary">Browse products <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>
</div>
@endsection
