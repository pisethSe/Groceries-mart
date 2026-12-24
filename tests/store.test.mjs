import assert from "node:assert/strict";
import test from "node:test";
import { cartCount, deliveryProgress, money } from "../src/store/model.ts";

test("the badge shows units, including repeated products", () => {
  assert.equal(cartCount(), 0);
  assert.equal(cartCount({}), 0);
  assert.equal(cartCount({ 4: 2, 10: 5 }), 7);
});

test("delivery progress is proportional, including fractional prices", () => {
  assert.equal(deliveryProgress(0, 20), 0);
  assert.equal(deliveryProgress(3.5, 20), 0.175);
  assert.equal(deliveryProgress(17.5, 20), 0.875);
  assert.ok(deliveryProgress(19.99, 20) < 1);
  assert.equal(money(20 - 19.99), "$0.01");
});

test("progress stays within the track at and past the free delivery threshold", () => {
  assert.equal(deliveryProgress(20, 20), 1);
  assert.equal(deliveryProgress(27.5, 20), 1);
  assert.equal(deliveryProgress(0, 0), 1);
  assert.equal(deliveryProgress(-1, 20), 0);
});
