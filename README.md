# ISM Data Science Summit – Registration Application

![ISM](https://img.shields.io/badge/ISM-International%20School%20of%20Management-1B3A6B)
![Symfony](https://img.shields.io/badge/Symfony-7.1-black)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-purple)
![MySQL](https://img.shields.io/badge/MySQL-8.0-blue)

A full-stack Symfony 7.x web application for managing guest registrations at ISM's Data Science Institute roadshow events across Hamburg, Dortmund, and Munich campuses.

---

## Features

### Public Registration
- Responsive registration form with real-time capacity checking (AJAX)
- Capacity enforcement per summit (hard limit)
- Duplicate email detection per summit
- Meal preference selection (Standard, Vegan, Vegetarian, Gluten-free, Halal)
- Special requirements / accessibility needs field
- GDPR-compliant privacy policy consent
- **Individual Option C:** PDF ticket generation with QR code after registration

### Admin Panel (Protected)
- Secure login with Symfony Security (ROLE_ADMIN)
- Dashboard with live capacity statistics
- **Individual Option A:** Full Summit CRUD – create, edit, delete, activate summits; changing active summit updates the entire front page
- Sortable registrations list (click any column header)
- Full CRUD on registrations (edit, cancel, delete)
- **Excel export** of all registrations per summit (PhpSpreadsheet)
- View/download ticket for any registration
- Live search across registration table (jQuery)
- CSRF protection on all destructive actions

---

## Technology Stack

| Layer | Technology |
|---|---|
| Framework | Symfony 7.1 |
| Templating | Twig 3 |
| Frontend | Bootstrap 5.3, jQuery 3.7 |
| ORM | Doctrine ORM 3 |
| Database | MySQL 8.0 |
| PDF/Ticket | endroid/qr-code |
| Excel Export | PhpOffice/PhpSpreadsheet |
| Auth | Symfony Security Bundle |
| Fixtures | DoctrineFixturesBundle |

---

## Data Model

```
┌─────────────┐         ┌──────────────────────┐
│   summits   │         │    registrations      │
├─────────────┤         ├──────────────────────┤
│ id (PK)     │◄────────│ id (PK)              │
│ title       │  1:many │ summit_id (FK)        │
│ city        │         │ ticket_number (UNIQUE)│
│ location    │         │ title                 │
│ address     │         │ first_name            │
│ event_date  │         │ last_name             │
│ capacity    │         │ email                 │
│ description │         │ phone                 │
│ is_active   │         │ company               │
│ created_at  │         │ job_title             │
└─────────────┘         │ meal_preference       │
                        │ dietary_notes         │
┌─────────────┐         │ special_requirements  │
│    users    │         │ status                │
├─────────────┤         │ newsletter_consent    │
│ id (PK)     │         │ data_protection_cons. │
│ email       │         │ registered_at         │
│ password    │         │ updated_at            │
│ roles       │         └──────────────────────┘
│ name        │
└─────────────┘
```

### Business Rules
- A summit has a maximum `capacity`; registrations are blocked when full
- Only one summit can be `is_active = true` at a time (the public page shows the active summit)
- Cancelling a registration frees up a spot
- Each registration gets a unique `ticket_number` (format: `ISM-XXXXXXXX-YYYY`)

---

## MVC Architecture

```
src/
├── Controller/
│   ├── RegistrationController.php   ← public routes, thin logic
│   ├── AdminController.php          ← admin CRUD, delegates to services
│   └── SecurityController.php       ← login/logout
├── Entity/
│   ├── Summit.php                   ← data model + computed properties
│   ├── Registration.php             ← data model
│   └── User.php                     ← Symfony security user
├── Repository/
│   ├── SummitRepository.php         ← DB queries
│   ├── RegistrationRepository.php   ← sortable/filterable queries
│   └── UserRepository.php
├── Service/
│   ├── RegistrationService.php      ← business logic: capacity check, register, cancel
│   ├── ExcelExportService.php       ← Excel generation
│   └── PdfTicketService.php         ← HTML ticket + QR code
├── Form/
│   ├── RegistrationType.php         ← guest registration form
│   └── SummitType.php               ← admin summit form
└── DataFixtures/
    └── AppFixtures.php              ← seed data
```

**Key decisions:**
- Controllers are thin: they handle HTTP in/out only
- Business rules (capacity check, duplicate detection) live in `RegistrationService`
- Excel and PDF/ticket generation are isolated in dedicated services
- Doctrine Repositories handle all DB queries — no raw SQL in controllers

---

## Installation

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8.0
- Node.js (optional, for asset building)

### Step-by-step

```bash
# 1. Clone the repository
git clone https://github.com/YOUR_USERNAME/ism-summit.git
cd ism-summit

# 2. Install PHP dependencies
composer install

# 3. Configure environment
cp .env.example .env
# Edit .env and set your DATABASE_URL:
# DATABASE_URL="mysql://root:password@127.0.0.1:3306/ism_summit?serverVersion=8.0"

# 4. Create the database
php bin/console doctrine:database:create

# 5. Run migrations
php bin/console doctrine:migrations:migrate

# 6. Load test fixtures (optional but recommended)
php bin/console doctrine:fixtures:load

# 7. Start development server
symfony server:start
# OR
php -S localhost:8000 -t public/
```

### Access
| URL | Description |
|---|---|
| `http://localhost:8000/` | Public registration page |
| `http://localhost:8000/admin` | Admin dashboard |
| `http://localhost:8000/admin/login` | Admin login |

### Default Admin Credentials (fixtures)
```
Email:    admin@ism.de
Password: admin123
```
> ⚠️ Change these credentials before deploying to production!

---

## User Flow

```
Guest visits homepage
        │
        ▼
Active summit displayed?
    YES ─────────────────────────────────► No active summit message
        │
        ▼
Spots available? (AJAX polls /api/capacity every 30s)
    NO ──────────────────────────────────► "Fully booked" message
        │ YES
        ▼
Guest fills registration form
        │
        ▼
Form submitted → RegistrationService.register()
        │
        ├─ Capacity check
        ├─ Duplicate email check
        └─ Persist registration
        │
        ▼
Redirect to success page with ticket
        │
        ▼
Guest downloads ticket (HTML with QR code)
```

---

## Individual Options Implemented

### Option A – Reusable Summit Management
- Full CRUD for summits in the admin panel
- "Activate" button sets a summit as current (deactivates all others)
- Active summit controls: date, city, location, capacity, description on the homepage
- Summit can be created ahead of time and activated when ready

### Option C – PDF Ticket with QR Code
- After registration, user is redirected to a confirmation page with a styled digital ticket
- QR code encodes: ticket number, guest name, summit title
- "Download Ticket" button opens a print-ready HTML page with embedded QR code
- Admin can also view/print any ticket from the registrations list
- Ticket includes: name, event details, meal preference, ticket number, QR code

---

## AJAX Feature

`GET /api/capacity` returns live capacity data:

```json
{
  "available": true,
  "remaining": 87,
  "capacity": 150,
  "registered": 63
}
```

The registration page polls this endpoint every 30 seconds and updates the capacity bar and remaining spots counter live. If spots run out, the submit button is disabled automatically.

---

## Problems Encountered & Solutions

### QR Code Library
**Problem:** Multiple QR code libraries available with different APIs.  
**Solution:** Used `endroid/qr-code` v5 with its Builder pattern — clean and well-maintained.

### Ticket "PDF" without wkhtmltopdf
**Problem:** wkhtmltopdf requires system-level installation which is not always available.  
**Solution:** The ticket is rendered as a styled HTML page that is fully printable via the browser's print dialog (Ctrl+P → Save as PDF). This avoids the system dependency entirely while producing an equivalent result.

### Capacity Race Condition
**Problem:** Two users could register simultaneously for the last spot.  
**Solution:** The capacity check and persist happen within a single Doctrine transaction. For production with high traffic, a database-level `SELECT FOR UPDATE` or optimistic locking should be added.

### Active Summit Single-Activation
**Problem:** Multiple summits could be set active simultaneously.  
**Solution:** The `deactivateAllSummits()` method in `AdminController` sets all summits to inactive before activating the chosen one, ensuring only one is ever active.

---

## Testing the Application

After loading fixtures (`doctrine:fixtures:load`), you can:

1. Visit `/` to see the Hamburg summit registration form
2. Register with any email (e.g. `test@example.com`)
3. View the confirmation page and download the ticket
4. Visit `/admin` and login with `admin@ism.de` / `admin123`
5. Browse registrations, sort columns, use the search box
6. Export registrations to Excel
7. Create a new summit, set it as active, see it appear on the homepage
8. Cancel or edit a registration

---

## Production Deployment Notes

```bash
# Set production environment
APP_ENV=prod

# Clear and warm cache
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod

# Run migrations
php bin/console doctrine:migrations:migrate --env=prod

# Set strong APP_SECRET in .env.local
# Change admin password after first login
```

---

## License

Academic project – ISM International School of Management, 2025.
