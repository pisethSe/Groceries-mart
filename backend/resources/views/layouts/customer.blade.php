<!doctype html>
<html lang="{{ app()->getLocale() }}" data-reduced="{{ session('settings.reduce_animations') ? 'true' : 'false' }}">
<head>
<meta charset="utf-8">
<title>@yield('title') · Groceries-mart</title>
@include('layouts.market-head')
</head>
<body class="account-pages">
<header class="market-header">
<div class="container d-flex align-items-center gap-3 flex-wrap">
<a href="/" class="brand me-auto"><img src="/images/logo.svg" alt="">Groceries-mart</a>
<a href="/products">{{ __('messages.products') }}</a>
<a href="/wishlist" aria-label="Saved items"><i class="bi bi-heart"></i></a>
<a href="/cart" class="btn btn-success"><i class="bi bi-basket me-1"></i> {{ __('messages.cart') }}</a>
</div>
</header>
<nav class="account-links container">
@foreach(['my-orders'=>'my_orders','profile'=>'my_profile','addresses'=>'my_addresses','settings'=>'settings','notifications'=>'notifications'] as $path=>$key)
<a @if(request()->is($path.'*')) aria-current="page" @endif href="/{{ $path }}">{{ __('messages.'.$key) }}</a>
@endforeach
<form method="POST" action="/logout" class="ms-auto">@csrf<button class="btn btn-link">{{ __('messages.logout') }}</button></form>
</nav>
<main class="container pb-5">
@foreach(['success'=>'success','error'=>'danger','status'=>'info'] as $key=>$type)
@if(session($key))<div role="status" class="alert alert-{{ $type }}">{{ session($key) }}</div>@endif
@endforeach
@if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
@stack('scripts')
</body></html>
