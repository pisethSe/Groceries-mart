<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8">
<title>Groceries-mart</title>
@include('layouts.market-head')
</head><body class="guest">
<main class="card p-4 p-md-5">
<a href="/" class="brand mb-4"><img src="/images/logo.svg" alt="">Groceries-mart</a>
{{ $slot }}
</main></body></html>
