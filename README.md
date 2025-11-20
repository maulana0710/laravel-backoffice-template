# Laravel Backoffice Template

A comprehensive Laravel 11 REST API template for building e-commerce backoffice systems with multi-branch support, order management, inventory tracking, and voucher/promotional systems.

## Features

### Core Modules
- **Authentication & Authorization** - OTP-based login, API token auth (Sanctum), role-based access control (Spatie)
- **Product Management** - Products, categories, packages/bundles with images
- **Inventory/Stock Management** - Branch-level stock tracking, production ledger, waste tracking
- **Customer Management** - Customer profiles with multiple addresses
- **Order Management** - Full order lifecycle with multiple statuses
- **Payment System** - Multiple payment methods, payment proof tracking
- **Delivery Management** - Multiple delivery options, courier assignment, label printing
- **Voucher/Promo System** - Discount codes with percentage/nominal discounts, usage limits

### Technical Features
- UUID support for all major models
- Soft deletes for orders
- Production code generation
- Geographic hierarchy (Province/City/District/Village)
- API response standardization
- Image storage with URL transformation
- Queue system for async operations
- PDF generation (TCPDF)
- Excel import/export (Maatwebsite)

## Tech Stack

- **Framework**: Laravel 11 (PHP 8.2+)
- **Authentication**: Laravel Sanctum
- **Authorization**: Spatie Laravel Permission
- **Database**: MySQL
- **Caching**: Redis (Predis) / Database
- **PDF**: TCPDF
- **Excel**: Maatwebsite Excel
- **UUID**: Ramsey UUID

## Installation

### Prerequisites
- PHP 8.2+
- Composer
- MySQL
- Node.js & NPM (for frontend assets)

### Setup

1. **Clone the repository**
   ```bash
   git clone <your-repo-url> your-project-name
   cd your-project-name
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install NPM dependencies**
   ```bash
   npm install
   ```

4. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Configure database**

   Update `.env` with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=your_database
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

6. **Run migrations**
   ```bash
   php artisan migrate
   ```

7. **Seed the database** (optional)
   ```bash
   php artisan db:seed
   ```

8. **Create storage link**
   ```bash
   php artisan storage:link
   ```

9. **Start the development server**
   ```bash
   composer dev
   # Or manually:
   php artisan serve
   ```

## Configuration

### Environment Variables

Key environment variables to configure:

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_NAME` | Your application name | Laravel |
| `APP_URL` | Application URL | http://localhost:8000 |
| `STORAGE_URL` | Storage URL for images | http://localhost:8000/storage |
| `DB_*` | Database configuration | - |
| `MAIL_*` | Mail configuration | - |
| `REDIS_*` | Redis configuration (optional) | - |

### Storage URL

Update `STORAGE_URL` in `.env` to point to your production API domain for image URLs:
```env
STORAGE_URL=https://api.yourdomain.com/storage
```

## Project Structure

```
├── app/
│   ├── Console/Commands/     # Artisan commands
│   ├── Enum/                 # HTTP response enums
│   ├── Http/
│   │   ├── Controllers/api/  # API controllers
│   │   ├── Middleware/       # Custom middleware
│   │   ├── Repositories/     # Repository pattern
│   │   └── Requests/         # Form requests
│   ├── Models/               # Eloquent models
│   ├── Providers/            # Service providers
│   └── Services/             # Business logic services
├── config/                   # Configuration files
├── database/
│   ├── migrations/           # Database migrations
│   └── seeders/              # Database seeders
├── routes/
│   ├── api.php               # API routes
│   └── web.php               # Web routes
└── storage/
    └── app/public/           # Public storage
```

## API Routes Structure

```
/api/v1/
├── Authentication
│   ├── POST /login
│   ├── POST /login/request-otp
│   ├── POST /login/validate-otp
│   └── DELETE /logout
├── Master Data (authenticated)
│   ├── /branch
│   ├── /role
│   ├── /product-category
│   ├── /payment-method
│   ├── /product
│   ├── /product-package-categories
│   └── /product-package & /product-package-detail
├── Operations
│   ├── /user (staff management)
│   ├── /customer & /customer-address
│   ├── /voucher
│   ├── /stock (inventory)
│   ├── /order (CRUD + first-order, repeat-order, redeem-voucher)
│   ├── /order-delivery (delivery tracking & label printing)
│   └── /dashboard (analytics)
└── Public Routes
    ├── /confirm-order
    └── /fcapi & /purchase (landing page integration)
```

## Default Users

After seeding, you can login with these default users:

| Role | Email | Password |
|------|-------|----------|
| Super Admin | superadmin@example.com | password |
| Admin | admin@example.com | password |
| Sales | sales@example.com | password |

## Customization Guide

### 1. Update Application Name
- Change `APP_NAME` in `.env`
- Update branding in views/emails

### 2. Modify Product Categories
- Edit `database/seeders/ProductCategorySeeder.php`
- Add your specific categories

### 3. Add New Roles/Permissions
- Use Spatie Permission package
- Create migrations for new permissions
- Assign permissions to roles

### 4. Customize Order Workflow
- Modify `OrderController.php` for order statuses
- Update order number generation in the controller

### 5. Add New Models
- Create model with UUID support
- Create migration
- Create controller with repository pattern
- Add routes in `routes/api.php`

### 6. Configure Delivery Methods
- Seed or create delivery methods via API
- Configure payment types: paid, free, conditional

### 7. Storage Configuration
- Update `STORAGE_URL` for production
- Configure `filesystems.php` for cloud storage (S3, etc.)

## Key Models

| Model | Description |
|-------|-------------|
| User | Staff/admin accounts with roles |
| Customer | End customers |
| Branch | Business locations |
| Order | Main order entity |
| OrderHead | Package groupings in orders |
| OrderDetail | Products in orders |
| Product | Individual products |
| ProductPackage | Bundle packages |
| StockProduct | Inventory tracking |
| Voucher | Discount codes |
| Ledger | Stock movements |

## Running Tests

```bash
php artisan test
```

## Queue Workers

For background job processing:

```bash
php artisan queue:work
# Or with the dev script:
composer dev
```

## Useful Commands

```bash
# Generate IDE helper
php artisan ide-helper:generate

# Clear all caches
php artisan optimize:clear

# Run production optimizations
php artisan optimize

# Generate production code (daily)
php artisan production:generate-code
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Support

For issues and feature requests, please create an issue in the repository.
