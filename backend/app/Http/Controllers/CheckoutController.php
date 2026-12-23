<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Delivery;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\PaymentVerification;
use App\Models\Setting;
use App\Services\Basket;
use App\Services\NotificationService;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(Request $request, Basket $basket)
    {
        $request->validate([
            'delivery_address' => 'nullable|string|max:1000',
            'saved_address_id' => ['nullable', Rule::exists('addresses', 'id')->where('user_id', Auth::id())],
            'payment_method' => ['required', Rule::in(Setting::paymentMethods())],
            'note' => 'nullable|string|max:500',
            'checkout_latitude' => 'nullable|numeric|between:-90,90',
            'checkout_longitude' => 'nullable|numeric|between:-180,180',
            'slip_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'transaction_ref' => 'nullable|required_unless:payment_method,COD|string|max:100',
            'expected_total' => 'nullable|numeric|min:0',
        ]);

        $customer = Auth::user()->customer;
        if (! $customer) {
            return redirect()->route('home')->with('error', 'Only customers can place orders.');
        }

        $deliveryAddress = $request->delivery_address;
        $orderLat = null;
        $orderLng = null;
        $orderAddressId = null;

        if ($request->filled('saved_address_id')) {
            $savedAddr = Address::where('id', $request->saved_address_id)
                ->where('user_id', Auth::id())
                ->first();
            if ($savedAddr) {
                $deliveryAddress = $savedAddr->full_address;
                $orderLat = $savedAddr->latitude;
                $orderLng = $savedAddr->longitude;
                $orderAddressId = $savedAddr->id;
                if (! $request->note && $savedAddr->delivery_note) {
                    $request->merge(['note' => $savedAddr->delivery_note]);
                }
            }
        } else {
            if ($request->filled('checkout_latitude') && $request->filled('checkout_longitude')) {
                $orderLat = (float) $request->checkout_latitude;
                $orderLng = (float) $request->checkout_longitude;
            }
        }

        if (empty($deliveryAddress)) {
            return back()->with('error', 'Please provide a delivery address!');
        }

        return DB::transaction(function () use ($basket, $customer, $request, $deliveryAddress, $orderLat, $orderLng, $orderAddressId) {
            $cart = Cart::where('customer_id', $customer->id)->with('items.product.inventory')->first();
            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            foreach ($cart->items as $item) {
                $product = $item->product;
                if (! $product || $product->status !== 'active' || ($product->inventory?->qty_in_stock ?? 0) < $item->quantity) {
                    throw ValidationException::withMessages(['cart' => 'Stock has changed. Please review your cart.']);
                }
                $item->unit_price = $product->price;
                $item->subtotal = round($item->quantity * $product->price, 2);
            }
            $totals = $basket->totals($cart->items->pluck('quantity', 'product_id')->all(), session('coupon_code'));
            if (session('coupon_code') && ! $totals['coupon']) {
                session()->forget('coupon_code');
                throw ValidationException::withMessages(['cart' => 'The coupon no longer applies. Review your total.']);
            }
            if ($request->filled('expected_total') && abs($totals['total'] - (float) $request->expected_total) > 0.001) {
                throw ValidationException::withMessages(['cart' => 'Prices changed. Refresh the cart and review the new total.']);
            }
            if ($totals['coupon_id']) {
                Coupon::findOrFail($totals['coupon_id'])->increment('used_count');
            }
            $totalAmount = $totals['total'];

            $order = Order::create([
                'customer_id' => $customer->id,
                'order_date' => now(),
                'total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'payment_status' => $request->payment_method === 'COD' ? 'unpaid' : 'pending',
                'order_status' => 'pending',
                'delivery_address' => $deliveryAddress,
                'latitude' => $orderLat,
                'longitude' => $orderLng,
                'address_id' => $orderAddressId,
                'note' => $request->note,
                'coupon_id' => $totals['coupon_id'],
                'discount_amount' => $totals['discount'],
            ]);

            foreach ($cart->items as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)
                    ->first();

                if (! $inventory) {
                    throw new \Exception("Inventory not found for product ID {$item->product_id}.");
                }

                OrderDetail::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                ]);

                $inventory->qty_in_stock -= $item->quantity;
                $inventory->last_updated = now();
                $inventory->save();

                StockMovementService::stockOut(
                    $item->product_id,
                    $item->quantity,
                    'order',
                    $order->id
                );
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'payment_status' => $request->payment_method === 'COD' ? 'unpaid' : 'pending',
                'payment_date' => $request->payment_method === 'COD' ? null : now(),
            ]);

            if ($request->payment_method !== 'COD') {
                $slipData = null;
                if ($request->hasFile('slip_image')) {
                    $file = $request->file('slip_image');
                    $mimeType = $file->getMimeType();
                    $base64 = base64_encode(file_get_contents($file->getRealPath()));
                    $slipData = 'data:'.$mimeType.';base64,'.$base64;
                }

                PaymentVerification::create([
                    'payment_id' => $payment->id,
                    'slip_image' => $slipData,
                    'transaction_ref' => $request->transaction_ref,
                    'status' => 'pending',
                ]);
            }

            Delivery::create([
                'order_id' => $order->id,
                'delivery_status' => 'assigned',
                'tracking_no' => 'TRK-'.strtoupper(uniqid()),
            ]);

            $cart->items()->delete();
            session()->forget('coupon_code');

            NotificationService::notifyAdmins(
                'New Order #'.$order->id,
                "A new order of \${$totalAmount} has been placed by ".($customer->user?->name ?? 'Unknown').'.',
                'new_order',
                $order->id
            );

            return redirect()->route('customer.orders.show', $order->id)
                ->with('success', 'Order placed successfully!');
        });
    }
}
