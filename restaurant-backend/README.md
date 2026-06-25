# Natane Restaurant — Backend System

PHP + MySQL REST API backend for the Natane Restaurant frontend.

---

## Stack

| Layer      | Technology            |
|------------|-----------------------|
| Language   | PHP 8.1+              |
| Database   | MySQL 8.0+ / MariaDB  |
| DB Access  | PDO (prepared stmts)  |
| Auth       | Bearer token (DB)     |
| Passwords  | bcrypt (cost 12)      |
| Email      | PHP `mail()`          |
| Web server | Apache + mod_rewrite  |

---

## Directory Structure

```
restaurant-backend/
├── .htaccess                  ← root security rules
├── database.sql               ← full schema + seed data
├── api.js                     ← frontend API client (copy to project root)
│
├── config/
│   └── database.php           ← DB credentials + PDO singleton
│
├── helpers/
│   └── functions.php          ← respond(), validate(), authenticate(), etc.
│
├── uploads/                   ← image uploads (auto-created)
│   ├── menu/
│   ├── gallery/
│   ├── blog/
│   └── chefs/
│
└── api/
    ├── .htaccess              ← URL rewriting + security
    ├── index.php              ← front controller / router
    ├── auth/index.php
    ├── menu/index.php
    ├── categories/index.php
    ├── reservations/index.php
    ├── orders/index.php
    ├── contact/index.php
    ├── gallery/index.php
    ├── testimonials/index.php
    ├── blog/index.php
    ├── newsletter/index.php
    ├── chefs/index.php
    └── upload/index.php
```

---

## Quick Setup

### 1. Place files on server

Copy the `restaurant-backend/` folder into your Apache `htdocs` (XAMPP)
or `www` (WAMP/Laragon) directory:

```
htdocs/
└── restaurant-backend/
    ├── api/
    ├── config/
    ├── helpers/
    └── ...
```

### 2. Enable `mod_rewrite`

In `httpd.conf` (or your VirtualHost), ensure:
```apache
AllowOverride All
```

### 3. Import the database

Open phpMyAdmin (or MySQL CLI) and run:
```sql
SOURCE /path/to/restaurant-backend/database.sql;
```

Or via CLI:
```bash
mysql -u root -p < database.sql
```

### 4. Update DB credentials

Edit `config/database.php`:
```php
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_mysql_password');
```

### 5. Link `api.js` to your frontend

Replace the old `api.js` in your project with the new one from
`restaurant-backend/api.js`, then load it **before** `main.js` in `index.html`:

```html
<script src="js/api.js"></script>
<script src="js/main.js"></script>
```

Also remove the duplicate event listeners for `#resBtn`, `#ctcBtn`, and
`#nlBtn` from `main.js` — `api.js` handles these now.

### 6. Test the API

```
http://localhost/restaurant-backend/api/menu
http://localhost/restaurant-backend/api/categories
http://localhost/restaurant-backend/api/testimonials
http://localhost/restaurant-backend/api/gallery
```

---

## API Reference

All responses follow the envelope:
```json
{ "success": true|false, "message": "...", "data": {...} }
```

### AUTH

| Method | Endpoint           | Auth | Description        |
|--------|--------------------|------|--------------------|
| POST   | /auth/register     | —    | Create account     |
| POST   | /auth/login        | —    | Login, get token   |
| GET    | /auth/me           | ✓    | Current user info  |
| POST   | /auth/logout       | ✓    | Revoke token       |

**Login request:**
```json
{ "email": "user@example.com", "password": "secret123" }
```
**Login response:**
```json
{
  "success": true,
  "data": {
    "token": "abc123...",
    "user": { "id": 1, "name": "...", "role": "customer" }
  }
}
```

**Default admin credentials (from seed):**
- Email: `admin@natane.et`
- Password: `Admin@1234`

---

### MENU

| Method | Endpoint      | Auth  | Description               |
|--------|---------------|-------|---------------------------|
| GET    | /menu         | —     | List items (filterable)   |
| GET    | /menu/{id}    | —     | Single item               |
| POST   | /menu         | Admin | Create item               |
| PUT    | /menu/{id}    | Admin | Update item               |
| DELETE | /menu/{id}    | Admin | Soft-delete item          |

**Query params:** `?category=burgers&search=bacon&limit=20&offset=0`

---

### CATEGORIES

| Method | Endpoint           | Auth  | Description  |
|--------|--------------------|-------|--------------|
| GET    | /categories        | —     | List all     |
| POST   | /categories        | Admin | Create       |
| PUT    | /categories/{id}   | Admin | Update       |
| DELETE | /categories/{id}   | Admin | Deactivate   |

---

### RESERVATIONS

| Method | Endpoint              | Auth  | Description        |
|--------|-----------------------|-------|--------------------|
| POST   | /reservations         | —     | Book a table       |
| GET    | /reservations         | Admin | List all bookings  |
| GET    | /reservations/{id}    | Admin | Single booking     |
| PUT    | /reservations/{id}    | Admin | Update status      |
| DELETE | /reservations/{id}    | Admin | Cancel booking     |

**POST body:**
```json
{
  "guest_name": "Selam Bekele",
  "phone": "+251911234567",
  "email": "selam@example.com",
  "guests": 4,
  "reservation_date": "2025-09-15",
  "reservation_time": "19:00",
  "special_requests": "Window table preferred"
}
```

---

### ORDERS

| Method | Endpoint          | Auth  | Description               |
|--------|-------------------|-------|---------------------------|
| POST   | /orders           | ✓     | Place order               |
| GET    | /orders           | ✓     | My orders / all (admin)   |
| GET    | /orders/{id}      | ✓     | Single order with items   |
| PUT    | /orders/{id}      | Admin | Update order status       |

**POST body:**
```json
{
  "type": "dine-in",
  "items": [
    { "menu_id": 1, "quantity": 2 },
    { "menu_id": 5, "quantity": 1, "notes": "Extra spicy" }
  ],
  "payment_method": "cash",
  "notes": "Table 7"
}
```
Prices are always fetched from the DB — client-supplied prices are ignored.
15% VAT is calculated server-side. Delivery fee is 50 ETB for delivery orders.

---

### CONTACT

| Method | Endpoint         | Auth  | Description        |
|--------|------------------|-------|--------------------|
| POST   | /contact         | —     | Send message       |
| GET    | /contact         | Admin | List messages      |
| PUT    | /contact/{id}    | Admin | Mark as read       |
| DELETE | /contact/{id}    | Admin | Delete message     |

---

### GALLERY

| Method | Endpoint          | Auth  | Description    |
|--------|-------------------|-------|----------------|
| GET    | /gallery          | —     | List items     |
| POST   | /gallery          | Admin | Add item       |
| PUT    | /gallery/{id}     | Admin | Update item    |
| DELETE | /gallery/{id}     | Admin | Remove item    |

---

### TESTIMONIALS

| Method | Endpoint              | Auth  | Description    |
|--------|-----------------------|-------|----------------|
| GET    | /testimonials         | —     | List           |
| POST   | /testimonials         | Admin | Add            |
| PUT    | /testimonials/{id}    | Admin | Update         |
| DELETE | /testimonials/{id}    | Admin | Remove         |

---

### BLOG

| Method | Endpoint       | Auth  | Description          |
|--------|----------------|-------|----------------------|
| GET    | /blog          | —     | List published posts |
| GET    | /blog/{slug}   | —     | Single post          |
| POST   | /blog          | Admin | Create post          |
| PUT    | /blog/{id}     | Admin | Update post          |
| DELETE | /blog/{id}     | Admin | Delete post          |

---

### NEWSLETTER

| Method | Endpoint                  | Auth  | Description       |
|--------|---------------------------|-------|-------------------|
| POST   | /newsletter               | —     | Subscribe         |
| DELETE | /newsletter/{email}       | —     | Unsubscribe       |
| GET    | /newsletter               | Admin | List subscribers  |

---

### CHEFS

| Method | Endpoint       | Auth  | Description    |
|--------|----------------|-------|----------------|
| GET    | /chefs         | —     | List chefs     |
| POST   | /chefs         | Admin | Add chef       |
| PUT    | /chefs/{id}    | Admin | Update chef    |
| DELETE | /chefs/{id}    | Admin | Remove chef    |

---

### IMAGE UPLOAD

| Method | Endpoint  | Auth  | Description       |
|--------|-----------|-------|-------------------|
| POST   | /upload   | Admin | Upload image file |

**Form fields:** `file` (image), `folder` (menu|gallery|blog|chefs)

---

## Frontend Integration Notes

### Add IDs to reservation & contact inputs

The HTML form inputs don't have IDs yet. Add them:

**Reservation section:**
```html
<input id="resName"     type="text"   ...>
<input id="resPhone"    type="tel"    ...>
<input id="resEmail"    type="email"  ...>
<select id="resGuests"               ...>
<input id="resDate"     type="date"   ...>
<select id="resTime"                 ...>
<textarea id="resRequests"           ...>
```

**Contact section:**
```html
<input id="ctcName"    type="text"  ...>
<input id="ctcEmail"   type="email" ...>
<input id="ctcPhone"   type="tel"   ...>
<select id="ctcSubject"            ...>
<textarea id="ctcMessage"          ...>
```

> `api.js` also auto-assigns these IDs on DOMContentLoaded as a fallback.

---

## Security Notes

- All SQL uses PDO prepared statements — no SQL injection possible
- Passwords hashed with bcrypt (cost 12)
- Tokens expire in 30 days and are deleted on logout
- Rate limiting on register (5/hr), login (10/15min), contact (3/hr), reservation (5/hr)
- CORS headers allow all origins — restrict to your domain in production:
  ```php
  header('Access-Control-Allow-Origin: https://yoursite.et');
  ```
- Image uploads restricted to JPEG, PNG, WEBP, GIF only
- PHP files in `/uploads/` blocked by `.htaccess`
- Change default admin password immediately after setup

---

## Production Checklist

- [ ] Change `DB_USER` / `DB_PASS` in `config/database.php`
- [ ] Change default admin password
- [ ] Update `API_BASE_URL` in `api.js` to production domain
- [ ] Tighten `Access-Control-Allow-Origin` to your domain
- [ ] Configure `mail()` SMTP or replace with PHPMailer/SendGrid
- [ ] Enable HTTPS and add SSL certificate
- [ ] Set `DB_HOST` if MySQL is on a separate server
- [ ] Set `upload_max_filesize` and `post_max_size` in `php.ini` (recommend 10M)
- [ ] Back up `uploads/` directory regularly
