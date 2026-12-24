import { defineConfig } from "@playwright/test";

const isolated = process.env.MARKET_E2E === "1";
export default defineConfig({
  testDir: "browser-tests",
  testIgnore: isolated ? [] : ["**/checkout.spec.ts"],
  workers: 1,
  timeout: 45000,
  webServer: isolated
    ? [
        {
          command:
            "php backend/artisan serve --no-reload --host=127.0.0.1 --port=8101 --tries=1",
          url: "http://127.0.0.1:8101/up",
        },
        {
          command: "next dev -H 127.0.0.1 -p 3100",
          url: "http://127.0.0.1:3100",
          timeout: 120000,
        },
      ]
    : undefined,
  use: {
    baseURL: isolated
      ? "http://127.0.0.1:3100"
      : (process.env.MARKET_URL ?? "http://localhost:3000"),
    launchOptions: { executablePath: process.env.CHROMIUM_PATH },
  },
});
