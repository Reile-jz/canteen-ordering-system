# C.O.S.T. — How the system works

**For:** anyone opening this folder for the first time.
**Promise:** by the end you can name every file, say what it does, and follow a click from the browser to the database and back.
**No experience needed.** Every technical word is explained the first time it appears, or listed in §13.

### The documents

| File | Answers | Read it when |
|---|---|---|
| **`ARCHITECTURE.md`** (this file) | "What is this and how does it work?" | First. Start here. |
| **`CONNECTIONS.md`** | "Which file loads which?" | You need the exact wiring — 70 connections, with diagrams. |
| **`FILE_MAP.md`** | "What is each file?" | You want one line per file, in folder order. |
| **`DEPLOY.md`** | "How do I run this on another computer?" | You have XAMPP and want the site on localhost. |
| **`UPDATES.md`** | "What changed, and when?" | You want the update history. |
| **`READTONAVIGATE.md`** | "Which document do I need?" | You're lost — it's the directory of all `.md` files. |
| **`CHECKLIST.md`** | "How final is each part?" | You want the maturity board and integration recipes. |

There is also `database/README.md` (how to import the database). It is deliberately blocked from the web because it contains credentials.

---

## 1. The one big idea

A normal `.html` file is like a **printed page**: whatever is on it is what you get, every time.

A `.php` file is like a **recipe**: the kitchen cooks it fresh for each visitor.

```
you click a link
      ↓
the browser asks the server for a file
      ↓
the server runs that PHP file          ← the recipe is cooked here
      ↓
the server sends back plain HTML
      ↓
the browser draws it                   ← the browser never sees PHP
```

Two facts follow from that, and they explain almost everything else:

1. **The browser can only ask for one file at a time.** That file is the "page". Every other `.php` file it uses is pulled in by the page itself, on the server.
2. **What the browser receives is always plain HTML.** Right-click → View Source on any page in this app and you will see no PHP at all.

### A tiny example

```php
<?php $name = "Alfred"; ?>
<h1>Hello <?= $name ?></h1>
```

The browser receives:

```html
<h1>Hello Alfred</h1>
```

`<?php … ?>` means "run this". Everything outside it is printed as-is.

---

## 2. The three folders (and what each one is for)

Every PHP file in this project is one of three things.

| Folder | Plain name | What it is | Has a web address? | Prints HTML? |
|---|---|---|---|---|
| `index.php`, `buyer/`, `seller/` | **Pages** | What you see | Yes | Yes |
| `actions/` | **Form handlers** | Where a button sends its data | Yes, but you never land there | No |
| `includes/` | **Shared parts** | Reusable pieces used by pages | No | Sometimes |
| `database/` | **Setup files** | SQL, backups, account tools | Blocked on purpose | No |

**Pages** are rooms you can walk into.
**Form handlers** are a service counter: you drop off a form, it writes something down, and sends you back to a room.
**Shared parts** are the fittings inside the rooms — the top bar, the footer, the login check — installed before you walk in.

That is the whole layout. Everything below is detail.

---

## 3. What happens when you click a link

Say you click **"Browse the menu"** on the front page.

```
1. Browser: "GET /C.O.S.T_Project/buyer/shop_menu.php"
2. The server starts running that one file.
3. Line 12: require auth.php      → opens your session, fills the toolbox
4. Line 13: require cart.php      → loads your cart from the session
5. Lines 15–75: it asks the database for shops, categories and dishes
6. Line 76: it starts printing HTML
   … header, tabs, 14 dish cards, footer …
7. Line 370: done. One finished page goes back.
```

Two things worth noticing:

- **Only one file was requested.** The other files joined in because the page asked for them, on the server.
- **The page had to get its data *before* printing.** That is why the top of the file looks like a wall of PHP: it is collecting everything first, then drawing.

---

## 4. What happens when you click a button

Say you click **Add** on a dish. This is the important difference.

```
1. The page printed a <form> that points at /actions/cart_process.php
2. You click → the BROWSER goes to that address. New request.
3. actions/cart_process.php runs, alone, from scratch.
4. It checks the form is genuine, then remembers the item in your session.
5. It does NOT print a page. It answers:
       "Go back to /buyer/shop_menu.php?shop_id=2#menu"
6. The browser obeys, and the shop page loads again — now with 1 item in the cart.
```

Why go through all that?

| Without the redirect | With the redirect |
|---|---|
| Refresh would add the item again | Refresh just redraws the page |
| The URL would say `/actions/…` | The URL stays on a normal page |
| Back button would re-send the form | Back button works normally |

So: **pages show things; handlers change things.** That is the rule.

One more detail that surprises people: **adding to the cart does not write to the database.** It saves a note in your session (see §13). The database is only written when you actually place the order.

---

## 5. The picture to remember

This is one page, drawn completely. `index.php` is the simplest example:

```
                 index.php  ← the ONLY file the server runs
                /    |    \
             loads  loads  loads
              /      |      \
             ▼       ▼       ▼
        auth.php  navbar.php  footer.php
          │          │            │
          │          └── uses e() and current_user_role()  ← borrowed from auth
          │                  (only works because index.php loaded auth first)
          └── defines those helpers, prints nothing
```

Read it like this:

- The top box is the **page**. It is the only thing the browser asked for.
- The three arrows are three lines inside that file: `require …`.
- `auth.php` is a **toolbox**: it hands out helpers and prints nothing.
- `navbar.php` and `footer.php` are **workers**: they print HTML, and they use the toolbox.
- The workers do **not** load the toolbox themselves. The page must load it first. That is why the order matters.

`require` means "paste that file's code here and run it". `require_once` means the same, but only the first time — so a page can ask for the same part twice without breaking.

The shop page is the one exception: it prints its own header and footer, so it does not use `navbar.php` or `footer.php` at all. Its five loads are drawn in `CONNECTIONS.md` §2.2.

---

## 6. What every PHP file does

### 6.1 The front door

| File | What it does |
|---|---|
| `index.php` | The welcome page. Right now it is a **placeholder**: a card saying the real landing page is being designed, with three buttons (Browse the menu, About, Contacts). Public — no login needed. |

### 6.2 `includes/` — the shared parts

You can never open these in a browser. They only exist to be loaded by pages.

| File | What it does | Why it is separate |
|---|---|---|
| `auth.php` | Starts the session, checks who is logged in, blocks pages that need a login, escapes text, creates and checks form tokens, shows one-time messages. | Every page needs these. One copy means one behaviour. |
| `dbh.php` | Opens the MySQL connection and gives short helpers: `db_all`, `db_one`, `db_value`, `db_exec`, `db_last_id`. | No page should write connection code by hand. |
| `cart.php` | The shopping cart: add, change quantity, remove, clear, total. Also puts stock back when an order is cancelled. | The cart lives in the session, so the logic has one home. |
| `config.php` | Sets the base URL and the timezone, and loads the credentials file. | One place to change if the folder moves. |
| `db_config.local.php` | Your machine's database username and password. | Secrets stay out of shared files. Never upload this. |
| `db_config.example.php` | A blank template showing which values are needed. | A new machine knows what to fill in. |
| `navbar.php` | The top bar: links, cart count, and Log in / Log out. | It appears on 7 pages; copying it would let them drift apart. |
| `login_dialog.php` | The login and sign-up popup. | Login is reachable from every page without a separate trip. |
| `footer.php` | The bottom of the page. | Same reason as the navbar. |
| `seller_shell.php` | The seller dashboard frame: `seller_head()` prints the top, `seller_foot()` prints the bottom. Also the coloured status and payment labels. | Six seller pages share one frame instead of six copies. |
| `shop_item_card.php` | One dish card: photo, name, description, price, Add button. | The shop page prints 14 of them; the markup lives in one place. |
| `cart_summary.php` | The "Order summary" box. | Used by the menu tab, the cart tab and checkout — all identical. |

### 6.3 `actions/` — the form handlers

Each one receives a submitted form, saves something, and sends you back. None of them prints a page.

| File | Receives | Does |
|---|---|---|
| `auth_process.php` | login or sign-up form | Checks the password, remembers who you are, then sends **sellers to `/seller/orders.php`** and **buyers to `/buyer/shop_menu.php`**. Also handles logout. On a plain visit it shows the standalone login page. |
| `cart_process.php` | Add, change quantity, remove, clear | Updates your cart in the session, then sends you back to the shop or the cart page. |
| `order_process.php` | the checkout form | Checks the name, mobile number, pickup time and payment. Then, all-or-nothing: takes the stock, creates the order, saves a copy of each item's name and price. Clears the cart and shows the receipt. Also handles "cancel my order". |
| `seller_process.php` | any seller button | Moves an order to the next status, cancels it, checks or rejects a payment, marks a counter order paid, opens or closes the shop, adds/edits/removes a dish, saves stock. Everything is limited to that seller's own shop. |
| `contact_process.php` | the inquiry form | Checks the message and saves it, tagged with the shop it was sent to. |

### 6.4 `buyer/` — what a student sees

| File | What it does |
|---|---|
| `shop_menu.php` | **The shop page, used by both shops.** Tabs for Overview, Menu and Cart. Shows the dishes, the shop's story, an inquiry form, and a link to the other shop. |
| `cart.php` | Your cart: items, quantities, remove, total, and a Checkout button. Readable without logging in. |
| `checkout.php` | The order form: name, mobile, pickup time, pay at the counter or by e-wallet (with a photo of the payment), and a note. **This is the first page that requires a login.** |
| `e_receipt.php` | One order as a receipt you can print or save as PDF. Only your own orders. |
| `my_orders.php` | All your orders, with a progress tracker, receipt links, and a Cancel button while the order is still Pending. |
| `about.php` | What the system is and why it exists. Public. |
| `contacts.php` | The inquiry form and canteen details. Public. |
| `shop.php` | A tiny file that only redirects to `shop_menu.php`, keeping the shop number. Old links still work. |

### 6.5 `seller/` — the dashboard

Every page here starts by checking that you are a seller, and every query is limited to your shop.

| File | What it does |
|---|---|
| `orders.php` | The working screen: counters per status, and one row per order with the buyer, mobile, pickup time, total, status, payment, and the next action. |
| `menu.php` | The dish list with edit, add and remove. |
| `stock.php` | One form to set stock and "available today" for every dish at once, plus quick counters: on the menu, available, low (5 or fewer), out of stock. |
| `sales.php` | A date filter (Today / This week / This month / custom) with three tabs: **Statistics** (numbers and bar charts), **Summary** (by status and by day), **Detailed** (one row per item, with buyer name, order number and pickup time). |
| `contacts.php` | Messages sent to this shop. |
| `order_receipt.php` | The printable receipt for the counter. |

### 6.6 `database/` — not part of the website

Blocked from the browser on purpose (`.htaccess`), because dumps contain password hashes.

| File | What it is |
|---|---|
| `01_schema.sql` | Creates the database and the 7 tables. |
| `02_seed_shops_and_shop2_menu.sql` | Adds both shops and shop 2's menu. |
| `03_seed_shop1_menu.sql` | Adds shop 1's menu. |
| `04_shop_names.sql` | Renames shop 2 to **Kainah Diner**. |
| `cost_db.sql` | A full copy of the working database. |
| `manage_seller.php` | The account tool: `list`, `reset`, `replace`, `add`, `remove`. `replace` hands a shop to a new person and keeps its menu, stock, orders and sales. |
| `setup_sellers.php`, `reset_seller_password.php` | Older tools; still work. `manage_seller.php` does the same jobs. |
| `README.md` | Import order, accounts, and the stock rules. |

**Why seller accounts are made only here:** the public sign-up form must never be able to create a seller. Buyers sign themselves up; sellers are created by whoever runs the site.

---

## 7. The database, in plain words

Seven tables. Think of them as seven sheets of paper.

| Table | Holds | In one line |
|---|---|---|
| `shops` | the two canteens | "Canteen 1" and "Kainah Diner", plus whether each is open |
| `users` | logins | Buyers and sellers in one list; the `role` column says which |
| `categories` | menu sections | Per shop, and in the order to show them |
| `shop_items` | the dishes | Name, price, stock, "available today", active or archived |
| `orders` | one row per order | Which shop, which buyer, pickup time, status, payment |
| `order_items` | the lines of an order | Quantity, plus a **copy** of the dish name and price at that moment |
| `contact_messages` | inquiries | A shop number, or empty for "the website in general" |

### Three design choices worth understanding

**1. A shop is a row, not a file.**
Both shops use the same pages. `shop_menu.php?shop_id=2` changes which rows are read, not which code runs. Adding a third canteen would mean adding a row, not a page.

**2. Prices and names are copied into the order.**
If a seller renames a dish or changes its price tomorrow, yesterday's receipts must not change. So each order line stores its own copy of the name and price.

**3. The database enforces the rules too.**
Not everything is checked in PHP. Some rules are built into the tables themselves:

| Rule | How the database enforces it |
|---|---|
| One seller per shop | A "unique" rule on the shop column |
| A buyer has no shop; a seller must have one | A check on the two columns together |
| One email per account | A unique rule on email |
| An order line cannot point to another shop's dish | Links that must match on both the dish and the shop |
| A dish with past orders cannot be deleted | The link refuses the delete — so the app archives it instead |
| Stock cannot go below zero | Stock is a whole number, and the update only succeeds if enough is left |
| Only the five order statuses exist | The column only accepts Pending, Preparing, Ready, Completed, Cancelled |
| Money has no rounding errors | Prices are stored as exact decimals, never as floating point |

---

## 8. Where the important rules live

When someone asks "where is that handled?", this is the answer.

| Rule | File |
|---|---|
| Browsing is public; login only at checkout | `buyer/checkout.php` (and the other buyer-only pages) |
| One login form; the account type decides where you land | `actions/auth_process.php` |
| Buyers sign up themselves; sellers do not | `actions/auth_process.php` |
| One shop per cart | `includes/cart.php` |
| One shop per order | the database (`orders.shop_id` plus linked order lines) |
| "Available today" plus stock, no dated menu | `shop_items` columns, set in `seller/stock.php` |
| Stock is taken when the order is placed | `actions/order_process.php` |
| Stock comes back when an order is cancelled | `includes/cart.php` (`order_restore_stock`) |
| Buyer may cancel only while Pending | `actions/order_process.php` |
| Seller may cancel while Pending or Preparing | `actions/seller_process.php` |
| Pending → Preparing → Ready → Completed | `actions/seller_process.php` |
| Unpaid → For verification → Paid | `actions/order_process.php` and `actions/seller_process.php` |
| Revenue counts Completed orders only | `seller/sales.php` |
| Pickup today, 7:00 AM to 4:30 PM | `actions/order_process.php` and `buyer/checkout.php` |
| A receipt is private | `buyer/e_receipt.php` (own orders only) |
| A seller only sees their own shop | every seller page and `actions/seller_process.php` |
| Shop names come from the database | every page reads the `shops` table |
| Passwords can be reset, never read | `users.password_hash` |

---

## 9. Keeping it safe, in plain words

| Protection | What it stops | Where |
|---|---|---|
| Every printed value is escaped | Someone typing HTML or a script into a dish name or a message | `e()` in `auth.php` |
| Every form carries a secret token | Another website silently submitting a form as you | `csrf_field()` / `csrf_check()` |
| Protected pages check the account type | Guessing a URL like `/seller/orders.php` | `require_role()` |
| Each seller query is limited to their shop | One stall reading the other's orders by editing a URL | the seller pages and handler |
| Database queries use placeholders | Someone typing SQL into a form | `dbh.php` |
| Passwords are scrambled one-way | Reading passwords out of the database | `password_hash` / `password_verify` |
| The session ID is replaced at login | Someone planting a known session ID | `auth_process.php` |
| Uploads are checked, renamed, and cannot run | Uploading a program disguised as a photo | `order_process.php` and `assets/uploads/.htaccess` |
| `database/` is blocked from the browser | Downloading the dump with password hashes | `database/.htaccess` |
| The "go back" address is validated | Being redirected to an outside site | `seller_process.php` |

---

## 10. Three short stories

**A student orders.**
Opens the shop → adds two dishes (session only, no database yet) → clicks Checkout → is asked to log in → signs up → the cart is still there → fills in the mobile number and pickup time → pays by e-wallet and uploads a photo → the order is saved, stock drops by two, and the receipt appears.

**A seller works the order.**
Sees a red "Pending" order → clicks Advance → Preparing → later Ready → the student is told to collect → hands it over → Completed. The payment moves from "For verification" to "Paid" when the seller checks the photo. That completed order is now counted in Sales.

**A student cancels.**
Still Pending → clicks Cancel → the order becomes Cancelled **and the stock goes back up**, because it was taken when the order was placed. If the seller had already started preparing, the student can no longer cancel — but the seller still can.

---

## 11. When something looks broken

| Symptom | Usual cause | Fix |
|---|---|---|
| Blank white page | A PHP error with errors hidden | Check `C:\xampp\apache\logs\error.log` |
| `Call to undefined function e()` | A page or part was loaded without `auth.php` | Add `require_once …/includes/auth.php` at the top |
| `Cannot redeclare …` | `require` used instead of `require_once` | Change to `require_once` |
| "Headers already sent" | Something printed before a redirect | No spaces or HTML before `<?php` in a handler; no blank line after `?>` |
| Seller page bounces to login | Not logged in, or logged in as a buyer | Log in with a seller account |
| 403 on `database/…` | Working as intended | Open the file in your editor instead |
| Shop page shows no dishes | Wrong `shop_id`, or items marked unavailable | Check `?shop_id=1` or `2`, then the Stock page |
| Add button greyed out | Shop closed, dish sold out, or cart has the other shop's items | Check the message under the button |

---

## 12. Running and checking it

```
Put the folder at:   C:\xampp\htdocs\C.O.S.T_Project
Open:                http://localhost/C.O.S.T_Project/
Database:            MySQL, database `cost_db` (import order in database/README.md)
Demo sellers:        sampleemail@gmail.com  (Canteen 1)
                     lebron@gmail.com       (Kainah Diner)
Password:            Seller12345  ← change before any real use
```

Every PHP file should pass a syntax check:

```powershell
$fail = 0
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object {
  & 'C:\xampp\php\php.exe' -l $_.FullName *> $null
  if ($LASTEXITCODE -ne 0) { $fail++; "FAIL $($_.FullName)" }
}
"failures: $fail"
```

Quick health check (expected: pages 200, seller page 302 when logged out, `database/` 403):

```powershell
foreach ($u in @('index.php','buyer/shop_menu.php?shop_id=1','buyer/shop_menu.php?shop_id=2',
                 'seller/orders.php','database/cost_db.sql')) {
  "$u -> " + (curl.exe -s -o NUL -w "%{http_code}" "http://localhost/C.O.S.T_Project/$u")
}
```

---

## 13. Words you'll meet

| Word | What it means here |
|---|---|
| **Request** | One trip from the browser to the server. |
| **Response** | What comes back: HTML, a redirect, or an error. |
| **Session** | A short note the server keeps about you, tied to a cookie in your browser. This is where the cart lives. |
| **Cookie** | A tiny label your browser shows the server so it recognises you on the next request. |
| **Redirect** | The server saying "not here — go to this address instead". |
| **GET / POST** | Two ways of asking. GET is a normal link. POST is a submitted form. |
| **`require` / `require_once`** | "Paste that file's code here and run it." `_once` skips it if it is already loaded. |
| **Form token** (CSRF) | A secret value in every form so another site cannot submit it for you. |
| **Escape** | Converting `<` and `>` into harmless text so typed HTML is shown, not run. |
| **Hash** | A one-way scramble. You can check a password against it, but cannot turn it back into the password. |
| **Transaction** | All-or-nothing: either every step is saved, or none is. |
| **Primary key** | The unique number that identifies a row. |
| **Link between tables** (foreign key) | A rule that a value must exist in another table. |
| **Fixed list** (enum) | A column that only accepts named values, like the five order statuses. |
| **Archived** | Hidden from the menu but kept, so old receipts still make sense. |

### If you have seen the older, technical version

| Old wording | Plain meaning |
|---|---|
| Post/Redirect/Get | Save the form, then redirect, then show the page |
| State machine | Status only moves in a fixed order |
| Composite foreign key | A link that must match on two columns, not one |
| MIME sniffing | Checking what a file really is, not what it claims |
| Session fixation | Stopping someone from planting a session ID you would reuse |
| Account enumeration | Not revealing whether an email exists |
| Snapshot columns | The copy of the name and price saved with each order line |
| Idempotent | Running it twice gives the same result as once |

---

## 14. Known gaps

Honest list, current as of this rewrite:

1. **`index.php` is a placeholder** — the real landing page is still being designed.
2. **A closed shop is only blocked in the page.** The Add button is disabled and a notice is shown, but the server does not re-check "is this shop open" when the form is submitted.
3. **No hero video or e-wallet QR image** yet.
4. **General inquiries** (sent to the website, not a shop) have no reading screen in the dashboard.
5. **No limit on failed logins.**
6. **Logout is a plain link**, not a form with a token. Low risk, not ideal.
7. **After logging in you land on the shop menu**, not back where you were.
8. **Pickup is same-day only** — there is no pickup date.
9. **Lists are capped** (200 / 500 rows), not paged.
10. **The merge into the team's `COST_Project` folder** has not started. This build must be merged, not copied over.

---

*Last updated 2026-11-27. This file is the beginner guide; `CONNECTIONS.md` holds the exact wiring, `FILE_MAP.md` one line per file, `DEPLOY.md` the setup steps, and `CHECKLIST.md` how final each part is.*
