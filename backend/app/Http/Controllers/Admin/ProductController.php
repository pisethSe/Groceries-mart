<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category', 'inventory')->latest()->paginate(10);

        $activeCount = Product::active()->count();
        $lowCount = Inventory::whereColumn('qty_in_stock', '<=', 'reorder_level')->where('qty_in_stock', '>', 0)->count();
        $emptyCount = Inventory::where('qty_in_stock', 0)->count();

        return view('admin.products.index', compact('products', 'activeCount', 'lowCount', 'emptyCount'));
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $csv = fopen($request->file('file')->getRealPath(), 'r');
        $rows = [];
        try {
            if (fgetcsv($csv, escape: '') !== ['name', 'category', 'price', 'unit', 'stock']) {
                throw ValidationException::withMessages(['file' => 'Check the column names against the sample CSV.']);
            }
            while (($row = fgetcsv($csv, escape: '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== 5 || count($rows) >= 500) {
                    throw ValidationException::withMessages(['file' => 'Each row needs five columns. The limit is 500 rows.']);
                }
                $rows[] = array_map('trim', $row);
            }
        } finally {
            fclose($csv);
        }
        validator(['rows' => $rows], [
            'rows' => 'required|array|min:1', 'rows.*.0' => 'required|string|max:200|distinct|unique:products,product_name',
            'rows.*.1' => 'required|exists:categories,category_name', 'rows.*.2' => 'required|decimal:0,2|min:0|max:999999',
            'rows.*.3' => 'required|string|max:50', 'rows.*.4' => 'required|integer|min:0|max:999999',
        ])->validate();

        DB::transaction(function () use ($rows) {
            $categories = Category::pluck('id', 'category_name');
            foreach ($rows as [$name, $category, $price, $unit, $stock]) {
                $product = Product::create(['product_name' => $name, 'category_id' => $categories[$category],
                    'price' => $price, 'unit' => $unit, 'status' => 'active']);
                $product->inventory()->create(['qty_in_stock' => $stock, 'reorder_level' => 10, 'last_updated' => now()]);
                StockMovementService::stockIn($product->id, $stock, null, null, 'CSV import');
            }
        });

        return back()->with('success', count($rows).' products imported.');
    }

    public function create()
    {
        $categories = Category::where('status', 'active')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function show($id)
    {
        $product = Product::with('category', 'inventory', 'reviews')->findOrFail($id);

        return view('admin.products.show', compact('product'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'product_name' => 'required|string|max:200',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'brand' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'status' => 'required|in:active,inactive',
            'qty_in_stock' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
        ]);

        $data = [
            'category_id' => $request->input('category_id'),
            'product_name' => $request->input('product_name'),
            'description' => $request->input('description'),
            'price' => $request->input('price'),
            'unit' => $request->input('unit'),
            'brand' => $request->input('brand'),
            'expiry_date' => $request->input('expiry_date'),
            'status' => $request->input('status'),
        ];

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $path = $request->file('image')->store('images/products', 'public');
            if ($path) {
                $data['image'] = $path;
            }
        }

        $product = Product::create($data);

        Inventory::create([
            'product_id' => $product->id,
            'qty_in_stock' => $request->qty_in_stock,
            'reorder_level' => $request->reorder_level,
            'last_updated' => now(),
        ]);

        try {
            StockMovementService::stockIn($product->id, $request->qty_in_stock, null, null, 'Initial stock');
        } catch (\Exception $e) {
            // Stock movement should not block the create
        }

        try {
            ActivityLogger::log('created', $product, "Created product: {$product->product_name}");
        } catch (\Exception $e) {
            // Activity logging should not block the create
        }

        if ($request->qty_in_stock <= $request->reorder_level) {
            try {
                NotificationService::lowStockAlert($product->product_name, $request->qty_in_stock);
            } catch (\Exception $e) {
                // Notification failure should not block the create
            }
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit($id)
    {
        $product = Product::with('inventory')->findOrFail($id);
        $categories = Category::where('status', 'active')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'product_name' => 'required|string|max:200',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'brand' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'status' => 'required|in:active,inactive',
            'qty_in_stock' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
        ]);

        $product = Product::with('inventory')->findOrFail($id);

        $data = [
            'category_id' => $request->input('category_id'),
            'product_name' => $request->input('product_name'),
            'description' => $request->input('description'),
            'price' => $request->input('price'),
            'unit' => $request->input('unit'),
            'brand' => $request->input('brand'),
            'expiry_date' => $request->input('expiry_date'),
            'status' => $request->input('status'),
        ];

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            try {
                if ($product->image && str_starts_with($product->image, 'data:')) {
                    // base64 images don't need file deletion
                } elseif ($product->image && File::exists(storage_path('app/public/'.$product->image))) {
                    File::delete(storage_path('app/public/'.$product->image));
                }
                $path = $request->file('image')->store('images/products', 'public');
                if ($path) {
                    $data['image'] = $path;
                }
            } catch (\Exception $e) {
                // On Vercel, Storage operations fail; keep old image path
            }
        }

        $oldData = $product->toArray();

        $product->update($data);

        if ($product->inventory) {
            $oldStock = $product->inventory->qty_in_stock;
            $product->inventory->update([
                'qty_in_stock' => $request->qty_in_stock,
                'reorder_level' => $request->reorder_level,
                'last_updated' => now(),
            ]);

            if ($request->qty_in_stock != $oldStock) {
                $diff = $request->qty_in_stock - $oldStock;
                try {
                    StockMovementService::adjustment($product->id, $diff, "Stock adjusted from {$oldStock} to {$request->qty_in_stock}");
                } catch (\Exception $e) {
                    // Stock movement should not block the update
                }
            }
        }

        try {
            ActivityLogger::log('updated', $product, "Updated product: {$product->product_name}", $oldData, $product->toArray());
        } catch (\Exception $e) {
            // Activity logging should not block the update
        }

        if ($request->qty_in_stock <= $request->reorder_level) {
            try {
                NotificationService::lowStockAlert($product->product_name, $request->qty_in_stock);
            } catch (\Exception $e) {
                // Notification failure should not block the update
            }
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->orderDetails()->count() > 0) {
            return back()->with('error', 'Cannot delete product with existing orders. Consider deactivating it instead.');
        }

        if ($product->image && ! str_starts_with($product->image, 'data:') && File::exists(storage_path('app/public/'.$product->image))) {
            File::delete(storage_path('app/public/'.$product->image));
        }
        try {
            ActivityLogger::logAction('deleted', 'Product', $product->id, "Deleted product: {$product->product_name}");
        } catch (\Exception $e) {
            // Activity logging should not block the delete
        }
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
