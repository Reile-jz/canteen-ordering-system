# C.O.S.T. — Connections Map

**What this is:** every `require` wire in the project, measured from the source — not remembered.
**Totals:** 20 doors · 9 parts · 69 quoted `require` edges + 1 variable edge = **70 connections** · deepest chain = 6 files.
**Companion:** `ARCHITECTURE.md` explains *why* each file exists. This file explains *how they are wired*.

---

## How to read this file

The same map is given twice, on purpose:

| Part | Format | Best for |
|---|---|---|
| **Part 1 — Reference** | Tables, levels, folder trees | Looking something up: "who requires `cart.php`?" |
| **Part 2 — Wire diagrams** | ASCII diagrams | Understanding a flow: "what happens when I open the shop page?" |
| **Part 3 — What it proves** | Conclusions | Why the order is fixed and what breaks if it isn't |
| **Part 4 — Re-measure** | Script | Confirming the numbers after you change something |

**Four terms used throughout:**

| Term | Meaning | Examples |
|---|---|---|
| **Door** | A file with a URL that Apache can run | `index.php`, `buyer/*.php`, `seller/*.php`, `actions/*.php` |
| **Toolbox** | An include that defines functions and prints **0 bytes** | `auth.php`, `dbh.php`, `cart.php`, `config.php` |
| **Worker** | An include that prints HTML (and may query) | `navbar.php`, `footer.php`, `seller_shell.php`, `shop_item_card.php` |
| **Root** | The single deepest file | `db_config.local.php` |

A **door** is the only thing a browser can request. Toolboxes and workers are only reached through a `require` line inside a door — never through the address bar.

Not in this map: CSS and JS. Those are fetched **by the browser** as separate requests, not pasted by PHP. See §2.9.

---

## The numbers

| Measure | Value |
|---|---|
| Doors (files with URLs) | **20** |
| Parts (includes pasted by a door) | **9** |
| Quoted `require` edges | 69 |
| Variable `require` edges | 1 (`config.php` → `db_config.local.php`) |
| **Total connections** | **70** |
| Maximum depth | 5 hops / 6 files |
| Files in `includes/` | 12 — of which **11** are loaded at runtime |
| Doors that load `auth.php` | **20 of 20** |

---

# PART 1 — REFERENCE

## 1.1 Level 0 — the doors (20)

Only these can start a request.

| Folder | File | Kind |
|---|---|---|
| root | `index.php` | public page (placeholder) |
| `buyer/` | `shop_menu.php` | public page — the shop |
| `buyer/` | `cart.php` | public page |
| `buyer/` | `checkout.php` | buyer-only page |
| `buyer/` | `e_receipt.php` | buyer-only page |
| `buyer/` | `my_orders.php` | buyer-only page |
| `buyer/` | `about.php` | public page |
| `buyer/` | `contacts.php` | public page |
| `buyer/` | `shop.php` | redirect only |
| `seller/` | `orders.php` | seller-only page |
| `seller/` | `menu.php` | seller-only page |
| `seller/` | `stock.php` | seller-only page |
| `seller/` | `sales.php` | seller-only page |
| `seller/` | `contacts.php` | seller-only page |
| `seller/` | `order_receipt.php` | seller-only page |
| `actions/` | `auth_process.php` | handler (login/signup/logout) |
| `actions/` | `cart_process.php` | handler (add/set/remove/clear) |
| `actions/` | `order_process.php` | handler (place/cancel order) |
| `actions/` | `seller_process.php` | handler (all seller mutations) |
| `actions/` | `contact_process.php` | handler (inquiry form) |

## 1.2 Level 1 — parts pasted directly by a door (9)

| Part | Prints | Direct doors | Also pasted by |
|---|---|---|---|
| `includes/auth.php` | nothing | **20** (all) | — |
| `includes/dbh.php` | nothing | **14** | `cart.php` |
| `includes/cart.php` | nothing | **6** | `navbar.php` |
| `includes/navbar.php` | top bar | 7 | — |
| `includes/footer.php` | bottom | 7 | — |
| `includes/seller_shell.php` | seller chrome | 6 | — |
| `includes/login_dialog.php` | login popup | 1 (`shop_menu`) | `navbar.php` |
| `includes/shop_item_card.php` | one dish card | 1 (`shop_menu`) | — |
| `includes/cart_summary.php` | order summary box | 2 (`shop_menu`, `checkout`) | — |

## 1.3 Level 2 — pasted by parts, never by doors

| Part | Pasted by | Why |
|---|---|---|
| `includes/config.php` | `auth.php`, `dbh.php` | `APP_BASE`, timezone |
| `includes/cart.php` | `navbar.php` | navbar needs the cart count |
| `includes/dbh.php` | `cart.php` | cart reads live price + stock |
| `includes/login_dialog.php` | `navbar.php` | login reachable from every page |

## 1.4 Level 3 — the root

| File | Reached how | Note |
|---|---|---|
| `includes/db_config.local.php` | `config.php` **line 14**: `$config = require $configFile;` | Loaded through a **variable**, so a search for quoted paths misses it. Holds DB credentials. Never upload or share. |

`includes/db_config.example.php` is the only file in `includes/` that is **never loaded** — it is a template for humans.

## 1.5 The five trees

### (a) The shop page — the exception

```
buyer/shop_menu.php
├── includes/auth.php
│   └── includes/config.php
│       └── includes/db_config.local.php
├── includes/cart.php
│   └── includes/dbh.php
│       └── includes/config.php                (already loaded → no-op)
├── includes/shop_item_card.php               ×14 (once per dish)
├── includes/cart_summary.php                 ×2 (menu tab + cart tab)
└── includes/login_dialog.php

✗ no navbar.php     ✗ no footer.php          typed inline (lines 89–105, 357–366)
```

### (b) Standard public page — `about.php`, `contacts.php`, `e_receipt.php`, `my_orders.php`

```
buyer/about.php
├── includes/auth.php
│   └── includes/config.php
│       └── includes/db_config.local.php
├── includes/dbh.php
│   └── includes/config.php
├── includes/navbar.php
│   ├── includes/cart.php
│   │   └── includes/dbh.php
│   │       └── includes/config.php
│   └── includes/login_dialog.php
└── includes/footer.php
```

### (c) Cart and checkout

```
buyer/cart.php                            buyer/checkout.php
├── auth      → config → db_config        ├── auth → config → db_config
├── cart      → dbh    → config           ├── cart → dbh    → config
├── dbh       → config                    └── cart_summary
├── navbar    → cart, login_dialog
└── footer
```

### (d) Seller pages — one shared master shell

```
seller/orders.php   (also menu, stock, sales, contacts, order_receipt)
├── includes/auth.php
│   └── includes/config.php
│       └── includes/db_config.local.php
├── includes/dbh.php
│   └── includes/config.php
└── includes/seller_shell.php                ← leaf: requires nothing
                                               seller_head() … seller_foot()
                                               (trusts auth + dbh already loaded)
```

### (e) Action handlers — three shapes, no HTML

```
actions/cart_process.php              actions/seller_process.php           actions/auth_process.php
├── auth → config → db_config         ├── auth → config → db_config        ├── auth → config → db_config
└── cart → dbh → config               ├── cart → dbh → config              ├── dbh → config
                                      └── dbh → config                     ├── navbar → cart, login_dialog
                                                                           └── footer
   header(Location)                     header(Location)                    header(Location)
```

## 1.6 Special cases

| Door | Requires | Why it is different |
|---|---|---|
| `index.php` | `auth`, `navbar`, `footer` | Needs no data of its own, so no `dbh.php`. The navbar pulls the DB in for the cart badge. |
| `buyer/shop.php` | `auth` only | Its only job is `header('Location: shop_menu.php?shop_id=…', 301)`. |
| `buyer/shop_menu.php` | 5 parts, **no** navbar/footer | The shop2-main design has its own platform bar and footer. |
| `actions/auth_process.php` | `auth`, `dbh`, `navbar`, `footer` | It doubles as the standalone login **page** on GET, so it needs the chrome. |

## 1.7 Reverse map — every part and who pastes it

| Part | Pasted by | Incoming |
|---|---|---|
| `auth.php` | all 20 doors | **20** |
| `dbh.php` | 14 doors + `cart.php` | **15** |
| `cart.php` | 6 doors + `navbar.php` | **7** |
| `navbar.php` | 7 doors | 7 |
| `footer.php` | 7 doors | 7 |
| `seller_shell.php` | 6 seller doors | 6 |
| `login_dialog.php` | `shop_menu.php`, `navbar.php` | 2 |
| `cart_summary.php` | `shop_menu.php`, `checkout.php` | 2 |
| `shop_item_card.php` | `shop_menu.php` | 1 |
| `config.php` | `auth.php`, `dbh.php` | 2 |
| `db_config.local.php` | `config.php` | 1 |

**Nobody requires anything from `actions/`.** Incoming edges to `actions/*` are zero. Handlers are reached by the browser, never by a `require`.

## 1.8 The deepest chain in the system

```
index.php → navbar.php → cart.php → dbh.php → config.php → db_config.local.php
   L0          L1           L2         L3         L4             L5
```

Six files, one request, one response.

---

# PART 2 — WIRE DIAGRAMS

Each diagram answers: *what does this door call, and in what order?*
`require` = the server pastes that file's code here and runs it. The browser never sees these files.

---

## 2.1 `index.php` — the classic three-way

**What this shows:** the simplest door. Three wires, all level 1, then two of them go deeper.

```
                 index.php  ← the ONLY file Apache runs
                /    |    \
        require  require  require
              /      |      \
             ▼       ▼       ▼
        auth.php  navbar.php  footer.php
          │          │            │
          │          └── calls e(), current_user_role()  ← borrowed from auth
          │                       (only because index.php already loaded it)
          └── defines those functions, prints nothing
```

**Reading it:**

- `index.php` is the only file Apache touched. Three lines inside it pull three more files in.
- `navbar.php` and `footer.php` are **siblings** of `auth.php`, not children. Nothing in `navbar.php` points at `auth.php`.
- The arrow into `navbar.php` is labelled "borrowed from auth" because `navbar.php` *calls* `e()` and `current_user_role()` without loading them. It only works because `index.php` loaded `auth.php` first.
- `auth.php` prints nothing. What you see on screen is what its functions *return*.
- 4 boxes are drawn, but nested pastes add more: `auth → config → db_config.local` and `navbar → cart → dbh`. **8 files executed, 1 request.**

---

## 2.2 `buyer/shop_menu.php` — five wires, no navbar

**What this shows:** the shop page is the odd one out. It borrows five parts but writes its own header and footer.

```
                     buyer/shop_menu.php
                    (the only file Apache runs)
                              │
     ┌────────────┬───────────┼───────────┬────────────┐
     ▼            ▼           ▼           ▼            ▼
 auth.php     cart.php   shop_item_   cart_       login_
  (toolbox)   (toolbox)  card.php    summary.php dialog.php
     │            │      (worker ×14)  (worker ×2) (worker ×1)
     │            │
     │            └── needs the DB ──► dbh.php
     │                                   │
     └── needs APP_BASE ──► config.php ◄─┘
                               │
                               ▼
                       db_config.local.php
```

**Reading it:**

- Five `require` lines inside a 370-line file. Everything else — the platform bar, shop header, tabs, `<main>`, `<footer>` — is typed out in that same file.
- `shop_item_card.php` is pasted inside a `foreach`, so it is **one file used 14 times** on one page load.
- `cart_summary.php` is used twice: once in the Menu tab, once in the Cart tab.
- There is **no arrow to `navbar.php` or `footer.php`** — that is why this page looks different from the rest of the site.
- 5 boxes are drawn; nested pastes add `config`, `db_config.local` and `dbh`. **9 files executed, 1 request.**

---

## 2.3 A standard public page — `buyer/about.php`

**What this shows:** the normal pattern. Navbar and footer are borrowed, and the navbar drags two more files in behind it.

```
                        buyer/about.php
                    (the only file Apache runs)
                              │
     ┌────────────┬───────────┼───────────┬────────────┐
     ▼            ▼           ▼           ▼            ▼
 auth.php     dbh.php    navbar.php   footer.php    (page body)
     │            │           │
     │            │           ├── require cart.php ──► dbh.php ──► config.php
     │            │           └── require login_dialog.php
     ▼            ▼
 config.php   config.php
     └────┬───────┘
          ▼
  db_config.local.php
```

**Reading it:**

- `dbh.php` is asked for **twice** in this diagram: once by `about.php`, once by `cart.php` (which the navbar loads). `require_once` makes the second one a no-op.
- `config.php` is asked for three times (via `auth`, via `dbh` from the page, via `dbh` from the cart). Still parsed once.
- The browser sees one document. It has no idea the navbar was 49 lines of another file.

---

## 2.4 `buyer/cart.php` — the double-load picture

**What this shows:** the clearest example of why `require_once` exists.

```
                          buyer/cart.php
                    (the only file Apache runs)
                              │
     ┌───────────┬────────────┼────────────┬────────────┐
     ▼           ▼            ▼            ▼            ▼
 auth.php    cart.php      dbh.php    navbar.php   footer.php
     │           │            │            │
     │           ▼            ▼            ├──► cart.php ──► dbh.php ──► config.php
     │        dbh.php     config.php      └──► login_dialog.php
     │           │            │
     ▼           ▼            ▼
 config.php  config.php  db_config.local.php

  ▲ cart.php and dbh.php each appear TWICE above.
    Second paste: skipped (require_once). Without it: fatal redeclare.
```

**Reading it:**

- Two independent paths reach `cart.php` and `dbh.php`: the page asks directly, and the navbar asks too.
- With plain `require` this would be a fatal error (*Cannot redeclare*). With `require_once`, the duplicate is silently skipped.
- This is the diagram to show anyone who asks "why `_once`?"

---

## 2.5 `seller/orders.php` — the master shell

**What this shows:** the opposite pattern to the shop page. Here the layout *is* a file, and your content is the hole.

```
                        seller/orders.php
                    (the only file Apache runs)
                              │
        ┌────────────┬────────┴─────────┬─────────────────────┐
        ▼            ▼                  ▼
    auth.php      dbh.php        seller_shell.php
        │            │                  │
        ▼            ▼                  │  seller_head('Orders', 'orders', …)
    config.php   config.php             │    ├─ prints <!doctype html>
        │            │                  │    ├─ prints <head> + CSS
        │            │                  │    ├─ prints platform bar
        │            │                  │    ├─ prints shop header + open/closed
        │            │                  │    └─ prints the tab nav
        │            │                  │
        │            │                  │  … your order table (the actual content) …
        │            │                  │
        │            │                  │  seller_foot()
        │            │                  │    └─ prints </main> footer </body></html>
        │            │                  │
        └────┬───────┘                  ▼
             ▼                    (requires nothing itself)
      db_config.local.php
```

**Reading it:**

- Six seller pages share this shape; only the middle block changes.
- `seller_shell.php` is a **leaf** — it has no `require` lines of its own. It trusts that `auth.php` and `dbh.php` were loaded first, which is why the order in `seller/orders.php` is fixed.
- This is the "layout file you fill with holes" that people expect from a framework. It exists here, but only on the seller side.

---

## 2.6 `actions/cart_process.php` — a door that prints nothing

**What this shows:** handlers are doors too. They are *requested by the browser*, never required by a page.

```
                  actions/cart_process.php
                  (the only file Apache runs)
                              │
              ┌───────────────┴───────────────┐
              ▼                               ▼
          auth.php                        cart.php
              │                               │
              ▼                               ▼
          config.php                      dbh.php
              │                               │
              └───────────────┬───────────────┘
                              ▼
                     db_config.local.php

  Output: none.
  Then:   header('Location: /buyer/shop_menu.php?shop_id=2#menu'); exit;
```

**Reading it:**

- Only two wires. A handler needs the toolbox, not the presentation.
- It loads its own toolbox because it is a **separate request** — nothing from the previous page is still in memory.
- No `navbar`, no `footer`, no HTML at all. That is why the URL bar always ends on a page, never on `actions/…`.
- Verify: no file anywhere requires anything from `actions/` (Part 1.7).

---

## 2.7 `auth.php` as the hub — the view from the top

**What this shows:** the same 20 doors from Part 1, but drawn converging instead of fanning out.

```
 20 doors, all reaching the same toolbox
 ┌───────────┬───────────┬───────────┬───────────┬───────────┐
 │ index.php │ about.php │ cart.php  │checkout   │ orders    │  … +15
 └─────┬─────┴─────┬─────┴─────┬─────┴─────┬─────┴─────┬─────┘
       │           │           │           │           │
       └───────────┴───────────┼───────────┴───────────┘
                               ▼
                          auth.php          ← most-connected file in the project
                               │
                               ▼
                          config.php        ← pasted by both auth and dbh
                               │
                               ▼
                     db_config.local.php    ← the root: credentials
```

**Reading it:**

- One file, twenty customers. A change to `auth.php` reaches every page on its next request.
- `auth.php` is not "called by the browser" — 20 doors each paste it in.
- Because all 20 load it, `e()`, `csrf_check()` and `require_role()` behave identically everywhere.

---

## 2.8 The deepest stack in one picture

**What this shows:** the longest chain of pastes a single click can cause.

```
  L0   index.php                 ← the request starts here
  L1     navbar.php              ← pasted by index.php
  L2       cart.php              ← pasted by navbar.php
  L3         dbh.php             ← pasted by cart.php
  L4           config.php        ← pasted by dbh.php
  L5             db_config.local.php   ← pasted by config.php (root)

  6 files · 1 request · 1 response · 0 extra round trips
```

---

## 2.9 What is *not* on this map

CSS and JavaScript are not `require` holes. They are fetched by the **browser**, after the HTML arrives:

```
  server side (pasted, 1 request)        browser side (fetched, extra requests)
  ──────────────────────────────         ──────────────────────────────────────
  auth.php                               css/theme.css
  cart.php                               css/pages/shop.css
  navbar.php                             js/shop.js
  …                                      assets/shop/*.jpg
```

That is why a missing image or a wrong stylesheet path does **not** produce a PHP error — PHP never touches those files. It just prints `<link>` and `<img>` tags and the browser does the rest.

---

# PART 3 — WHAT THE MAP PROVES

1. **Only doors have URLs.** Everything else is reached by a `require` line. There is no `/includes/auth.php` page anybody is meant to open.
2. **Every door loads `auth.php` — 20 of 20.** Session, escaping, CSRF and role checks therefore exist on every request without exception.
3. **The order is fixed by dependency, not preference.** `auth` must come before `navbar` (navbar borrows `e()`); `dbh` must come before `seller_shell` (the shell queries the shop row).
4. **`require_once` is mandatory** because paths overlap: `buyer/cart.php` asks for `cart.php` and `dbh.php`, and `navbar.php` (inside the same page) asks for them again. Diagram 2.4 is the proof.
5. **Handlers have zero incoming `require` edges.** The browser visits them; pages never include them. This is the boundary between "assembled page" and "separate trip".
6. **The shop page is the one deliberate deviation.** It skips `navbar`/`footer` and prints its own chrome, because its design is different. Everything else follows the five-tree pattern.
7. **One rule generates every diagram above:**

```
door  →  toolbox  →  toolbox  →  root        (prints nothing)
door  →  worker   →  borrows the toolbox     (prints HTML)
```

---

# PART 4 — RE-MEASURE

Run from the project root. Prints every edge and the per-part counts used in this file.

```powershell
$root = (Get-Location).Path
$files = Get-ChildItem -Recurse -File -Filter *.php |
         Where-Object { $_.FullName -notmatch '\\database\\' }
$edges = @()

foreach ($f in $files) {
  $dir = Split-Path $f.FullName -Parent
  $rel = $f.FullName.Substring($root.Length + 1) -replace '\\', '/'
  foreach ($h in (Select-String -Path $f.FullName -Pattern 'require(_once)?\s')) {
    if ($h.Line -match '^\s*(\*|//|#)') { continue }          # skip comments
    $m = [regex]::Matches($h.Line, "(['""])([^'""]+)\1")
    if ($m.Count -eq 0) { continue }                          # variable require
    $lit  = $m[$m.Count - 1].Groups[2].Value
    $base = if ($h.Line -match 'dirname\(__DIR__\)') { Split-Path $dir -Parent } else { $dir }
    $t    = [IO.Path]::GetFullPath((Join-Path $base ($lit.TrimStart('/'))))
    $edges += [pscustomobject]@{
      From = $rel
      To   = ($t.Substring($root.Length + 1) -replace '\\', '/')
    }
  }
}

$edges = $edges | Sort-Object From, To -Unique
"edges: $($edges.Count)"

$edges | Where-Object { $_.From -notmatch '^includes/' } |
  Group-Object To | Sort-Object Count -Descending |
  ForEach-Object { "{0,-32} {1} doors" -f $_.Name, $_.Count }

# the one variable require the regex cannot see:
Select-String -Path includes\config.php -Pattern 'require \$configFile'
```

Expected output after the current tree:

```
edges: 69
includes/auth.php             20 doors
includes/dbh.php              14 doors
includes/navbar.php            7 doors
includes/footer.php            7 doors
includes/cart.php              6 doors
includes/seller_shell.php      6 doors
includes/cart_summary.php      2 doors
includes/login_dialog.php      1 doors
includes/shop_item_card.php    1 doors
```

Plus `config.php` line 14 (`require $configFile`) → `db_config.local.php`, which makes **70**.

---

*Last updated 2026-11-26. Regenerate this file if a `require` line is added or removed — the script in Part 4 is the source of truth.*
