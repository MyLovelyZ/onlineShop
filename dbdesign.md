# Online Shop — Database Design

Single-merchant store built with **Laravel + Livewire + TailwindCSS**.
All products belong to one entrepreneur (the website owner). The entrepreneur and their
employees log in as **staff** (`users`) with role-based access. **Buyers** (`customers`)
can check out as guests, or register to unlock a persistent cart, order history, saved
addresses, a wishlist, and reviews.

> **How to visualize:** copy the DBML block below into [dbdiagram.io](https://dbdiagram.io)
> or [dbdocs.io](https://dbdocs.io) to render the ER diagram. The "dummy data" section at
> the bottom is illustrative only — most DBML renderers ignore `Records`, so keep it out of
> the diagram paste if you hit a syntax error.

---

## 1. Schema (DBML)

```dbml
Project online_shop {
  database_type: 'MySQL'
  Note: 'Single-merchant online shop — Laravel + Livewire + TailwindCSS'
}

// =========================================================
//  ENUMS  (map to string/enum columns in Laravel migrations)
// =========================================================
Enum order_status {
  pending_payment
  paid
  processing
  shipped
  completed
  cancelled
  refunded
}

Enum payment_status {
  initialized
  pending
  settled
  expired
  failed
  refunded
}

Enum payment_method {
  qris
  bank_transfer
  e_wallet
  credit_card
}

Enum shipment_status {
  pending
  processing
  shipped
  in_transit
  delivered
  returned
  cancelled
}

Enum conversation_status {
  open
  pending
  closed
}

Enum sender_type {
  customer
  staff
}

// =========================================================
//  STAFF & ACCESS CONTROL  (entrepreneur + employees)
// =========================================================
Table users {
  id bigint [pk, increment]
  name varchar [not null]
  email varchar [unique, not null]
  email_verified_at timestamp [null]
  password varchar [not null]
  is_active boolean [not null, default: true, note: 'Disable an employee without deleting them']
  remember_token varchar [null]
  created_at timestamp
  updated_at timestamp
  Note: 'Back-office accounts only: the owner and their employees.'
}

Table roles {
  id bigint [pk, increment]
  name varchar [unique, not null, note: 'super_admin, product_manager, customer_service, ...']
  label varchar [note: 'Human-friendly name shown in the UI']
  description text [null]
  created_at timestamp
  updated_at timestamp
}

Table permissions {
  id bigint [pk, increment]
  name varchar [unique, not null, note: 'products.manage, orders.view, chat.reply, ...']
  label varchar
  created_at timestamp
  updated_at timestamp
}

// pivot: a staff member can hold many roles
Table role_user {
  user_id bigint [not null]
  role_id bigint [not null]
  indexes {
    (user_id, role_id) [pk]
  }
}

// pivot: a role grants many permissions
Table permission_role {
  permission_id bigint [not null]
  role_id bigint [not null]
  indexes {
    (permission_id, role_id) [pk]
  }
}

// =========================================================
//  CATALOG
// =========================================================
Table categories {
  id bigint [pk, increment]
  parent_id bigint [null, note: 'Self-reference for sub-categories']
  name varchar [not null]
  slug varchar [unique, not null]
  description text [null]
  is_active boolean [not null, default: true]
  created_at timestamp
  updated_at timestamp
}

Table products {
  id bigint [pk, increment]
  category_id bigint [null]
  name varchar [not null]
  slug varchar [unique, not null]
  description text [null]
  base_price decimal(12,2) [not null, note: 'Default price; a variant may override it']
  is_active boolean [not null, default: true, note: 'Published / visible in storefront']
  created_at timestamp
  updated_at timestamp
}

Table product_images {
  id bigint [pk, increment]
  product_id bigint [not null]
  image_url varchar [not null]
  alt_text varchar [null]
  is_primary boolean [not null, default: false]
  sort_order integer [not null, default: 0]
  created_at timestamp
}

// Every purchasable unit is a variant (the stock-keeping unit / SKU).
// A "simple" product with no options = one default variant.
Table product_variants {
  id bigint [pk, increment]
  product_id bigint [not null]
  sku varchar [unique, note: 'Stock keeping unit']
  name varchar [note: 'e.g. "42 / Black", "Size L", or "Default"']
  price decimal(12,2) [null, note: 'Overrides products.base_price when set']
  stock integer [not null, default: 0, note: 'Inventory is tracked per variant']
  is_active boolean [not null, default: true]
  created_at timestamp
  updated_at timestamp
}

// =========================================================
//  CUSTOMERS & ACCOUNT BENEFITS  (buyers)
// =========================================================
Table customers {
  id bigint [pk, increment]
  name varchar [not null]
  email varchar [unique, not null]
  phone varchar [null]
  email_verified_at timestamp [null]
  password varchar [not null, note: 'Registered accounts only — guests have NO row here']
  remember_token varchar [null]
  created_at timestamp
  updated_at timestamp
  Note: 'Storefront accounts. Guest buyers are handled on the order (see orders.customer_id = NULL).'
}

// Saved addresses — an account benefit
Table addresses {
  id bigint [pk, increment]
  customer_id bigint [not null]
  label varchar [null, note: 'Home, Office, ...']
  recipient_name varchar [not null]
  phone varchar [not null]
  line1 varchar [not null]
  line2 varchar [null]
  city varchar [not null]
  province varchar [not null]
  postal_code varchar [not null]
  is_default boolean [not null, default: false]
  created_at timestamp
  updated_at timestamp
}

// Persistent cart — an account benefit (guests can use a session cart)
Table carts {
  id bigint [pk, increment]
  customer_id bigint [null, note: 'NULL = guest/session cart']
  session_id varchar [null, note: 'For server-side guest carts']
  created_at timestamp
  updated_at timestamp
}

Table cart_items {
  id bigint [pk, increment]
  cart_id bigint [not null]
  product_variant_id bigint [not null]
  quantity integer [not null, default: 1]
  created_at timestamp
  updated_at timestamp
  indexes {
    (cart_id, product_variant_id) [unique]
  }
}

// Wishlist / favourites — an account benefit
Table wishlists {
  id bigint [pk, increment]
  customer_id bigint [not null]
  product_id bigint [not null]
  created_at timestamp
  indexes {
    (customer_id, product_id) [unique]
  }
}

// Product reviews — an account benefit (ideally from verified buyers)
Table reviews {
  id bigint [pk, increment]
  product_id bigint [not null]
  customer_id bigint [not null]
  order_id bigint [null, note: 'Link to a real order to mark a "verified purchase"']
  rating tinyint [not null, note: '1 to 5']
  comment text [null]
  is_approved boolean [not null, default: false]
  created_at timestamp
  updated_at timestamp
}

// =========================================================
//  ORDERS & FULFILMENT
// =========================================================
Table orders {
  id bigint [pk, increment]
  order_number varchar [unique, not null, note: 'Human-friendly, e.g. INV-20260623-0001']
  customer_id bigint [null, note: 'NULL = guest checkout']
  status order_status [not null, default: 'pending_payment']

  // money
  subtotal decimal(12,2) [not null]
  shipping_cost decimal(12,2) [not null, default: 0]
  discount_total decimal(12,2) [not null, default: 0]
  total_amount decimal(12,2) [not null]

  // contact snapshot (covers guests, and keeps history if the account changes)
  customer_name varchar [not null]
  customer_email varchar [not null]
  customer_phone varchar [null]

  // shipping address snapshot (immutable copy of where it actually shipped)
  ship_recipient_name varchar [not null]
  ship_phone varchar [not null]
  ship_line1 varchar [not null]
  ship_line2 varchar [null]
  ship_city varchar [not null]
  ship_province varchar [not null]
  ship_postal_code varchar [not null]

  notes text [null]
  placed_at timestamp
  created_at timestamp
  updated_at timestamp
}

Table order_items {
  id bigint [pk, increment]
  order_id bigint [not null]
  product_variant_id bigint [null, note: 'Set NULL on delete — snapshots below preserve history']
  product_name varchar [not null, note: 'Snapshot of name at purchase time']
  variant_name varchar [null, note: 'Snapshot, e.g. "42 / Black"']
  sku varchar [null, note: 'Snapshot']
  unit_price decimal(12,2) [not null, note: 'Harga saat dibeli (price at purchase)']
  quantity integer [not null]
  line_total decimal(12,2) [not null, note: 'unit_price * quantity']
}

Table payments {
  id bigint [pk, increment]
  order_id bigint [not null]
  amount decimal(12,2) [not null]
  payment_method payment_method [not null]
  payment_status payment_status [not null, default: 'initialized']
  gateway varchar [null, note: 'midtrans / xendit']
  gateway_reference varchar [null, note: 'Transaction ID from the gateway']
  qr_code_url varchar [null, note: 'For QRIS']
  paid_at timestamp [null]
  expires_at timestamp [null]
  created_at timestamp
  updated_at timestamp
}

Table shipments {
  id bigint [pk, increment]
  order_id bigint [not null]
  courier varchar [null, note: 'JNE, J&T, SiCepat, ...']
  tracking_number varchar [null]
  status shipment_status [not null, default: 'pending']
  shipped_at timestamp [null]
  delivered_at timestamp [null]
  created_at timestamp
  updated_at timestamp
}

// =========================================================
//  CUSTOMER SUPPORT / CHAT  (staff <-> buyers)
// =========================================================
Table conversations {
  id bigint [pk, increment]
  customer_id bigint [null, note: 'NULL = guest visitor']
  assigned_user_id bigint [null, note: 'Staff member handling the thread']
  subject varchar [null]
  status conversation_status [not null, default: 'open']
  last_message_at timestamp [null]
  created_at timestamp
  updated_at timestamp
}

Table messages {
  id bigint [pk, increment]
  conversation_id bigint [not null]
  sender_type sender_type [not null, note: 'customer or staff']
  sender_id bigint [null, note: 'Polymorphic: customers.id when customer, users.id when staff']
  body text [not null]
  read_at timestamp [null]
  created_at timestamp
}

// =========================================================
//  VISUAL GROUPS
// =========================================================
TableGroup "Staff & Access Control" {
  users
  roles
  permissions
  role_user
  permission_role
}

TableGroup "Catalog" {
  categories
  products
  product_images
  product_variants
}

TableGroup "Customers & Benefits" {
  customers
  addresses
  carts
  cart_items
  wishlists
  reviews
}

TableGroup "Orders & Fulfilment" {
  orders
  order_items
  payments
  shipments
}

TableGroup "Support" {
  conversations
  messages
}

// =========================================================
//  RELATIONSHIPS
// =========================================================
// Access control
Ref: role_user.user_id > users.id
Ref: role_user.role_id > roles.id
Ref: permission_role.permission_id > permissions.id
Ref: permission_role.role_id > roles.id

// Catalog
Ref: categories.parent_id > categories.id
Ref: products.category_id > categories.id
Ref: product_images.product_id > products.id
Ref: product_variants.product_id > products.id

// Customers & benefits
Ref: addresses.customer_id > customers.id
Ref: carts.customer_id > customers.id
Ref: cart_items.cart_id > carts.id
Ref: cart_items.product_variant_id > product_variants.id
Ref: wishlists.customer_id > customers.id
Ref: wishlists.product_id > products.id
Ref: reviews.product_id > products.id
Ref: reviews.customer_id > customers.id
Ref: reviews.order_id > orders.id

// Orders & fulfilment
Ref: orders.customer_id > customers.id
Ref: order_items.order_id > orders.id
Ref: order_items.product_variant_id > product_variants.id
Ref: payments.order_id > orders.id
Ref: shipments.order_id > orders.id

// Support
Ref: conversations.customer_id > customers.id
Ref: conversations.assigned_user_id > users.id
Ref: messages.conversation_id > conversations.id
// NOTE: messages.sender_id is polymorphic — no single FK (resolve via sender_type).
```

---

## 2. Key design decisions

**Staff and buyers are separate tables (`users` vs `customers`).**
They have different fields and different login flows. In Laravel, give each its own
**auth guard** (`web` for staff, e.g. `customer` for buyers). Your open migration
`0001_01_01_000000_create_users_table.php` is the staff table — keep it for the owner +
employees. The default Laravel migration also creates `password_reset_tokens` and
`sessions`; those are framework plumbing and aren't shown in the diagram.

**Roles & permissions (RBAC).** `users ⇄ roles ⇄ permissions` via two pivot tables lets the
owner be `super_admin` while an employee is only a `product_manager` or `customer_service`.
This matches the [spatie/laravel-permission](https://spatie.be/docs/laravel-permission)
package if you choose to use it.
- *Simpler alternative:* if you'll only ever have a handful of fixed roles, drop the
  `permissions`/`permission_role` tables and put a single `role` enum column on `users`.
  The pivot design scales better, so I kept it.

**Guest checkout without junk rows.** I made `customers.password` **NOT NULL** (only real
accounts live there) and `orders.customer_id` **NULLABLE** (`NULL` = guest). Guest contact
and shipping details are stored as a **snapshot on the order**.
- *Your original example* instead created a `customers` row for every guest (with
  `password = NULL`). That also works and makes it easy to "claim" an account later — but it
  fills the table with throwaway rows. Either is valid; I went with the snapshot approach.

**Snapshots on orders/order_items.** An order must stay an accurate historical record. So
`orders` copies the shipping address, and `order_items` copies `product_name`, `sku`, and
`unit_price` at purchase time. If a product is renamed, re-priced, or deleted later, past
invoices don't change.

**Variants are the stock unit.** Your sample products (sneakers, t-shirt) have sizes/colours,
so inventory lives on `product_variants`, not `products`. Carts and orders reference a
**variant** (a specific size/colour). A product with no options simply has one variant named
`"Default"`. If you truly never need variants, you can move `stock` onto `products` and skip
that table.

**Account benefits map to tables:**

| Benefit | Tables |
|---|---|
| Persistent shopping cart | `carts`, `cart_items` |
| Order / purchase history | `orders`, `order_items` |
| Saved addresses | `addresses` |
| Wishlist / favourites | `wishlists` |
| Product reviews | `reviews` |

**Customer support chat.** `conversations` + `messages` let `customer_service` staff talk to
buyers (including guests, via `customer_id = NULL`). `messages.sender_id` is polymorphic —
combined with `sender_type` it points at either a customer or a staff user.

**Payments** follow your Midtrans/Xendit + QRIS/bank-transfer flow, plus an `amount`,
`expires_at`, and `paid_at` so you can reconcile gateway webhooks. `shipments` was added to
back the `shipped` order status with a courier + tracking number.

**Conventions.** IDs are `bigint` auto-increment (Laravel's default), money is
`decimal(12,2)`, and every table carries `created_at` / `updated_at` to match Laravel
timestamps.

---

## 3. Optional future extensions

- **Coupons / discounts:** `coupons` (code, type `percent|fixed`, value, min spend, expiry) +
  an `order_coupons` pivot or a `coupon_id` on `orders`.
- **Flexible product options (EAV):** `product_options` ("Size", "Colour"),
  `product_option_values` ("42", "Black"), and a `variant_option_values` pivot — only worth it
  if you outgrow the simple `product_variants.name` approach.
- **Inventory log:** `stock_movements` (variant_id, change, reason, reference) for an audit trail.
- **Notifications / activity log** for the back office.

---

## 4. Dummy data (illustrative)

> `Records` is not standard DBML — most renderers ignore or reject it. This block is here only
> to illustrate the data flow; don't paste it into dbdiagram.io with the schema.

```text
Records products(id, category_id, name, slug, base_price, is_active) {
  1, 1, 'Sepatu Sneakers Lokal', 'sepatu-sneakers-lokal', 250000.00, true
  2, 2, 'Kaos Polos Hitam',       'kaos-polos-hitam',       75000.00, true
}

Records product_variants(id, product_id, sku, name, price, stock) {
  1, 1, 'SNK-42', 'Size 42', NULL, 20
  2, 1, 'SNK-43', 'Size 43', NULL, 15
  3, 2, 'KAOS-L', 'Size L',  NULL, 100
}

// A guest order: orders.customer_id = NULL, contact captured as a snapshot
Records orders(id, order_number, customer_id, status, subtotal, shipping_cost, total_amount, customer_name, customer_email) {
  1, 'INV-20260623-0001', NULL, 'paid', 400000.00, 20000.00, 420000.00, 'Budi (Guest)', 'budi@example.com'
}

Records order_items(id, order_id, product_variant_id, product_name, variant_name, unit_price, quantity, line_total) {
  1, 1, 1, 'Sepatu Sneakers Lokal', 'Size 42', 250000.00, 1, 250000.00
  2, 1, 3, 'Kaos Polos Hitam',       'Size L',   75000.00, 2, 150000.00
}

Records payments(id, order_id, amount, payment_method, payment_status, gateway, gateway_reference) {
  1, 1, 420000.00, 'qris', 'settled', 'midtrans', 'TRX-9F2A77'
}
```
