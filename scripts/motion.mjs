import { chromium } from "@playwright/test";
import assert from "node:assert/strict";

const browser = await chromium.launch({
  executablePath: process.env.CHROMIUM_PATH,
});
const url = process.env.MARKET_URL ?? "http://localhost:3000";

// Sample only the active animation. Network time and waits between clicks
// are outside the frame budget. The storefront itself has no JS render loop.
async function sample(page, button, target, eventName) {
  await page.evaluate(
    ({ target, eventName }) => {
      window.sample = new Promise((resolve) => {
        function start(event) {
          if (!event.target.matches(target)) return;
          document.removeEventListener(eventName, start);
          const animation = event.target.getAnimations()[0];
          const intervals = [];
          let last = document.timeline.currentTime;
          function tick(now) {
            if (now > last) intervals.push(now - last);
            last = now;
            if (animation.playState === "running") requestAnimationFrame(tick);
            else resolve(intervals);
          }
          requestAnimationFrame(tick);
        }
        document.addEventListener(eventName, start);
      });
    },
    { target, eventName },
  );
  await button.click();
  return page.evaluate(() =>
    Promise.race([
      window.sample,
      new Promise((_, reject) =>
        setTimeout(() => reject(new Error("Motion did not finish")), 5000),
      ),
    ]),
  );
}

function report(name, samples) {
  const sorted = samples.flat().sort((a, b) => a - b);
  assert.ok(
    samples.every((frames) => frames.length > 1),
    "Missing animation frames",
  );
  const average = sorted.reduce((sum, value) => sum + value, 0) / sorted.length;
  const p95 = sorted[Math.ceil(sorted.length * 0.95) - 1];
  console.log(
    `${name} · ${sorted.length} intervals · ${(1000 / average).toFixed(1)} fps · p95 ${p95.toFixed(1)} ms`,
  );
  // Browser frame timestamps are quantized. Allow a whole millisecond budget.
  assert.ok(
    p95 <= Math.ceil(1000 / 60),
    name + " missed the 60 Hz frame budget",
  );
}

try {
  for (const width of [1280, 390]) {
    const page = await browser.newPage({
      baseURL: url,
      viewport: { width, height: 900 },
      reducedMotion: "no-preference",
    });
    await page.goto("/");
    await page.locator("html[data-reduced=false]").waitFor();
    await page.locator(".shelf").first().scrollIntoViewIfNeeded();
    const shelf = [];
    for (const direction of ["Next", "Previous", "Next", "Previous"]) {
      shelf.push(
        await sample(
          page,
          page.getByLabel(direction + " picks"),
          ".shelf[data-direction]",
          "animationstart",
        ),
      );
    }
    report(`${width}px shelf`, shelf);
    await page.getByLabel("Add Strawberries", { exact: true }).click();
    await page.getByRole("link", { name: "Cart (1)" }).click();
    await page.locator(".delivery-progress").scrollIntoViewIfNeeded();
    const meter = [];
    for (let index = 0; index < 4; index++) {
      meter.push(
        await sample(
          page,
          page.getByLabel("Add one Strawberries"),
          ".delivery-progress span",
          "transitionstart",
        ),
      );
    }
    report(`${width}px delivery`, meter);
    await page.close();
  }
} finally {
  await browser.close();
}
