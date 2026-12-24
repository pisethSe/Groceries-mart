import { expect, test, type Page } from "@playwright/test";

// These tests write to the disposable database created by pnpm test:e2e.
test.beforeEach(() => {
  if (process.env.MARKET_E2E !== "1")
    throw new Error("Run pnpm test:e2e for isolated account tests.");
});

async function signIn(page: Page, role: "customer" | "admin") {
  await page.getByLabel("Email").fill(role + "@groceries-mart.test");
  await page
    .getByLabel("Password", { exact: true })
    .fill(process.env.DEMO_PASSWORD!);
  await page.getByRole("button", { name: "Sign in", exact: true }).click();
}

test("guest cart carries through sign-in, payment options and order confirmation", async ({
  page,
}) => {
  await page.goto("/");
  await page.getByLabel("Add Atlantic Salmon", { exact: true }).click();
  await page.getByRole("link", { name: "Cart (1)" }).click();
  await page.getByRole("link", { name: "Sign in to check out" }).click();
  await signIn(page, "customer");
  await expect(page).toHaveURL(/\/checkout$/);
  await page.getByLabel("Delivery address").fill("14 Test Street, Phnom Penh");
  const method = page.getByLabel("Payment method");
  await method.selectOption("Wing");
  await expect(page.locator(".transfer-fields")).toHaveCSS(
    "animation-name",
    "market-enter",
  );
  await expect(page.getByLabel("Transfer reference")).toBeVisible();
  await method.selectOption("COD");
  await expect(page.getByLabel("Transfer reference")).toHaveCount(0);
  await expect(page.locator(".summary strong")).toContainText("$10.00");
  await page.getByRole("button", { name: "Place order" }).click();
  await expect(page).toHaveURL(/\/my-orders\/\d+$/);
  await expect(page.locator("main")).toContainText("Atlantic Salmon");
  await expect(page.locator("main")).toContainText("$10.00");
  await page.goto("/cart");
  await expect(page.getByText("Your cart is empty")).toBeVisible();
});

test("the account motion preference also applies to the Next.js store", async ({
  page,
}) => {
  await page.goto("/login");
  await signIn(page, "customer");
  await expect(page).toHaveURL(/\/$/);
  await page.goto("/settings");
  await page.locator('[data-bs-target="#accessibility"]').click();
  await page.getByLabel("Reduce animations").check();
  await page.locator("#accessibility button[type=submit]").click();
  await expect(page.locator("html")).toHaveAttribute("data-reduced", "true");
  await expect(page.locator("main > .alert")).toHaveCSS(
    "animation-name",
    "none",
  );
  await page.goto("/");
  await expect(
    page.getByLabel("Add Strawberries", { exact: true }),
  ).toBeEnabled();
  await page.getByLabel("Next picks").click();
  const shelf = page.locator(".shelf").first();
  await expect(shelf).toHaveAttribute("data-direction", "next");
  await expect(shelf).toHaveCSS("animation-name", "none");
  await expect(page.locator(".harvest")).toHaveCSS("transition-duration", "0s");
});

test("the mobile staff menu slides in, dismisses and respects reduced motion", async ({
  page,
}) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto("/login");
  await signIn(page, "admin");
  await expect(page).toHaveURL(/\/admin\/dashboard$/);
  const menu = page.locator("#sidebar");
  const toggle = page.getByLabel("Toggle navigation");
  await expect(menu).toBeHidden();
  await toggle.click();
  await expect(menu).toBeVisible();
  await expect(menu).toHaveCSS("transition-property", /transform/);
  await expect(menu).toHaveCSS("transform", "none");
  await page.locator("#sidebarOverlay").click({ position: { x: 340, y: 400 } });
  await expect(menu).toBeHidden();
  await page.emulateMedia({ reducedMotion: "reduce" });
  await toggle.click();
  await expect(menu).toHaveCSS("transition-duration", "0s");
  await expect(menu).toBeVisible();
});
