@extends('layouts.store')

@section('title', $page->title.' | '.$settings['store_name'])

@section('content')
<div class="container narrow" style="padding-bottom:56px">
    <div class="page-top">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>{{ $page->title }}</span></nav>
        <h1 class="page-title">{{ $page->title }}</h1>
    </div>
    <div class="prose panel">{!! str($page->content)->sanitizeHtml() !!}</div>
</div>
@endsection
