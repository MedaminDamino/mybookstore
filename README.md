# MyBookstore - Symfony E-Commerce Application

A professional, modern online bookstore built with Symfony 7.4, featuring a clean Bootstrap 5 UI, comprehensive book catalog, shopping cart, and order management system.

## Features

### 🎨 Design & UI
- **Modern Bootstrap 5 Design System**: Professional, responsive, mobile-friendly interface
- **Component-Based Architecture**: Reusable navbar, footer, and flash message components
- **Polished Pages**: Hero sections, featured books, category grids, and more
- **Error Pages**: Custom 404 and 500 error pages with consistent design

### 📚 Book Catalog
- **Advanced Search & Filters**: Search by keyword, category, publisher, author, and price range
- **Sorting Options**: Sort by title, price, or newest
- **Pagination**: Efficient pagination using KnpPaginatorBundle
- **SEO-Friendly URLs**: Slug-based routing for books (`/books/{slug}`)
- **Book Details**: Comprehensive book pages with cover images, descriptions, and stock status

### 🛒 Shopping Cart
- **Session-Based Cart**: Fast, efficient cart stored in session
- **Quantity Management**: Update quantities and remove items easily
- **Stock Validation**: Real-time stock checking before adding to cart
- **Cart Badge**: Visual indicator showing item count in navbar

### 💳 Checkout Process
- **Multi-Step Checkout**: Address selection → Review → Confirmation
- **Order Management**: Complete order history for users
- **Stock Updates**: Automatic stock reduction upon order confirmation

### 👤 User Management
- **Role-Based Access Control**: 
  - `ROLE_ABONNE`: Regular users (can shop and place orders)
  - `ROLE_AGENT`: Staff (can access admin dashboard)
  - `ROLE_ADMIN`: Administrators (full access including user management)
- **Profile Management**: Edit profile, change password, manage addresses
- **Password Reset**: Admin can reset user passwords via email

### 🔧 Admin Dashboard (EasyAdmin)
- **Full CRUD Operations**: Manage Authors, Publishers, Categories, Books, Orders, Users
- **Cover Image Upload**: Upload book covers with preview
- **User Management**: Role assignment and password reset (admin only)
- **Order Tracking**: View and manage customer orders

### 📊 Data & Fixtures
- **Comprehensive Fixtures**: 
  - 12-20 Categories
  - 10-20 Publishers
  - 30-60 Authors
  - 200-500 Books with realistic data
- **Default Users**: Pre-configured test accounts
- **Cover Images**: Default cover image handling

## Installation

### Prerequisites
- PHP 8.2 or higher
- Composer
- MySQL/MariaDB or PostgreSQL
- Symfony CLI (optional but recommended)

### Step 1: Clone and Install Dependencies

```bash
git clone <repository-url>
cd mybookstore
composer install
```

### Step 2: Configure Environment

Copy `.env` to `.env.local` and configure your database:

```bash
cp .env .env.local
```

Edit `.env.local` and set your database credentials:

```env
DATABASE_URL="mysql://user:password@127.0.0.1:3306/mybookstore?serverVersion=8.0&charset=utf8mb4"
```

### Step 3: Create Database and Run Migrations

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### Step 4: Load Demo Data

You can load demo data using either method:

**Option 1: Using Doctrine Fixtures (recommended)**
```bash
php bin/console doctrine:fixtures:load
```

**Option 2: Using the custom command**
```bash
php bin/console app:load-demo-data
```

To purge existing data and reload:
```bash
php bin/console app:load-demo-data --purge
```

**Note:** The fixtures are organized into separate classes for better maintainability:
- `UserFixtures`: Creates users (admin, agent, regular users)
- `CategoryFixtures`: Creates 12-20 book categories
- `PublisherFixtures`: Creates 10-15 publishers
- `AuthorFixtures`: Creates 30-60 authors
- `BookFixtures`: Creates 200-400 books with relationships
- `AddressFixtures`: Creates addresses for users

Fixtures use `DependentFixtureInterface` to ensure proper loading order.

This will create:
- **12-20 Categories**: Fiction, Science Fiction, Fantasy, Romance, Thriller, Mystery, Biography, History, Philosophy, Psychology, Programming, Web Development, AI & Data Science, Business, Self Improvement, and more
- **10-15 Publishers**: O'Reilly Media, Penguin Random House, HarperCollins, Packt Publishing, Wiley, Springer, Pearson, Hachette, and more
- **30-60 Authors**: Realistic author names generated with Faker
- **200-400 Books**: Complete with titles, descriptions, prices, stock, ISBNs, and relationships
- **Default test users**: See Test Accounts section below
- **User addresses**: Default addresses for all users

All books will have:
- Unique slugs (SEO-friendly URLs, auto-generated with uniqueness handling)
- Unique ISBNs (13-digit ISBNs)
- Realistic prices (5.99 - 89.99 TND)
- Stock levels (mostly in stock, some out of stock)
- 1-3 authors per book
- Default cover images (placeholder SVG created automatically)

**Featured Books:** The homepage displays the 8 newest books as "Featured Books" (based on `createdAt` timestamp).

### Step 5: Create Uploads Directory

```bash
mkdir -p public/uploads/covers
```

The fixtures will create a default cover image, but you can add your own cover images to `public/uploads/covers/`.

### Step 6: Start the Server

```bash
symfony server:start
# or
php -S localhost:8000 -t public
```

Visit `http://localhost:8000` in your browser.

## Test Accounts

After loading fixtures, you can login with these accounts:

### Administrator
- **Email**: `admin@mybookstore.tn`
- **Password**: `Password123!`
- **Role**: `ROLE_ADMIN`
- **Access**: Full admin dashboard + user management

### Agent/Staff
- **Email**: `agent@mybookstore.tn`
- **Password**: `Password123!`
- **Role**: `ROLE_AGENT`
- **Access**: Admin dashboard (catalog and orders management)

### Regular User
- **Email**: `user@mybookstore.tn`
- **Password**: `Password123!`
- **Role**: `ROLE_ABONNE`
- **Access**: Shopping, cart, orders, profile

## Project Structure

```
mybookstore/
├── config/              # Symfony configuration
├── migrations/          # Database migrations
├── public/              # Web root
│   └── uploads/
│       └── covers/      # Book cover images
├── src/
│   ├── Controller/      # Controllers
│   │   ├── Admin/      # EasyAdmin CRUD controllers
│   │   └── ...         # Frontend controllers
│   ├── DataFixtures/   # Fixtures for sample data
│   ├── Entity/         # Doctrine entities
│   ├── Form/           # Form types
│   ├── Repository/     # Custom repository methods
│   ├── Service/        # Business logic services
│   └── Twig/           # Twig extensions
└── templates/          # Twig templates
    ├── components/     # Reusable components
    ├── error/          # Error pages
    └── ...             # Page templates
```

## Key Pages

- **Home** (`/`): Hero section, featured books, categories, top publishers
- **Books** (`/books`): Book listing with filters, search, and pagination
- **Book Details** (`/books/{slug}`): Individual book page with add to cart
- **Cart** (`/cart`): Shopping cart management
- **Checkout** (`/checkout`): Multi-step checkout process
- **Profile** (`/profile`): User profile and address management
- **Admin Dashboard** (`/admin`): EasyAdmin interface (requires ROLE_AGENT or ROLE_ADMIN)

## Technologies Used

- **Symfony 7.4**: PHP framework
- **Doctrine ORM**: Database abstraction
- **EasyAdmin Bundle**: Admin interface
- **Bootstrap 5**: Frontend framework
- **KnpPaginatorBundle**: Pagination
- **VichUploaderBundle**: File uploads
- **Faker**: Test data generation

## Development

### Running Tests

```bash
php bin/phpunit
```

### Clearing Cache

```bash
php bin/console cache:clear
```

### Creating Migrations

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

## Security Notes

- All passwords are hashed using Symfony's password hasher
- CSRF protection enabled on all forms
- Role-based access control enforced
- Admin cannot directly set user passwords (must use reset flow)
- Session-based cart (no sensitive data stored)

## License

This project is proprietary software.

## Support

For issues or questions, please contact the development team.
