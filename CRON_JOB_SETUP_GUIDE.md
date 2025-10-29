# 🕐 Automatic Email System - Cron Job Setup Guide

## ✅ What This Does

Settings में जो time आप set करते हैं, उस time पर automatically emails भेज दिए जाएंगे बिना manually button click किए!

## 📋 cPanel में Cron Job Setup करें

### Step 1: cPanel में Login करें
1. अपने cPanel dashboard में login करें
2. **Cron Jobs** section ढूंढें और open करें

### Step 2: Cron Job Add करें

**Common Settings** section में:
- **Minute**: Select `*/5` (har 5 minute में check करेगा)
- **Hour**: Select `*` (har ghante)
- **Day**: Select `*` (har din)
- **Month**: Select `*` (har month)
- **Weekday**: Select `*` (har weekday)

**Command** section में (अपने domain के हिसाब से update करें):
```bash
/usr/bin/php /home/username/public_html/api/auto_send_notifications.php
```

**या फिर wget/curl use करें:**
```bash
wget -q -O - https://cybaemtech.net/api/auto_send_notifications.php >/dev/null 2>&1
```

**या:**
```bash
curl -s https://cybaemtech.net/api/auto_send_notifications.php >/dev/null 2>&1
```

### Step 3: Save करें
- **Add New Cron Job** button पर click करें
- Confirmation मिलेगा कि cron job add हो गया है

## 🎯 कैसे काम करता है?

### Automatic Process:
1. **Har 5 minute** में cron job run होता है
2. System check करता है कि current time = configured time है या नहीं
3. अगर time match करता है और आज emails नहीं भेजे गए:
   - सभी expiring licenses check होते हैं
   - Clients और Admin को emails भेजे जाते हैं
   - Log file में record save होता है
4. अगर time match नहीं करता:
   - कुछ नहीं होता, अगले check का wait करता है

### Smart Features:
✅ **Time Matching**: 5-minute window में time match check करता है  
✅ **Duplicate Prevention**: Same day में दोबारा emails नहीं भेजेगा  
✅ **Respects Settings**: Settings में disabled हो तो emails नहीं भेजेगा  
✅ **Auto Logging**: सभी activities log file में record होती हैं  

## 📊 Example Scenarios

### Scenario 1: Time Set = 09:00 AM
- Cron job 09:05 AM को run होगा
- Time match होगा (5-minute window)
- Emails automatically send हो जाएंगे ✅

### Scenario 2: Time Set = 03:30 PM
- Cron job 03:30 PM को run होगा
- Emails send हो जाएंगे ✅
- Same day में फिर नहीं भेजेगा

### Scenario 3: Already Sent Today
- अगर emails already भेज दिए गए
- तो फिर से नहीं भेजेगा
- Log में "Already sent today" show होगा

## 🔍 Cron Job Verify करें

### Check करें कि Cron Job काम कर रहा है:

1. **Logs Check करें:**
   ```
   /home/username/public_html/logs/auto_email_log.txt
   ```
   
2. **Last Run Check करें:**
   ```
   /home/username/public_html/logs/last_email_run.txt
   ```

3. **cPanel Cron Job Email:**
   - cPanel automatically email भेजेगा अगर cron job में error आए
   - अपना email address cron job settings में add करें

## ⚙️ Settings में Time Change करें

Dashboard → Settings → Notification Settings में जाएं:
1. Notification time change करें (e.g., 10:30 AM)
2. **Save Settings** पर click करें
3. अगले दिन उसी time पर emails automatically भेजे जाएंगे

## 🛠️ Troubleshooting

### अगर emails नहीं भेज रहे:

1. **Cron Job Check करें:**
   - cPanel → Cron Jobs में जाकर verify करें कि job active है

2. **Path Check करें:**
   - Command में correct path है verify करें
   - `/home/username/public_html` को अपने actual path से replace करें

3. **PHP Path Check करें:**
   - `which php` command run करें SSH में
   - Output को cron command में use करें

4. **Permissions Check करें:**
   - `auto_send_notifications.php` file readable है
   - `logs` folder writable है (755 permissions)

5. **Logs Check करें:**
   - `logs/auto_email_log.txt` file में errors देखें
   - क्या time match हो रहा है check करें

## 📧 Email Verification

### Test करने के लिए:

1. Settings में time को current time + 10 minutes पर set करें
2. Save करें
3. 10-15 minutes wait करें
4. Email inbox check करें
5. Logs check करें: `logs/auto_email_log.txt`

## 🎉 Benefits

✅ **Fully Automatic**: कोई manual work नहीं  
✅ **Reliable**: Har din same time पर emails  
✅ **Smart Duplicate Prevention**: Same day में दोबारा नहीं भेजेगा  
✅ **Detailed Logging**: सभी activities track होती हैं  
✅ **Respects Settings**: Disabled settings को respect करता है  
✅ **Time Flexible**: कोई भी time set कर सकते हैं  

## 📞 Important Notes

- **Minimum Interval**: Cron job minimum 5 minutes interval recommended
- **Time Zone**: System India timezone (Asia/Kolkata) use करता है
- **Email Limits**: cPanel email sending limits check करें
- **Logs Rotation**: Old logs regularly clean करें

---

**System ab fully automatic है! एक बार setup करने के बाद emails automatically भेजे जाएंगे!** 🎉
