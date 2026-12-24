<?php

namespace Tests\Unit;

use App\Models\Coupon;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CouponTest extends TestCase
{
    private function coupon(): Coupon
    {
        $this->travelTo(Carbon::parse('2026-04-12 18:30'));

        return new Coupon([
            'status' => 'active',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-12',
            'usage_limit' => 2,
            'used_count' => 1,
        ]);
    }

    public function test_discount_remains_available_through_the_final_day(): void
    {
        $coupon = $this->coupon();
        $this->assertTrue($coupon->isValid());
        $this->travelTo(Carbon::parse('2026-04-13 00:00'));
        $this->assertFalse($coupon->isValid());
    }

    public function test_checkout_cannot_apply_an_exhausted_coupon(): void
    {
        $coupon = $this->coupon();
        $coupon->used_count = 2;
        $this->assertFalse($coupon->isValid());
        $coupon->usage_limit = null;
        $this->assertTrue($coupon->isValid());
    }

    public function test_inactive_and_future_discounts_are_unavailable(): void
    {
        $coupon = $this->coupon();
        $coupon->status = 'inactive';
        $this->assertFalse($coupon->isValid());
        $coupon->status = 'active';
        $this->travelTo(Carbon::parse('2026-03-31 23:59'));
        $this->assertFalse($coupon->isValid());
    }
}
