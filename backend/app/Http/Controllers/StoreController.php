<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Basket;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    public function __construct(private Basket $basket) {}

    public function catalog()
    {
        $categories = Category::where('status', 'active')->get(['id', 'category_name']);
        $products = Product::active()
            ->with(['inventory', 'reviews' => fn ($q) => $q->where('is_approved', true)->latest()])
            ->orderBy('id')->get()->map(fn ($product) => [
                'id' => $product->id, 'name' => $product->product_name,
                'description' => $product->description, 'brand' => $product->brand,
                'price' => $product->price, 'unit' => $product->unit,
                'category' => $product->category_id, 'stock' => $product->inventory?->qty_in_stock ?? 0,
                'image' => str_starts_with($product->image ?? '', 'http') ? $product->image : parse_url($product->image_url, PHP_URL_PATH),
                'reviews' => $product->reviews->map->only(['rating', 'review_text']),
            ]);

        return response()->json([
            'categories' => $categories->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->category_name,
                'km' => trans()->has('messages.'.$c->category_name, 'km') ? trans('messages.'.$c->category_name, [], 'km') : $c->category_name,
            ]),
            'products' => $products,
            'coupons' => Coupon::active()->get()->filter->isValid()->values()->map->only(['code', 'discount_type', 'discount_value', 'min_order_amount', 'max_discount', 'applies_to']),
            'banners' => Banner::active()->orderBy('sort_order')->get(),
            'threshold' => (float) Setting::getValue('free_delivery_min_order', 20),
            'google' => (bool) config('services.google.client_id') && (bool) config('services.google.client_secret'),
        ]);
    }

    public function session(Request $request)
    {
        $user = $request->user();
        $customer = $user?->customer;
        if ($customer) {
            $this->basket->importGuest($customer);
        }
        $items = $this->basket->quantities($customer);

        $totals = $this->basket->totals($items, session('coupon_code'));
        if (! $totals['coupon']) {
            session()->forget('coupon_code');
        }

        return response()->json([
            'token' => csrf_token(),
            'payments' => Setting::paymentMethods(),
            'preferences' => session('settings', (object) []), 'locale' => app()->getLocale(),
            'user' => $user?->only('name', 'email', 'role'),
            'cart' => (object) $items,
            'totals' => $totals,
            'saved' => $customer ? $customer->wishlists()->pluck('product_id') : session('saved', []),
            'addresses' => $user ? $user->addresses()->orderByDesc('is_default')->get()->map(fn ($a) => ['id' => $a->id, 'label' => $a->label, 'address' => $a->full_address]) : [],
            'flash' => session('error') ?? session('status') ?? session('success'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cart(Request $request)
    {
        $data = $request->validate(['id' => 'required|integer', 'quantity' => 'required|integer|min:0']);
        $this->basket->set($request->user()?->customer, $data['id'], $data['quantity']);

        return $this->session($request);
    }

    public function clear(Request $request)
    {
        $request->user()?->customer?->cart?->items()->delete();
        session()->forget(['basket', 'coupon_code']);

        return $this->session($request);
    }

    public function save(Request $request, int $id)
    {
        Product::active()->findOrFail($id);
        if ($customer = $request->user()?->customer) {
            $item = $customer->wishlists()->where('product_id', $id)->first();
            $item ? $item->delete() : $customer->wishlists()->create(['product_id' => $id]);
        } else {
            $list = session('saved', []);
            session(['saved' => in_array($id, $list) ? array_values(array_diff($list, [$id])) : [...$list, $id]]);
        }

        return $this->session($request);
    }

    public function coupon(Request $request)
    {
        $code = $request->validate(['code' => 'nullable|string|max:100'])['code'] ?? null;
        $items = $this->basket->quantities($request->user()?->customer);
        $totals = $this->basket->totals($items, $code);
        if ($code && ! $totals['coupon']) {
            throw ValidationException::withMessages(['code' => 'This code is invalid or the basket does not meet the offer conditions.']);
        }
        session(['coupon_code' => $totals['coupon']]);

        return $this->session($request);
    }
}
