# KasiMarket

> A Customer-to-Customer (C2C) e-commerce platform for the South African informal and township economies.

Built for **ITECA3-B12 Deliverable 2** — Eduvos Midrand, Block 2 Week 5.

**Stack:** PHP 8 · MySQL 5.7+ · vanilla JavaScript with jQuery · pure custom CSS · Apache.
**Not used:** No CMS (no WordPress / Wix), no CSS framework, no PHP framework.

---

## Quick start (local with XAMPP)

1. Install **XAMPP** (PHP 8+) from <https://www.apachefriends.org/>.
2. Copy this folder into `xampp/htdocs/kasimarket/`.
3. Start **Apache** and **MySQL** from the XAMPP control panel.
4. Open **phpMyAdmin** (<http://localhost/phpmyadmin>), click *Import*, choose `database/schema.sql`, and click *Go*. The database, all tables, and seed data are created in one step.
5. Open `config/db.php` and confirm the values match your local setup (XAMPP defaults: host `localhost`, user `root`, blank password).
6. Visit <http://localhost/kasimarket/> in your browser.

## Demo accounts

All seed accounts use the password **`password123`**.

| Email | Role |
|---|---|
| admin@kasimarket.co.za | admin |
| moderator@kasimarket.co.za | moderator |
| sipho@example.com | seller |
| lerato@example.com | seller |
| busi@example.com | buyer |
| jabu@example.com | buyer |

## Deploying to InfinityFree

1. Sign up at <https://infinityfree.com/> and create a hosting account.
2. In the control panel, create a **MySQL database** — note the host, name, user, and password.
3. In **phpMyAdmin** for your new database, import `database/schema.sql`.
4. Edit `config/db.php` and replace the four `DB_*` constants with the credentials from step 2.
5. **Change `BASE_URL`** in `config/db.php` from `'/kasimarket'` to `''` (empty string). On InfinityFree your site lives at the domain root, not under a subdirectory.
6. Upload all project files to the `htdocs/` folder using the File Manager or an FTP client (e.g. FileZilla).
7. Visit your free subdomain (e.g. `kasimarket.rf.gd`).

## Project structure

```
kasimarket/
├── config/db.php                 → PDO database connection + site constants
├── includes/
│   ├── auth.php                  → Auth, RBAC, CSRF, audit-log helpers
│   ├── header.php / footer.php   → Main site shell
│   └── admin-header.php / -footer.php → Admin shell (require_role enforced here)
├── assets/
│   ├── css/style.css             → Main site styles (mobile-first, custom)
│   ├── css/admin.css             → Admin sidebar + table styles
│   ├── js/main.js                → Mobile nav, live search, image preview
│   ├── js/admin.js               → Modal handlers, table filter
│   └── uploads/                  → Seller product images go here
├── database/schema.sql           → Full schema + seed data (one-click import)
├── index.php / search.php / product.php  → Public browsing
├── login.php / register.php / logout.php → Auth flow
├── profile.php / messages.php / checkout.php / report.php  → Buyer features
├── seller/
│   ├── dashboard.php             → Seller stats and listings
│   ├── create-listing.php
│   ├── edit-listing.php
│   └── delete-listing.php
└── admin/                        → Protected by require_role(['moderator','admin'])
    ├── index.php                 → Platform dashboard
    ├── users.php                 → CRUD users + assign roles (admin only)
    ├── categories.php            → CRUD categories (admin only)
    ├── reports.php               → Moderation queue (mod + admin)
    ├── products.php              → All listings, with removal action
    └── audit.php                 → Read-only audit log (admin only)
```

## RBAC matrix

| Action | Buyer | Seller | Moderator | Admin |
|---|:-:|:-:|:-:|:-:|
| Browse, search, place orders | ✓ | ✓ | ✓ | ✓ |
| Send messages | ✓ | ✓ | ✓ | ✓ |
| Create / edit own listings | — | ✓ | — | ✓ |
| Report listings | ✓ | ✓ | — | — |
| Access /admin/ | — | — | ✓ | ✓ |
| Review reports / remove listings | — | — | ✓ | ✓ |
| Manage users (CRUD + role assignment) | — | — | — | ✓ |
| Manage categories | — | — | — | ✓ |
| View audit log | — | — | — | ✓ |

> Buyers are automatically promoted to seller when they publish their first listing.

## Security features

- Passwords hashed with `password_hash()` (bcrypt).
- All database access via PDO with parameterised prepared statements.
- CSRF tokens on every POST form (verified server-side).
- `httponly`, `samesite=Lax`, strict-mode session cookies.
- `session_regenerate_id()` on successful login.
- Output escaped with `htmlspecialchars()` in every template (the `e()` helper).
- RBAC enforced at the top of every protected page via `require_role()`.
- All admin actions logged to `audit_logs` with timestamp, user, and IP.
- Self-protection: admins cannot demote, suspend, or delete their own account.
- Soft-delete pattern preserves referential integrity.

## Author

Remoabetswe "Kusa" Matlala — EDUV4956339 — Eduvos Midrand — 2026.
