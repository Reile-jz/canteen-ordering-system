# C.O.S.T. — File Map

**What this is:** every file in the project, one line each, in the order the folders sit on disk.
**How to read it:** find the folder, find the file, read the line. No prior knowledge needed.
**Related:** `ARCHITECTURE.md` explains how it all works · `CONNECTIONS.md` shows which file loads which · `CHECKLIST.md` is the build status.

**Scale:** 69 files at last count · about 0.7 MB total · 35 of them are PHP.

---

## The 10 files to know first

| File                        | In one line                                                |
| --------------------------- | ---------------------------------------------------------- |
| `index.php`                 | The front door — the welcome page                          |
| `buyer/shop_menu.php`       | The shop page — where students browse and add dishes       |
| `buyer/checkout.php`        | The order form — the first page that needs a login         |
| `actions/order_process.php` | The checkout handler — saves the order and takes the stock |
| `includes/auth.php`         | The login toolbox — who you are, what you may do           |
| `includes/cart.php`         | The cart — remembers your items between pages              |
| `includes/dbh.php`          | The database connection                                    |
| `includes/seller_shell.php` | The seller dashboard frame — every seller page wears it    |
| `seller/orders.php`         | The seller's working screen                                |
| `css/theme.css`             | The main theme — colours, buttons, forms used everywhere   |

---

## The whole directory, at a glance

```
C.O.S.T_Project/
├── index.php                 the front door (placeholder)
├── .htaccess                 web-server rules (blocks docs, dumps)
├── .gitignore                files Git must never upload
├── ARCHITECTURE.md           beginner guide: how it works
├── CONNECTIONS.md            wiring map: which file loads which
├── CHECKLIST.md              build status
├── FILE_MAP.md               this file
├── DEPLOY.md                 how to run it on a fresh XAMPP machine
├── UPDATES.md                running log of updates
├── READTONAVIGATE.md         directory of all .md documents
│
├── includes/    (12)         shared parts — loaded by pages, never visited
├── actions/     (5)          form handlers — save things, then redirect
├── buyer/       (8)          student-facing pages
├── seller/      (6)          the seller dashboard
│
├── css/         (7)          the look — one theme + per-page styles
├── js/          (1)          small tab-switching script
├── assets/      (7)          photos, fallback image, uploads folder
│
└── database/    (13)         SQL, backups, account tools — blocked from the web
```

---

## Root — the front door and the documents

| File | What it does |
|---|---|
| `index.php` | The welcome page. Right now a **placeholder**: a card saying the real landing page is being designed, with three buttons (Browse the menu / About / Contacts). Public — no login needed. |
| `.htaccess` | Server rules for the whole site: blocks `.md`, `.sql`, `.bak`, `.log`, `.ini`, `.env` files from the browser and turns off folder listing. That is why the documents give a 403 — on purpose. |
| `.gitignore` | Tells Git never to upload: the credentials file, the uploads folder, and backup dumps. |
| `ARCHITECTURE.md` | The beginner guide: what every part does and how a click travels. Start here. |
| `CONNECTIONS.md` | The wiring: all 70 `require` connections, as tables and diagrams. |
| `CHECKLIST.md` | How final each part is, plus how to integrate incoming work (landing, theme CSS, contacts). |
| `FILE_MAP.md` | This file. |
| `DEPLOY.md` | How to put the site on any machine with XAMPP and open it at localhost. |
| `UPDATES.md` | The running log — numbered updates with the date, time and what was done. |
| `READTONAVIGATE.md` | The directory of all `.md` documents — start here if lost. |

---

## `includes/` — the shared parts (12 files)

Never opened directly by a browser. Pages load them with `require`.

| File | What it does |
|---|---|
| `auth.php` | The login toolbox: starts the session, knows who is logged in, blocks pages that need a login or a role, escapes text, makes and checks form tokens, shows one-time messages. Prints nothing itself. |
| `dbh.php` | Opens the MySQL connection and gives short helpers: `db_all`, `db_one`, `db_value`, `db_exec`, `db_last_id`. |
| `cart.php` | The shopping cart, kept in the session: add, change quantity, remove, clear, count, total. Also puts stock back when an order is cancelled. |
| `config.php` | Sets the base URL (`/C.O.S.T_Project`) and the timezone (Asia/Manila), then loads the credentials file. Stops with a clear message if the credentials file is missing. |
| `db_config.local.php` | **This machine's** database username, password and base URL. Secret — never upload or share. |
| `db_config.example.php` | A blank template showing which values are needed. Copy it, rename it, fill it in. |
| `navbar.php` | The wine-coloured top bar: links, cart count, and Log in / Log out. Used by 7 public pages. |
| `login_dialog.php` | The login and sign-up popup that appears on any page. |
| `footer.php` | The bottom of every public page. |
| `seller_shell.php` | The seller dashboard frame: `seller_head()` prints the top (bar, shop name, open/closed switch, tabs), `seller_foot()` closes the page. Also the coloured status and payment labels. Worn by all 6 seller pages. |
| `shop_item_card.php` | One dish card: photo, name, description, price, Add button. Printed once per dish — 14 times per shop page. |
| `cart_summary.php` | The "Order summary" box. Shown in the menu tab, the cart tab and checkout — always identical. |

---

## `actions/` — the form handlers (5 files)

Each one receives a submitted form, saves something, and sends the browser back. None prints a page.

| File | What it does |
|---|---|
| `auth_process.php` | Login, sign-up and logout. Checks the password, remembers who you are, then sends **sellers to `/seller/orders.php`** and **buyers to `/buyer/shop_menu.php`**. On a plain visit it shows the standalone login page. |
| `cart_process.php` | Add, change quantity, remove, clear. Updates the session cart, then sends you back to the shop or the cart page. |
| `order_process.php` | The checkout handler. Checks name, mobile, pickup time and payment; then all-or-nothing: takes the stock, creates the order, saves a copy of each dish's name and price, clears the cart, shows the receipt. Also handles "cancel my order" (puts the stock back). |
| `seller_process.php` | Every seller button in one file: move an order to the next status, cancel it, verify or reject a payment, mark a counter order paid, open or close the shop, add/edit/remove a dish, save stock. Everything limited to that seller's own shop. |
| `contact_process.php` | The inquiry form. Checks the message and saves it, tagged with the shop it was sent to (or general). |

---

## `buyer/` — what a student sees (8 files)

| File | What it does |
|---|---|
| `shop_menu.php` | **The main shop page, used by both shops.** Overview / Menu / Cart tabs, the 14 dish cards, the shop's story, the inquiry form, and a link to the other shop. `?shop_id=2` switches shop. |
| `cart.php` | Your cart: items, quantities, remove, total, Checkout button. Open without logging in. |
| `checkout.php` | The order form: name, mobile, pickup time, pay at the counter or by e-wallet (with photo proof), and a note. **The first page that requires a login.** |
| `e_receipt.php` | One order as a receipt you can print or save as PDF. Only your own orders. |
| `my_orders.php` | All your orders with a progress tracker, receipt links, and Cancel while the order is still Pending. |
| `about.php` | What the system is and why. Public. |
| `contacts.php` | The inquiry form and canteen details. Public. |
| `shop.php` | A tiny redirect to `shop_menu.php`, keeping the shop number. Old links keep working. |

---

## `seller/` — the dashboard (6 files)

Every page here checks that you are a seller and shows only your shop's data.

| File | What it does |
|---|---|
| `orders.php` | The working screen: counters per status, one row per order (buyer, mobile, pickup, total, status, payment), and the next action for each. |
| `menu.php` | The dish list with inline edit, add and remove. Dishes with order history are archived, not deleted. |
| `stock.php` | One form to set stock and "available today" for every dish at once, plus quick counters: on the menu, available, low (5 or fewer), out of stock. |
| `sales.php` | A date filter (Today / This week / This month / custom) with three tabs: **Statistics** (numbers and bar charts), **Summary** (by status and by day), **Detailed** (one row per item with buyer name, order number and pickup time). |
| `contacts.php` | Messages buyers sent to this shop (the Inbox tab). |
| `order_receipt.php` | The printable receipt for the counter, for one of your shop's orders. |

---

## `css/` — the look (7 files)

| File | What it does |
|---|---|
| `theme.css` | **The main theme.** The colours (wine, milk, sky), fonts, buttons, forms, tables, top bar, footer and login popup. Everything else builds on it. |
| `pages/shop.css` | The shop-page design: platform bar, shop header, tabs, dish cards, sticky cart bar. **Also worn by the seller pages** — that is why both sides look like one product. |
| `pages/seller.css` | Seller-only extras: panels, filter bar, status chips, stat cards, bar charts, receipt sheet, print rules. |
| `pages/cart.css` | Cart and checkout layout. |
| `pages/placeholder.css` | Styling for the current placeholder `index.php` only. |
| `pages/home.css` | From an earlier landing design. Unused right now, kept for the redesign. |
| `pages/menu.css` | From an earlier menu design. Unused right now, kept for the redesign. |

---

## `js/` — behaviour in the browser (1 file)

| File      | What it does                                                                                                                                                               |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `shop.js` | Switches the shop page's tabs (Overview / Menu / Cart) without reloading, and shows or hides the sticky cart bar. No prices, no cart logic — that all lives on the server. |

---

## `assets/` — pictures and uploads (7 files)

| File | What it does |
|---|---|
| `default-dish.svg` | The fallback dish picture. **All 28 dishes currently use it**, because no dish has a photo set in the database yet. |
| `shop/chicken.jpg` | Shop 1's header photo (set in `shop_menu.php`). Also a spare dish photo. |
| `shop/canteen2.jpg` | Shop 2's header photo. |
| `shop/icetea.jpg` | Spare dish photo — not linked to any dish yet. |
| `shop/mangoshake.jpg` | Spare dish photo — not linked to any dish yet. |
| `shop/sisig.jpg` | Spare dish photo — not linked to any dish yet. |
| `uploads/.htaccess` | Security rule for the uploads folder: files stored there can never run as code. Payment proofs live here with random names. |

To give a dish a real photo: upload it to `assets/shop/`, then set `shop_items.image_path` for that dish (a seller-facing way to do this does not exist yet).

---

## `database/` — SQL, backups and tools (13 files)

Blocked from the browser by its own `.htaccess`, because dumps contain password hashes.

| File                                                   | What it does                                                                                                                                                                 |
| ------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `.htaccess`                                            | Blocks the whole folder from the browser (403).                                                                                                                              |
| `01_schema.sql`                                        | Creates the `cost_db` database and its 7 tables. Fresh setup only.                                                                                                           |
| `02_seed_shops_and_shop2_menu.sql`                     | Adds both shops, shop 2's categories and 14 dishes.                                                                                                                          |
| `03_seed_shop1_menu.sql`                               | Adds shop 1's categories and 14 dishes.                                                                                                                                      |
| `04_shop_names.sql`                                    | Renames shop 2 to **Kainah Diner**.                                                                                                                                          |
| `cost_db.sql`                                          | A full copy of the working database — schema plus data. One file to restore everything.                                                                                      |
| `backups/cost_db_before_shop_names_2026-11-26.sql.bak` | Snapshot taken before renaming shop 2.                                                                                                                                       |
| `backups/cost_db_before_shop1_seed_2026-11-26.sql.bak` | Snapshot taken before adding shop 1's menu.                                                                                                                                  |
| `manage_seller.php`                                    | **The seller account tool** (command line): `list`, `reset`, `replace`, `add`, `remove`. `replace` hands a shop to a new person and keeps its menu, stock, orders and sales. |
| `setup_sellers.php`                                    | The original interactive seeder: one seller per shop with a random password printed once. Still works.                                                                       |
| `reset_seller_password.php`                            | Older single-purpose password reset. Still works; `manage_seller.php reset` does the same.                                                                                   |
| `db_config.example.php`                                | A second copy of the template, kept beside the tools. The `includes/` copy is the one to use.                                                                                |
| `README.md`                                            | Import order, account table, credentials, and the stock rules.                                                                                                               |

---

## Counts

| Folder | Files | What lives there |
|---|---|---|
| root | 10 | front door, server rules, documents |
| `includes/` | 12 | shared parts |
| `actions/` | 5 | form handlers |
| `buyer/` | 8 | student pages |
| `seller/` | 6 | dashboard pages |
| `css/` | 7 | the look |
| `js/` | 1 | tab switching |
| `assets/` | 7 | pictures and uploads |
| `database/` | 13 | SQL, backups, tools |
| **Total** | **69** | |

## The one-line summary per folder

| Folder | In one sentence |
|---|---|
| root | "The door, the rules, and the reading." |
| `includes/` | "Parts other files borrow." |
| `actions/` | "Where buttons go to change something." |
| `buyer/` | "What students see." |
| `seller/` | "What the canteen staff see." |
| `css/` | "What everything looks like." |
| `js/` | "Tab switching in the browser." |
| `assets/` | "Pictures, and a safe place for uploads." |
| `database/` | "Setup, backups, and account tools — never public." |

---

*Last updated 2026-11-27. If you add or remove a file, add or remove its line here — this map is meant to match the folder exactly.*
