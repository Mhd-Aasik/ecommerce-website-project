# SmartTech Store
### ICT2152 E-Commerce Implementation — University of Ruhuna

A premium, fully-functional electronics e-commerce platform built with PHP + MySQL.

---

## 🚀 Setup Instructions

### Requirements
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.4+
- Apache (XAMPP / WAMP / LAMP)

### Installation Steps

1. **Extract** this folder into your web server's document root:
   - XAMPP: `C:\xampp\htdocs\SmartTech-Store\`
   - Linux: `/var/www/html/SmartTech-Store/`

2. **Create the database** — import the SQL file:
   - Open phpMyAdmin → Import → select `database.sql`
   - Or run: `mysql -u root -p < database.sql`

3. **Configure database** in `config.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'electronics_shop');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Access the store**: `http://localhost/SmartTech-Store/`

---

## 🔑 Demo Credentials

| Role     | Email                      | Password   |
|----------|----------------------------|------------|
| Admin    | admin@smarttech.lk         | password   |
| Customer | customer@smarttech.lk      | password   |

---

## 📁 Project Structure

```
SmartTech-Store/
├── index.php               # Homepage (hero, categories, featured products)
├── products.php            # Product catalog with search + filter
├── product.php             # Single product detail page
├── cart.php                # Shopping cart
├── checkout.php            # Checkout (Card + COD payment)
├── order_confirmation.php  # Order success page
├── orders.php              # Customer order history
├── wishlist.php            # Customer wishlist
├── login.php               # Login page
├── register.php            # Registration page
├── profile.php             # Customer profile
├── password_reset.php      # Password reset
├── logout.php              # Logout handler
├── config.php              # Database & app configuration
├── database.sql            # Full database schema + seed data
│
├── includes/
│   ├── db.php              # PDO database connection
│   ├── functions.php       # Helper functions (auth, security, helpers)
│   ├── header.php          # Site navigation header
│   └── footer.php          # Site footer
│
├── admin/
│   ├── index.php           # Admin dashboard with metrics
│   ├── products.php        # Add/edit/delete products
│   ├── orders.php          # View & update order statuses
│   ├── order_details.php   # Detailed order view
│   ├── users.php           # User management (role control)
│   ├── header.php          # Admin sidebar layout
│   └── footer.php          # Admin footer
│
├── assets/
│   ├── css/style.css       # Full custom CSS (dark theme, responsive)
│   ├── js/app.js           # JavaScript interactions
│   └── images/             # Static images & placeholder SVG
│
└── uploads/
    └── products/           # Uploaded product images
```

---

## ✅ Features Implemented

### Core E-Commerce
- ✅ User registration with bcrypt hashing
- ✅ Login / logout with session ID regeneration
- ✅ Password reset flow (secure token-based)
- ✅ Profile update page
- ✅ Product listing with search, category, price filter, sort
- ✅ Product detail page with quantity selector, related products
- ✅ Add to cart / update quantity / remove item
- ✅ Wishlist (add / remove)
- ✅ Checkout with full address form
- ✅ Card payment (simulated) + Cash on Delivery
- ✅ Order creation, item mapping, stock deduction
- ✅ Order confirmation page with transaction reference
- ✅ Customer order history

### Admin Panel
- ✅ Dashboard with KPI metrics (users, products, orders, revenue)
- ✅ Low-stock alert widget
- ✅ Top-selling products widget
- ✅ Add / edit / delete products with image upload
- ✅ Order management (view all, filter by status, update status)
- ✅ Order detail page (customer info, items, payment)
- ✅ User management (view all, change role)

### Security
- ✅ `password_hash` / `password_verify` (bcrypt)
- ✅ Session-based authentication
- ✅ Session ID regeneration on login
- ✅ CSRF token on all forms (`csrf_token()` + `verify_csrf()`)
- ✅ PDO prepared statements (no SQL injection)
- ✅ `htmlspecialchars` output escaping on all user data
- ✅ Role-based access control (`require_login()`, `require_admin()`)
- ✅ Admin middleware blocks non-admins from `/admin/*`
- ✅ File upload MIME type validation

### Database (7 tables)
- `users` — Customers & admins
- `categories` — Product categories
- `products` — Product catalog
- `cart_items` — Shopping cart (DB-persisted)
- `orders` — Order records
- `order_items` — Order line items
- `payments` — Payment records with method & status
- `wishlist_items` — Customer wishlists
- `password_resets` — Secure reset tokens

---

## 🎨 Design

- **Theme**: Deep navy + electric blue dark mode
- **Fonts**: Syne (headings) + DM Sans (body)
- **Fully responsive**: Mobile-first grid system
- **Custom CSS**: No Bootstrap dependency — pure custom design tokens
- **Animations**: Fade-up reveals, hover effects, floating hero badge

---

## 🧪 Test Cases

| Test Case                         | Expected Result                          |
|----------------------------------|------------------------------------------|
| Login with wrong password         | "Invalid email or password" shown        |
| Register with duplicate email     | "Email already registered" shown         |
| Add to cart (logged out)          | Redirected to login                      |
| Checkout with empty cart          | Redirected to cart with error            |
| Card payment without details      | Validation error shown                   |
| COD payment                       | Order created with "pending" status      |
| Admin access by customer user     | Redirected to login                      |
| Delete product as admin           | Product removed from catalog             |
| Update order status               | Status updated in database               |
| Submit form without CSRF token    | 419 Invalid security token               |
