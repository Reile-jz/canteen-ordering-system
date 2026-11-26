# C.O.S.T. — Build Checklist

**Generated:** 2026-11-26 (after audit) · **Updated:** 2026-11-27 — maturity board, integration recipes, stale "missing" items resolved.

> **Documents**
>
> | File | Purpose |
> |---|---|
> | `ARCHITECTURE.md` | Beginner guide — what every file does and how the app works |
> | `CONNECTIONS.md` | Every `require` connection in the project (70), as tables and diagrams |
> | `FILE_MAP.md` | Every file in the folder, one line each |
> | `DEPLOY.md` | How to put the site on any machine with XAMPP and open it at localhost |
> | `UPDATES.md` | The running log — numbered updates with date, time, what changed |
> | `READTONAVIGATE.md` | The directory of all `.md` files — start there when lost |
> | `CHECKLIST.md` (this file) | How final each part is + how to integrate incoming work |

---

## Where the project stands

**The team's judgment, 2026-11-27:** only the **database**, the **two shops + their ordering flow**, and the **seller pages** are near-final (≈80%). **Everything else is a placeholder, an early version that will still change, or not built yet.** Don't polish those — integrate the incoming work instead (recipes below).

| Level | Meaning |
|---|---|
| 🟢 **Semi-final (~80%)** | Works, tested, close to the submission shape. Only small gaps left. |
| 🟡 **Working, early stage** | Functional today, but expected to be redesigned or replaced. Not for polishing. |
| 🟠 **Placeholder / not done** | A stand-in, or missing entirely. |

| Area | Level | The files |
|---|---|---|
| **Database** | 🟢 ~80% | `database/01_schema.sql`, `02_seed…`, `03_seed…`, `04_shop_names.sql`, `cost_db.sql`, `backups/`, `manage_seller.php` |
| **The two shops + the ordering flow** | 🟢 ~80% | `buyer/shop_menu.php`, `cart.php`, `checkout.php`, `e_receipt.php`, `my_orders.php`, `shop.php` · `includes/cart.php`, `cart_summary.php`, `shop_item_card.php` · `actions/cart_process.php`, `order_process.php` · `js/shop.js` · `css/pages/shop.css`, `css/pages/cart.css` |
| **Seller dashboard** | 🟢 ~80% | `seller/orders.php`, `menu.php`, `stock.php`, `sales.php`, `contacts.php`, `order_receipt.php` · `actions/seller_process.php` · `includes/seller_shell.php` · `css/pages/seller.css` |
| Core engine the three above run on | 🟢 ~80% | `includes/auth.php`, `dbh.php`, `config.php`, `db_config*.php`, the three `.htaccess` rules |
| Public shell (top bar, login popup, footer) | 🟡 | `includes/navbar.php`, `login_dialog.php`, `footer.php`, `actions/auth_process.php` |
| About + Contacts pages | 🟡 | `buyer/about.php`, `buyer/contacts.php`, `actions/contact_process.php` |
| Global theme | 🟡 | `css/theme.css` — works, but its fate depends on the incoming design (recipe B) |
| **Landing page** | 🟠 placeholder | `index.php` + `css/pages/placeholder.css` — real design is being made by a teammate |
| Earlier design leftovers | 🟠 unused | `css/pages/home.css`, `css/pages/menu.css` — kept for reference only |
| Media | 🟠 missing | dish photos (all 28 rows show `default-dish.svg`), e-wallet QR image, hero video |
| **Merge into the team's `COST_Project`** | 🟠 not started | the final step — do it last, after the pieces above land |

### What the remaining ~20% of the semi-final parts is

| Area | Still missing before calling it 100% |
|---|---|
| Database | Dish photos not set (`shop_items.image_path` is NULL for all 28); pickup window 7:00–16:30 hardcoded — needs official confirmation |
| Shops + ordering | A closed shop is only blocked in the page — the server does not re-check `shops.is_open` when the form is submitted; hero images hardcoded (`chicken.jpg` / `canteen2.jpg`); e-wallet QR image missing |
| Seller | General inquiries (`contact_messages.shop_id IS NULL`) have no reading screen in the dashboard; no failed-login lockout (app-wide, but it matters most here) |

---

## ✅ DONE — Core infrastructure

| Item | Status | Notes |
|---|---|---|
| Database schema (7 tables, 9 FKs, 5 CHECKs) | ✅ Live | Verified via SQL |
| Both shops seeded (28 items, stock=20, available=1) | ✅ Live | Shop 1 = Canteen 1 (open), Shop 2 = Kainah Diner (closed) |
| `includes/dbh.php` (mysqli, prepared helpers) | ✅ | |
| `includes/config.php` + `db_config.local.php` | ✅ | Local credentials — never upload |
| `includes/auth.php` (login, role, CSRF, flash, esc) | ✅ | Loaded by all 20 doors |
| `includes/navbar.php` / `footer.php` | ✅ | |
| `includes/cart.php` (session, one-shop, stock clamp, restore) | ✅ | |
| `includes/cart_summary.php` | ✅ | |
| `includes/login_dialog.php` | ✅ | |
| `includes/seller_shell.php` | ✅ | |
| `includes/shop_item_card.php` | ✅ | |
| `actions/auth_process.php` (login/signup/logout/redirect) | ✅ | Sellers → `/seller/orders.php`, buyers → `/buyer/shop_menu.php` |
| `actions/cart_process.php` | ✅ | |
| `actions/order_process.php` (transaction, stock deduct, proof upload) | ✅ | Stock reserved at order time |
| `actions/seller_process.php` (all seller handlers) | ✅ | 10 operations, all shop-scoped |
| `actions/contact_process.php` | ✅ | Built 2026-11-26 — was previously missing |
| `css/theme.css`, `css/pages/*.css` | ✅ | `home.css` / `menu.css` unused leftovers |
| `js/shop.js` (tabs, jumps, sticky bar) | ✅ | |
| `assets/default-dish.svg`, `assets/uploads/.htaccess` | ✅ | |

## ✅ DONE — Buyer pages

| Page | Status | Notes |
|---|---|---|
| `index.php` | ✅ works | **Placeholder design** — real landing incoming (recipe A) |
| `buyer/shop_menu.php` (canonical, both shops) | ✅ | 370 lines, DB-driven shop names |
| `buyer/shop.php` | ✅ | 301 redirect to `shop_menu.php` |
| `buyer/cart.php` | ✅ | |
| `buyer/checkout.php` | ✅ | Login gate, pickup, mobile, payment, proof upload |
| `buyer/e_receipt.php` | ✅ | Print / save PDF |
| `buyer/my_orders.php` | ✅ | Tracker, cancel while Pending (stock restored) |
| `buyer/about.php` | ✅ | |
| `buyer/contacts.php` | ✅ | Works — early design, teammate version may replace it (recipe C) |

## ✅ DONE — Seller pages

| Page | Status | Notes |
|---|---|---|
| `seller/orders.php` | ✅ | Filters, status buttons, payment verify |
| `seller/menu.php` | ✅ | Full CRUD; items with order history are archived, not deleted |
| `seller/stock.php` | ✅ | Bulk stock + available-today, stat cards |
| `seller/sales.php` | ✅ | Date filter + Statistics / Summary / Detailed |
| `seller/order_receipt.php` | ✅ | Printable counter copy |
| `seller/contacts.php` (Inbox) | ✅ | Built 2026-11-26 — was previously missing. General inquiries (no shop) not shown yet |

## ✅ DONE — Deployment & QA on this machine

| Step | Status |
|---|---|
| Deployed to `C:\xampp\htdocs\C.O.S.T_Project` (robocopy /MIR) | ✅ |
| `php -l` on every PHP file → 0 failures | ✅ |
| HTTP smoke test (25 checks: 200/302/403 as designed) | ✅ |
| `.htaccess` blocks verified (`.md`, `.sql`, `database/` → 403) | ✅ |
| Both seller accounts verified, login lands on own dashboard | ✅ |
| Docs written: ARCHITECTURE, CONNECTIONS, FILE_MAP, DEPLOY, this file | ✅ |

---

## How to integrate incoming work (the non-semi-final pieces)

**The golden rule: this folder is the base.** Incoming work is added **into** it — never the other way around, never a wholesale overwrite.

Before touching anything:

```powershell
$stamp = Get-Date -Format 'yyyyMMdd-HHmm'
robocopy "C:\xampp\htdocs\C.O.S.T_Project" "C:\backup\cost-$stamp" /MIR
```

### Recipe A — incoming `index.php` (the landing design)

1. Set the old one aside: rename `index.php` → `index.placeholder.php` (the backup exists anyway).
2. Drop the new file in as `index.php`. Pure HTML is valid PHP — no conversion needed.
3. Wire it — **minimal first (recommended):**

   | Their button | Change the link to |
   |---|---|
   | Log in | `/C.O.S.T_Project/actions/auth_process.php` |
   | Sign up (if separate) | `/C.O.S.T_Project/actions/auth_process.php?mode=signup` |
   | Order now / Menu | `/C.O.S.T_Project/buyer/shop_menu.php` |
   | About | `/C.O.S.T_Project/buyer/about.php` |
   | Contacts | `/C.O.S.T_Project/buyer/contacts.php` |

   Remove any modal trigger from the login button (`data-open-modal`, `onclick`) — a plain `<a href>` is what we want. Their CSS is untouched, and the page still works if MySQL is down. **This is the whole integration for Option A.**

   *Full version (later, optional):* `require_once __DIR__.'/includes/auth.php';` at the very top, `require navbar.php` after `<body>`, `require footer.php` at the end, `theme.css` loaded before their CSS so theirs wins. Only do this once the minimal version works — it makes the page depend on MySQL.

4. Check their asset paths for the domain-root trap — any `src="/…"` or `href="/…"` must get the folder name added or the slash dropped:
   ```powershell
   Select-String -Path index.php -Pattern '(src|href)="/'
   ```
5. Test: landing returns 200 with **their** design; every button lands where it should; log out returns to the landing (already true — `auth_process.php` redirects to `index.php`).
6. Record it: update the `FILE_MAP.md` row and the board above.

### Recipe B — incoming theme CSS

First decide which case you are in:

**Case 1 — their CSS styles only the landing page.**
Save it as `css/pages/landing.css` and load it on `index.php` only, after `theme.css`. Nothing else in the app changes. Safe by construction.

**Case 2 — their CSS is the new global look (replaces `theme.css`).**
This touches every page, so:

1. Rename `css/theme.css` → `css/theme-v1.css.bak` (kept; `.bak` is web-blocked).
2. Put theirs in place as `css/theme.css`.
3. Port over any class names the app expects that theirs doesn't define — the navbar and footer, buttons, form and table styles, flash messages, and the login-dialog classes. (Grep `class="` across the pages if unsure.)
4. Re-test **every** page family: landing, shop (both tabs), cart, checkout, all six seller pages, and a printed receipt.

**Never** restyle one page by editing `theme.css` directly — shop, cart and seller pages depend on it as it is. Add a `css/pages/*.css` overlay instead.

### Recipe C — incoming contacts (a teammate's design or version)

The backend is done and must survive any redesign. The contract:

| Contract | Value |
|---|---|
| Form posts to | `actions/contact_process.php` |
| Fields | `name`, `email`, `shop_id` (1 / 2 / empty = general), `message` |
| Must keep | `csrf_field()` in the form, `e()` on every printed value |
| Saved to | `contact_messages` table |
| Read by | `seller/contacts.php` (Inbox, own shop only) |

To apply their design: keep `buyer/contacts.php` as the file and URL — replace only the HTML/CSS inside it. Keep the PHP block at the top, the form action, the field names, `csrf_field()` and `e()`. Their CSS becomes `css/pages/contacts.css`, loaded only on that page. If their work is a standalone `contact.html`, copy the markup **into** `buyer/contacts.php` — don't add a second URL.

### Recipe D — any other incoming piece (general)

| # | Step |
|---|---|
| 1 | Back up (command at the top of this section) |
| 2 | List name collisions first — same-name files: theirs should win only for `index.php` and CSS they own |
| 3 | Copy with `robocopy … /E` — adds and updates, **deletes nothing**. Never `/MIR` into this folder |
| 4 | Wire their links (`.html` → `.php`, app URLs) |
| 5 | Keep the contracts (table below) |
| 6 | `php -l` loop → 0 failures |
| 7 | Test the affected flow end-to-end (e.g. contacts: submit form → it appears in the seller's Inbox) |
| 8 | Deploy to `htdocs` (`/MIR`, or `/E` if uploads exist) |
| 9 | Record it: one line in `FILE_MAP.md`, update the board above |

### The contracts — what incoming work must never change

| Contract | Detail |
|---|---|
| Database names | Tables and columns exactly as in `database/01_schema.sql` |
| Action endpoints | `actions/*.php` and their POST field names |
| Guards | `require_role(...)` stays at the top of protected pages |
| Escaping + tokens | `e()` on output, `csrf_field()` / `csrf_check()` on every form |
| `base_url` rule | `'/C.O.S.T_Project'` must match the folder name under `htdocs` |
| Shop names | Always read from the `shops` table — never hardcode |

---

## ⚠️ Open decisions (small, need a human)

| Question | Current state |
|---|---|
| Pickup window 7:00 AM–4:30 PM hardcoded — official policy? | Assumed; confirm |
| Shop #1 name "Canteen 1" — final for the submission? | DB is the source of truth; confirm |
| `theme.css` fate when the landing lands | Recipe B, Case 1 or Case 2 — decide when the CSS arrives |
| Demo passwords (`Seller12345`) | Change before anything public or graded |

## ❌ NOT DONE

| Item | Note |
|---|---|
| Real landing page | Placeholder until a teammate's `index.php` arrives (recipe A) |
| Dish photos | All 28 rows show `default-dish.svg`; upload to `assets/shop/` and set `shop_items.image_path` |
| E-wallet QR image, hero video | Referenced by the flow, asset not made |
| Closed-shop server-side check | Currently UI-only |
| Failed-login lockout | None; bcrypt slows guessing but the form can be hammered |
| Reading screen for general inquiries | `contact_messages.shop_id IS NULL` has no dashboard view |
| **Merge into the team's `COST_Project`** | **The last step.** Copy our app folders in (`/E`, never `/MIR`), replace only `index.php`, preserve every team file |

## 📋 NEXT ACTIONS (in order)

1. Collect the incoming pieces: landing `index.php`, theme CSS, contacts design.
2. Integrate each with recipe A / B / C above — minimal first, test, then deepen.
3. Add media: dish photos, e-wallet QR, hero video.
4. Re-run the verification in `DEPLOY.md` §9 after each integration.
5. Fix small gaps from the ❌ list if time allows (closed-shop server check is the cheapest win).
6. Final merge into `COST_Project` — last, after everything above.
7. Change both demo passwords before the demo.

## 📝 NOTES

- **All PHP files pass `php -l`** (0 failures across 35 files).
- Everything here was verified with text tools only (file reads, SQL, HTTP status codes) — no vision tools.
- `buyer/shop.php` is a permanent 301 redirect; nothing points at it except old links.
- Old Phase-2 handoff notes ("`contact_process.php` missing", "`seller/contacts.php` missing", "`_probe.php` to delete") are **resolved** — both pages exist, the probe is gone.

---

*End of checklist — updated 2026-11-27. The board above is the truth about how final each part is; `FILE_MAP.md` says what each file is; `DEPLOY.md` says how to run it.*
