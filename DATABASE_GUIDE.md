# LicenseHub Enterprise - Database Management Guide

## Overview
This guide provides instructions for managing your MySQL database for the LicenseHub Enterprise application.

## Database Files

### 📄 mysql-queries.sql
Contains all SQL commands and queries organized by category:
- Database schema creation
- Default data insertion
- Common SELECT queries
- Dashboard statistics
- Update operations
- Maintenance tasks
- Reports and analytics

## How to Use

### 1. Running Queries via Command Line

**Connect to MySQL:**
```bash
mysql -u YOUR_USERNAME -p -h YOUR_HOST YOUR_DATABASE_NAME
```

**Run a SQL file:**
```bash
mysql -u YOUR_USERNAME -p YOUR_DATABASE_NAME < mysql-queries.sql
```

**Execute a single query:**
```bash
mysql -u YOUR_USERNAME -p -e "SELECT * FROM clients;" YOUR_DATABASE_NAME
```

### 2. Using phpMyAdmin (cPanel)

1. Log in to your cPanel
2. Open phpMyAdmin
3. Select your database from the left sidebar
4. Click the "SQL" tab
5. Copy and paste queries from `mysql-queries.sql`
6. Click "Go" to execute

### 3. Using MySQL Workbench

1. Connect to your database
2. Open `mysql-queries.sql` file
3. Select the queries you want to run
4. Execute selected queries

## Common Tasks

### View All Licenses
```sql
SELECT 
  lp.*,
  c.name as client_name,
  DATEDIFF(lp.expiration_date, CURDATE()) as days_until_expiry
FROM license_purchases lp
LEFT JOIN clients c ON lp.client_id = c.id
ORDER BY lp.expiration_date ASC;
```

### Check Licenses Expiring Soon
```sql
SELECT 
  lp.tool_name,
  lp.expiration_date,
  c.name as client_name,
  DATEDIFF(lp.expiration_date, CURDATE()) as days_remaining
FROM license_purchases lp
LEFT JOIN clients c ON lp.client_id = c.id
WHERE lp.expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY);
```

### View Client Statistics
```sql
SELECT 
  c.name,
  COUNT(lp.id) as total_licenses,
  SUM(lp.total_cost_inr) as total_spent
FROM clients c
LEFT JOIN license_purchases lp ON c.id = lp.client_id
GROUP BY c.id;
```

## Database Backup

### Create Backup
```bash
# Full database backup
mysqldump -u USERNAME -p DATABASE_NAME > backup_$(date +%Y%m%d_%H%M%S).sql

# Backup specific tables
mysqldump -u USERNAME -p DATABASE_NAME license_purchases clients > licenses_backup.sql
```

### Restore Backup
```bash
mysql -u USERNAME -p DATABASE_NAME < backup_file.sql
```

### Automated Backup (Cron Job)
```bash
# Edit crontab
crontab -e

# Add this line for daily backup at 2 AM
0 2 * * * mysqldump -u USERNAME -pPASSWORD DATABASE_NAME > /path/to/backups/backup_$(date +\%Y\%m\%d).sql
```

## Database Maintenance

### 1. Clean Old Notifications (Run Monthly)
```sql
DELETE FROM email_notifications 
WHERE email_sent_at < DATE_SUB(CURDATE(), INTERVAL 6 MONTH);
```

### 2. Optimize Tables (Run Quarterly)
```sql
OPTIMIZE TABLE license_purchases;
OPTIMIZE TABLE clients;
OPTIMIZE TABLE email_notifications;
```

### 3. Check Database Size
```sql
SELECT 
  table_name AS 'Table',
  ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = DATABASE()
ORDER BY (data_length + index_length) DESC;
```

## Security Best Practices

### 1. Password Management
- Always use bcrypt to hash passwords
- Never store plain text passwords
- Use strong passwords with at least 12 characters

### 2. Database Access
- Use environment variables for credentials
- Never commit credentials to version control
- Limit database user permissions to only what's needed

### 3. Backup Strategy
- Perform daily automated backups
- Store backups in a separate location
- Test restore procedures regularly
- Keep at least 30 days of backups

## Troubleshooting

### Connection Issues
```bash
# Test MySQL connection
mysql -u USERNAME -p -h HOST -e "SELECT 1;"

# Check MySQL service status
service mysql status
```

### Permission Errors
```sql
-- Grant necessary permissions
GRANT SELECT, INSERT, UPDATE, DELETE ON DATABASE_NAME.* TO 'USERNAME'@'localhost';
FLUSH PRIVILEGES;
```

### Performance Issues
```sql
-- Check slow queries
SHOW FULL PROCESSLIST;

-- Analyze table
ANALYZE TABLE license_purchases;

-- Check indexes
SHOW INDEX FROM license_purchases;
```

## Database Schema Overview

### Main Tables:
1. **users** - User accounts and authentication
2. **clients** - Client/customer information
3. **license_purchases** - Software license records
4. **vendors** - Vendor information
5. **currencies** - Currency exchange rates
6. **notification_settings** - Email notification preferences
7. **email_notifications** - Email notification history
8. **user_roles** - User permissions and roles

### Key Relationships:
- Clients → License Purchases (One-to-Many)
- Users → License Purchases (One-to-Many)
- Vendors → Currencies (Many-to-One)
- License Purchases → Email Notifications (One-to-Many)

## Useful Reports

### 1. Monthly Spending Report
```sql
SELECT 
  DATE_FORMAT(purchase_date, '%Y-%m') as month,
  COUNT(*) as licenses_purchased,
  SUM(total_cost_inr) as total_spent_inr
FROM license_purchases
WHERE purchase_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
GROUP BY DATE_FORMAT(purchase_date, '%Y-%m')
ORDER BY month DESC;
```

### 2. Vendor Performance Report
```sql
SELECT 
  vendor,
  COUNT(*) as license_count,
  SUM(total_cost_inr) as total_spent,
  AVG(total_cost_inr) as avg_cost
FROM license_purchases
GROUP BY vendor
ORDER BY total_spent DESC;
```

### 3. Expiration Forecast (Next 90 Days)
```sql
SELECT 
  DATE(expiration_date) as expiry_date,
  COUNT(*) as licenses_expiring,
  GROUP_CONCAT(tool_name SEPARATOR ', ') as tools
FROM license_purchases
WHERE expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
GROUP BY DATE(expiration_date)
ORDER BY expiry_date;
```

## Environment Variables

Make sure these are set in your `.env` file or cPanel environment:

```env
MYSQL_HOST=your_database_host
MYSQL_USER=your_database_user
MYSQL_PASSWORD=your_database_password
MYSQL_DATABASE=your_database_name
```

## Support

For issues or questions:
1. Check the `mysql-queries.sql` file for query examples
2. Review server logs for error messages
3. Verify database credentials are correct
4. Ensure MySQL service is running
5. Check database permissions

## Version History

- **v1.0** - Initial database schema
- **v1.1** - Added notify_7_days column
- **v1.2** - Added serial_no to clients table
- **v1.3** - Improved notification settings

---

**Last Updated:** October 28, 2025
