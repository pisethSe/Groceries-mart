"use client";
import {
  createContext,
  useContext,
  useEffect,
  useState,
  useRef,
  type ReactNode,
} from "react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import Link from "next/link";
import {
  ArrowRight,
  ChevronDown,
  ChevronRight,
  Globe2,
  Heart,
  MapPin,
  Search,
  ShoppingBasket,
  Truck,
  UserRound,
  X,
} from "lucide-react";
import {
  cartCount,
  matches,
  money,
  type Catalog,
  type Session,
  type Result,
} from "./model";
import { Home, Listing, Details } from "./shelves";
import { Cart, AccountForm, Contact } from "./forms";

type StoreContext = {
  catalog: Catalog;
  session: Session | null;
  busy: boolean;
  km: boolean;
  t: (en: string, km: string) => string;
  change: (endpoint: string, data?: object, method?: string) => Promise<void>;
  submit: (endpoint: string, data?: FormData) => Promise<Result>;
  notice: (s: string) => void;
};
const Context = createContext<StoreContext | null>(null);
export function useStore() {
  return useContext(Context)!;
}
export function Brand() {
  return (
    <Link href="/" className="brand">
      <img src="/images/logo.svg" alt="" width="44" height="44" />
      Groceries-mart
    </Link>
  );
}
function Header() {
  const { t, session, catalog, km, submit } = useStore();
  const [open, setOpen] = useState("");
  const params = useSearchParams();
  const path = usePathname();
  const router = useRouter();
  const [query, setQuery] = useState(params.get("q") || "");
  const bar = useRef<HTMLElement>(null);
  const user = session?.user;
  const count = cartCount(session?.cart);
  const suggestions = query.trim()
    ? catalog.products.filter((p) => matches(p, query)).slice(0, 5)
    : [];
  useEffect(() => {
    setOpen("");
    setQuery(params.get("q") || "");
  }, [params, path]);
  useEffect(() => {
    const hide = (e: Event) => {
      if (!bar.current?.contains(e.target as Node)) setOpen("");
    };
    document.addEventListener("pointerdown", hide);
    document.addEventListener("focusin", hide);
    return () => {
      document.removeEventListener("pointerdown", hide);
      document.removeEventListener("focusin", hide);
    };
  }, []);
  const toggle = (key: string) => setOpen(open === key ? "" : key);
  function language() {
    const lang = km ? "en" : "km";
    document.cookie =
      "market-language=" + lang + "; path=/; max-age=31536000; SameSite=Lax";
    window.location.assign("/lang/" + lang);
  }
  return (
    <header
      ref={bar}
      onKeyDown={(e) => {
        if (e.key === "Escape") setOpen("");
      }}
    >
      <div className="utility">
        <div className="wrap flex justify-between items-center">
          <Link href="/promotions">
            <Truck size={17} />
            {t("Free delivery on orders of ", "ដឹកជញ្ជូនឥតគិតថ្លៃចាប់ពី ")}
            {money(catalog.threshold).replace(".00", "")}+
          </Link>
          <div className="flex items-center gap-6">
            <span className="hidden sm:flex items-center gap-1.5">
              <MapPin size={15} />
              {t("Phnom Penh", "ភ្នំពេញ")}
            </span>
            <Link className="max-sm:hidden!" href="/contact">
              {t("Help & support", "ទំនាក់ទំនង")}
            </Link>
            <button onClick={language} aria-label={km ? "English" : "ភាសាខ្មែរ"}>
              <Globe2 size={15} />
              {km ? "ភាសាខ្មែរ" : "English"}
              <ChevronDown size={14} />
            </button>
          </div>
        </div>
      </div>
      <div className="mast">
        <div className="wrap headrow">
          <Brand />
          <form
            role="search"
            className="searchbox"
            onSubmit={(e) => {
              e.preventDefault();
              setOpen("");
              router.push(
                query.trim()
                  ? "/search?q=" + encodeURIComponent(query.trim())
                  : "/products",
              );
            }}
          >
            <Search size={21} />
            <input
              type="search"
              aria-label={t("Search groceries", "ស្វែងរកទំនិញ")}
              name="q"
              autoComplete="off"
              placeholder={t("Search for groceries…", "ស្វែងរកទំនិញ…")}
              value={query}
              onChange={(e) => {
                setQuery(e.target.value);
                setOpen("search");
              }}
              onFocus={() => setOpen("search")}
            />
            {open === "search" && query.trim() && (
              <div className="popover inset-x-0">
                {suggestions.map((p) => (
                  <Link href={"/products/" + p.id} key={p.id}>
                    <img
                      src={p.image}
                      width="40"
                      height="40"
                      className="size-10 object-contain"
                      alt=""
                    />
                    {p.name}
                    <span className="ml-auto">{money(p.price)}</span>
                  </Link>
                ))}
                <button type="submit">
                  <Search size={18} />
                  {t("Search for", "ស្វែងរក")} “{query}”
                </button>
              </div>
            )}
          </form>
          <nav aria-label="Account" className="actions">
            <Link
              className="icon-button relative"
              aria-label={
                t("Saved items", "បញ្ជីចំណូលចិត្ត") +
                " (" +
                (session?.saved.length || 0) +
                ")"
              }
              href="/wishlist"
            >
              <Heart size={24} />
              {!!session?.saved.length && (
                <span key={session.saved.length} className="saved-count">
                  {session.saved.length}
                </span>
              )}
            </Link>
            <div className="relative">
              <button
                className="account icon-button"
                onClick={() => toggle("account")}
                aria-expanded={open === "account"}
                aria-label={t("Account menu", "គណនី")}
              >
                <UserRound size={23} />
                <span>
                  {user ? user.name.split(" ")[0] : t("Sign in", "ចូលគណនី")}
                </span>
                <ChevronDown className="max-lg:hidden" size={15} />
              </button>
              {open === "account" && (
                <div className="popover account-menu">
                  {user ? (
                    <>
                      <strong className="block px-3 py-2">{user.name}</strong>
                      {user.role === "customer" ? (
                        <>
                          <a href="/my-orders">{t("My orders", "ការបញ្ជាទិញ")}</a>
                          <a href="/profile">{t("Profile", "ប្រវត្តិរូប")}</a>
                          <a href="/addresses">{t("Addresses", "អាសយដ្ឋាន")}</a>
                          <a href="/settings">{t("Settings", "ការកំណត់")}</a>
                          <a href="/notifications">
                            {t("Notifications", "ការជូនដំណឹង")}
                          </a>
                        </>
                      ) : (
                        <a href="/dashboard">{t("Dashboard", "ផ្ទាំងគ្រប់គ្រង")}</a>
                      )}
                      <button
                        onClick={async () => {
                          try {
                            await submit("logout");
                            window.location.assign("/");
                          } catch {}
                        }}
                      >
                        {t("Sign out", "ចាកចេញ")}
                      </button>
                    </>
                  ) : (
                    <>
                      <Link href="/login">{t("Sign in", "ចូលគណនី")}</Link>
                      <Link href="/register">
                        {t("Create an account", "បង្កើតគណនី")}
                      </Link>
                    </>
                  )}
                  <Link href="/products">{t("All groceries", "ទំនិញទាំងអស់")}</Link>
                  <Link href="/promotions">{t("Offers", "ប្រូម៉ូសិន")}</Link>
                  <Link href="/contact">{t("Help & support", "ទំនាក់ទំនង")}</Link>
                </div>
              )}
            </div>
            <Link
              href="/cart"
              className="btn cartbtn"
              aria-label={t("Cart", "កន្ត្រក") + " (" + count + ")"}
            >
              <ShoppingBasket size={21} />
              <span className="max-sm:hidden">{t("Cart", "កន្ត្រក")}</span>
              <b key={count}>{count}</b>
            </Link>
          </nav>
        </div>
      </div>
    </header>
  );
}
function Footer() {
  const { t } = useStore();
  return (
    <footer>
      <div className="wrap flex flex-wrap justify-between gap-6 items-center">
        <Brand />
        <nav className="flex flex-wrap gap-x-6 gap-y-3">
          <Link href="/products">{t("All groceries", "ទំនិញទាំងអស់")}</Link>
          <Link href="/promotions">{t("Offers", "ប្រូម៉ូសិន")}</Link>
          <a href="/my-orders">{t("My orders", "ការបញ្ជាទិញ")}</a>
          <Link href="/contact">{t("Contact us", "ទំនាក់ទំនង")}</Link>
        </nav>
        <span>© Groceries-mart</span>
      </div>
    </footer>
  );
}
export function Trail({ children }: { children: ReactNode }) {
  const { t } = useStore();
  return (
    <nav className="trail" aria-label="Breadcrumb">
      <Link href="/">{t("Home", "ទំព័រដើម")}</Link>
      <ChevronRight size={14} />
      {children}
    </nav>
  );
}
export function Empty({ title }: { title: string }) {
  const { t } = useStore();
  return (
    <div className="empty">
      <ShoppingBasket size={44} />
      <h2>{title}</h2>
      <Link className="btn" href="/products">
        {t("Shop groceries", "ទិញទំនិញ")}
        <ArrowRight size={18} />
      </Link>
    </div>
  );
}
export default function Store({
  catalog,
  initialKhmer,
}: {
  catalog: Catalog;
  initialKhmer: boolean;
}) {
  const [session, setSession] = useState<Session | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [message, notice] = useState("");
  const [retry, setRetry] = useState(0);
  const km = session ? session.locale === "km" : initialKhmer;
  const t = (en: string, kh: string) => (km ? kh : en);
  const path = usePathname();
  useEffect(() => {
    const root = document.documentElement;
    const prefs = session?.preferences;
    const system = window.matchMedia("(prefers-color-scheme: dark)");
    const sync = () => {
      root.dataset.theme =
        prefs?.theme === "system"
          ? system.matches
            ? "dark"
            : "light"
          : prefs?.theme || "light";
    };
    sync();
    root.lang = km ? "km" : "en";
    root.dataset.layout = prefs?.layout || "grid";
    root.dataset.font = prefs?.font_size || "default";
    root.dataset.contrast = String(!!prefs?.high_contrast);
    // Wait for the account preference before starting any motion.
    root.dataset.reduced = String(!session || !!prefs?.reduce_animations);
    system.addEventListener("change", sync);
    return () => system.removeEventListener("change", sync);
  }, [session, km]);
  useEffect(() => {
    const controller = new AbortController();
    fetch("/api/session", { cache: "no-store", signal: controller.signal })
      .then((r) => {
        if (!r.ok) throw new Error();
        return r.json();
      })
      .then((s: Session) => {
        setSession(s);
        setError("");
        if (s.flash) notice(s.flash);
      })
      .catch(() => {
        if (!controller.signal.aborted) setError("Unable to load your basket.");
      });
    return () => controller.abort();
  }, [retry]);
  useEffect(() => {
    if (message) {
      const timer = setTimeout(() => notice(""), 4200);
      return () => clearTimeout(timer);
    }
  }, [message]);
  async function request<T>(
    endpoint: string,
    data: object = {},
    method = "POST",
  ): Promise<T> {
    if (!session) throw new Error("Please reload the store.");
    setBusy(true);
    try {
      const form = data instanceof FormData;
      const r = await fetch("/api/" + endpoint, {
        method,
        headers: {
          Accept: "application/json",
          "X-CSRF-TOKEN": session.token,
          ...(form ? {} : { "Content-Type": "application/json" }),
        },
        body: form ? data : JSON.stringify(data),
      });
      if (r.status === 419 || r.status === 401) {
        setRetry((v) => v + 1);
        throw new Error(
          t("Session expired. Please try again.", "សូមព្យាយាមម្ដងទៀត"),
        );
      }
      const body = await r.json();
      if (!r.ok && endpoint === "checkout") setRetry((v) => v + 1);
      if (!r.ok)
        throw new Error(
          body.message || t("Please try again.", "សូមព្យាយាមម្ដងទៀត"),
        );
      return body;
    } finally {
      setBusy(false);
    }
  }
  async function change(endpoint: string, data?: object, method?: string) {
    try {
      setSession(await request<Session>(endpoint, data, method));
    } catch (e) {
      notice((e as Error).message);
    }
  }
  async function submit(endpoint: string, data?: FormData) {
    try {
      return await request<Result>(endpoint, data);
    } catch (e) {
      notice((e as Error).message);
      throw e;
    }
  }
  let content: ReactNode;
  if (path === "/") content = <Home />;
  else if (path.startsWith("/products/"))
    content = (
      <Details
        product={catalog.products.find(
          (p) => p.id === Number(path.split("/")[2]),
        )!}
      />
    );
  else if (path === "/cart" || path === "/checkout")
    content = <Cart checkout={path === "/checkout"} />;
  else if (path === "/login" || path === "/register")
    content = <AccountForm register={path === "/register"} />;
  else if (path === "/contact") content = <Contact />;
  else content = <Listing />;
  return (
    <Context.Provider
      value={{ catalog, session, busy, t, km, change, submit, notice }}
    >
      <a href="#main" className="skip">
        {t("Skip to content", "ទៅកាន់មាតិកា")}
      </a>
      <Header />
      <main className="wrap" id="main" data-updating={busy}>
        {error && (
          <div role="alert" className="alert">
            {error}{" "}
            <button
              className="underline"
              onClick={() => setRetry((v) => v + 1)}
            >
              Retry
            </button>
          </div>
        )}
        {content}
      </main>
      {message && (
        <div role="status" className="toast" key={message}>
          {message}
          <button aria-label="Close" onClick={() => notice("")}>
            <X size={18} />
          </button>
        </div>
      )}
      <Footer />
    </Context.Provider>
  );
}
