# ONYX – Haute Horlogerie & Luxury Watch Store

A full-stack, college-level BCA e-commerce web application built using **PHP 8, MySQL (PDO), Vanilla HTML5/CSS3, and JavaScript**, running locally on XAMPP (Apache + MariaDB).

---

## 🌟 Quick Start Guide

1. Ensure **Apache** and **MySQL** are running in your XAMPP Control Panel.
2. Open your browser and navigate to:
   - **One-Click Installer / Seeder**: [http://localhost/Onyx/setup.php](http://localhost/Onyx/setup.php)
   - **Storefront Home**: [http://localhost/Onyx/](http://localhost/Onyx/)
   - **Admin Management Portal**: [http://localhost/Onyx/admin/login.php](http://localhost/Onyx/admin/login.php)

---

## 🔑 Default Credentials

| Portal | URL | Email | Password |
| :--- | :--- | :--- | :--- |
| **Master Admin** | `http://localhost/Onyx/admin/login.php` | `admin@onyx.com` | `admin123` |
| **Customer** | `http://localhost/Onyx/login.php` | `customer@onyx.com` | `customer123` |

---

## 📁 Directory Structure

```
c:/xampp/htdocs/Onyx/
├── admin/                        # Admin Portal
│   ├── includes/
│   │   ├── auth_check.php        # Role-based auth protection
│   │   ├── header.php            # Admin topbar & layout header
│   │   ├── sidebar.php           # Admin sticky sidebar menu
│   │   └── footer.php            # Admin scripts & closing tags
│   ├── index.php                 # Dashboard with KPIs & stock alerts
│   ├── login.php                 # Admin login
│   ├── logout.php                # Admin logout
│   ├── products.php              # Product catalog CRUD overview
│   ├── product-add.php           # Add new watch reference form
│   ├── product-edit.php          # Edit existing watch reference
│   ├── product-delete.php        # Delete watch handler
│   ├── categories.php            # Category management CRUD
│   ├── orders.php                # Order list with status filters & search
│   ├── order-view.php            # Order details & fulfillment status updater
│   └── users.php                 # Registered customer directory
├── assets/
│   ├── css/
│   │   ├── style.css             # Main storefront luxury design system
│   │   └── admin.css             # Admin dashboard executive stylesheet
│   ├── js/
│   │   ├── main.js               # Storefront JS (cart, filters, toasts, zoom)
│   │   └── admin.js              # Admin JS (live table search, image preview)
│   └── images/
│       ├── products/             # 20 vector watch dials & uploaded images
│       ├── banners/              # 4 category banner graphics
│       └── logo/                 # ONYX brand insignia
├── database/
│   └── schema.sql                # Complete MySQL schema definition
├── includes/
│   ├── db.php                    # PDO database connection & error catcher
│   ├── functions.php             # Core helpers (auth, cart, formatters, flash)
│   ├── header.php                # Customer page header with meta tags
│   ├── navbar.php                # Sticky glassmorphic navbar with cart count
│   ├── footer.php                # Customer luxury footer with newsletter
│   └── svg_generator.php         # Vector asset generator for timepieces
├── logs/
│   └── error.log                 # Server-side error log
├── index.php                     # Storefront Home Page
├── shop.php                      # Product Listing (Filters, Search, Sort, Pagination)
├── product.php                   # Product Detail Page (Gallery, Specs, Buy Now)
├── cart.php                      # Shopping Bag (Quantity updater, Promo code)
├── checkout.php                  # Fake Checkout (Address, COD / Mock Card / UPI)
├── order-success.php             # Order confirmation & receipt summary
├── orders.php                    # Customer Order History
├── order-details.php             # Order details & visual shipment timeline tracker
├── profile.php                   # Customer profile & password change
├── login.php                     # Customer login (generic error response)
├── register.php                  # Customer registration with server-side validation
├── logout.php                    # Customer logout
└── setup.php                     # One-click web/CLI database installer & seeder
```
