@extends('layouts.admin')
@section('title', __('messages.dashboard'))
@section('content')

<section class="day-head">
    <div>
        <h1>{{ __('messages.store_ops_glance') }}</h1>
        <p class="mb-0">{{ now()->format('l, F j, Y') }}</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-primary" href="{{ route('admin.orders.index') }}">{{ __('messages.view_orders') }}</a>
        <a class="btn btn-success" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg"></i> {{ __('messages.new_product') }}</a>
    </div>
</section>
<section class="numbers">
    @foreach([
        ['todays_sales', '$'.number_format($todaySales,2), 'reports'],
        ['orders_today', $todayOrders, 'orders'],
        ['pending_orders', $pendingOrders, 'orders'],
        ['pending_payments', $pendingPayments, 'payments'],
        ['total_products', $totalProducts, 'products'],
        ['total_orders', $totalOrders, 'orders'],
        ['total_customers', $totalCustomers, 'customers'],
        ['total_revenue', '$'.number_format($totalRevenue,2), 'reports'],
    ] as [$label,$amount,$page])
    <a href="/admin/{{ $page }}"><span>{{ __('messages.'.$label) }}</span><strong>{{ $amount }}</strong></a>
    @endforeach
</section>
{{-- Charts Section --}}
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card card-custom h-100">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-bar-chart-line text-success fs-5"></i> {{ __('messages.monthly_sales_insights') }} ({{ now()->year }})</span>

            </div>
            <div class="card-body">
                <div style="position: relative; height: 238px; width: 100%;">
                    @if($monthlySales->count())<canvas id="salesChart"></canvas>@else<div class="quiet-state"><img src="/harvest.svg" alt="">{{ __('messages.no_sales_found') }}</div>@endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card card-custom h-100">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-pie-chart text-info fs-5"></i> {{ __('messages.orders_distribution') }}</span>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <div style="position: relative; height: 158px; width: 100%;" class="mb-3">
                    @if($totalOrders)<canvas id="statusChart"></canvas>@else<div class="quiet-state">{{ __('messages.no_orders_found') }}</div>@endif
                </div>
                <div class="row g-2 mt-2 text-center chart-legend-row" style="font-size: 0.8rem;">
                    <div class="col-3">
                        <div class="fw-bold text-success">{{ $deliveredOrders }}</div>
                        <span class="text-muted">{{ __('messages.delivered') }}</span>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold text-info">{{ $shippedOrders }}</div>
                        <span class="text-muted">{{ __('messages.shipped') }}</span>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold text-warning">{{ $processingOrders }}</div>
                        <span class="text-muted">{{ __('messages.processing') }}</span>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold text-danger">{{ $cancelledOrders }}</div>
                        <span class="text-muted">{{ __('messages.cancelled') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tables: Recent Orders & Stock Movements --}}
<div class="row g-4 mb-4">
    {{-- Left: Recent Orders --}}
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-clock-history text-primary fs-5"></i> {{ __('messages.recent_orders') }}</span>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary">{{ __('messages.view_all') }}</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr><th>#</th><th>{{ __('messages.customer') }}</th><th>{{ __('messages.amount') }}</th><th>{{ __('messages.status') }}</th><th class="d-none-mobile">{{ __('messages.date') }}</th></tr>
                        </thead>
                        <tbody>
                            @php
                                $statusColors = [
                                    'pending' => 'bg-warning text-dark',
                                    'confirmed' => 'bg-info text-white',
                                    'processing' => 'bg-primary text-white',
                                    'packing' => 'bg-primary text-white',
                                    'shipped' => 'bg-secondary text-white',
                                    'delivered' => 'bg-success text-white',
                                    'cancelled' => 'bg-danger text-white'
                                ];
                            @endphp
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td><span class="fw-bold" style="color: var(--gray-600);">#{{ $order->id }}</span></td>
                                    <td>
                                        <div class="fw-semibold">{{ $order->customer?->user?->name ?? 'Guest User' }}</div>
                                        <small class="text-muted">{{ $order->customer?->user?->phone ?? 'No phone' }}</small>
                                    </td>
                                    <td class="fw-bold text-dark">${{ number_format($order->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge-status {{ $statusColors[$order->order_status] ?? 'bg-secondary text-white' }}">
                                            {{ ucfirst($order->order_status) }}
                                        </span>
                                    </td>
                                    <td class="d-none-mobile"><span class="text-muted" style="font-size:0.8rem;">{{ $order->created_at->format('d/m/Y') }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('messages.no_orders_found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Best Sellers --}}
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-trophy text-warning fs-5"></i> {{ __('messages.best_sellers') }}</span>
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-primary">{{ __('messages.catalog') }}</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr><th>{{ __('messages.rank') }}</th><th>{{ __('messages.product') }}</th><th class="text-end">{{ __('messages.qty_sold') }}</th></tr>
                        </thead>
                        <tbody>
                            @forelse($bestSellers as $i => $item)
                                <tr>
                                    <td>
                                        <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center fw-bold"
                                              style="width:24px; height:24px; background: {{ $i == 0 ? '#fef3c7' : ($i == 1 ? '#f1f5f9' : '#fafaf9') }}; color: {{ $i == 0 ? '#b45309' : ($i == 1 ? '#475569' : '#78716c') }};">
                                            {{ $i + 1 }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $item->product_name }}</div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill fw-bold px-3 py-1">{{ $item->total_qty }} units</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('messages.no_sales_found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Stock Movements & Low Stock Alerts --}}
<div class="row g-4 mb-4">
    {{-- Low Stock Alerts (Takes priority if products are low) --}}
    <div class="col-lg-7">
        <div class="card card-custom border-danger h-100">
            <div class="card-header text-danger fw-bold" style="background-color: #fef2f2; border-bottom: 1px solid #fecaca;">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle-fill fs-5"></i> {{ __('messages.low_stock_alert') }} ({{ $lowStockCount }} {{ __('messages.items') }})</span>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-sm btn-outline-danger">{{ __('messages.inventory') }}</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                    <table class="table table-custom">
                        <thead>
                            <tr><th>{{ __('messages.product') }}</th><th>{{ __('messages.in_stock') }}</th><th>{{ __('messages.limit') }}</th><th>{{ __('messages.status') }}</th><th class="text-end">{{ __('messages.actions') }}</th></tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockProducts as $inv)
                                <tr class="table-danger bg-opacity-10">
                                    <td class="fw-semibold">{{ $inv->product?->product_name ?? 'N/A' }}</td>
                                    <td><span class="badge bg-danger rounded-pill px-2.5">{{ $inv->qty_in_stock }}</span></td>
                                    <td><span class="text-muted fs-xs">{{ $inv->reorder_level }}</span></td>
                                    <td><span class="badge-status bg-danger text-white">{{ __('messages.critical') }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.inventory.edit', $inv->id) }}" class="btn btn-sm btn-warning py-1 px-2.5" title="Quick Stock Update"><i class="bi bi-plus-circle"></i> {{ __('messages.restock') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-success fw-medium">
                                        <i class="bi bi-check-circle-fill me-1"></i> {{ __('messages.well_stocked') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Stock Movements --}}
    <div class="col-lg-5">
        <div class="card card-custom h-100">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-arrow-left-right text-muted fs-5"></i> {{ __('messages.recent_stock_movements') }}</span>
                <a href="{{ route('admin.stock_movements.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.history') }}</a>
            </div>
            <div class="card-body p-0" style="max-height: 290px; overflow-y: auto;">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr><th>{{ __('messages.product') }}</th><th>{{ __('messages.type') }}</th><th>{{ __('messages.quantity') }}</th></tr>
                        </thead>
                        <tbody>
                            @forelse($recentStockMovements as $m)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-truncate" style="max-width: 160px;" title="{{ $m->product?->product_name ?? '' }}">{{ $m->product?->product_name ?? 'N/A' }}</div>
                                        <small class="text-muted" style="font-size:0.75rem;">by {{ $m->user?->name ?? 'System' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge-status {{ $m->type == 'stock_in' ? 'bg-success text-white' : ($m->type == 'stock_out' ? 'bg-danger text-white' : 'bg-warning text-white') }}">
                                            {{ $m->type == 'stock_in' ? 'In' : 'Out' }}
                                        </span>
                                    </td>
                                    <td class="fw-bold {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('messages.no_movements_found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const monthly = @json($monthlySales);
const sales = document.getElementById('salesChart');
Chart.defaults.font.family='DM Sans, Khmer, sans-serif';
if (sales) {
    new Chart(sales, {
        type: 'bar',
        data: {
            labels: monthly.map(m=>new Date(2024,m.month-1).toLocaleDateString(document.documentElement.lang,{month:'short'})),
            datasets: [{label: 'Revenue ($)',data: monthly.map(m=>m.total),backgroundColor:'#24734f',borderRadius:5,maxBarThickness:48}]
        },
        options: {maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}
    });
}
const distribution = document.getElementById('statusChart');
if (distribution) {
    new Chart(distribution, {
        type:'doughnut',
        data:{labels:['Delivered','Processing','Shipped','Cancelled','Pending'],
            datasets:[{data:[{{ $deliveredOrders }},{{ $processingOrders }},{{ $shippedOrders }},{{ $cancelledOrders }},{{ $pendingOrders }}],
                backgroundColor:['#105539','#9fb963','#669b94','#c85537','#e7b040']}]},
        options:{maintainAspectRatio:false,plugins:{legend:{display:false}}}
    });
}
</script>
@endsection
