# 🏥 MediCare HMS — Hospital Management System

A complete, **database-driven Hospital Management System** built with **PHP 8** and **MySQL/MariaDB**, featuring a modern, fully responsive UI with high-end animations and 3D-style icons.

It digitises core hospital operations: patients, doctors, departments, appointments, e-prescriptions, pharmacy inventory and billing — all behind secure, role-based access.

---

## ✨ Features

| Module | Capabilities |
| --- | --- |
| **Authentication & RBAC** | Secure login/registration, 4 roles (Admin, Doctor, Receptionist, Patient), bcrypt password hashing, session hardening, brute-force throttling |
| **Dashboard** | Role-aware KPIs, recent appointments, animated counters, low-stock alerts |
| **Patients** | Full CRUD, auto medical record number (MRN), allergies, blood group, search |
| **Doctors** | Directory + CRUD, department assignment, auto-created login accounts, fees & availability |
| **Departments** | Manage clinical specialties with icons and doctor counts |
| **Appointments** | Booking with double-booking prevention, status workflow (scheduled → confirmed → completed/cancelled/no-show) |
| **Prescriptions** | e-Prescriptions with multiple medicine line items, diagnosis & notes |
| **Pharmacy** | Medicine inventory, stock adjustment, reorder & expiry alerts, inventory value |
| **Billing** | Itemised invoices with tax/discount, live totals, payment status, printable view |
| **Profile** | Update details, change password, view linked medical/doctor record |

### Design & UX
- Modern dark theme with glassmorphism, gradient accents and floating orbs
- High-end motion via [AOS](https://michalsnik.github.io/aos/) scroll animations and animated number counters
- Custom **3D-style SVG icons** (inspired by [3dicons.co](https://3dicons.co)), crisp and offline-ready
- Section/interaction styling inspired by [21st.dev](https://21st.dev) & [variant.com](https://variant.com)
- **Fully responsive** — mobile, tablet and desktop, with a collapsible off-canvas sidebar

---

## 🧱 Tech Stack

- **Backend:** PHP 8.2+ (no framework, strict types, PDO prepared statements)
- **Database:** MySQL 8 / MariaDB 10.4+
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, AOS
- **Fonts:** Plus Jakarta Sans, Sora

---

## 📁 Project Structure

```
hms/
├── app/                  # Core PHP classes & helpers
│   ├── Database.php      # PDO wrapper (prepared statements)
│   ├── auth.php          # Authentication & RBAC
│   └── helpers.php       # escaping, CSRF, flash, formatting
├── config/
│   └── config.php        # env loader, security headers, session
├── public/               # 🌐 Web root (point your server here)
│   ├── index.php         # Animated landing page
│   ├── login.php / register.php / logout.php
│   ├── dashboard.php
│   ├── patients.php / doctors.php / departments.php
│   ├── appointments.php / prescriptions.php
│   ├── pharmacy.php / billing.php / profile.php
│   ├── partials/         # head, app shell (sidebar/topbar), footer
│   └── assets/           # css, js, 3D svg icons
├── sql/
│   ├── schema.sql        # Database schema
│   └── seed.sql          # Demo data
├── bin/
│   └── install.php       # CLI database installer
├── .env.example
└── README.md
```

---

## 🚀 Getting Started

### 1. Requirements
- PHP 8.2+ with `pdo_mysql`
- MySQL 8 or MariaDB 10.4+

### 2. Configure environment
```bash
cp .env.example .env
# edit .env with your DB host, name, user and password
```

### 3. Create the database
```sql
CREATE DATABASE hms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hms_user'@'localhost' IDENTIFIED BY 'hms_pass_2026';
GRANT ALL PRIVILEGES ON hms_db.* TO 'hms_user'@'localhost';
FLUSH PRIVILEGES;
```

### 4. Load schema + demo data

**Option A — CLI installer (recommended):**
```bash
php bin/install.php
```

**Option B — manual import:**
```bash
mysql -u hms_user -p hms_db < sql/schema.sql
mysql -u hms_user -p hms_db < sql/seed.sql
```

### 5. Run
**PHP built-in server (quick start):**
```bash
php -S localhost:8000 -t public
```
Then open <http://localhost:8000>.

**Apache/Nginx:** point the DocumentRoot at the `public/` directory.

---

## 🔐 Demo Accounts

All demo accounts use the password **`Passw0rd!`**

| Role | Email |
| --- | --- |
| Admin | `admin@hms.test` |
| Doctor | `alice@hms.test` |
| Receptionist | `reception@hms.test` |
| Patient | `john@hms.test` |

> On the login screen you can click a role button to auto-fill the credentials.

---

## 🛡️ Security

Built following secure-coding best practices:
- **Passwords** hashed with bcrypt (`password_hash`), never stored in plaintext
- **SQL injection** prevented via PDO prepared statements everywhere
- **XSS** mitigated by escaping all output with `htmlspecialchars`
- **CSRF** tokens on every state-changing form
- **Session** cookies are `HttpOnly` + `SameSite`, with id regeneration on login
- **Security headers**: CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy
- **Brute-force throttling** on the login endpoint
- **Audit trail** of key actions in `activity_log`

---

## 📜 License

Released under the MIT License. 3D icon designs are inspired by the open-source [3dicons.co](https://3dicons.co) project.
