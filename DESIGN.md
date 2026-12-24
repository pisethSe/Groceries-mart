# Groceries-mart design guide

A neighborhood market in Phnom Penh. A shopper should be able to find a category, compare pack sizes and add the right item without opening several pages. A staff member should be able to scan prices, order states and the next action in one row.

## Visual identity

Use the [basket and leaf](backend/public/images/logo.svg) alongside the Groceries-mart wordmark. The [produce crate illustration](public/harvest.svg) belongs on the home page. Use cutout photos in the catalog so the product and its selling unit stay easy to compare.

| Role      | Color     | Use                                   |
| --------- | --------- | ------------------------------------- |
| Forest    | `#105539` | Logo, primary actions and prices      |
| Ink       | `#19372a` | Titles and body text                  |
| Secondary | `#58695e` | Pack sizes and supporting information |
| Border    | `#e1e5dc` | Rows, cards and fields                |
| Paper     | `#fffef9` | Page background                       |
| Cream     | `#ffefc9` | Home illustration background          |

Fraunces sets the English display headings. Use DM Sans for controls, prices and body copy and Noto Sans Khmer for Khmer script. Keep tabular numerals in prices and staff tables.

## Shopping and operations

- Keep search visible in the header. On small screens, give it its own line.
- Use short category names and let the food photos carry the color. Use the same product name, unit and price order across shelves.
- Place the quantity control beside the price. Show the subtotal, discount, delivery and final amount before order submission.
- Pair status colors with text and keep keyboard focus visible. Use labels that remain after a shopper starts typing.
- Keep the staff and delivery pages dense enough to compare orders. Reserve decorative artwork for the shop.

The storefront rules live in [globals.css](src/app/globals.css). Laravel views share [operations.css](public/operations.css). Run the browser checks after changing labels or layouts and inspect both English and Khmer.

## Motion

Use short transitions to show a change in state. The product shelf moves in the direction of the selected arrow. Cart quantities, totals and the delivery bar reflect the confirmed basket. Keep buttons stationary while the numbers change.

Use transform and opacity for motion, with the same ease-out curve across the store. Avoid continuous animations. Honor both the device preference for reduced motion and the account setting under Settings → Accessibility. Every action must still work with motion disabled.

## References

The category shelf draws on [DoorDash on Mobbin](https://mobbin.com/screens/aac80df9-0dfc-436c-bfe9-4d7724e2ac6b?utm_source=chatgpt&utm_medium=ai-assistant&utm_source_platform=mcp). The product unit, price and add control draw on [Instacart on Mobbin](https://mobbin.com/screens/bb5bf097-6bc4-432c-87cd-a5948bef6b50?utm_source=chatgpt&utm_medium=ai-assistant&utm_source_platform=mcp).

The review used [Unslop](https://github.com/heydamir/unslop), [Unslop Anything](https://github.com/erkamyaman/unslop-anything) and the Starbucks and Shopify guides in [Awesome Design MD](https://github.com/VoltAgent/awesome-design-md).
