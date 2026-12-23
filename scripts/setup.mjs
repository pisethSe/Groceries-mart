import { existsSync, copyFileSync, closeSync, openSync } from "node:fs";
import { execFileSync } from "node:child_process";
import "./assets.mjs";
process.chdir("backend");
function artisan(...args) {
  execFileSync("php", ["artisan", ...args], { stdio: "inherit" });
}
execFileSync("composer", ["install", "--no-interaction"], { stdio: "inherit" });
if (!existsSync(".env")) {
  copyFileSync(".env.example", ".env");
  artisan("key:generate");
}
const db = "database/database.sqlite";
const first = !existsSync(db);
if (first) closeSync(openSync(db, "wx"));
artisan("migrate", ...(first ? ["--seed"] : []));
if (!existsSync("public/storage")) artisan("storage:link");
