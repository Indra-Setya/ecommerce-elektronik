# Voltara Electronics — Full-Stack Electronics E-Commerce Platform

A comprehensive single-vendor electronics e-commerce web application built with **Laravel 13**, **Inertia.js v3**, **Vue 3 (TypeScript)**, **Tailwind CSS v4**, and **PostgreSQL**. Designed for flagship electronics retail with multi-variant SKUs, side-by-side technical specification comparison, atomic stock reservation, interactive payment gateway & webhook simulation, serial-number warranty tracking, and an enterprise operations dashboard.

---

## Tech Stack

- **Backend:** PHP 8.3, Laravel 13, Inertia.js Laravel (`^3.8`), Ziggy
- **Frontend:** Vue 3 (`<script setup lang="ts">`), TypeScript, Tailwind CSS v4, Vite 8, Lucide Icons
- **Database:** PostgreSQL
- **Testing & Quality:** PHPUnit 12 (Feature & Unit suites), Laravel Pint, `vue-tsc`

---

## Key Features

### Storefront & Product Discovery
- **Multi-Variant Electronics Catalog:** Categories, official brands, attribute-based variants (color, RAM, storage, edition), SKU management, cost price (COGS), and warranty duration.
- **Technical Specification Matrix & Compare (`/compare`):** Grouped hardware specifications (`Performa`, `Layar`, `Konektivitas`, `Baterai & Daya`) and side-by-side comparison for up to 4 products with a *"Sorot Perbedaan Saja"* (highlight differences) filter.
- **Live Flash Sales & Tech Bundles:** Time-boxed flash sales with live countdown timers, quota tracking, and discounted product bundles.
- **Verified Reviews & Q&A:** Purchase-verified product reviews (rating, pros/cons) restricted to completed orders, plus customer-to-technician Q&A discussions.

### Cart, Checkout & Payment Gateway Simulator
- **Persistent Cart & Guest-to-User Merge:** Guest session carts automatically merge with the authenticated customer's cart upon login or registration.
- **Voucher & Promo Engine:** Supports percentage discounts (with max cap), fixed amount discounts, and shipping subsidies (`VOLTARA10`, `GAMING500K`, `ONGKIRFREE`).
- **Multi-Courier Shipping & Insurance:** Weight- and province-based shipping calculator (JNE REG/YES, SiCepat BEST, J&T EZ, Jabodetabek Instant Courier) with optional 0.5% electronics protection insurance.
- **Atomic Checkout & Stock Reservation:** Uses database transactions and pessimistic row locking (`lockForUpdate()`) to reserve stock during checkout and log every stock movement.
- **Interactive Payment Gateway Simulator (`/payment/{order}`):** Supports Virtual Accounts (BCA, Mandiri, BNI), QRIS, E-Wallets (GoPay, OVO), and 0% Credit Card Installments (3/6/12 months) with HMAC-SHA256 signed webhook logs for both settlement and failure/expiry simulation.

### Customer Portal & Warranty (RMA)
- **Order Tracking & Printable Invoices:** Full status timeline, courier tracking numbers, and printable tax/warranty invoices (`/orders/{order}/invoice`).
- **Serial Number & RMA Warranty Claims (`/warranty-rma`):** Tracks unit Serial Numbers / IMEI per order item, warranty expiration dates, and self-service RMA tickets (`repair`, `replacement`, `refund`).
- **Account & Wishlist:** Multi-address management, loyalty points earned per transaction, and saved wishlist items.

### Enterprise Admin Dashboard (`/admin`)
- **Operations Analytics:** Gross revenue, estimated gross profit (COGS-based), AOV, 14-day revenue bar chart, low-stock variant alerts, and payment webhook inspector.
- **Inventory & Fulfillment:** Product/variant creation, stock & price adjustments backed by `stock_movements`, order status & tracking updates, and Serial Number assignment.
- **Promotions & Support:** Voucher, category, and brand management alongside RMA ticket resolution and Q&A moderation.

---

## Quick Start (One-Command Makefile)

### Prerequisites
- PHP 8.3+ (`pdo_pgsql`, `pgsql`, `gd`, `mbstring`, `xml`, `zip`)
- Composer 2.x
- Node.js 20+ & npm
- PostgreSQL 15+

### 1. Setup & Run in One Command
```bash
make run
```
Or run step-by-step via Makefile:
```bash
make setup     # Copy .env, install composer & npm deps, init PostgreSQL DBs, migrate & seed, build assets
make dev       # Start Laravel & Vite dev servers concurrently
make scenario  # Run full verification: Pint + vue-tsc + Vite build + migrate:fresh --seed + PHPUnit suite
```

### 2. Demo Credentials
| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@voltara.id` | `password` |
| **Customer** | `budi@voltara.id` | `password` |

---

## Testing & Verification

```bash
make quality   # Laravel Pint + TypeScript check (vue-tsc)
make test      # Run PHPUnit Feature & Unit tests on PostgreSQL
```
