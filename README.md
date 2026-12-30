# Remedix — Multi-Role Online Pharmacy

Remedix is a web-based online pharmacy with **prescription verification** and **batch-level expiry tracking**.
Customers order medicines, pharmacists verify prescriptions and manage stock, delivery men deliver and collect cash,
and admins oversee users, orders and reports.

**Stack:** HTML5 · CSS3 · JavaScript (Fetch API) · PHP 8 (PDO) · MySQL · Chart.js
**Course:** CSE 474.3 (Fall 2026), Southeast University

---

## 1. Run it on your PC (XAMPP)

1. Install **XAMPP** (PHP 8+) and open the **XAMPP Control Panel**. Start **Apache** and **MySQL**.
2. Create the database:
   - Open <http://localhost/phpmyadmin>
   - Click **Import**, choose `database/remedix.sql`, then click **Go**.
     (It creates the `remedix` database with tables and demo data.)
3. Open the website. Pick **one** of these:
   - **Option A (Apache):** copy the whole `Remedix` folder into `C:\xampp\htdocs\`, then open
     <http://localhost/Remedix/>
   - **Option B (from VS Code, no copying):** open the `Remedix` folder in VS Code, open a terminal
     (`Ctrl + ~`) and run:
     ```
     C:\xampp\php\php.exe -S localhost:8000
     ```
     then open <http://localhost:8000>. (MySQL must still be running in XAMPP.)
4. If your MySQL user or password is not the XAMPP default (`root` with no password),
   edit `includes/config.php`.

> Product photos load from Unsplash, so you need an internet connection to see them.
> If a photo cannot load, a Remedix placeholder image is shown instead.

## 2. Demo accounts

All demo accounts use the password **`password123`**.

| Role        | Email                     |
|-------------|---------------------------|
| Customer    | customer@remedix.com      |
| Pharmacist  | pharmacist@remedix.com    |
| Delivery    | delivery@remedix.com      |
| Admin       | admin@remedix.com         |

`pharmacist2@remedix.com` and `delivery2@remedix.com` are **pending** accounts, so the admin can test approvals.

## 3. Try the full workflow

1. **Customer:** search "Azithromycin", add it to the cart, check out and upload any image as the prescription.
2. **Pharmacist:** *Prescriptions* → **Approve**. The order becomes *Verified* and stock is deducted from the
   **earliest-expiring, non-expired batch** (FEFO). Then *Orders → Verified* → choose a rider → **Pack & assign**.
3. **Delivery:** **Accept & start delivery** → **Delivered & cash collected**.
4. **Customer:** *My Orders* → track the order timeline, print the invoice and write a review.
5. **Admin:** dashboard charts, approve pending staff, block/unblock users, manage categories/brands,
   and export **CSV** reports (sales, top medicines, stock). Use *Print / Save PDF* for PDF reports.

Order status flow: **Placed → Verified → Packed → Out for Delivery → Delivered** (or **Cancelled**).

## 4. Features (mapped to the proposal)

| Module | What is implemented |
|---|---|
| Authentication | Register, login, logout, role-based access (customer, pharmacist, delivery, admin), password reset with expiring tokens, staff accounts need admin approval |
| Medicine catalog | Categories, brands, search (name / generic / brand) with live suggestions, filters (category, brand, Rx, price), sorting, pagination, product page, related items |
| Cart & checkout | AJAX add-to-cart, wishlist, quantity update, saved addresses, Cash on Delivery, free-delivery threshold |
| Prescriptions | Upload at checkout or standalone, pharmacist approve/reject with note, re-upload after rejection, secure file serving |
| Inventory | Medicines CRUD with image, stock-in by batch (supplier, cost, expiry), suppliers, low-stock & near-expiry alerts, **expired batches blocked from sale**, dispose expired stock |
| Orders | FEFO stock deduction, status history timeline, cancellation with automatic restock, printable invoice |
| Delivery | Assigned orders, accept, mark delivered, cash collected summary |
| Reports | Chart.js dashboard (monthly sales, orders by status, top medicines, sales by category), date-range reports, CSV export, print-to-PDF |
| Admin | Approve pharmacists/delivery men, block/unblock users, categories & brands, all orders, contact messages |

## 5. Security

- Passwords stored with `password_hash()` and checked with `password_verify()` (auto-rehash).
- All SQL uses **PDO prepared statements** (emulated prepares off).
- All output escaped with `htmlspecialchars` (`e()` helper) to prevent XSS.
- **CSRF token** on every form and AJAX request.
- Session ID regenerated on login; HttpOnly + SameSite cookies; simple login throttling.
- Role checks on every protected page (`require_role()`); blocked users are logged out immediately.
- Prescription uploads: MIME check with `finfo`, 5 MB limit, random file names, folder blocked by `.htaccess`,
  files served only to the owner, pharmacists and admins.
- CSV export guards against spreadsheet formula injection.

## 6. Folder structure

```
Remedix/
├── index.php, shop.php, product.php        Store front
├── cart.php, wishlist.php, checkout.php    Shopping
├── orders.php, order.php, invoice.php      Order history, tracking, invoice
├── upload-prescription.php                 Prescription upload
├── login.php, register.php, logout.php     Auth
├── forgot-password.php, reset-password.php
├── profile.php, about.php, contact.php
├── prescription-file.php                   Secure prescription viewer
├── api/            search.php, cart.php    JSON endpoints (Fetch API)
├── pharmacist/     dashboard, prescriptions, orders, medicines, stock, suppliers
├── delivery/       delivery dashboard
├── admin/          dashboard, users, categories, orders, reports, messages
├── includes/       config, db, functions, header, footer, dashboard layout
├── assets/         css/style.css, js/main.js, img/ (logo, placeholder, uploaded product images)
├── uploads/prescriptions/   Uploaded prescriptions (private)
└── database/remedix.sql     Schema + demo data
```

## 7. Notes

- Password-reset emails: localhost has no mail server, so the reset link is shown on screen (demo mode).
  On a live host you would send it with PHPMailer.
- Demo batch expiry dates are relative to the import day, so the near-expiry and expired alerts always show data.
  Re-import `remedix.sql` any time to reset the demo.
- Product photos: [Unsplash](https://unsplash.com) (free to use under the Unsplash License).
  Brand and company names are used only as sample data for this academic project.
