# C.O.S.T. — Deployment Guide

**The situation this file is for:** you downloaded the whole C.O.S.T. system onto a computer, that computer has (or will have) XAMPP, and you want to open it at `http://localhost/`.

**Related:** `ARCHITECTURE.md` (how it works) · `FILE_MAP.md` (what each file is) · `CONNECTIONS.md` (what loads what) · `CHECKLIST.md` (build status) · `database/README.md` (import details).

*Last updated 2026-11-27.*

---

## 0. First, understand what "localhost" means here

`localhost` is the computer you are sitting at. XAMPP turns **that** computer into a web server. So:

- The site will exist **only on the machine that has the files + XAMPP running**.
- A classmate on their own laptop must do the same steps on their machine — each computer is its own server.
- People on the **same Wi-Fi** can visit your copy from a phone or another laptop — see Section 8.
- Nothing is online. No hosting account is needed.

---

## 1. What is actually inside the download

The download is the finished project folder. Depending on **how** it was shared, a few files may be missing:

|                                                    | ZIP via Google Drive / USB | Downloaded via Git                          |
| -------------------------------------------------- | -------------------------- | ------------------------------------------- |
| All PHP, CSS, JS, SQL                              | ✅ Included                 | ✅ Included                                  |
| Documents (`.md`)                                  | ✅ Included                 | ✅ Included                                  |
| `database/cost_db.sql` (full database snapshot)    | ✅ Included                 | ✅ Included                                  |
| `includes/db_config.local.php` (database settings) | ✅ Usually included         | ❌ **Missing — you must create it (Step 4)** |
| `assets/uploads/` uploaded proofs                  | ✅ Any that existed         | ❌ Excluded (private)                        |
| `database/backups/*.bak`                           | ✅ Usually included         | ❌ Excluded                                  |
|                                                    |                            |                                             |

Two consequences:

1. **With a Git download, Step 4 (creating the config) is mandatory.** The site will refuse to start without it — with a clear message, not a blank page.
2. **With a ZIP download, check the config anyway.** It may still contain the original author's settings, which are almost certainly right for you too (`root`, empty password, `cost_db`), but check `base_url` matches the folder name you use (Step 3).

Nothing else is machine-specific.

---

## 2. Install XAMPP and start the two services

1. Install XAMPP (any recent version — it ships PHP 8.x and MySQL/MariaDB).
2. Open the **XAMPP Control Panel**.
3. Press **Start** on **Apache** and on **MySQL**. Both lines turn green.

If MySQL won't start because port 3306 is busy, another MySQL service is running — stop it in Windows Services (`services.msc`), then start MySQL again in XAMPP.

---

## 3. Put the folder in the right place

Apache serves whatever is inside `C:\xampp\htdocs\`. So the project must end up here:

```
C:\xampp\htdocs\C.O.S.T_Project
```

Drag the downloaded folder into `htdocs` and make sure it is **named exactly** `C.O.S.T_Project`. If you deploy under a different folder name, that is fine too — but you must set `base_url` to match in Step 4.

> The exact name only matters because of the config value in the next step. Pick one and make them agree.

---

## 4. Create the database settings file

This is the step almost everyone misses. The app reads its database settings from:

```
includes/db_config.local.php
```

1. Open the folder `C:\xampp\htdocs\C.O.S.T_Project\includes\`.
2. You will find `db_config.example.php`. **Copy** it and rename the copy to `db_config.local.php`.
3. Make its contents exactly:

```php
<?php
return [
    'host'     => 'localhost',
    'user'     => 'root',
    'password' => '',
    'database' => 'cost_db',
    'base_url' => '/C.O.S.T_Project',
];
```

**`base_url` must match your folder name** (Step 3):

| Your folder under htdocs | `base_url` |
|---|---|
| `C.O.S.T_Project` | `'/C.O.S.T_Project'` |
| `canteen` | `'/canteen'` |
| At the domain root | `''` |

Every link and stylesheet in the app is built from this one value. If it is wrong, pages load but look broken (no CSS) and every button 404s.

---

## 5. Import the database

The website needs a MySQL database called `cost_db`. The download includes a full snapshot: `database/cost_db.sql` — all 7 tables, both shops, all 28 dishes, **and the two seller accounts**.

Open PowerShell and run:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "source C:/xampp/htdocs/C.O.S.T_Project/database/cost_db.sql"
```

No output usually means success. Verify:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "USE cost_db; SELECT shop_id, shop_name, is_open FROM shops;"
```

Expected:

```
1  Canteen 1      1
2  Kainah Diner   0
```

Notes:

- PowerShell cannot use `<` redirects with mysql — the `source` command above is the reliable way.
- If an old `cost_db` already exists with different tables, drop it first for a clean start: `& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "DROP DATABASE cost_db;"` — then import again.
- If you ever need to rebuild from parts instead, import in this order: `01_schema.sql` → `02_seed_shops_and_shop2_menu.sql` → `03_seed_shop1_menu.sql` → `04_shop_names.sql`. That path does **not** include seller accounts — create them with Step 6.

---

## 6. Check the seller accounts

`cost_db.sql` normally brings the two sellers with it. Confirm:

```powershell
cd C:\xampp\htdocs\C.O.S.T_Project
C:\xampp\php\php.exe database\manage_seller.php list
```

Expected:

```
SHOP  CODE      NAME            STATUS   SELLER   EMAIL
#1    STALL-1   Canteen 1       open     Alfred   sampleemail@gmail.com
#2    STALL-2   Kainah Diner    closed   Lebron   lebron@gmail.com
```

- If the list is empty (you built the database from parts), create them:

```powershell
C:\xampp\php\php.exe database\manage_seller.php add 1 "Alfred" sampleemail@gmail.com "Seller12345"
C:\xampp\php\php.exe database\manage_seller.php add 2 "Lebron" lebron@gmail.com "Seller12345"
```

- The demo password for both is **`Seller12345`**. It is stored as a one-way hash — it can be reset, never read back:

```powershell
C:\xampp\php\php.exe database\manage_seller.php reset sampleemail@gmail.com "NewPassword1"
```

- Sellers are **never** created through the website. Buyers sign up themselves; sellers exist only through this tool.

---

## 7. Restore the uploads safety rule (Git downloads only)

Uploaded payment proofs are stored in `assets/uploads/`. The app **creates that folder automatically** when the first proof is uploaded — but the folder also has a security file that a Git download will not include:

`assets/uploads/.htaccess` — its exact contents:

```
# Never execute uploaded files as PHP.
php_flag engine off
Options -Indexes
<FilesMatch "\.(php|phtml|phar|cgi|pl|sh)$">
  Require all denied
</FilesMatch>
```

If your download came by Git, create the folder and this file by hand (a plain text file named exactly `.htaccess`, no `.txt` extension). With a ZIP download this file is already there — verify it exists and move on.

---

## 8. Open the site

```
http://localhost/C.O.S.T_Project/
```

You should see the (placeholder) welcome page with three buttons. The real landing design replaces this file later without changing any of the steps above.

**Optional — order from a phone on the same Wi-Fi:** find the server PC's address (`ipconfig` → IPv4, e.g. `192.168.1.10`) and open `http://192.168.1.10/C.O.S.T_Project/` on the phone. Windows may ask once to allow Apache through the firewall. Every device gets its own cart and login; the same database answers everyone.

---

## 9. Verify the deployment (do not skip)

### 9.1 Pages answer with the right codes

```powershell
foreach ($u in @('index.php',
                 'buyer/shop_menu.php?shop_id=1',
                 'buyer/shop_menu.php?shop_id=2',
                 'buyer/cart.php','buyer/about.php','buyer/contacts.php',
                 'actions/auth_process.php',
                 'buyer/checkout.php','seller/orders.php',
                 'database/cost_db.sql','ARCHITECTURE.md',
                 'assets/uploads/.htaccess')) {
  $code = curl.exe -s -o NUL -w "%{http_code}" "http://localhost/C.O.S.T_Project/$u"
  "$u -> $code"
}
```

| URL | Expected | Why |
|---|---|---|
| index, both shop pages, cart, about, contacts, login page | **200** | Public pages |
| `buyer/checkout.php` | **302** | Requires a login |
| `seller/orders.php` | **302** | Requires a seller login |
| `database/cost_db.sql` | **403** | Blocked on purpose |
| `ARCHITECTURE.md` (any `.md`) | **403** | Blocked on purpose |
| `assets/uploads/.htaccess` | **403** | Server never serves `.ht*` files |

If the 403 rows are not 403, the `.htaccess` rules are being ignored — see Troubleshooting.

### 9.2 The full order flow (~3 minutes)

1. Open **Canteen 1** → add two dishes → cart count shows 2.
2. Checkout → asked to log in → **sign up** as a buyer.
3. Cart is still there → fill name, mobile, pickup time → **Pay at the counter** → place the order.
4. The receipt appears.
5. Log out → log in as `sampleemail@gmail.com` / `Seller12345` → the order shows **Pending**.
6. **Advance** → Preparing → Ready → **Mark paid** → **Complete**.
7. **Sales** → the completed order appears in Statistics and Detailed.
8. Place a second order and cancel it while Pending → the stock comes back.
9. Send an inquiry from **Contacts** → it appears in the seller's **Inbox**.

All nine working = deployment good.

---

## 10. Troubleshooting

| Symptom | Usual cause | Fix |
|---|---|---|
| "Missing includes/db_config.local.php" | Step 4 not done | Create the file |
| Page loads but no styles, links 404 | `base_url` doesn't match the folder name | Step 4 |
| "Access denied for user 'root'" | MySQL credentials wrong | Step 4 (XAMPP default is root, empty password) |
| Import errors / "Unknown database" | MySQL not started, or old `cost_db` present | Start MySQL; drop the old database, re-import |
| Blank white page | PHP error, display off | `C:\xampp\apache\logs\error.log` |
| `database/…` downloads instead of 403 | `.htaccess` ignored | In `httpd.conf`, the htdocs `<Directory>` block needs `AllowOverride All`; restart Apache |
| Seller page bounces to login | Logged in as buyer or not logged in | Use a seller email |
| Shop 2 shows "Currently closed" | Working as intended | Open it from the seller header switch |
| "Call to undefined function e()" | A file loaded without `auth.php` | `require_once …/includes/auth.php` at the top |
| Time/dates look wrong | Timezone | Fixed in `includes/config.php` (Asia/Manila) |

---

## 11. Current state of this build (2026-11-27)

1. `index.php` is a **placeholder** — the real landing design replaces it later.
2. **Kainah Diner is closed**; Canteen 1 is open. Toggle in the seller header.
3. Both seller passwords are the demo value `Seller12345` — change before any real use.
4. One test buyer account exists (`lebronjames@gmail.com`, password unknown). Delete for a clean demo: `DELETE FROM users WHERE user_id = 8;`
5. No dish has a photo — all show `assets/default-dish.svg`.
6. Documents and dumps are 403 by design — read the `.md` files in an editor.
7. Known limitations: no failed-login lockout, list pages capped at 200–500 rows, pickup is same-day only.

---

## 12. Rollback

| Broke | Undo |
|---|---|
| Database | Re-import `database/cost_db.sql` (Section 5) |
| Files | Re-copy the folder into `htdocs` (Step 3) |
| Config | Recreate `db_config.local.php` from the example (Step 4) |
| Demo went sideways | Delete test orders/messages, restock dishes — commands in `ARCHITECTURE.md` |

---

## 13. Never do this

| Don't | Because |
|---|---|
| Upload `includes/db_config.local.php` to GitHub or Google Drive publicly | It holds database credentials |
| Delete `database/.htaccess` or the root `.htaccess` | Password hashes and dumps become downloadable |
| Remove `assets/uploads/.htaccess` | Uploaded files could run as code |
| Put a real password in a screenshot | Demo `Seller12345` is shareable; real ones are not |
| Try to "recover" a password from the hash | Impossible by design — reset it instead |
