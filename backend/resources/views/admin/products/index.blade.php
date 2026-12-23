@extends('layouts.admin')
@section('title', 'Manage Products')
@section('content')

<div class="page-header">
    <div class="page-header-left">
        <h4><i class="bi bi-box text-success"></i> Product catalog</h4>
        <p></p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#import">
            <i class="bi bi-cloud-upload"></i> Import CSV
        </button>
        <a href="{{ route('admin.products.create') }}" class="btn btn-success btn-sm">
            <i class="bi bi-plus-lg"></i> New product
        </a>
    </div>
</div>

<section class="numbers">
    @foreach(['Total products'=>$products->total(), 'Active items'=>$activeCount, 'Low stock'=>$lowCount, 'Out of stock'=>$emptyCount] as $label=>$count)
    <div><span>{{ $label }}</span><strong>{{ $count }}</strong></div>
    @endforeach
</section>
<div class="modal fade" id="import" tabindex="-1" aria-labelledby="import-title">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="{{ route('admin.products.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h5 id="import-title">Add products from a CSV file</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p>Use existing category names. You can import up to 500 new products at once.</p>
                <a class="text-decoration-underline" href="/sample-products.csv" download>Download a sample CSV</a>
                <label for="import-file" class="form-label d-block mt-3">CSV file (2 MB maximum)</label>
                <input class="form-control" id="import-file" name="file" type="file" accept=".csv" required>
            </div>
            <div class="modal-footer"><button class="btn btn-success">Import products</button></div>
        </form>
    </div>
</div>
<div class="card card-custom">
    <div class="card-header">
        <div class="fw-bold fs-6">Products</div>
        <span class="text-muted small">Showing {{ $products->firstItem() ?? 0 }}-{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} items</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Details</th>
                        <th class="d-none d-md-table-cell">Category</th>
                        <th>Price</th>
                        <th class="d-none d-sm-table-cell">Stock Status</th>
                        <th class="d-none d-md-table-cell">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td><span class="fw-bold" style="color:var(--gray-500);">#{{ $product->id }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ $product->image_url }}" alt="{{ $product->product_name }}"
                                         class="rounded-3 border" style="width: 44px; height: 44px; object-fit: cover;">
                                    <div>
                                        <span class="fw-bold d-block" style="color:var(--gray-900);">{{ $product->product_name }}</span>
                                        <span class="text-muted" style="font-size:0.72rem;">
                                            @if($product->brand) Brand: {{ $product->brand }} @endif
                                            @if($product->unit) ({{ $product->unit }}) @endif
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1 fw-semibold" style="font-size:0.75rem; border-color:rgba(100,116,139,0.15) !important;">
                                    {{ $product->category?->category_name ?? 'Uncategorized' }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold" style="color:var(--gray-900);">${{ number_format($product->price, 2) }}</span>
                                @if($product->unit)
                                    <small class="text-muted">/ {{ $product->unit }}</small>
                                @endif
                            </td>
                            <td class="d-none d-sm-table-cell">
                                @if($product->inventory)
                                    @php
                                        $qty = $product->inventory->qty_in_stock;
                                        $reorder = $product->inventory->reorder_level;
                                        $stockClass = $qty == 0 ? 'bg-danger' : ($qty <= $reorder ? 'bg-warning text-dark' : 'bg-success text-white');
                                    @endphp
                                    <div style="max-width: 110px;">
                                        <span class="badge {{ $stockClass }} py-1 px-2 fw-bold" style="font-size:0.7rem;">{{ $qty }} in stock</span>
                                        <div class="progress mt-1" style="height: 4px; border-radius: 10px;">
                                            @php $pct = min(($qty / max($reorder * 2, 10)) * 100, 100); @endphp
                                            <div class="progress-bar {{ $qty == 0 ? 'bg-danger' : ($qty <= $reorder ? 'bg-warning' : 'bg-success') }}" role="progressbar" style="width: {{ $pct }}%;"></div>
                                        </div>
                                    </div>
                                @else
                                    <span class="badge bg-secondary bg-opacity-15 text-secondary">No Inventory</span>
                                @endif
                            </td>
                            <td class="d-none d-md-table-cell">
                                <span class="badge-status {{ $product->status == 'active' ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                                    <i class="bi bi-circle-fill" style="font-size:0.35rem;"></i> {{ ucfirst($product->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="action-btns justify-content-end">
                                    <a href="{{ route('admin.products.show', $product->id) }}" class="btn-action btn-view" title="View Product">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="btn-action btn-edit" title="Edit Product">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" id="delete-product-{{ $product->id }}" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="button" class="btn-action btn-delete" title="Delete Product"
                                            onclick="confirmDelete('delete-product-{{ $product->id }}')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="bi bi-box d-block"></i>
                                    <h5>No Products Found</h5>
                                    <p>Start by adding your first grocery product.</p>
                                    <a href="{{ route('admin.products.create') }}" class="btn btn-success btn-sm mt-2">
                                        <i class="bi bi-plus-lg me-1"></i> Add Product
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($products->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
