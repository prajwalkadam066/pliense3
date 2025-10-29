# cPanel Email Setup Guide

## ✅ Email Configuration Complete

सभी email addresses update कर दिए गए हैं:
- **From Email**: `noreply@cybaemtech.net`
- **Admin Email**: `accounts@cybaemtech.net`
- **Reply-To Email**: `accounts@cybaemtech.net`

## 📧 cPanel पर Email Setup करें

### Step 1: Email Account बनाएं
1. cPanel Dashboard में login करें
2. **Email Accounts** section में जाएं
3. निम्नलिखित email accounts बनाएं:
   - `noreply@cybaemtech.net` (emails भेजने के लिए)
   - `accounts@cybaemtech.net` (admin emails receive करने के लिए)

### Step 2: SPF Record Setup करें
1. cPanel में **Zone Editor** खोलें
2. `cybaemtech.net` domain select करें
3. Add Record पर click करें
4. TXT Record add करें:
   ```
   Name: cybaemtech.net
   TXT Value: v=spf1 a mx ~all
   ```
   
यह SPF record emails को spam से बचाएगा।

### Step 3: Project को cPanel पर Upload करें
1. सभी files को zip में compress करें (exclude: `node_modules`, `.git`)
2. cPanel **File Manager** में upload करें
3. Extract करें `public_html` folder में

### Step 4: Database Configure करें
आपकी project में database credentials पहले से configured हैं:
- Host: `82.25.105.94`
- Database: `cybaemtechnet_LMS_Project`
- Username: `cybaemtechnet_LMS_Project`

### Step 5: Email Testing
Upload के बाद email test करें:
1. Dashboard में जाएं
2. Notification Center खोलें
3. "Send Test Email" button पर click करें
4. अपना email address डालें और send करें
5. Inbox check करें (spam folder भी check करें first time)

## 🎯 Important Notes

### PHP mail() Function
- cPanel पर PHP `mail()` function perfectly काम करेगा
- कोई external service की जरूरत नहीं (No Resend, No SendGrid)
- Simple और direct approach

### Email Deliverability
- SPF record setup करना **बहुत जरूरी** है
- पहली बार email spam में जा सकता है - उसे inbox में move करें
- 2-3 emails के बाद automatically inbox में आने लगेंगे

### License Expiry Notifications
System automatically emails भेजेगा:
- 30 days पहले
- 15 days पहले
- 5 days पहले
- 1 day पहले
- Expiry day पर

## 🔧 Troubleshooting

### अगर emails नहीं भेज रहे:
1. cPanel में email accounts properly बने हैं check करें
2. `noreply@cybaemtech.net` account active है verify करें
3. PHP error logs check करें: cPanel → Error Logs
4. SPF record properly set है verify करें

### अगर emails spam में जा रहे:
1. SPF record add करें (ऊपर देखें)
2. पहली email को inbox में move करें
3. "Not Spam" या "Trust Sender" पर click करें
4. DKIM record भी add कर सकते हैं (optional)

## ✨ System Features

✅ **Automatic Notifications**: License expiry emails automatically भेजे जाएंगे  
✅ **Manual Notifications**: Dashboard से manually भी emails भेज सकते हैं  
✅ **Admin CC**: सभी client emails की copy admin को भी जाएगी  
✅ **Email History**: सभी sent emails का record database में save होगा  
✅ **Professional Templates**: Beautiful HTML email templates  

## 📞 Support

अगर कोई problem आए तो:
- PHP error logs check करें
- Email account settings verify करें
- SPF/DNS records check करें

**System ab production ready है! cPanel पर deploy करने के बाद emails perfectly काम करेंगे!** 🎉
