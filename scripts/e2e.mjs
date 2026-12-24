import { randomUUID } from "node:crypto";
import { execFileSync } from "node:child_process";
import { mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

// Keep writes (including completed orders) separate from the running store.
const dir = mkdtempSync(join(tmpdir(), "groceries-mart-"));
const env = {
  ...process.env,
  APP_ENV: "testing",
  APP_URL: "http://127.0.0.1:3100",
  LARAVEL_URL: "http://127.0.0.1:8101",
  DB_CONNECTION: "sqlite",
  DB_DATABASE: join(dir, "shop.sqlite"),
  DB_URL: "",
  APP_CONFIG_CACHE: join(dir, "config.php"),
  DEMO_PASSWORD: randomUUID(),
  MAIL_MAILER: "array",
  BCRYPT_ROUNDS: "4",
  MARKET_E2E: "1",
};
try {
  writeFileSync(env.DB_DATABASE, "");
  const options = { env, stdio: "inherit" };
  execFileSync(
    "php",
    ["backend/artisan", "migrate", "--seed", "--quiet"],
    options,
  );
  execFileSync("playwright", ["test", ...process.argv.slice(2)], options);
} catch (error) {
  process.exitCode = error.status || 1;
  if (!error.status) console.error(error);
} finally {
  rmSync(dir, { recursive: true, force: true });
}
