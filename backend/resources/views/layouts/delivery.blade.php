<!doctype html>
<html lang="{{ app()->getLocale() }}" data-reduced="{{ session('settings.reduce_animations') ? 'true' : 'false' }}">
<head>
<meta charset="utf-8">
<title>@yield('title') · Groceries-mart</title>
@include('layouts.market-head')
<script defer src="/vendor/alpine.js"></script>
</head>
<body class="delivery">
    <nav class="navbar navbar-expand-lg navbar-delivery">
        <div class="container">
            <a class="navbar-brand" href="{{ route('delivery.dashboard') }}">
                <img src="/images/logo.svg" alt="">
                Groceries-mart
            </a>
            <button class="navbar-toggler border-0" aria-label="Toggle navigation" type="button" data-bs-toggle="collapse" data-bs-target="#deliveryNav" style="color:white;font-size:1.5rem;">
                <i class="bi bi-list"></i>
            </button>
            <div class="collapse navbar-collapse" id="deliveryNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <!-- Language Dropdown -->
                    <li class="nav-item dropdown me-2">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-translate text-white"></i>
                            @if(App::getLocale() === 'km')
                                <span>ខ្មែរ</span>
                            @else
                                <span>English</span>
                            @endif
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="border:none;box-shadow:var(--shadow-md);border-radius:var(--radius-sm);padding:8px;min-width:140px;">
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2 {{ App::getLocale() === 'en' ? 'active' : '' }}" href="{{ route('lang.switch', 'en') }}">
                                    <span class="badge bg-light text-dark border">EN</span> English
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2 {{ App::getLocale() === 'km' ? 'active' : '' }}" href="{{ route('lang.switch', 'km') }}">
                                    <span class="badge bg-light text-dark border">KM</span> ភាសាខ្មែរ
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('delivery.dashboard') ? 'active' : '' }}" href="{{ route('delivery.dashboard') }}"><i class="bi bi-speedometer2 me-1"></i> {{ __('messages.my_deliveries') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}"><i class="bi bi-house me-1"></i> {{ __('messages.store') }}</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle fs-5"></i>
                            <span>{{ Auth::user()->name }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="border:none;box-shadow:var(--shadow-md);border-radius:var(--radius-sm);padding:8px;min-width:180px;">
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('messages.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="content-wrap">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show alert-custom d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show alert-custom d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-circle-fill fs-5"></i>
                <span>{{ session('error') }}</span>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
                @yield('content')
    </div>


</body>
</html>
