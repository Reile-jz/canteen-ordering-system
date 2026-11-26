# C.O.S.T. database package

`cost_db` is the single database behind both shops. Everything the PHP reads
comes from these 7 tables:

| Table              | Purpose                                                           |
| ------------------ | ----------------------------------------------------------------- |
| `shops`            | One row per canteen (`STALL-1` Canteen 1, `STALL-2` Kainah Diner) |
| `users`            | Buyers (self sign-up) and sellers (one per shop, seeded)          |
| `categories`       | Menu categories, per shop                                         |
| `shop_items`       | Dishes: price, stock, `is_available_today`                        |
| `orders`           | One shop per order, pickup, payment, status                       |
| `order_items`      | Name/price snapshots, same-shop enforced by composite FKs         |
| `contact_messages` | Inquiry form; `shop_id NULL` = main dashboard                     |

## Fresh import order

```sql
source 01_schema.sql;
source 02_seed_shops_and_shop2_menu.sql;
source 03_seed_shop1_menu.sql;
source 04_shop_names.sql;
```

All four are re-runnable. `cost_db.sql` is a full snapshot of the working
database (preferred if you just want the current state).

## Sellers

Two seller rows already exist and can never be created through the website:

| Shop | Name | Email |
|---|---|---|
| 1 | Alfred | `sampleemail@gmail.com` |
| 2 | Lebron | `lebron@gmail.com` |

Passwords are stored as bcrypt hashes only, so they cannot be read back — they
can only be reset. `manage_seller.php` is the tool for that (CLI only):

```powershell
# who owns which shop
C:\xampp\php\php.exe database\manage_seller.php list

# set a new password
C:\xampp\php\php.exe database\manage_seller.php reset sampleemail@gmail.com "NewPassword123"

# a new person takes over the shop (same shop_id, menu, orders and sales kept)
C:\xampp\php\php.exe database\manage_seller.php replace 1 "New Seller Name" new@email.com "NewPassword123"

# a shop with no seller yet
C:\xampp\php\php.exe database\manage_seller.php add 2 "Seller Name" seller@email.com "NewPassword123"

# someone leaves for good (nothing is deleted without the literal "yes")
C:\xampp\php\php.exe database\manage_seller.php remove 2 yes
```

`uq_users_shop_id` allows **one seller per shop**, so staff turnover is a
`replace`, never a second account. If the password is omitted, the tool prompts
for it.

Current demo credentials (set 2026-11-26 — change before any real deployment):

| Shop | Email | Password |
|---|---|---|
| 1 | `sampleemail@gmail.com` | `Seller12345` |
| 2 | `lebron@gmail.com` | `Seller12345` |

The older `reset_seller_password.php` still works; it only does the `reset` step.

## Notes

- Stock is reserved when an order is placed and returned when the order is
  cancelled (buyer while Pending, seller while Pending/Preparing).
- `is_available_today` plus `stock` drive the buyer menu; the seller Stock page
  edits both in one submit.
- `shops.is_open` is controlled from the seller dashboard (Open/Close shop).
