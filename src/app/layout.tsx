import "./globals.css";
import type { Metadata } from "next";
import { cookies } from "next/headers";
export const metadata: Metadata = {
  title: "Groceries-mart | Phnom Penh",
  description:
    "Shop fresh produce and pantry staples for delivery in Phnom Penh.",
};
export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const lang =
    (await cookies()).get("market-language")?.value === "km" ? "km" : "en";
  return (
    <html lang={lang}>
      <body>{children}</body>
    </html>
  );
}
