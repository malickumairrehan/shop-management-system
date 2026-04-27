# Deployment Guide

This guide explains how to deploy the Shop Management System to an Ubuntu VPS with Apache, PHP, MySQL, and Git.

## 1. VPS Setup

### Update packages

```bash
sudo apt update && sudo apt upgrade -y
```

### Install Apache, PHP, MySQL, and Git

```bash
sudo apt install -y apache2 mysql-server git unzip
sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl php-zip php-gd
```

### Enable Apache and MySQL

```bash
sudo systemctl enable apache2
sudo systemctl enable mysql
sudo systemctl start apache2
sudo systemctl start mysql
```

## 2. Project Directory

Use this web root:

```bash
sudo mkdir -p /var/www/html/shop-management-system
sudo chown -R $USER:$USER /var/www/html/shop-management-system
```

Clone the repository:

```bash
cd /var/www/html
git clone https://github.com/malickumairrehan/shop-management-system.git
```

Set Apache-friendly permissions:

```bash
sudo chown -R www-data:www-data /var/www/html/shop-management-system
sudo find /var/www/html/shop-management-system -type d -exec chmod 755 {} \;
sudo find /var/www/html/shop-management-system -type f -exec chmod 644 {} \;
```

If you need to pull as your deployment user, make that user the owner instead and keep Apache group-readable.

## 3. Environment Configuration

Copy the example environment file:

```bash
cd /var/www/html/shop-management-system
cp .env.example .env
```

Edit `.env`:

```env
APP_ENV=production
APP_URL=https://your-domain.com

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=bsms_db
DB_USER=bsms_user
DB_PASS=strong_password_here
```

## 4. Database Setup

Login to MySQL:

```bash
sudo mysql
```

Create database and user:

```sql
CREATE DATABASE bsms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bsms_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON bsms_db.* TO 'bsms_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Import the schema:

```bash
mysql -u bsms_user -p bsms_db < /var/www/html/shop-management-system/database.sql
```

## 5. Apache Virtual Host

Create a site config:

```bash
sudo nano /etc/apache2/sites-available/shop-management-system.conf
```

Use:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    ServerAlias www.your-domain.com
    DocumentRoot /var/www/html/shop-management-system

    <Directory /var/www/html/shop-management-system>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/shop-management-system-error.log
    CustomLog ${APACHE_LOG_DIR}/shop-management-system-access.log combined
</VirtualHost>
```

Enable site and rewrite:

```bash
sudo a2enmod rewrite
sudo a2ensite shop-management-system.conf
sudo a2dissite 000-default.conf
sudo systemctl reload apache2
```

## 6. Domain Connection

Point your domain A record to the VPS public IP from your DNS provider.

Example:
- `your-domain.com` -> `YOUR_VPS_IP`
- `www.your-domain.com` -> `YOUR_VPS_IP`

## 7. SSL / HTTPS

Install Certbot:

```bash
sudo apt install -y certbot python3-certbot-apache
```

Issue SSL certificate:

```bash
sudo certbot --apache -d your-domain.com -d www.your-domain.com
```

Test auto-renew:

```bash
sudo certbot renew --dry-run
```

## 8. SSH Key Setup for GitHub Actions

Generate a deployment SSH key on your local machine:

```bash
ssh-keygen -t ed25519 -C "github-actions-deploy"
```

Add the public key to the VPS deployment user:

```bash
mkdir -p ~/.ssh
chmod 700 ~/.ssh
nano ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
```

Paste the public key into `authorized_keys`.

Add these GitHub repository secrets:
- `HOST` = your VPS IP or hostname
- `USERNAME` = your deployment SSH user
- `SSH_KEY` = private key contents

## 9. GitHub Actions Auto Deploy

The workflow file is:

- `.github/workflows/deploy.yml`

It runs on every push to `main` and does:
1. SSH into the VPS
2. Go to `/var/www/html/shop-management-system`
3. Pull latest code
4. Run `composer install` if needed
5. Restart Apache

## 10. SSH Hardening

Edit:

```bash
sudo nano /etc/ssh/sshd_config
```

Recommended changes:

```text
PermitRootLogin no
PasswordAuthentication no
PubkeyAuthentication yes
```

Then restart SSH:

```bash
sudo systemctl restart ssh
```

## 11. Deployment Command Summary

These are the commands the server should run during deploy:

```bash
cd /var/www/html/shop-management-system
git fetch origin main
git reset --hard origin/main
if [ -f composer.json ]; then composer install --no-dev --optimize-autoloader; fi
sudo systemctl restart apache2
```

## 12. Notes

- Keep `.env` out of Git
- Use a non-root SSH deployment user
- Back up the database before major schema changes
- If you introduce writable upload folders later, grant only the required directories write access
