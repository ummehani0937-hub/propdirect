# PropDirect – Direct Owner Property Portal

PropDirect ek full-stack property portal hai jahan buyers/tenants verified owners se seedha (0% brokerage) connect kar sakte hain. Owners free me property post kar sakte hain, aur users membership plan lekar owner contacts unlock aur site visits schedule kar sakte hain.

**Live demo:** http://propdirect-ummehani.ct.ws

## Features

- Buy / Rent / Commercial property listings with search, city and type filters
- User registration, login, logout (session based)
- Save (favourite) properties
- Post Free Property (owner listing; admin approval)
- Membership plans (Basic, Premium, Elite) with demo checkout (18% GST)
- Owner contact unlock (plan quota based)
- Book / Schedule Site Visit (unlocked only after a plan is purchased)
- New Projects listing with enquiry form
- EMI Calculator
- Newsletter subscribe
- Admin Portal: manage properties (approve / edit / delete), appointments, plans
- Responsive UI, light / dark theme

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML, CSS, JavaScript (single page `index.html` + `assets/backend.js`) |
| Backend | PHP 8+ (PDO), JSON REST-style API (`api/index.php?r=<action>`) |
| Database | MySQL / MariaDB |
| Hosting | InfinityFree (live), XAMPP (local) |

## Project Structure

```
propdirect/
├── index.html            # UI (all pages / modals)
├── assets/
│   └── backend.js        # Frontend <-> API layer
├── api/
│   ├── index.php         # API router + all actions
│   ├── config.php        # DB settings (NOT in Git)
│   └── config.sample.php # Sample config
├── database/
│   ├── schema.sql        # Tables
│   └── seed.sql          # Demo data
├── README.md
└── TESTING.md
```

## Database Tables

`users`, `properties`, `saved_properties`, `plans`, `subscriptions`, `payments`, `contact_unlocks`, `appointments`, `projects`, `project_enquiries`, `subscribers`

## Local Setup (XAMPP)

1. XAMPP me **Apache** aur **MySQL** start karo.
2. Project folder ko `C:\xampp\htdocs\propdirect` me rakho.
3. `http://localhost/phpmyadmin` me database `propdirect` banao.
4. `database/schema.sql` aur phir `database/seed.sql` import karo.
5. `api/config.sample.php` ko copy karke `api/config.php` naam do:
   ```php
   return [
       'db_host'  => '127.0.0.1',
       'db_port'  => 3306,
       'db_name'  => 'propdirect',
       'db_user'  => 'root',
       'db_pass'  => '',
       'gst_rate' => 0.18,
   ];
   ```
6. Browser me `http://localhost/propdirect` kholo.

## Deployment (InfinityFree)

1. InfinityFree me hosting account banao, **MySQL Databases** me database create karo.
2. phpMyAdmin me us database me SQL file import karo.
3. `api/config.php` me InfinityFree ki values daalo (host `sqlXXX.infinityfree.com`, DB name, user `if0_xxxxxxx`, password).
4. File Manager se `index.html`, `assets/`, `api/` ko `htdocs/` me upload karo.
5. Site aur `api/index.php?r=bootstrap` kholke check karo (`"ok":true` aana chahiye).

## API Reference

Base: `api/index.php?r=<action>`
Saari POST requests me header `X-Requested-With: PropDirect` zaruri hai (CSRF protection).

| Action | Method | Kaam |
|--------|--------|------|
| `bootstrap` | GET | Properties, plans, projects, current user aur subscription |
| `register` | POST | Naya user banana |
| `login` | POST | Login |
| `logout` | POST | Logout |
| `save_toggle` | POST | Property save / unsave |
| `property_create` | POST | Nayi property post karna |
| `unlock_contact` | POST | Owner contact unlock |
| `appointment_create` | POST | Site visit book karna |
| `appointment_update` | POST | Site visit update / cancel |
| `checkout` | POST | Plan kharidna (payment record + subscription) |
| `project_enquiry` | POST | Project enquiry bhejna |
| `subscribe` | POST | Newsletter subscribe |
| `admin_data` | GET | Admin dashboard data |
| `property_status` | POST | Admin: property approve / reject |
| `property_update` | POST | Admin: property edit |
| `property_delete` | POST | Admin: property delete |
| `appointment_status` | POST | Admin: visit status badalna |
| `plan_update` | POST | Admin: plan edit |

Response format: `{"ok": true, ...}` ya `{"ok": false, "error": "message"}`

## Security Notes

- PDO prepared statements (SQL injection se bachav)
- Input sanitisation (`strip_tags`) aur HttpOnly session cookie
- Custom header check se CSRF protection
- DB credentials `config.php` me, jo `.gitignore` me hai

## Author

Ummehani – PropDirect Project
