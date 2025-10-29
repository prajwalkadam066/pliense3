# Email Services

This folder contains simplified email services that use **PHP's built-in `mail()` function** - no SMTP configuration needed.

## Available Services

### 1. ImprovedMailService.php
**Used by:** React Frontend (via `/api/send_custom_email.php`)

**Features:**
- Sends emails using PHP `mail()` function
- Proper email headers to avoid spam filters
- HTML and plain text support
- Security-hardened against injection attacks
- Automatic CC to admin option

**Usage in Frontend:**
The React `EmailForm` component uses this service to send custom emails.

### 2. SimpleMailService.php
**Used by:** Backend notifications

**Features:**
- Simple email sending using PHP `mail()` 
- License expiration notifications
- Automatic admin CC
- Clean, minimal implementation

## How It Works

Both services use **PHP's native `mail()` function** which means:
- ✅ No SMTP configuration required
- ✅ No external services needed
- ✅ Works on any PHP server with mail() enabled
- ✅ Simple and reliable

## Email Configuration

Emails are sent from: `noreply@{your-server-domain}`
Replies go to: `accounts@cybaemtech.com`

All settings are handled automatically - no manual configuration needed!
