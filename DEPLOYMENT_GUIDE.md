# Global College Ambo — Production Deployment & Operations Guide

## 1. System Requirements
- **Operating System**: Linux (Ubuntu 22.04 LTS / Debian 12 / RHEL 9) or Windows Server
- **PHP**: PHP 8.2 or higher
  - Required Extensions: `pdo`, `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `openssl`, `json`, `gd`
- **Database Engine**:
  - Production: MySQL 8.0+ (InnoDB storage engine, `utf8mb4_unicode_ci`)
  - Testing / Development: SQLite 3.35+
- **Web Server**: Nginx 1.20+ or Apache 2.4+ (with `mod_rewrite`)

---

## 2. Quick-Start Deployment (5 Minutes)

### Step 1: Clone Repository & Setup Environment
```bash
git clone https://github.com/YOHANNES294/Student-Clearance-Management-System.git /var/www/scms
cd /var/www/scms

# Copy environment template
cp .env.example .env
```

### Step 2: Configure Environment Variables
Edit `/var/www/scms/.env`:
```ini
APP_NAME="Global College Clearance Management System"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://clearance.globalcollege.edu.et

# Production Database (MySQL 8)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=global_college_clearance
DB_USERNAME=scms_user
DB_PASSWORD=YourStrongPasswordHere

# External Institutional Endpoints
HR_API_BASE_URL=http://hr.globalcollege.internal:3002
HR_API_BEARER_TOKEN=hr_prod_secret_token_2026
LIBRARY_DB_HOST=127.0.0.1
LIBRARY_DB_PORT=3306
LIBRARY_DB_NAME=library_db
LIBRARY_DB_USER=library_readonly
LIBRARY_DB_PASSWORD=ReadOnlyPassword2026
```

### Step 3: Run Database Migrations & Seeders
```bash
# Runs core schema migrations, seeders, and all 10 institutional integration tables
php database/migrate.php --fresh --seed
```

### Step 4: Configure Storage Permissions
```bash
# Ensure web server has write access to storage directories
chown -R www-data:www-data /var/www/scms/storage
chmod -R 775 /var/www/scms/storage
chmod -R 775 /var/www/scms/storage/logs
chmod -R 775 /var/www/scms/storage/receipts
```

---

## 3. Web Server Virtual Host Configuration

### Nginx Configuration (`/etc/nginx/sites-available/scms.conf`)
```nginx
server {
    listen 80;
    server_name clearance.globalcollege.edu.et;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name clearance.globalcollege.edu.et;

    ssl_certificate /etc/ssl/certs/clearance_globalcollege.crt;
    ssl_certificate_key /etc/ssl/private/clearance_globalcollege.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    root /var/www/scms/public;
    index index.php;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Deny direct access to private files
    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Route all requests through public/index.php
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### Apache Configuration (`/etc/apache2/sites-available/scms.conf`)
Ensure `mod_rewrite` and `mod_headers` are enabled:
```apache
<VirtualHost *:80>
    ServerName clearance.globalcollege.edu.et
    DocumentRoot /var/www/scms/public

    <Directory /var/www/scms/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/scms_error.log
    CustomLog ${APACHE_LOG_DIR}/scms_access.log combined
</VirtualHost>
```

---

## 4. Scheduled Background Automation (Cron)
Configure institutional background synchronization via crontab:
```bash
crontab -e
```
Add the following scheduled entries:
```bash
# Sync HR employees daily at 02:00 AM
0 2 * * * /usr/bin/php /var/www/scms/bin/sync_hr.php >> /var/www/scms/storage/logs/cron.log 2>&1

# Ping all 17 institutional systems every 30 minutes for health monitoring
*/30 * * * * /usr/bin/php -r "require '/var/www/scms/app/bootstrap.php'; (new \App\Controllers\IntegrationDashboardController())->checkHealth(new \App\Helpers\Request());" >> /var/www/scms/storage/logs/cron.log 2>&1
```

---

## 5. Verification & Health Monitoring
After deployment, run the automated integration verification suite:
```bash
php tests/run_integration_tests.php
```
All 83 integration checks should report `[PASS]` with `100% COMPLIANCE`.
