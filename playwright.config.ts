import { defineConfig } from "@playwright/test";
export default defineConfig({
  testDir: "browser-tests",
  workers: 1,
  timeout: 45000,
  use: {
    baseURL: process.env.MARKET_URL ?? "http://localhost:3000",
    launchOptions: { executablePath: process.env.CHROMIUM_PATH },
  },
});
