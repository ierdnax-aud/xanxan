# 🏦 Xank Advanced Queue Management System - Setup & Run Guide

## ✨ System Features

### Dashboard Analytics
- **Real-time KPI Monitoring** - Customer volume, wait times, satisfaction ratings
- **Interactive Charts** - Customer flow, service distribution, peak hour analysis
- **Live Counter Status** - Visual representation of all service counters

### Queue Management
- **Advanced Queue Display** - Table with sorting, filtering, search
- **Priority System** - Normal, High (Senior/PWD), Urgent
- **Real-time Updates** - Dynamic customer position tracking
- **Bulk Operations** - Add, edit, remove customers

### Analytics & Reports
- **Volume Analysis** - Daily customer trends, peak hours
- **Performance Metrics** - Service duration, counter utilization, FCR
- **30-Day Trends** - Historical data and patterns
- **Exportable Reports** - Download analytics as reports

### Staff Performance
- **Individual Metrics** - Customers served, avg service time
- **Satisfaction Ratings** - Real-time customer feedback
- **Efficiency Scores** - Performance ranking system
- **Leaderboards** - Top performing staff members

### SLA Monitoring
- **Compliance Tracking** - Real-time SLA status
- **Target Monitoring** - Wait time and service level targets
- **Compliance Trends** - Historical SLA performance
- **Alert System** - SLA breach notifications

### Customer Database
- **Customer Profiles** - Complete customer information
- **VIP Management** - Mark and track VIP customers
- **Visit History** - Track customer interactions
- **Search & Filter** - Advanced customer lookup

### Additional Features
- **Appointment Management** - Schedule customer appointments
- **System Settings** - Customizable preferences
- **Notifications** - Real-time system alerts
- **Responsive Design** - Works on all devices

---

## 🚀 Quick Start Guide

### Option 1: Using PHP Built-in Server (Easiest)

```bash
# Navigate to project directory
cd c:\Users\User\Desktop\xanxan

# Start PHP server
php -S localhost:8000
```

Then open your browser and visit:
```
http://localhost:8000/login.php
```

### Option 2: Using XAMPP (Windows)

1. **Copy Project Folder**
   - Copy the `xanxan` folder to `C:\xampp\htdocs\`
   - Folder path: `C:\xampp\htdocs\xanxan`

2. **Start XAMPP**
   - Open XAMPP Control Panel
   - Click "Start" next to Apache
   - Click "Start" next to MySQL (optional)

3. **Access System**
   - Open browser
   - Visit: `http://localhost/xanxan/login.php`

### Option 3: Using WAMP (Windows)

1. Copy project to `C:\wamp\www\xanxan`
2. Start WAMP Server
3. Click "localhost" in system tray
4. Navigate to: `http://localhost/xanxan/login.php`

### Option 4: Using MAMP (Mac)

1. Copy project to `/Applications/MAMP/htdocs/xanxan`
2. Start MAMP
3. Visit: `http://localhost:8888/xanxan/login.php`

---

## 🔐 Login Credentials

After startup, use these demo credentials:

### Counter Staff
```
Email: staff@xank.com
Password: bank123
```

### Branch Manager
```
Email: manager@xank.com
Password: manager123
```

### System Administrator
```
Email: admin@xank.com
Password: admin123
```

---

## 📊 Dashboard Overview

### Main Navigation Sidebar
- 📊 **Dashboard** - System overview and KPIs
- 👥 **Queue Management** - Customer queue handling
- 📈 **Analytics & Reports** - Detailed analytics
- ⭐ **Staff Performance** - Staff metrics and ratings
- 🎯 **SLA Monitoring** - Service level tracking
- 💼 **Customer Database** - Customer information
- 📅 **Appointments** - Appointment scheduling
- ⚙️ **Settings** - System configuration

### Top Header Bar
- 🔍 **Global Search** - Search customers, staff
- 🔔 **Notifications** - System alerts
- 📥 **Export Data** - Download reports
- ❓ **Help** - Documentation

### Status Bar
- Current system time
- System status indicator
- Active counters count
- Daily transaction count

---

## 🎯 Key Features Tutorial

### 1. Adding a Customer to Queue

1. Navigate to **Queue Management**
2. Click **+ Add Customer** button
3. Fill in customer details:
   - Customer Name
   - Customer ID / Account Number
   - Email (optional)
   - Phone (optional)
   - Service Type (Deposits, Withdrawals, etc.)
   - Priority Level
4. Click **Add to Queue**
5. Customer appears in queue table

### 2. Monitoring Queue Status

1. Go to **Dashboard**
2. View **Real-Time Queue Status** section
3. See all 4 service counters with:
   - Current status (Serving/Idle/Busy)
   - Customer being served
   - Queue depth

### 3. Analyzing Performance

1. Navigate to **Analytics & Reports**
2. Select time period (7 days, 30 days, etc.)
3. View three tabs:
   - **Volume Analysis** - Customer trends and peak hours
   - **Performance Metrics** - Service efficiency metrics
   - **Trends & Patterns** - 30-day historical trends

### 4. Checking Staff Performance

1. Go to **Staff Performance Metrics**
2. View performance cards for each staff member:
   - Customers served
   - Average service time
   - Satisfaction rating
   - Efficiency score
3. Identified top performers with star badges

### 5. SLA Compliance Monitoring

1. Navigate to **SLA Monitoring & Compliance**
2. Check compliance metrics:
   - Target wait time (≤ 5 minutes)
   - Service level achievement
   - Peak hour performance
   - System uptime
3. View SLA compliance trend chart

### 6. Managing Customers

1. Go to **Customer Database**
2. Search by name, ID, or phone
3. Filter by customer type (VIP, Regular)
4. View customer details:
   - Account information
   - Visit history
   - Last transaction date
   - Contact information

---

## 📁 File Structure

```
xanxan/
├── login.php                 # Authentication page
├── logout.php               # Logout handler
├── advanced-dashboard.php   # Main dashboard (NEW)
├── advanced-script.js       # Dashboard functionality (NEW)
├── advanced-style.css       # Dashboard styling (NEW)
├── database_config.php      # Database configuration (NEW)
├── database/               # SQLite database (auto-created)
├── index.php               # Basic dashboard (legacy)
├── style.css               # Basic styling (legacy)
├── script.js               # Basic functionality (legacy)
├── config.php              # Configuration
├── README.md               # Documentation
└── SETUP.md               # This file
```

---

## 🔧 System Requirements

- **PHP 7.0+** (with PDO extension)
- **Modern Web Browser** (Chrome, Firefox, Edge, Safari)
- **Web Server** (Apache, Nginx, or PHP built-in)
- **No Database Installation Required** (Uses SQLite)

### Browser Compatibility
- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ Mobile browsers

---

## 🎨 Customization

### Change System Name
Edit `advanced-dashboard.php`:
```html
<h2>🏦 YourBankName</h2>
```

### Add Service Types
In `advanced-script.js`, find the form and add:
```javascript
<option value="your-service">Your Service</option>
```

### Adjust Charts Time Intervals
In `advanced-script.js`, modify labels array:
```javascript
labels: ['Your', 'Custom', 'Time', 'Intervals']
```

### Change Color Scheme
Edit `advanced-style.css` root variables:
```css
:root {
    --primary: #your-color;
    --secondary: #your-color;
    /* ... more colors ... */
}
```

---

## 🚨 Troubleshooting

### Page Shows Blank
- Check browser console (F12)
- Ensure PHP is running
- Check file paths are correct
- Clear browser cache (Ctrl+Shift+Delete)

### Session Not Working
- Ensure `php.ini` has sessions enabled
- Check temp directory permissions
- Clear browser cookies

### Charts Not Displaying
- Check Chart.js CDN is accessible
- Open browser console for errors
- Verify JavaScript files are loaded

### Styles Not Applied
- Verify CSS file location
- Clear browser cache
- Check CSS file permissions

### Login Issues
- Verify demo credentials above
- Check if session.save_path exists
- Clear cookies and try again

### Database Errors
- Ensure `/database` folder has write permissions
- SQLite is included in PHP (no separate installation)
- Check file permissions on `xank.db`

---

## 📞 Support

### Common Issues

**Q: System is loading slowly**
- A: Clear browser cache, close other tabs, restart PHP server

**Q: Can't login**
- A: Use exact credentials above, clear cookies

**Q: Charts are blank**
- A: Open console (F12), check for JavaScript errors

**Q: Mobile view looks broken**
- A: System is responsive, try zooming out or rotating device

---

## 🔒 Security Notes

### Current Demo Version
- Hardcoded credentials (demo only)
- No HTTPS/SSL (use in production)
- No password hashing (upgrade for production)
- In-memory data storage

### For Production Use
1. Implement proper database with password hashing
2. Enable HTTPS/SSL certificate
3. Add CSRF tokens to forms
4. Implement role-based access control
5. Add comprehensive audit logging
6. Sanitize all user inputs
7. Implement rate limiting
8. Use environment variables for configuration

---

## 📚 Additional Resources

### Dashboard Structure
- Sidebar with 8 main sections
- Responsive grid layout
- Real-time data updates
- Interactive charts with Chart.js

### Data Management
- SQLite database (auto-created)
- Demo data included
- Can be extended to MySQL

### API Ready
- Structured for API integration
- Easy to connect to core banking systems
- Ready for mobile app integration

---

## ✅ Verification Checklist

Before going live:

- [ ] All files copied to server
- [ ] PHP server is running
- [ ] Can access login page
- [ ] Can login with demo credentials
- [ ] Dashboard displays correctly
- [ ] Charts render properly
- [ ] Queue table shows data
- [ ] Can add customers
- [ ] Analytics load correctly
- [ ] Sidebar navigation works

---

**Version:** 2.0 (Advanced Edition)  
**Last Updated:** 2024  
**Support:** For issues, check troubleshooting section above
