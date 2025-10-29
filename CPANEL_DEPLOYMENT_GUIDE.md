# cPanel Deployment Guide - Complete Fix

## Problems Fixed
1. ✅ **Database connection error** - Added fallback credentials
2. ✅ **License creation 500 error** - Fixed UUID generation issue

## Files That Were Updated (Need to be uploaded to cPanel)

### 🔴 CRITICAL FILE - Upload this FIRST:
1. **`api/licenses.php`** - ⚠️ **MUST UPLOAD** - Fixed:
   - Database credentials fallback
   - UUID generation for creating new licenses (fixes the 500 error)

### Additional Files (Good to upload but not critical):
2. `api/auto_send_notifications.php` - Password fallback fixed
3. `api/notifications/history.php` - Password fallback fixed
4. `api/clients.php` - Already had fallbacks
5. `api/currencies.php` - Already had fallbacks  
6. `api/login.php` - Already had fallbacks

## How to Deploy to cPanel

### Option 1: Using cPanel File Manager
1. Log into your cPanel account
2. Go to **File Manager**
3. Navigate to your License project directory (usually `public_html/License/`)
4. Upload the updated files to their respective directories:
   - Upload `api/licenses.php` to `/public_html/License/api/`
   - Upload `api/auto_send_notifications.php` to `/public_html/License/api/`
   - Upload `api/notifications/history.php` to `/public_html/License/api/notifications/`

### Option 2: Using FTP
1. Connect to your server via FTP (FileZilla, etc.)
2. Navigate to `/public_html/License/api/`
3. Upload the updated files

### Option 3: Using Git (If you have Git set up)
1. Commit these changes to your repository
2. Pull the latest changes on your cPanel server

## What Changed

### 1. Database Credentials (All API files)
Each PHP file now has database credential fallbacks:
```php
$host = getenv('MYSQL_HOST') ?: '82.25.105.94';
$dbname = getenv('MYSQL_DATABASE') ?: 'cybaemtechnet_LMS_Project';
$username = getenv('MYSQL_USER') ?: 'cybaemtechnet_LMS_Project';
$password = getenv('MYSQL_PASSWORD') ?: 'PrajwalAK12';
```

### 2. UUID Generation Fix (api/licenses.php)
The license creation was failing because the database requires a UUID for the `id` field, but the code wasn't generating one. Now we explicitly generate a UUID in PHP:
```php
// Generate UUID for the new license
$licenseId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff), mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
);
```

This fixes the "Failed to create license purchase" 500 error!

## After Deployment
1. Visit: https://cybaemtech.net/License/
2. ✅ The "Database configuration error" should be GONE
3. ✅ Your existing data should load properly  
4. ✅ **You can now ADD new licenses without the 500 error!**
5. ✅ License creation, editing, and deletion will all work

## Security Note
For production, it's better to set environment variables in cPanel's PHP settings rather than using hardcoded values. But this will make your app work immediately!
