import { expect, test } from "@playwright/test";

test("shelves move in the selected direction and menus close on Escape", async ({
  page,
}) => {
  await page.goto("/");
  await expect(page.locator("html")).toHaveAttribute("data-reduced", "false");
  await page.getByRole("button", { name: "Account menu" }).click();
  await expect(page.locator(".account-menu")).toHaveCSS(
    "animation-name",
    "market-enter",
  );
  await page.keyboard.press("Escape");
  await expect(page.locator(".account-menu")).toHaveCount(0);

  const picks = page.locator(".shelf").first();
  const first = picks.locator("h3").first();
  await expect(first).toHaveText("Strawberries");
  await page.getByLabel("Next picks").click();
  await expect(first).not.toHaveText("Strawberries");
  await expect(picks).toHaveCSS("animation-name", "market-enter");
  await expect(picks).toHaveCSS("--enter-x", "14px");
  const photos = picks.locator(".product-photo img");
  await expect(photos).toHaveCount(6);
  await expect
    .poll(() =>
      photos.evaluateAll((images) =>
        images.every(
          (image) =>
            image instanceof HTMLImageElement &&
            image.complete &&
            image.naturalWidth > 0,
        ),
      ),
    )
    .toBe(true);
  await page.getByLabel("Previous picks").click();
  await expect(first).toHaveText("Strawberries");
  await expect(picks).toHaveCSS("--enter-x", "-14px");
  await expect(page.getByLabel("Previous picks")).toBeDisabled();
});

test("mobile add and remove leave the shelf still and update the right badge", async ({
  page,
}) => {
  await page.setViewportSize({ width: 360, height: 800 });
  await page.goto("/");
  const card = page.locator(".product").first();
  const add = card.getByLabel("Add Strawberries", { exact: true });
  await expect(add).toBeEnabled();
  await add.scrollIntoViewIfNeeded();
  await page.evaluate(() => document.fonts.ready);
  const height = () => card.evaluate((el) => el.getBoundingClientRect().height);
  const before = await height();
  await add.click();
  await expect(page.locator(".cartbtn b")).toHaveText("1");
  await expect(page.locator(".cartbtn b")).toHaveCSS(
    "animation-name",
    "market-confirm",
  );
  await expect(card.locator(".stepper")).toBeVisible();
  expect(await height()).toBe(before);
  await card.getByLabel("Add one Strawberries").click();
  await expect(card.locator("[aria-live]")).toHaveText("2");
  await card.getByLabel("Remove one Strawberries").click();
  await expect(card.locator("[aria-live]")).toHaveText("1");
  await card.getByLabel("Remove one Strawberries").click();
  await expect(add).toBeEnabled();
  await expect(page.locator(".cartbtn b")).toHaveText("0");
  expect(await height()).toBe(before);
  await card.getByLabel("Save Strawberries", { exact: true }).click();
  await expect(page.locator(".saved-count")).toHaveText("1");
  await expect(card.locator(".heart svg")).toHaveCSS(
    "animation-name",
    "market-confirm",
  );
});

test("delivery progress follows confirmed subtotal and reverses below the threshold", async ({
  page,
}) => {
  await page.goto("/");
  await page.getByLabel("Add Atlantic Salmon", { exact: true }).click();
  await page.getByRole("link", { name: "Cart (1)" }).click();
  const bar = page.locator(".delivery-progress span");
  const progress = () =>
    bar.evaluate((el) => new DOMMatrix(getComputedStyle(el).transform).a);
  await expect(bar).toHaveCSS("transition-property", "transform");
  await expect.poll(progress).toBeCloseTo(0.4);
  await page.getByLabel("Add one Atlantic Salmon").click();
  await expect.poll(progress).toBeCloseTo(0.8);
  await page.getByLabel("Add one Atlantic Salmon").click();
  await expect.poll(progress).toBe(1);
  await expect(page.locator(".delivery-progress")).toContainText(
    "Free delivery unlocked",
  );
  await expect(page.locator(".summary strong")).toContainText("$24.00");
  await page.getByLabel("Remove one Atlantic Salmon").click();
  await expect.poll(progress).toBeCloseTo(0.8);
  await expect(page.locator(".delivery-progress")).toContainText("Add $4.00");
  await expect(page.locator(".summary strong")).toContainText("$18.00");
});

test("system reduced motion removes transitions while controls keep working", async ({
  page,
}) => {
  await page.emulateMedia({ reducedMotion: "reduce" });
  await page.goto("/");
  await expect(page.locator("html")).toHaveAttribute("data-reduced", "false");
  await page.getByLabel("Next picks").click();
  await expect(page.locator(".shelf").first()).toHaveAttribute(
    "data-direction",
    "next",
  );
  await expect(page.locator(".shelf").first()).toHaveCSS(
    "animation-name",
    "none",
  );
  await page.getByLabel("Previous picks").click();
  await page.getByLabel("Add Strawberries", { exact: true }).click();
  await expect(page.locator(".cartbtn b")).toHaveText("1");
  await expect(page.locator(".cartbtn b")).toHaveCSS("animation-name", "none");
  await page.getByRole("link", { name: "Cart (1)" }).click();
  await expect(page.locator(".delivery-progress span")).toHaveCSS(
    "transition-duration",
    "0s",
  );
  await expect(page.locator(".summary")).toHaveCSS("animation-name", "none");
});
