<!doctype html>
<html lang="{{ app()->getLocale() }}" data-reduced="{{ session('settings.reduce_animations') ? 'true' : 'false' }}">
<head>
<meta charset="utf-8">
<title>@yield('title') · Groceries-mart</title>
@include('layouts.market-head')
<script src="/vendor/chart.js"></script>
<link rel="stylesheet" href="/vendor/sweetalert2.min.css">
<script src="/vendor/sweetalert2.js"></script>
</head>
<body class="admin">
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <div class="wrapper">
        <nav class="sidebar" id="sidebar">
            <div class="brand">
                <a href="{{ route('admin.dashboard') }}">
                    <img src="/images/logo.svg" alt="">
                    <span>Groceries-mart</span>
                </a>
            </div>
             <div class="sidebar-scroll">
                <div class="nav-section">{{ __('messages.main') ?? 'Main' }}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                            <i class="bi bi-speedometer2"></i> {{ __('messages.dashboard') }}
                        </a>
                    </li>
                </ul>
                <div class="nav-section">{{ __('messages.catalog') ?? 'Catalog' }}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                            <i class="bi bi-grid"></i> {{ __('messages.categories') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">
                            <i class="bi bi-box"></i> {{ __('messages.products') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}" href="{{ route('admin.suppliers.index') }}">
                            <i class="bi bi-building"></i> {{ __('messages.suppliers') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}" href="{{ route('admin.reviews.index') }}">
                            <i class="bi bi-star"></i> {{ __('messages.reviews') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}" href="{{ route('admin.coupons.index') }}">
                            <i class="bi bi-tag"></i> {{ __('messages.coupons') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}" href="{{ route('admin.banners.index') }}">
                            <i class="bi bi-images"></i> {{ __('messages.banners') }}
                        </a>
                    </li>
                </ul>
                <div class="nav-section">{{ __('messages.inventory') ?? 'Inventory' }}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}" href="{{ route('admin.inventory.index') }}">
                            <i class="bi bi-boxes"></i> {{ __('messages.stock_levels') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.stock_movements.*') ? 'active' : '' }}" href="{{ route('admin.stock_movements.index') }}">
                            <i class="bi bi-arrow-left-right"></i> {{ __('messages.stock_movements') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.purchase-orders.*') ? 'active' : '' }}" href="{{ route('admin.purchase-orders.index') }}">
                            <i class="bi bi-cart-plus"></i> {{ __('messages.purchase_orders') }}
                        </a>
                    </li>
                </ul>
                <div class="nav-section">{{ __('messages.sales') ?? 'Sales' }}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                            <i class="bi bi-cart-check"></i> {{ __('messages.orders') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">
                            <i class="bi bi-credit-card"></i> {{ __('messages.payments') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.deliveries.*') ? 'active' : '' }}" href="{{ route('admin.deliveries.index') }}">
                            <i class="bi bi-truck"></i> {{ __('messages.deliveries') }}
                        </a>
                    </li>
                </ul>
                <div class="nav-section">{{ __('messages.insights') ?? 'Insights' }}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                            <i class="bi bi-file-earmark-bar-graph"></i> {{ __('messages.reports') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.activity_logs.*') ? 'active' : '' }}" href="{{ route('admin.activity_logs.index') }}">
                            <i class="bi bi-clock-history"></i> {{ __('messages.activity_logs') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.exports.*') ? 'active' : '' }}" href="{{ route('admin.exports.index') }}">
                            <i class="bi bi-download"></i> {{ __('messages.export_backup') }}
                        </a>
                    </li>
                </ul>
                <div class="nav-section">{{ __('messages.system') ?? 'System' }}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">
                            <i class="bi bi-people"></i> {{ __('messages.customers') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                            <i class="bi bi-person-gear"></i> {{ __('messages.user_management') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.delivery-zones.*') ? 'active' : '' }}" href="{{ route('admin.delivery-zones.index') }}">
                            <i class="bi bi-geo-alt"></i> {{ __('messages.delivery_zones') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.admin_notifications.*') ? 'active' : '' }}" href="{{ route('admin.admin_notifications.index') }}">
                            <i class="bi bi-bell"></i> {{ __('messages.notifications') }}
                            @php try { $adminNotifCount = \App\Models\AppNotification::where('is_read', false)->count(); } catch (\Exception $e) { $adminNotifCount = 0; } @endphp
                            @if($adminNotifCount > 0)
                                <span class="badge bg-danger rounded-pill ms-auto">{{ $adminNotifCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                            <i class="bi bi-gear"></i> {{ __('messages.settings') }}
                        </a>
                    </li>
                </ul>
            </div>
            <div class="sidebar-footer">
                <a class="nav-link d-flex align-items-center gap-2" href="{{ route('home') }}">
                    <i class="bi bi-house"></i> {{ __('messages.view_store') }}
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="nav-link d-flex align-items-center gap-2 text-start w-100" style="color:rgba(255,255,255,0.5);">
                        <i class="bi bi-box-arrow-right"></i> {{ __('messages.logout') }}
                    </button>
                </form>
            </div>
        </nav>

        <div class="content">
            <div class="topbar">
                <div class="topbar-left">
                    <button class="btn d-lg-none btn-icon" aria-label="Toggle navigation" onclick="toggleSidebar()">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <button class="btn btn-icon sidebar-collapse-toggle" onclick="toggleSidebarCollapse()" title="Toggle Sidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <h5 class="page-title">@yield('title', 'Dashboard')</h5>
                </div>
                <div class="topbar-right">
                    <div class="dropdown me-1">
                        <button aria-label="Language" class="btn btn-icon dropdown-toggle d-flex align-items-center justify-content-center" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="border: 1px solid var(--gray-200); background: white;">
                            <i class="bi bi-translate fs-5" style="color: var(--primary);"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow py-2" style="min-width: 140px; z-index: 1050;">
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
                    </div>

                    @php try { $lowStockCount = \App\Models\Inventory::whereColumn('qty_in_stock','<=','reorder_level')->count(); } catch (\Exception $e) { $lowStockCount = 0; } @endphp
                    @if($lowStockCount > 0)
                        <a href="{{ route('admin.inventory.low_stock') }}" class="btn-icon position-relative" title="Low Stock">
                            <i class="bi bi-exclamation-triangle-fill" style="color: var(--accent);"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.58rem;">{{ $lowStockCount }}</span>
                        </a>
                    @endif
                    <a href="{{ route('admin.admin_notifications.index') }}" class="btn-icon position-relative" title="Notifications">
                        <i class="bi bi-bell-fill"></i>
                        @if($adminNotifCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.58rem;">{{ $adminNotifCount }}</span>
                        @endif
                    </a>

                    <div class="dropdown">
                        <button class="user-info dropdown-toggle" data-bs-toggle="dropdown">
                            <div class="avatar">{{ substr(Auth::user()->name, 0, 1) }}</div>
                            <span class="d-none d-md-inline fw-semibold" style="font-size: 0.85rem;">{{ Auth::user()->name }}</span>
                            <i class="bi bi-chevron-down text-muted" style="font-size:0.65rem;"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="border-radius: var(--radius-sm); min-width:180px;">
                            <li><a class="dropdown-item py-2" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear me-2 text-muted"></i>{{ __('messages.settings') }}</a></li>
                            <li><hr class="dropdown-divider my-1" style="border-color: var(--gray-100);"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('messages.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="page-content">
                @if(session('success'))
                    <div class="alert-success-custom mb-3" role="alert">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                        <span class="fw-medium">{{ session('success') }}</span>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" style="box-shadow: none;"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert-error-custom mb-3" role="alert">
                        <i class="bi bi-exclamation-circle-fill fs-5"></i>
                        <span class="fw-medium">{{ session('error') }}</span>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" style="box-shadow: none;"></button>
                    </div>
                @endif

                @if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
                @yield('content')
            </div>

            <div class="footer-admin">
                &copy; {{ date('Y') }} Groceries-mart
            </div>
        </div>
    </div>


    @yield('modals')



    <!-- Back to Top Button -->
    <button class="back-to-top" aria-label="Back to top" id="backToTop" onclick="window.scrollTo({top:0,behavior:'smooth'})">
        <i class="bi bi-chevron-up"></i>
    </button>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        function toggleSidebarCollapse() {
            var sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('collapsed');
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        }

        (function() {
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                document.getElementById('sidebar').classList.add('collapsed');
                document.body.classList.add('sidebar-collapsed');
            }
        })();

        /* ===== BACK TO TOP BUTTON ===== */
        (function() {
            var btn = document.getElementById('backToTop');
            if (btn) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 300) {
                        btn.classList.add('show');
                    } else {
                        btn.classList.remove('show');
                    }
                });
            }
        })();

        /* ===== CLOSE SIDEBAR ON MOBILE WHEN CLICKING A LINK ===== */
        (function() {
            var sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.querySelectorAll('.nav-link').forEach(function(link) {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 992) {
                            sidebar.classList.remove('show');
                            document.getElementById('sidebarOverlay').classList.remove('show');
                        }
                    });
                });
            }
        })();

        /* ===== SWEETALERT2 DELETE CONFIRMATION ===== */
        function confirmDelete(formId) {
            var form = document.getElementById(formId);
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone. The record will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                customClass: { popup: 'swal2-popup' }
            }).then(function(result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }

        function confirmDeleteUrl(url, title) {
            title = title || 'Are you sure?';
            Swal.fire({
                title: title,
                text: "This action cannot be undone. The record will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                customClass: { popup: 'swal2-popup' }
            }).then(function(result) {
                if (result.isConfirmed) {
                    var form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    var methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';
                    form.appendChild(methodInput);
                    var csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = '{{ csrf_token() }}';
                    form.appendChild(csrfInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

    </script>
    @stack('scripts')

</body>
</html>
