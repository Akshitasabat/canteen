# 🍽️ CANTEEN MANAGEMENT SYSTEM — SETUP GUIDE
## Step-by-Step Instructions for VS Code on Windows

---

## 📁 PROJECT FILE STRUCTURE

```
canteen/
├── index.html              ← Login / Register page
├── css/
│   └── style.css           ← Shared styles
├── js/
│   └── app.js              ← Shared JS utilities
├── pages/
│   ├── admin.html          ← Admin dashboard
│   ├── customer.html       ← Customer dashboard
│   ├── cashier.html        ← Cashier dashboard
│   └── chef.html           ← Chef dashboard
├── php/
│   ├── config.php          ← DB connection + helpers
│   ├── auth.php            ← Login / Register / Logout
│   ├── admin.php           ← Admin API
│   ├── customer.php        ← Customer API
│   ├── cashier.php         ← Cashier API
│   └── chef.php            ← Chef API
└── database.sql            ← Run this in pgAdmin4
```

---

## STEP 1 — INSTALL XAMPP

1. Go to https://www.apachefriends.org/download.html
2. Download **XAMPP for Windows** (choose PHP 8.x)
3. Install it (default path: `C:\xampp`)
4. Open **XAMPP Control Panel**
5. Start **Apache** (click Start next to Apache)
6. Apache should show a green light ✅

> **Note:** You do NOT need to start MySQL in XAMPP — you're using PostgreSQL instead.

---

## STEP 2 — ENABLE PHP PDO POSTGRESQL EXTENSION

1. In XAMPP Control Panel, click **Config** next to Apache → **PHP (php.ini)**
2. Use Ctrl+F to search for `pdo_pgsql`
3. Find these two lines and **remove the semicolon (;)** at the start:
   ```
   ;extension=pdo_pgsql
   ;extension=pgsql
   ```
   Change to:
   ```
   extension=pdo_pgsql
   extension=pgsql
   ```
4. Save the file
5. **Restart Apache** in XAMPP Control Panel

---

## STEP 3 — SET UP POSTGRESQL DATABASE

1. Open **pgAdmin 4** (search in Start menu)
2. Connect to your local PostgreSQL server
3. **Create a new database:**
   - Right-click "Databases" → Create → Database
   - Name: `canteen_db`
   - Click Save
4. Click on `canteen_db` to open it
5. Click the **Query Tool** button (or Tools → Query Tool)
6. Open the file `database.sql` from the project folder
7. Click **▶ Execute / Run** (F5)
8. You should see "Query returned successfully" ✅

---

## STEP 4 — CONFIGURE DATABASE PASSWORD

1. Open `php/config.php` in VS Code
2. Find this section near the top:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_PORT', '5432');
   define('DB_NAME', 'canteen_db');
   define('DB_USER', 'postgres');       // ← Your pgAdmin4 username
   define('DB_PASS', 'your_password');  // ← Change this!
   ```
3. Replace `your_password` with your actual PostgreSQL password
4. Save the file

---

## STEP 5 — PLACE FILES IN XAMPP

1. Open File Explorer
2. Navigate to: `C:\xampp\htdocs\`
3. Create a folder named `canteen`
4. Copy ALL the project files into `C:\xampp\htdocs\canteen\`

Your folder should look like:
```
C:\xampp\htdocs\canteen\
├── index.html
├── css\style.css
├── js\app.js
├── pages\admin.html
├── pages\customer.html
├── pages\cashier.html
├── pages\chef.html
├── php\config.php
├── php\auth.php
├── php\admin.php
├── php\customer.php
├── php\cashier.php
└── php\chef.php
```

---

## STEP 6 — OPEN IN BROWSER

Open your browser and go to:
```
http://localhost/canteen/index.html
```

You should see the **Login / Register** page! 🎉

---

## 🔐 LOGIN CREDENTIALS

### Admin Login (hardcoded):
| Field    | Value             |
|----------|-------------------|
| Role     | Admin             |
| Email    | admin@canteen.com |
| Password | Admin@1234        |

### Staff / Customer:
- Register via the Register tab on the login page
- Customers can log in immediately
- Chefs and Cashiers must wait for **admin approval**

---

## 🔄 WORKFLOW SUMMARY

```
Customer places order  →  Cashier marks payment  →  Chef cooks  →  Chef marks ready  →  Customer collects
```

1. **Customer** logs in → browses menu → places order
2. **Cashier** sees pending orders → customer pays in person → clicks "✅ Mark Paid"
3. **Chef** sees order in cooking queue → clicks "🔥 Start Cooking" → clicks "🍽️ Food Ready"
4. **Customer** sees "READY" notification on their dashboard
5. **Admin** can see all payments in Earnings section (daily/monthly/yearly)

---

## ❓ TROUBLESHOOTING

| Problem | Solution |
|---------|----------|
| "Database connection failed" | Check DB_PASS in config.php. Make sure PostgreSQL is running. |
| "pdo_pgsql not found" | Re-check php.ini, uncomment both pdo_pgsql and pgsql lines, restart Apache |
| Page shows PHP code | Apache is not running. Start it in XAMPP Control Panel |
| 404 Not Found | Check that files are in `C:\xampp\htdocs\canteen\` |
| pgAdmin connection error | Open pgAdmin 4 and check if your PostgreSQL server is running |
| Login fails for staff | Admin needs to approve their registration first |

---

## 💡 TIPS FOR IA-1 DEMONSTRATION

- Show the **full workflow**: register customer → place order → cashier pays → chef cooks → food ready
- Show the **admin dashboard**: approvals, menu CRUD, earnings
- Point out **CRUD operations**: Create (add menu item), Read (view orders), Update (edit price, set salary), Delete (remove staff/menu item)
- Highlight **real-time refresh** on cashier and chef dashboards (auto-refreshes every 15 seconds)
- Show **role-based access** — each role sees only their dashboard

---

## 📞 ADMIN DEFAULT CREDENTIALS (to change)
To change admin credentials, edit `php/config.php`:
```php
define('ADMIN_EMAIL',    'admin@canteen.com');
define('ADMIN_PASSWORD', 'Admin@1234');
```
