import Link from "next/link";
import { getImageProps } from "next/image";
import { preload } from "react-dom";
import {
  ArrowRight,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Heart,
  Minus,
  Plus,
  ShoppingBasket,
  Star,
  TicketPercent,
  Truck,
} from "lucide-react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { useStore, Empty, Trail } from "./store";
import { money, matches, type Product, type Category } from "./model";

const departments: Record<string, [string, string, string]> = {
  "Fresh Vegetables": ["Vegetables", "Broccoli.png", "#eef5df"],
  "Fresh Fruits": ["Fruits", "Orange.png", "#fff1d7"],
  "Meat & Poultry": ["Meat & poultry", "Beef.png", "#fce8e5"],
  Seafood: ["Seafood", "Salmon.png", "#e6f2f8"],
  "Dairy & Eggs": ["Dairy & eggs", "eggs.webp", "#fff3dd"],
  "Rice & Noodles": ["Rice & noodles", "Rice.png", "#f3eee2"],
  Beverages: ["Beverages", "juice.webp", "#fcecdf"],
  Pantry: ["Pantry", "honey-jar.webp", "#f1ecf7"],
};
function department(c: Category, km: boolean) {
  return km
    ? c.name === "Pantry"
      ? "គ្រឿងទេស"
      : c.km
    : departments[c.name]?.[0] || c.name;
}

// Let Next serve cached, device-sized images for the local seed photos.
// Remote and merchant-managed images keep their original URLs.
function thumbnail(src: string) {
  return getImageProps({
    src,
    width: 180,
    height: 152,
    alt: "",
    unoptimized: !src.startsWith("/images/products/"),
  }).props;
}

function CategoryRow() {
  const { catalog, t, km } = useStore();

  return (
    <section className="section">
      <div className="section-title">
        <h2>{t("Shop by category", "ទិញតាមប្រភេទ")}</h2>
        <Link href="/products" className="more">
          {t("View all", "មើលទាំងអស់")} <ArrowRight size={17} />
        </Link>
      </div>
      <div className="departments">
        {catalog.categories.map((c) => {
          const preset = departments[c.name];
          const src = preset
            ? "/images/products/" + preset[1]
            : catalog.products.find((p) => p.category === c.id)?.image ||
              "/images/logo.svg";
          return (
            <Link key={c.id} href={"/category/" + c.id}>
              <div style={{ background: preset?.[2] ?? "#eff4e7" }}>
                <img {...thumbnail(src)} />
              </div>
              {department(c, km)}
            </Link>
          );
        })}
      </div>
    </section>
  );
}

export function Stepper({
  product: p,
  full = false,
}: {
  product: Product;
  full?: boolean;
}) {
  const { session, change, busy, t } = useStore();
  const qty = session?.cart[p.id] || 0;
  const update = (quantity: number) =>
    change("cart", { id: p.id, quantity }, "PUT");
  if (!qty)
    return (
      <button
        className={full ? "btn" : "add"}
        disabled={!session || busy || !p.stock}
        aria-label={t("Add ", "បន្ថែម ") + p.name}
        onClick={() => update(1)}
      >
        {p.stock ? (
          full ? (
            <>
              <ShoppingBasket size={20} />
              {t("Add to cart", "ដាក់ក្នុងកន្ត្រក")}
            </>
          ) : (
            <Plus size={21} />
          )
        ) : (
          t("Sold out", "អស់ស្តុក")
        )}
      </button>
    );
  return (
    <div className="stepper">
      <button
        aria-label={t("Remove one ", "បន្ថយ ") + p.name}
        disabled={busy}
        onClick={() => update(qty - 1)}
      >
        <Minus size={17} />
      </button>
      <span aria-live="polite">
        <span key={qty}>{qty}</span>
      </span>
      <button
        aria-label={t("Add one ", "បន្ថែម ") + p.name}
        disabled={busy || qty >= p.stock}
        onClick={() => update(qty + 1)}
      >
        <Plus size={17} />
      </button>
    </div>
  );
}
function Save({ p }: { p: Product }) {
  const { t, session, change, busy } = useStore();
  const saved = session?.saved.includes(p.id) ?? false;
  return (
    <button
      className="heart"
      aria-pressed={saved}
      disabled={!session || busy}
      aria-label={
        t(saved ? "Unsave " : "Save ", saved ? "លុប " : "រក្សាទុក ") + p.name
      }
      onClick={() => change("save/" + p.id)}
    >
      <Heart size={20} fill={saved ? "currentColor" : "none"} />
    </button>
  );
}
function Grid({
  products,
  direction,
}: {
  products: Product[];
  direction?: "next" | "previous";
}) {
  const { t } = useStore();
  return (
    <div className="shelf" data-direction={direction}>
      {products.map((p) => (
        <article key={p.id} className="product">
          <Save p={p} />
          <Link href={"/products/" + p.id}>
            <div className="product-photo">
              <img {...thumbnail(p.image)} />
            </div>
            <h3>{p.name}</h3>
            <p>{p.unit || t("Each", "មួយ")}</p>
          </Link>
          <div className="price-line">
            <strong>{money(p.price)}</strong>
            <Stepper product={p} />
          </div>
        </article>
      ))}
    </div>
  );
}
export function Home() {
  const { catalog, t, km } = useStore();
  const [slide, setSlide] = useState(0);
  const banner = catalog.banners[slide - 1];
  const link =
    banner?.link && /^(\/(?![\/\\])|https:\/\/)/.test(banner.link)
      ? banner.link
      : "/products";
  const [{ start, direction }, setPicks] = useState<{
    start: number;
    direction?: "next" | "previous";
  }>({ start: 0 });
  const picks = catalog.products.slice(start, start + 6);
  function preparePicks(offset: number) {
    for (const product of catalog.products.slice(offset, offset + 6)) {
      const { src, srcSet } = thumbnail(product.image);
      preload(src, { as: "image", imageSrcSet: srcSet, fetchPriority: "low" });
    }
  }
  return (
    <>
      <section className="hero">
        <div className="hero-copy" key={"copy-" + slide}>
          <h1>
            {banner ? (
              km ? (
                banner.title_km || banner.title_en
              ) : (
                banner.title_en
              )
            ) : km ? (
              <>
                គ្រឿងទេសស្រស់ៗ
                <br />
                ដឹកដល់ផ្ទះ
              </>
            ) : (
              <>
                Fresh groceries,
                <br />
                right to your door.
              </>
            )}
          </h1>
          <p>
            {banner
              ? km
                ? banner.description_km || banner.description_en
                : banner.description_en
              : t(
                  "From fresh produce to pantry staples in Phnom Penh.",
                  "បន្លែ ផ្លែឈើ និងគ្រឿងទេសនៅភ្នំពេញ។",
                )}
          </p>
          <Link href={link} className="btn">
            {(km && banner?.button_text_km) ||
              banner?.button_text_en ||
              t("Shop now", "ទិញឥឡូវនេះ")}{" "}
            <ArrowRight size={19} />
          </Link>
        </div>
        <img
          key={"art-" + slide}
          className={banner?.image_path ? "promo-art" : "harvest"}
          src={
            banner?.image_path
              ? "/storage/" + banner.image_path
              : "/harvest.svg"
          }
          alt=""
          fetchPriority="high"
        />
        {catalog.banners.length > 0 && (
          <div className="slides">
            {[null, ...catalog.banners].map((b, i) => (
              <button
                key={b?.id ?? 0}
                aria-label={"Slide " + (i + 1)}
                aria-pressed={i === slide}
                onClick={() => setSlide(i)}
              />
            ))}
          </div>
        )}
      </section>
      <CategoryRow />
      <section className="section">
        <div className="section-title">
          <h2>{t("Market picks", "ទំនិញជ្រើសរើស")}</h2>
          <div className="flex items-center gap-2">
            <Link className="more mr-3" href="/products">
              {t("View all", "មើលទាំងអស់")}
              <ArrowRight size={17} />
            </Link>
            <button
              className="circle"
              disabled={!start}
              aria-label={t("Previous picks", "មុន")}
              onPointerEnter={() => start && preparePicks(start - 6)}
              onFocus={() => preparePicks(start - 6)}
              onClick={() =>
                setPicks({ start: start - 6, direction: "previous" })
              }
            >
              <ChevronLeft size={19} />
            </button>
            <button
              className="circle"
              disabled={start + 6 >= catalog.products.length}
              aria-label={t("Next picks", "បន្ទាប់")}
              onPointerEnter={() => preparePicks(start + 6)}
              onFocus={() => preparePicks(start + 6)}
              onClick={() => setPicks({ start: start + 6, direction: "next" })}
            >
              <ChevronRight size={19} />
            </button>
          </div>
        </div>
        <Grid key={start} products={picks} direction={direction} />
      </section>
      <Offers />
      <section className="section">
        <div className="section-title">
          <h2>{t("New arrivals", "ទំនិញថ្មីៗ")}</h2>
          <Link href="/products?sort=new" className="more">
            {t("View all", "មើលទាំងអស់")}
            <ArrowRight size={17} />
          </Link>
        </div>
        <Grid products={catalog.products.slice(-6).reverse()} />
      </section>
    </>
  );
}
function Offers() {
  const { catalog, t, notice } = useStore();
  return (
    <section className="offers">
      {catalog.coupons.map((c) => (
        <div key={c.code} className="offer">
          <TicketPercent size={28} />
          <div>
            <h3>
              {c.discount_type === "percentage"
                ? Number(c.discount_value) + "%"
                : money(c.discount_value)}{" "}
              {t("off", "បញ្ចុះតម្លៃ")}{" "}
              {c.applies_to !== "all" ? c.applies_to : ""}
            </h3>
            <p>
              {t("Orders from ", "ចាប់ពី ")}
              {money(c.min_order_amount)}
              {c.max_discount &&
                t(" · Save up to ", " · រហូតដល់ ") + money(c.max_discount)}
            </p>
          </div>
          <button
            title={t("Copy code", "ចម្លងកូដ")}
            onClick={async () => {
              try {
                await navigator.clipboard.writeText(c.code);
                notice(t("Code copied", "បានចម្លង"));
              } catch {
                notice(c.code);
              }
            }}
          >
            {c.code}
          </button>
        </div>
      ))}
      <div className="offer">
        <Truck size={28} />
        <div>
          <h3>{t("Free delivery", "ដឹកជញ្ជូនឥតគិតថ្លៃ")}</h3>
          <p>
            {t("Spend ", "ចំណាយ ")}
            {money(catalog.threshold)}
            {t(" or more in Phnom Penh", " ឬច្រើនជាងនេះនៅភ្នំពេញ")}
          </p>
        </div>
        <Link
          className="circle"
          aria-label={t("Shop all", "ទិញទាំងអស់")}
          href="/products"
        >
          <ArrowRight size={18} />
        </Link>
      </div>
    </section>
  );
}
export function Listing() {
  const { catalog, session, t, km } = useStore();
  const path = usePathname();
  const router = useRouter();
  const params = useSearchParams();
  const q = params.get("q") || "",
    sort = params.get("sort") || "";
  const saved = path === "/wishlist";
  const category = catalog.categories.find(
    (c) => c.id === Number(path.split("/")[2]),
  );
  const title = category
    ? department(category, km)
    : saved
      ? t("Saved items", "បញ្ជីចំណូលចិត្ត")
      : q
        ? t("Results for ", "លទ្ធផលសម្រាប់ ") + "“" + q + "”"
        : path === "/promotions"
          ? t("Offers", "ប្រូម៉ូសិន")
          : t("All groceries", "ទំនិញទាំងអស់");
  const products = catalog.products.filter(
    (p) =>
      (!category || p.category === category.id) &&
      (!q || matches(p, q)) &&
      (!saved || session?.saved.includes(p.id)) &&
      (!params.has("stock") || p.stock) &&
      (!params.get("max") || p.price <= Number(params.get("max"))) &&
      (!params.get("min") || p.price >= Number(params.get("min"))),
  );
  if (sort === "low" || sort === "high")
    products.sort((a, b) => (a.price - b.price) * (sort === "low" ? 1 : -1));
  if (sort === "new") products.reverse();
  if (sort === "name") products.sort((a, b) => a.name.localeCompare(b.name));
  const navigate = (changes: Record<string, string>) => {
    const next = new URLSearchParams(params.toString());
    for (const [k, v] of Object.entries(changes))
      if (v) next.set(k, v);
      else next.delete(k);
    router.push(path + "?" + next.toString(), { scroll: false });
  };
  return (
    <>
      <Trail>{title}</Trail>
      <h1>{title}</h1>
      {path === "/promotions" && <Offers />}
      {!saved && (
        <nav className="filters">
          <Link data-active={!category && !q} href="/products">
            {t("All", "ទាំងអស់")}
          </Link>
          {catalog.categories.map((c) => (
            <Link
              data-active={category?.id === c.id}
              href={"/category/" + c.id}
              key={c.id}
            >
              {department(c, km)}
            </Link>
          ))}
        </nav>
      )}
      <div className="tools">
        <span>
          {products.length} {t(products.length === 1 ? "item" : "items", "មុខ")}
        </span>
        <label className="flex gap-2 items-center">
          <input
            type="checkbox"
            checked={params.has("stock")}
            onChange={(e) => navigate({ stock: e.target.checked ? "1" : "" })}
          />
          {t("In stock", "មានក្នុងស្តុក")}
        </label>
        <details className="relative">
          <summary>
            {t("Price", "តម្លៃ")}
            <ChevronDown size={16} />
          </summary>
          <form
            className="popover price-filter"
            onSubmit={(e) => {
              e.preventDefault();
              const d = new FormData(e.currentTarget);
              navigate({
                min: String(d.get("min")),
                max: String(d.get("max")),
              });
              e.currentTarget.closest("details")!.open = false;
            }}
          >
            {["min", "max"].map((key, i) => (
              <label key={key}>
                {i ? t("Max ($)", "អតិបរមា") : t("Min ($)", "អប្បបរមា")}
                <input
                  type="number"
                  name={key}
                  min={0}
                  step=".01"
                  defaultValue={params.get(key) || ""}
                />
              </label>
            ))}
            <button>{t("Apply", "អនុវត្ត")}</button>
          </form>
        </details>
        <select
          aria-label="Sort"
          value={sort}
          onChange={(e) => navigate({ sort: e.target.value })}
        >
          <option value="">{t("Featured", "ពិសេស")}</option>
          <option value="low">{t("Lowest price", "តម្លៃទាប")}</option>
          <option value="high">{t("Highest price", "តម្លៃខ្ពស់")}</option>
          <option value="name">{t("Name", "ឈ្មោះ")}</option>
          <option value="new">{t("Newest", "ថ្មីបំផុត")}</option>
        </select>
        {(params.get("max") || params.get("min")) && (
          <button
            className="underline"
            onClick={() => navigate({ max: "", min: "" })}
          >
            {t("Clear price filter", "លុបតម្រងតម្លៃ")}
          </button>
        )}
      </div>
      {saved && !session ? (
        <p aria-busy>{t("Loading…", "កំពុងដំណើរការ…")}</p>
      ) : products.length ? (
        <Grid products={products} />
      ) : (
        <Empty
          title={
            saved
              ? t("Your saved list is empty", "មិនទាន់មានទំនិញ")
              : t("No groceries match these filters", "រកមិនឃើញទំនិញ")
          }
        />
      )}
    </>
  );
}
export function Details({ product: p }: { product: Product }) {
  const { catalog, t, km, session, submit, busy, notice } = useStore();
  const c = catalog.categories.find((c) => c.id === p.category)!;
  const related = catalog.products
    .filter((i) => i.category === p.category && p.id !== i.id)
    .slice(0, 6);
  return (
    <>
      <Trail>
        <Link href={"/category/" + c.id}>{department(c, km)}</Link>
        <ChevronRight size={14} />
        {p.name}
      </Trail>
      <section className="detail">
        <div className="detail-photo">
          <img src={p.image} alt={p.name} />
          <Save p={p} />
        </div>
        <div className="grid gap-5 content-center">
          <h1>{p.name}</h1>
          <p>{p.description}</p>
          <div className="text-2xl font-bold">
            {money(p.price)}{" "}
            <span className="text-base font-normal">
              / {p.unit || t("each", "មួយ")}
            </span>
          </div>
          <span>
            {p.stock ? t("In stock", "មានក្នុងស្តុក") : t("Out of stock", "អស់ស្តុក")}
          </span>
          <div className="flex flex-wrap gap-4 items-center">
            <Stepper product={p} full />
            {!!session?.cart[p.id] && (
              <Link href="/cart" className="more">
                {t("View cart", "មើលកន្ត្រក")}
                <ArrowRight size={18} />
              </Link>
            )}
          </div>
        </div>
      </section>
      <section className="section">
        <h2>
          {t("Customer reviews", "មតិអតិថិជន")} ({p.reviews.length})
        </h2>
        {p.reviews.map((r, i) => (
          <div className="flex gap-2 items-center py-3" key={i}>
            <Star size={16} />
            {r.rating}/5 <p>{r.review_text}</p>
          </div>
        ))}
        {session?.user?.role === "customer" && (
          <details className="my-5">
            <summary>{t("Review a delivered purchase", "វាយតម្លៃទំនិញ")}</summary>
            <form
              className="fields max-w-md mt-5"
              onSubmit={async (e) => {
                e.preventDefault();
                const form = e.currentTarget;
                try {
                  const r = await submit("reviews/" + p.id, new FormData(form));
                  notice(r.message || "Submitted");
                  form.reset();
                } catch {}
              }}
            >
              <label>
                {t("Rating", "វាយតម្លៃ")}
                <select name="rating">
                  {[5, 4, 3, 2, 1].map((n) => (
                    <option key={n}>{n}</option>
                  ))}
                </select>
              </label>
              <label>
                {t("Review", "មតិ")}
                <textarea name="review_text" maxLength={1000} />
              </label>
              <button className="btn" disabled={busy}>
                {t("Submit review", "បញ្ជូន")}
              </button>
            </form>
          </details>
        )}
      </section>
      {!!related.length && (
        <section className="section">
          <div className="section-title">
            <h2>
              {t("More from ", "ទំនិញផ្សេងៗពី ")}
              {department(c, km)}
            </h2>
          </div>
          <Grid products={related} />
        </section>
      )}
    </>
  );
}
