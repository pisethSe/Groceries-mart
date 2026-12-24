export type Product = {
  id: number;
  name: string;
  price: number;
  unit: string | null;
  stock: number;
  description: string | null;
  image: string;
  brand: string | null;
  category: number;
  reviews: { rating: number; review_text: string | null }[];
};
export type Category = { id: number; name: string; km: string };
export type Catalog = {
  categories: Category[];
  products: Product[];
  threshold: number;
  google: boolean;
  coupons: {
    code: string;
    discount_type: string;
    discount_value: string;
    min_order_amount: string;
    max_discount: string | null;
    applies_to: string;
  }[];
  banners: {
    id: number;
    title_en: string;
    title_km?: string;
    description_en?: string;
    description_km?: string;
    image_path?: string;
    link?: string;
    button_text_en?: string;
    button_text_km?: string;
  }[];
};
export type Session = {
  token: string;
  payments: string[];
  preferences: {
    theme?: string;
    layout?: string;
    font_size?: string;
    high_contrast?: boolean;
    reduce_animations?: boolean;
    default_payment?: string;
  };
  locale: string;
  user: null | {
    name: string;
    email: string;
    role: "admin" | "delivery" | "customer";
  };
  cart: Record<number, number>;
  saved: number[];
  flash: string | null;
  totals: {
    subtotal: number;
    discount: number;
    delivery: number;
    total: number;
    threshold: number;
    coupon: string | null;
  };
  addresses: { id: number; label: string; address: string }[];
};
export type Result = { message: string | null; redirect: string };
export const money = (n: number | string) => "$" + Number(n).toFixed(2);
export function cartCount(cart: Session["cart"] = {}) {
  return Object.values(cart).reduce((sum, quantity) => sum + quantity, 0);
}

// Delivery is based on the merchandise subtotal before discounts.
export function deliveryProgress(subtotal: number, threshold: number) {
  if (threshold <= 0) return 1;
  return Math.min(1, Math.max(0, subtotal / threshold));
}

export function matches(product: Product, q: string) {
  return [product.name, product.brand, product.description].some((field) =>
    field?.toLowerCase().includes(q.trim().toLowerCase()),
  );
}
