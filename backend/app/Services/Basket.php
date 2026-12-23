<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Basket
{
    public function quantities(?Customer $customer): array
    {
        if (! $customer) {
            return session('basket', []);
        }

        return $customer->cart?->items()->pluck('quantity', 'product_id')->all() ?? [];
    }

    public function set(?Customer $customer, int $id, int $quantity): void
    {
        if (! $quantity) {
            if ($customer) {
                $customer->cart?->items()->where('product_id', $id)->delete();
            } else {
                session()->forget("basket.$id");
            }

            return;
        }
        $product = Product::active()->with('inventory')->findOrFail($id);
        if ($quantity > ($product->inventory?->qty_in_stock ?? 0)) {
            throw ValidationException::withMessages(['quantity' => "Not enough stock for {$product->product_name}."]);
        }
        if (! $customer) {
            session(["basket.$id" => $quantity]);

            return;
        }
        $cart = $customer->cart()->firstOrCreate();
        $cart->items()->updateOrCreate(['product_id' => $id], [
            'quantity' => $quantity, 'unit_price' => $product->price,
            'subtotal' => round($quantity * $product->price, 2),
        ]);
        $customer->setRelation('cart', $cart);
    }

    public function importGuest(Customer $customer): void
    {
        if (! session('basket') && ! session('saved')) {
            return;
        }
        DB::transaction(function () use ($customer) {
            $existing = $this->quantities($customer);
            $guest = session('basket', []);
            foreach (Product::active()->with('inventory')->findMany(array_keys($guest)) as $product) {
                $stock = $product->inventory?->qty_in_stock ?? 0;
                if ($stock > 0) {
                    $this->set($customer, $product->id, min($stock, $guest[$product->id] + ($existing[$product->id] ?? 0)));
                }
            }
            foreach (Product::active()->findMany(session('saved', [])) as $product) {
                $customer->wishlists()->firstOrCreate(['product_id' => $product->id]);
            }
        });
        session()->forget(['basket', 'saved']);
    }

    public function totals(array $quantities, ?string $code): array
    {
        $products = Product::active()->findMany(array_keys($quantities));
        $subtotal = round($products->sum(fn ($p) => $quantities[$p->id] * $p->price), 2);
        $threshold = (float) Setting::getValue('free_delivery_min_order', 20);
        $delivery = ! $subtotal || $subtotal >= $threshold ? 0 : (float) Setting::getValue('delivery_fee', 2);
        $discount = 0;
        $coupon = $code ? Coupon::active()->where('code', strtoupper(trim($code)))->first() : null;
        if ($coupon && $coupon->isValid() && $subtotal >= $coupon->min_order_amount) {
            $basis = match ($coupon->applies_to) {
                'delivery' => $delivery,
                'category','product' => $products->filter(fn ($p) => ($coupon->applies_to === 'category' ? $p->category_id : $p->id) == $coupon->applies_to_id
                )->sum(fn ($p) => $quantities[$p->id] * $p->price),
                default => $subtotal,
            };
            $discount = round(min($basis, $coupon->max_discount ?? INF, $coupon->discount_type === 'percentage'
                ? $basis * $coupon->discount_value / 100 : (float) $coupon->discount_value), 2);
        }
        $total = round($subtotal + $delivery - $discount, 2);

        return compact('subtotal', 'delivery', 'discount', 'total', 'threshold') + [
            'coupon' => $discount > 0 ? $coupon->code : null,
            'coupon_id' => $discount > 0 ? $coupon->id : null,
        ];
    }
}
