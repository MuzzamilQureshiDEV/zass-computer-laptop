@extends('layouts.store')
@section('robots', 'noindex, nofollow')

@section('title', 'Your cart | '.$settings['store_name'])

@section('content')
<div class="container page-top">
    <h1 class="page-title">Your cart</h1>
</div>
<div class="container cart" id="cartBody">
    @include('store.partials.cart-body')
</div>
@endsection
