# RunningTours Nepal — PHP Admin Panel Architecture

> Production-ready PHP admin panel with secure authentication,
> role-based access control, and a maintainable file structure.

---

## Folder Structure

```
RunningTours-Admin-PHP/
│
├── config/
│   └── config.php          ← ALL constants: DB creds, session config, roles, paths
│
├── includes/
│   ├── auth.php            ← Authentication middleware (include on every protected page)
│   ├── db.php              ← PDO singleton + query helpers (db(), db_fetch(), etc.)
│   ├── functions.php       ← Helpers: sanitize, CSRF, flash, redirect, logging, RBAC
│   ├── header.php          ← Full layout open: <html> → sidebar → topbar → <main>
│   └── footer.php          ← Full layout close: footer bar + JS utilities
│
├── pages/
│   ├── bookings.php        ← Protected page example (copy the index.php pattern)
│   ├── packages.php
│   ├── customers.php
│   ├── finance.php
│   ├── calendar.php
│   ├── inquiries.php
│   ├── emails.php
│   ├── cms.php
│   ├── users.php
│   ├── marketing.php
│   ├── settings.php
│   ├── logs.php
│   └── profile.php
│
├── errors/
│   ├── 403.php             ← Forbidden
│   ├── 404.php             ← Not found
│   └── 503.php             ← DB unavailable
│
├── assets/
│   ├── css/admin.css       ← All panel CSS (extracted from the original HTML)
│   └── js/admin.js         ← Shared JS (Chart inits, table logic, etc.)
│
├── logs/                   ← Auto-created; PHP + app logs written here
│   └── .gitignore          ← Keep logs out of version control
│
├── uploads/                ← User-uploaded files (images, etc.)
│   └── .gitignore
│
├── index.php               ← Dashboard (protected entry point)
├── login.php               ← Public — renders + processes login form
├── logout.php              ← Destroys session, redirects to login
├── schema.sql              ← MySQL database schema + seed data
└── README.md               ← This file
```

---

## Quick Start

### 1. Database setup
```bash
mysql -u root -p -e "CREATE DATABASE runningtoursnepal_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p runningtoursnepal_admin < schema.sql
```

### 2. Configure the app
Edit `config/config.php` — or better, set environment variables:
```bash
export DB_HOST=localhost
export DB_NAME=runningtoursnepal_admin
export DB_USER=your_db_user
export DB_PASS=your_db_password
export APP_URL=https://admin.runningtoursnepal.com
export APP_ENV=production
```

### 3. Change the default admin password
```php
// Run this once in a throwaway script, then delete it:
echo password_hash('YourSecurePassword!', PASSWORD_BCRYPT, ['cost' => 12]);
// Then: UPDATE admin_users SET password_hash = '<output>' WHERE email = 'admin@...';
```

### 4. Web server config
**Nginx:**
```nginx
location /admin {
    try_files $uri $uri/ /admin/index.php?$query_string;
}
# Block direct access to sensitive directories
location ~ /admin/(config|includes|logs|schema\.sql) {
    deny all;
    return 404;
}
```
**Apache `.htaccess`** (place in project root):
```apache
Options -Indexes
<FilesMatch "\.(sql|log|env)$">
    Require all denied
</FilesMatch>
<FilesMatch "^(config|includes)/">
    Require all denied
</FilesMatch>
```

---

## How to Create a New Protected Page

Every admin page follows the same **5-step pattern**:

```php
<?php
// 1. Authenticate (redirects to login if not logged in)
require_once __DIR__ . '/../includes/auth.php';

// 2. Optional: restrict by role
require_permission('finance'); // kills request with 403 if role can't access

// 3. Page metadata
$page_title = 'Revenue Reports';
$page_sub   = 'Financial overview and transaction history';
$active_nav = 'finance';

// 4. Fetch data
$transactions = db_fetch_all('SELECT ... FROM bookings WHERE ...');

// 5. Open layout
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Your HTML content here -->
<div class="page-head">...</div>

<?php
// 6. Close layout
require_once __DIR__ . '/../includes/footer.php';
?>
```

---

## Security Features

| Layer                         | Implementation                                                  |
|-------------------------------|-----------------------------------------------------------------|
| **Password hashing**          | `password_hash()` with bcrypt, cost 12; auto-rehash on login   |
| **CSRF protection**           | `csrf_field()` / `verify_csrf()` on every POST form            |
| **Session fixation**          | `session_regenerate_id(true)` on login + every 15 min          |
| **Session hijack detection**  | IP + User-Agent fingerprint stored in session; mismatch = kill  |
| **Idle timeout**              | Configurable via `SESSION_LIFETIME` (default 1 hour)            |
| **Rate limiting / lockout**   | 5 failed logins → 15-minute lockout (session-based)            |
| **Input sanitization**        | `sanitize()`, `sanitize_email()`, `e()` (HTML escape) helpers  |
| **Prepared statements**       | All DB queries via PDO with bound parameters                    |
| **Role-based access control** | `can_access($module)` / `require_permission($module)`          |
| **Account deactivation**      | DB status check every 5 min; inactive accounts are booted      |
| **Secure cookies**            | `HttpOnly`, `SameSite=Strict`, `Secure` (in production)        |
| **Error concealment**         | Errors logged to file; never displayed to browser in production |
| **SQL injection**             | No string interpolation in queries; all values are bound params |

---

## Role & Permission Matrix

| Module       | Super Admin | Manager | Editor |
|--------------|:-----------:|:-------:|:------:|
| Dashboard    | ✅          | ✅      | ✅     |
| Bookings     | ✅          | ✅      | ❌     |
| Packages     | ✅          | ✅      | ❌     |
| Customers    | ✅          | ✅      | ❌     |
| Finance      | ✅          | ✅      | ❌     |
| Calendar     | ✅          | ✅      | ❌     |
| Inquiries    | ✅          | ✅      | ❌     |
| Emails       | ✅          | ✅      | ❌     |
| CMS          | ✅          | ✅      | ✅     |
| Users & Roles| ✅          | ❌      | ❌     |
| Marketing    | ✅          | ❌      | ❌     |
| Settings     | ✅          | ❌      | ❌     |
| Activity Logs| ✅          | ✅      | ❌     |

Customize in `config/config.php` → `MODULE_PERMISSIONS`.

---

## Available Helper Functions

```php
// Redirect
redirect('https://...');
redirect_to('pages/bookings.php'); // relative to APP_URL

// Output
e($value);                  // htmlspecialchars() — use in every echo
sanitize($input);           // strip_tags + trim
sanitize_email($email);     // validate + lowercase

// Forms
csrf_field();               // <input type="hidden" name="_csrf_token" value="...">
verify_csrf();              // Kills request on token mismatch

// Flash messages
flash('Saved!', 'success'); // 'success' | 'danger' | 'warning' | 'info'
render_flash();             // Called once in header.php automatically

// Database
db();                       // PDO singleton
db_fetch($sql, $params);    // Single row
db_fetch_all($sql, $params);// All rows
db_execute($sql, $params);  // INSERT/UPDATE/DELETE — returns row count
db_last_id();               // Last auto-increment ID

// Permissions
can_access('finance');           // bool — checks current session role
require_permission('finance');   // 403 + exit if no access
current_admin();                 // Returns $_SESSION['admin'] array

// Logging
log_app_error('message', 'ERROR');                          // File log
log_activity($admin_id, 'Create', 'Description', 'Module'); // DB audit log

// Utilities
time_ago('2026-05-20 09:00:00'); // "4 days ago"
format_currency(2890.00);        // "$2,890.00"
role_label(1);                   // "Super Admin"
```

---

## Production Checklist

- [ ] Change the default admin password immediately after first login
- [ ] Set `APP_ENV=production` in environment variables
- [ ] Move `config/config.php` above the webroot, or protect via server rules
- [ ] Block web access to `config/`, `includes/`, `logs/`, `schema.sql`
- [ ] Enable HTTPS and set `SESSION_SECURE=true`
- [ ] Set `APP_URL` to your actual domain
- [ ] Configure real SMTP credentials in Settings
- [ ] Set up a cron job to rotate/clean logs older than 90 days
- [ ] Test role permissions for each admin user type
- [ ] Enable MySQL slow query log in production
- [ ] Review and remove the default Super Admin seed if you've created your own

---

*Built for RunningTours Nepal · PHP 8.1+ · MySQL 8.0+ · PDO · bcrypt*
