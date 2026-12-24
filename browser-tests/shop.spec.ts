import { test, expect } from "@playwright/test";

test("guest cart, discounts, search and saved products", async ({ page }) => {
  await page.goto("/");
  await page.getByLabel("Save Strawberries", { exact: true }).click();
  await expect(page.getByLabel("Unsave Strawberries")).toBeEnabled();
  await page.getByLabel("Add Strawberries", { exact: true }).click();
  const add = page.getByLabel("Add one Strawberries");
  for (let i = 0; i < 4; i++) await add.click();
  await expect(page.getByRole("link", { name: "Cart (5)" })).toBeVisible();
  await page.getByRole("link", { name: "Cart (5)" }).click();
  await page.getByLabel("Coupon code").fill("MARKET10");
  await page.getByRole("button", { name: "Apply" }).click();
  await expect(page.locator(".summary")).toContainText("$17.75");
  await page.getByRole("link", { name: "Saved items (1)" }).click();
  await expect(page.locator(".product")).toHaveCount(1);
  await page.getByRole("searchbox").fill("avocado");
  await page.getByRole("searchbox").press("Enter");
  await expect(page.locator(".product h3")).toHaveText("Avocados");
  await page.locator(".product a").click();
  await expect(page.getByRole("heading", { name: "Avocados" })).toBeVisible();
  await page.getByLabel("Add Avocados", { exact: true }).click();
  await expect(page.getByRole("link", { name: "Cart (6)" })).toBeVisible();
  await expect(page.locator(".detail .stepper")).toBeVisible();
});

test("category and language switches work from mobile", async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 812 });
  await page.goto("/");
  await expect(
    page.getByLabel("Add Strawberries", { exact: true }),
  ).toBeEnabled();
  await page.getByRole("link", { name: "Fruits", exact: true }).click();
  await expect(page.locator("h1")).toHaveText("Fruits");
  await page.getByRole("button", { name: "ភាសាខ្មែរ" }).click();
  await expect(page.locator("h1")).toHaveText("ផ្លែឈើស្រស់");
  await expect(page.locator("html")).toHaveAttribute("lang", "km");
});

test("market fits narrow and wide screens", async ({ page }) => {
  await page.goto("/");
  await expect(page.locator(".product .add").first()).toBeEnabled();
  for (const width of [320, 375, 768, 1280, 1920]) {
    await page.setViewportSize({ width, height: 900 });
    expect(
      await page.evaluate(() => document.documentElement.scrollWidth),
    ).toBe(width);
  }
});
