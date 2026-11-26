# DEPLOYMENT AND INSTALLATION GUIDE
## Web-Based Clearance Management System for Global College (Ambo Campus)

### 1. Prerequisites
- **Web Server**: Apache 2.4+ (included in XAMPP) or PHP Built-In Server for development
- **PHP**: PHP 8.2 or 8.3 with extensions enabled:
  - `pdo_mysql`
  - `fileinfo`
  - `mbstring`
  - `openssl`
  - `gd`
  - `curl`
- **Database**: MySQL 8.0+ / MariaDB 10.4+ (included in XAMPP)

---

### 2. Standard XAMPP Installation Instructions

#### Step 1: Copy Project to XAMPP Document Root
Copy the project folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\SCMSAG
```

#### Step 2: Configure Virtual Host or Apache Directory
Option A (Recommended for production/local domain):
In `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, add:
```apache
<VirtualHost *:80>
    ServerName clearance.globalcollege.local
    DocumentRoot "C:/xampp/htdocs/SCMSAG/public"
    <Directory "C:/xampp/htdocs/SCMSAG/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Add `127.0.0.1 clearance.globalcollege.local` to `C:\Windows\System32\drivers\etc\hosts`.

Option B (Subdirectory access):
You can also run directly with PHP's built-in development server (see Section 3).

#### Step 3: Create the MySQL Database
1. Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. Open your browser and go to `http://localhost/phpmyadmin/`.
3. Create a new database named:
   ```sql
   CREATE DATABASE `global_college_clearance` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Click on `global_college_clearance` -> **Import** -> Choose file `database/schema.sql` -> Click **Go**.
5. Choose file `database/sample_data.sql` -> Click **Go**.

*Alternatively via MySQL CLI:*
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS global_college_clearance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p global_college_clearance < database/schema.sql
mysql -u root -p global_college_clearance < database/sample_data.sql
```

#### Step 4: Configure Environment Variables
Copy `.env.example` to `.env`:
```ini
APP_NAME="Global College Clearance Management System"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=global_college_clearance
DB_USERNAME=root
DB_PASSWORD=

DEFAULT_LOCALE=en
SUPPORTED_LOCALES=en,am,om
```

#### Step 5: Directory Permissions
Ensure the web server has read/write permissions to:
- `storage/receipts/`
- `storage/certificates/`
- `storage/logs/`
- `storage/backups/`

---

### 3. Quick-Start Development Mode (Instant CLI Runner)

You can launch the complete system in seconds using PHP's built-in development server:

1. Open PowerShell or Command Prompt in the project root:
   ```powershell
   cd "c:\Users\Yoni\Documents\Repository Project\SCMSAG"
   ```

2. Initialize and seed the database:
   ```powershell
   php database/migrate.php --seed
   ```
   *(Or for standalone zero-dependency testing without live MySQL: `php database/migrate.php --sqlite --seed`)*

3. Start the application server:
   ```powershell
   php -S localhost:8000 -t public
   ```

4. Open your browser and navigate to:
   [http://localhost:8000](http://localhost:8000)

5. Run automated QA test suite anytime:
   ```powershell
   php tests/run_tests.php
   ```

---

### 4. Initial Administrator & Staff Access
Once booted, log in using any of the seeded institutional accounts:
- **Administrator**: `admin` / `Admin@12345`
- **Registrar Head**: `registrar` / `Registrar@12345`
- **Record Office Staff (Step 1)**: `staff_record` / `Staff@12345`
- **Student**: `student1` / `Student@12345`
