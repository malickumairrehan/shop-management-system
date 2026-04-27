# Shop Management System

A production-ready PHP and MySQL shop management platform with POS workflows, role-based access control, responsive admin screens, customer loyalty, multi-store inventory, supplier management, and reporting.

## Features

- Role-based access control for Admin, Manager, and Staff/User
- Responsive dashboard, POS, product, customer, and reporting screens
- Customer profiles with loyalty point earning and redemption
- Staff profiles, shifts, attendance, and performance tracking
- Multi-store inventory with stock transfer logging
- Supplier and purchase order management
- Urdu product name and receipt support
- CSV export and business reporting
- Environment-based database configuration

## Tech Stack

- PHP
- MySQL / MariaDB
- Bootstrap 5
- jQuery
- DataTables
- Select2
- Font Awesome

## Project Structure

```text
shop-management-system/
├── .github/workflows/      # CI/CD deployment workflow
├── api/                    # JSON API endpoints
├── assets/                 # Shared CSS, fonts, and static assets
├── config/                 # Environment bootstrap and database config
├── database/               # SQL source files
├── modules/
│   ├── controllers/        # Modular API controllers
│   └── services/           # Business services
├── views/
│   └── pages/              # Responsive page views
├── css/                    # Existing CSS assets
├── js/                     # Frontend JavaScript
├── index.php               # Main application shell
├── DBConnection.php        # Compatibility shim to config/DBConnection.php
├── database.sql            # Importable database file
├── .env.example            # Environment template
└── DEPLOYMENT.md           # VPS and auto-deploy guide
```

## Setup

### Requirements

- PHP 7.4+ recommended
- MySQL / MariaDB
- Apache or XAMPP

### Local Installation

1. Copy or clone the project into your web root.
2. Create a MySQL database named `bsms_db`.
3. Import the root schema:

```bash
mysql -u root -p bsms_db < database.sql
```

4. Copy the environment template:

```bash
cp .env.example .env
```

5. Update `.env` with your database credentials.
6. Start Apache and MySQL.
7. Open:

```text
http://localhost/bsms
```

### Default Login

- Username: `admin`
- Password: `admin123`

## Environment Configuration

Database credentials are no longer hardcoded in the connection class.

Use `.env`:

```env
APP_ENV=production
APP_URL=http://localhost/bsms

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=bsms_db
DB_USER=root
DB_PASS=
```

## UI and Responsiveness

The interface has been refactored for:

- Mobile: 320px+
- Tablet: 768px+
- Desktop: 1024px+

Key UI improvements:

- Responsive sidebar and sticky topbar
- Mobile-first page layouts
- Table-to-card stacking on small screens
- Cleaner POS workflow with better spacing and touch-friendly controls
- Shared design system in `assets/css/style.css` and `assets/css/responsive.css`

## Security Improvements

- Environment-based DB configuration
- Session-based auth with RBAC
- Password hashing support
- Input validation on user and transaction flows
- `.env` excluded from Git

## Deployment

Auto deployment is configured through:

- [`.github/workflows/deploy.yml`](./.github/workflows/deploy.yml)

The full VPS setup guide is here:

- [`DEPLOYMENT.md`](./DEPLOYMENT.md)

## Suggested Screenshots

Add screenshots to a `screenshots/` folder and embed them here:

- `screenshots/dashboard.png`
- `screenshots/pos.png`
- `screenshots/products.png`
- `screenshots/customers.png`
- `screenshots/reports.png`

Example:

```md
![Dashboard](./screenshots/dashboard.png)
![POS](./screenshots/pos.png)
```

## Why This Project Stands Out

This project demonstrates:

- PHP application refactoring without breaking legacy behavior
- Modular services and controllers in a traditionally flat codebase
- Production-oriented config and deployment setup
- Real-world retail and POS business workflows
- Responsive UI/UX engineering for operational software

## License

This repository currently does not define a custom production license. Add one if you plan to distribute or commercialize it.
