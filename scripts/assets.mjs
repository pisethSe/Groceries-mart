import { cpSync, mkdirSync } from "node:fs";

const dest = "public/vendor/";
mkdirSync(dest, { recursive: true });
for (const [from, to] of Object.entries({
  "bootstrap/dist/css/bootstrap.min.css": "bootstrap.min.css",
  "bootstrap/dist/js/bootstrap.bundle.min.js": "bootstrap.bundle.min.js",
  "bootstrap-icons/font/bootstrap-icons.min.css": "bootstrap-icons.min.css",
  "bootstrap-icons/font/fonts": "fonts",
  "chart.js/dist/chart.umd.js": "chart.js",
  "alpinejs/dist/cdn.min.js": "alpine.js",
  "leaflet/dist/leaflet.css": "leaflet.css",
  "leaflet/dist/leaflet.js": "leaflet.js",
  "leaflet/dist/images": "images",
  "sweetalert2/dist/sweetalert2.min.css": "sweetalert2.min.css",
  "sweetalert2/dist/sweetalert2.all.min.js": "sweetalert2.js",
  "@fontsource-variable/dm-sans/files/dm-sans-latin-wght-normal.woff2":
    "sans.woff2",
  "@fontsource-variable/fraunces/files/fraunces-latin-wght-normal.woff2":
    "display.woff2",
  "@fontsource-variable/noto-sans-khmer/files/noto-sans-khmer-khmer-wght-normal.woff2":
    "khmer.woff2",
}))
  cpSync("node_modules/" + from, dest + to, { recursive: true });
