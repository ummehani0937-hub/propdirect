# PropDirect – XAMPP setup (PHP + MySQL)

## 1. Files kahan rakhein
Poora `propdirect` folder copy karein: `C:\xampp\htdocs\propdirect\`
Website: http://localhost/propdirect/

## 2. Database (tables + data)
1. XAMPP Control Panel mein **Apache** aur **MySQL** Start karein.
2. http://localhost/phpmyadmin kholein -> upar **Import** tab.
3. Pehle `database/schema.sql` import karein (ye `propdirect` DB aur 11 tables banata hai; purani same-name tables DROP ho jati hain).
4. Phir `database/seed.sql` import karein (data insert hota hai).

Seed mein: 2 users, 3 plans, 12 properties, 6 projects, 2 saved properties, 1 appointment.

## 3. Login
| Role  | Email                   | Password  |
|-------|-------------------------|-----------|
| Admin | admin@propdirect.test   | Admin@123 |
| User  | aarav.mehta@demo.com    | Demo@123  |

Deploy karne se pehle admin ka password zaroor badlein.

## 4. DB settings
`api/config.php` – XAMPP default (root, khali password). Alag ho to yahin badlein.

## 5. Kya-kya backend se chalta hai
Register/Login (password hash + session), properties list, post property, save/favorite, site-visit booking
(pass ke visit limit ke saath), owner contact unlock (pass ke contact limit ke saath), membership checkout
(demo gateway, GST 18%, payment + subscription save), project enquiries, email alerts, admin panel
(listing status/edit/delete, appointment status, plan price, revenue).

## 6. Note
- Payment abhi simulated hai; real gateway (Razorpay etc.) `a_checkout()` mein verify karke lagana hoga.
- Card ka poora number kabhi store nahi hota (sirf last 4 digits).
