import Link from "next/link";
import { useState, type FormEvent } from "react";
import { useSearchParams } from "next/navigation";
import { ArrowRight, Trash2, Check, MapPin } from "lucide-react";
import { deliveryProgress, money } from "./model";
import { Empty, Trail, useStore } from "./store";
import { Stepper } from "./shelves";

function Summary({ checkout }: { checkout: boolean }) {
  const { session, change, busy, t } = useStore();
  const { subtotal, delivery, total, discount, coupon, threshold } =
    session!.totals;
  return (
    <aside className="panel summary">
      <h2>{t("Order summary", "សង្ខេបការបញ្ជាទិញ")}</h2>
      {coupon ? (
        <div className="split">
          {coupon}
          <button
            disabled={busy}
            onClick={() => change("coupon", { code: null })}
          >
            {t("Remove", "លុប")}
          </button>
        </div>
      ) : (
        <form
          className="flex gap-2"
          onSubmit={(e) => {
            e.preventDefault();
            change("coupon", {
              code: new FormData(e.currentTarget).get("code"),
            });
          }}
        >
          <input
            className="min-w-0"
            name="code"
            placeholder={t("Coupon code", "លេខកូដបញ្ចុះតម្លៃ")}
            aria-label="Coupon code"
            required
          />
          <button className="btn secondary" disabled={busy}>
            {t("Apply", "អនុវត្ត")}
          </button>
        </form>
      )}
      <div className="split">
        {t("Subtotal", "សរុបរង")}
        <span>{money(subtotal)}</span>
      </div>
      <div className="split">
        {t("Delivery", "ដឹកជញ្ជូន")}
        <span>{delivery ? money(delivery) : t("Free", "ឥតគិតថ្លៃ")}</span>
      </div>
      {threshold > 0 && (
        <div className="delivery-progress">
          <div aria-hidden="true">
            <span
              style={{
                transform: `scaleX(${deliveryProgress(subtotal, threshold)})`,
              }}
            />
          </div>
          <p className="text-sm">
            {delivery ? (
              <>
                {t("Add ", "បន្ថែម ")}
                {money(threshold - subtotal)}
                {t(" for free delivery", " សម្រាប់ការដឹកជញ្ជូនឥតគិតថ្លៃ")}
              </>
            ) : (
              t("Free delivery unlocked", "ទទួលបានការដឹកជញ្ជូនឥតគិតថ្លៃ")
            )}
          </p>
        </div>
      )}
      {!!discount && (
        <div className="split">
          {t("Discount", "បញ្ចុះតម្លៃ")}
          <span>−{money(discount)}</span>
        </div>
      )}
      <strong
        className="split border-t border-line pt-4 text-xl"
        aria-live="polite"
        aria-atomic="true"
      >
        {t("Total", "សរុប")}
        <span key={total}>{money(total)}</span>
      </strong>
      {checkout ? (
        <button form="checkout" disabled={busy} className="btn">
          {t("Place order", "បញ្ជាទិញ")} <ArrowRight size={18} />
        </button>
      ) : (
        <Link
          href={session?.user ? "/checkout" : "/login?next=checkout"}
          className="btn"
        >
          {session?.user
            ? t("Checkout", "ទូទាត់")
            : t("Sign in to check out", "ចូលដើម្បីទូទាត់")}
          <ArrowRight size={18} />
        </Link>
      )}
    </aside>
  );
}
function Delivery() {
  const { session, t, submit, notice } = useStore();
  const preferred = session!.preferences.default_payment || "COD";
  const [payment, setPayment] = useState(
    session!.payments.includes(preferred) ? preferred : session!.payments[0],
  );
  const [address, setAddress] = useState(session?.addresses[0]?.id || 0);
  const [location, setLocation] = useState<GeolocationCoordinates>();
  async function place(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    try {
      const result = await submit("checkout", new FormData(e.currentTarget));
      window.location.assign(result.redirect);
    } catch {}
  }
  return (
    <form id="checkout" className="panel fields" onSubmit={place}>
      <input
        type="hidden"
        name="expected_total"
        value={session!.totals.total}
      />
      <h2>{t("Delivery details", "ព័ត៌មានដឹកជញ្ជូន")}</h2>
      {!!session?.addresses.length && (
        <label>
          {t("Saved address", "អាសយដ្ឋានបានរក្សាទុក")}
          <select
            name="saved_address_id"
            value={address || ""}
            onChange={(e) => setAddress(Number(e.target.value))}
          >
            {session.addresses.map((a) => (
              <option key={a.id} value={a.id}>
                {a.label} · {a.address}
              </option>
            ))}
            <option value="">
              {t("Use another address", "ប្រើអាសយដ្ឋានផ្សេង")}
            </option>
          </select>
        </label>
      )}
      {!address && (
        <>
          <label>
            {t("Delivery address", "អាសយដ្ឋានដឹកជញ្ជូន")}
            <textarea
              required
              maxLength={1000}
              autoComplete="street-address"
              name="delivery_address"
            />
          </label>
          <button
            type="button"
            className="more"
            onClick={() =>
              navigator.geolocation?.getCurrentPosition(
                (pos) => setLocation(pos.coords),
                () =>
                  notice(
                    t(
                      "Location unavailable. Enter your street address.",
                      "មិនមានទីតាំងទេ",
                    ),
                  ),
              )
            }
          >
            {location ? <Check size={18} /> : <MapPin size={18} />}
            {location
              ? t("Location attached", "ភ្ជាប់ទីតាំងរួច")
              : t("Attach current location", "ភ្ជាប់ទីតាំងបច្ចុប្បន្ន")}
          </button>
          <input
            type="hidden"
            name="checkout_latitude"
            value={location?.latitude ?? ""}
          />
          <input
            type="hidden"
            name="checkout_longitude"
            value={location?.longitude ?? ""}
          />
        </>
      )}
      <label>
        {t("Delivery note (optional)", "កំណត់ចំណាំ")}
        <input name="note" maxLength={500} />
      </label>
      <label>
        {t("Payment method", "វិធីទូទាត់")}
        <select
          name="payment_method"
          value={payment}
          onChange={(e) => setPayment(e.target.value)}
        >
          {session!.payments.map((method) => (
            <option key={method} value={method}>
              {method === "COD"
                ? t("Cash on delivery", "បង់ប្រាក់ពេលទទួលទំនិញ")
                : method}
            </option>
          ))}
        </select>
      </label>
      {payment !== "COD" && (
        <div className="fields transfer-fields">
          <p>
            {t(
              "Submit a transfer reference for manual verification. No money is transferred here.",
              "បញ្ចូលលេខយោងសម្រាប់ការផ្ទៀងផ្ទាត់ដោយដៃ។",
            )}
          </p>
          <label>
            {t("Transfer reference", "លេខយោង")}
            <input name="transaction_ref" maxLength={100} required />
          </label>
          <label>
            {t("Receipt image (up to 2 MB)", "រូបភាពវិក្កយបត្រ")}
            <input
              type="file"
              accept="image/jpeg,image/png,image/gif"
              name="slip_image"
            />
          </label>
        </div>
      )}
    </form>
  );
}
export function Cart({ checkout }: { checkout: boolean }) {
  const { t, catalog, session, busy, change } = useStore();
  const [clear, setClear] = useState(false);
  if (!session)
    return (
      <p className="py-20" aria-busy>
        {t("Loading your basket…", "កំពុងផ្ទុកកន្ត្រក…")}
      </p>
    );
  const lines = catalog.products.filter((p) => session.cart[p.id]);
  if (!lines.length)
    return <Empty title={t("Your cart is empty", "កន្ត្រកនៅទទេ")} />;
  const title = checkout
    ? t("Checkout", "ទូទាត់")
    : t("Your cart", "កន្ត្រករបស់អ្នក");
  return (
    <>
      <Trail>{title}</Trail>
      <h1>{title}</h1>
      <div className="columns">
        <div className="grid gap-6">
          {checkout &&
            (session.user?.role === "customer" ? (
              <Delivery />
            ) : (
              <a className="btn" href="/login?next=checkout">
                {t("Sign in as a customer", "ចូលគណនី")}
              </a>
            ))}
          <div className="panel">
            <div className="split">
              <h2>{t("Items", "ទំនិញ")}</h2>
              {checkout ? (
                <Link className="more" href="/cart">
                  {t("Edit cart", "កែសម្រួល")}
                </Link>
              ) : clear ? (
                <div className="flex gap-4">
                  <button
                    disabled={busy}
                    onClick={() => change("cart", {}, "DELETE")}
                  >
                    {t("Confirm clear", "បញ្ជាក់")}
                  </button>
                  <button onClick={() => setClear(false)}>
                    {t("Cancel", "បោះបង់")}
                  </button>
                </div>
              ) : (
                <button className="more" onClick={() => setClear(true)}>
                  <Trash2 size={16} />
                  {t("Clear cart", "សម្អាត")}
                </button>
              )}
            </div>
            {lines.map((p) => (
              <div className="cartline" key={p.id}>
                <img src={p.image} alt="" className="object-contain size-18" />
                <Link href={"/products/" + p.id}>
                  <strong>{p.name}</strong>
                  <p>
                    {money(p.price)} / {p.unit}
                  </p>
                </Link>
                {checkout ? (
                  <span>× {session.cart[p.id]}</span>
                ) : (
                  <Stepper product={p} />
                )}
                <strong>{money(p.price * session.cart[p.id])}</strong>
              </div>
            ))}
          </div>
        </div>
        {(!checkout || session.user?.role === "customer") && (
          <Summary checkout={checkout} />
        )}
      </div>
    </>
  );
}
export function AccountForm({ register }: { register: boolean }) {
  const { t, busy, session, submit, catalog } = useStore();
  const next = useSearchParams().get("next") === "checkout";
  const [error, setError] = useState("");
  const title = register
    ? t("Create account", "បង្កើតគណនី")
    : t("Sign in", "ចូលគណនី");
  async function auth(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError("");
    try {
      const r = await submit(
        register ? "register" : "login",
        new FormData(e.currentTarget),
      );
      window.location.assign(
        next && r.redirect === "/" ? "/checkout" : r.redirect || "/",
      );
    } catch (e) {
      setError((e as Error).message);
    }
  }
  return (
    <div className="auth">
      <div className="panel">
        <h1>{title}</h1>
        {session?.user ? (
          <a href="/dashboard" className="btn mt-5">
            {session.user.name}
            <ArrowRight size={18} />
          </a>
        ) : (
          <form className="fields mt-6" onSubmit={auth}>
            {register && (
              <>
                <label>
                  {t("Full name", "ឈ្មោះ")}
                  <input name="name" autoComplete="name" required />
                </label>
                <label>
                  {t("Phone", "លេខទូរស័ព្ទ")}
                  <input name="phone" autoComplete="tel" type="tel" />
                </label>
              </>
            )}
            <label>
              {t("Email", "អ៊ីមែល")}
              <input type="email" name="email" autoComplete="email" required />
            </label>
            <label>
              {t("Password", "ពាក្យសម្ងាត់")}
              <input
                type="password"
                name="password"
                autoComplete={register ? "new-password" : "current-password"}
                minLength={register ? 8 : 1}
                required
              />
            </label>
            {register ? (
              <label>
                {t("Confirm password", "បញ្ជាក់ពាក្យសម្ងាត់")}
                <input
                  name="password_confirmation"
                  autoComplete="new-password"
                  type="password"
                  required
                />
              </label>
            ) : (
              <div className="split text-sm">
                <label className="flex! gap-2 items-center">
                  <input type="checkbox" name="remember" value="1" />
                  {t("Remember me", "ចងចាំខ្ញុំ")}
                </label>
                <a href="/forgot-password">
                  {t("Forgot password?", "ភ្លេចពាក្យសម្ងាត់?")}
                </a>
              </div>
            )}
            {error && (
              <p className="alert" role="alert">
                {error}
              </p>
            )}
            <button className="btn" disabled={!session || busy}>
              {title}
              <ArrowRight size={17} />
            </button>
            {catalog.google && (
              <a className="btn secondary" href="/auth/google">
                {t("Continue with Google", "បន្តជាមួយ Google")}
              </a>
            )}
            <Link
              className="more justify-center"
              href={
                (register ? "/login" : "/register") +
                (next ? "?next=checkout" : "")
              }
            >
              {register
                ? t("Sign in instead", "ចូលគណនី")
                : t("Create an account", "បង្កើតគណនី")}
            </Link>
          </form>
        )}
      </div>
    </div>
  );
}
export function Contact() {
  const { t, session, submit, notice, busy } = useStore();
  return (
    <div className="auth">
      <form
        key={session?.user?.email}
        className="panel fields"
        onSubmit={async (e) => {
          e.preventDefault();
          const form = e.currentTarget;
          try {
            await submit("contact", new FormData(form));
            notice(t("Your message has been sent.", "បានបញ្ជូនសារ"));
            form.reset();
          } catch {}
        }}
      >
        <h1>{t("Contact us", "ទំនាក់ទំនង")}</h1>
        <label>
          {t("Your name", "ឈ្មោះ")}
          <input name="name" defaultValue={session?.user?.name} required />
        </label>
        <label>
          {t("Email", "អ៊ីមែល")}
          <input
            type="email"
            name="email"
            defaultValue={session?.user?.email}
            required
          />
        </label>
        <label>
          {t("Subject", "ប្រធានបទ")}
          <input name="subject" required />
        </label>
        <label>
          {t("Message", "សារ")}
          <textarea name="message" rows={4} required />
        </label>
        <button className="btn" disabled={!session || busy}>
          {t("Send message", "ផ្ញើសារ")}
          <ArrowRight size={18} />
        </button>
      </form>
    </div>
  );
}
