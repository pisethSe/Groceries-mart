import Store from "../../store/store";
import { notFound } from "next/navigation";
import { cookies } from "next/headers";
import type { Catalog } from "../../store/model";

export default async function Page({
  params,
}: {
  params: Promise<{ slug?: string[] }>;
}) {
  const { slug = [] } = await params;
  const path = slug.join("/");
  if (
    !/^(products(\/\d+)?|category\/\d+|search|cart|checkout|promotions|wishlist|contact|login|register)?$/.test(
      path,
    )
  )
    notFound();
  const api = process.env.LARAVEL_URL ?? "http://127.0.0.1:8099";
  const response = await fetch(api + "/api/catalog", {
    cache: "no-store",
    signal: AbortSignal.timeout(10000),
  }).catch(() => null);
  if (!response?.ok)
    return (
      <main className="wrap py-24">
        <h1>We couldn’t load the market</h1>
        <p className="my-6">The store is temporarily unavailable.</p>
        <a className="btn" href={"/" + path}>
          Try again
        </a>
      </main>
    );
  const catalog: Catalog = await response.json();
  if (
    slug[1] &&
    !(slug[0] === "products" ? catalog.products : catalog.categories).some(
      (p) => p.id === Number(slug[1]),
    )
  )
    notFound();
  return (
    <Store
      catalog={catalog}
      initialKhmer={(await cookies()).get("market-language")?.value === "km"}
    />
  );
}
