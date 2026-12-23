import type { NextConfig } from "next";

const api = process.env.LARAVEL_URL ?? "http://127.0.0.1:8099";
const laravelRoutes = [
  "api",
  "admin",
  "delivery",
  "dashboard",
  "notifications",
  "settings",
  "profile",
  "addresses",
  "my-orders",
  "lang",
  "forgot-password",
  "reset-password",
  "verify-email",
  "email",
  "confirm-password",
  "password",
  "auth",
  "logout",
  "images",
  "uploads",
  "storage",
  "up",
];
const config: NextConfig = {
  devIndicators: false,
  allowedDevOrigins: [
    "127.0.0.1",
    ...(process.env.CODEX_PREVIEW_HOST ? [process.env.CODEX_PREVIEW_HOST] : []),
  ],
  agentRules: false,
  experimental: { agentUpgrade: false },
  poweredByHeader: false,
  async rewrites() {
    return {
      beforeFiles: laravelRoutes.map((route) => ({
        source: "/" + route + "/:path*",
        destination: api + "/" + route + "/:path*",
      })),
      afterFiles: [],
      fallback: [],
    };
  },
};
export default config;
