# Xank Queue Management & Customer Detection System

A professional, real-time customer queue management and detection system designed for banking operations. This system helps bank staff efficiently manage customer queues, track service counters, and detect customer arrivals in real-time.

## Features

### 🎯 Core Functionality
- **Real-Time Customer Detection** - Automatic detection system simulates customer arrival at the bank
- **Service Counter Management** - Monitor status of multiple service counters (serving, idle, busy, offline)
- **Queue Management** - Track customers in queue with priority levels
- **Live Dashboard** - Real-time statistics and customer tracking
- **Multi-Service Support** - Handle different service types (Deposits, Withdrawals, Complaints, Enquiries)

### 👥 User Management
- Staff authentication and login system
- Role-based access (Counter Staff, Manager, Admin)
- Session management
- Secure logout

### 📊 Dashboard Features
- **Total Customers Tracker** - Count of all customers today
- **Waiting Customers** - Real-time waiting queue count
- **Served Customers** - Total customers served
- **Average Wait Time** - Calculated wait times
- **Time & Date Display** - Live system clock

### 🔍 Detection System
- Start/Stop detection with one click
- Manual customer entry option
- Detection history feed (last 20 detections)
- Search and filter customers
- Real-time notifications

### 🪟 Counter Management
- Visual counter status cards
- Current customer information
- Queue depth per counter
- Status indicators (serving, idle, busy, offline)
- Click counters for detailed info

### 📋 Queue Organization
- Tab-based queue filtering (All, Deposits, Withdrawals, Complaints, Enquiries)
- Priority-based sorting (Normal, High, Urgent)
- Queue position tracking
- Service type and wait time display

## Installation & Setup

### Requirements
- PHP 7.0+ (with sessions enabled)
- Web Server (Apache, Nginx, etc.)
- Modern Web Browser (Chrome, Firefox, Edge, Safari)
- No database required (demo uses in-memory data)

### Steps

1. **Copy Files to Web Server Directory**
   ```
   /var/www/html/  (Linux)
   C:\xampp\htdocs\  (Windows XAMPP)
   /Applications/MAMP/htdocs/  (Mac MAMP)
   ```

2. **Ensure PHP is Running**
   - Start your PHP server (XAMPP, MAMP, LAMP, etc.)
   - Ensure Apache/Nginx is running

3. **Access the Application**
   ```
   http://localhost/xank/login.php
   ```

## Usage Guide

### 1. Login
Use one of the demo credentials to login:

| Role | Email | Password |
|------|-------|----------|
| Counter Staff | staff@xank.com | bank123 |
| Manager | manager@xank.com | manager123 |
| Admin | admin@xank.com | admin123 |

### 2. Start Detection
- Click **"Start Detection"** button to begin detecting customers
- The system will simulate real customer arrivals every 3 seconds
- You'll see notifications when customers are detected
- Switch to **"Stop Detection"** to pause

### 3. Add Customers Manually
- Click **"Manual Entry"** button
- Fill in customer details:
  - Customer Name
  - Customer ID / Account Number
  - Service Type
  - Priority Level
- Click **"Add to Queue"** to add customer

### 4. Monitor Service Counters
- View counter status in the right panel
- Each counter shows:
  - Current status (Serving/Idle/Busy)
  - Queue depth
  - Current customer being served
- Click any counter for quick info

### 5. View Queue
- Switch between queue tabs to filter by service type
- Queue items show:
  - Queue position
  - Customer name
  - Service type
  - Time in queue

## File Structure

```
xank/
├── login.php              # Authentication & login page
├── logout.php             # Logout handler
├── index.php              # Main dashboard
├── style.css              # Styling & responsive design
├── script.js              # Frontend functionality
└── README.md              # This file
```

## Technical Details

### PHP Modules Used
- `session_start()` - Session management
- `date_default_timezone_set()` - Timezone handling
- Standard PHP functions for security

### JavaScript Features
- DOM manipulation
- Event listeners
- Real-time data updates
- Modal handling
- Search filtering
- Auto-refresh intervals

### CSS Features
- Responsive grid layout
- CSS animations
- Gradient backgrounds
- Professional color scheme
- Mobile-friendly design

## Design Features

### Color Scheme
- **Primary**: #1a3a5c (Dark Blue)
- **Secondary**: #2563eb (Bright Blue)
- **Success**: #10b981 (Green)
- **Danger**: #ef4444 (Red)
- **Warning**: #f59e0b (Orange)

### Typography
- Font: Segoe UI, Tahoma, Geneva
- Professional banking appearance
- Clear hierarchy

### Animations
- Smooth transitions
- Slide-in effects
- Pulse animations
- Hover effects

## Security Notes

### Current Demo Setup
- Uses hardcoded credentials (for demo only)
- Sessions are stored in browser/server memory
- No database encryption

### Production Recommendations
1. **Database Integration**
   - Use MySQL/PostgreSQL instead of in-memory data
   - Store customer data securely with encryption

2. **Authentication**
   - Implement proper password hashing (bcrypt, Argon2)
   - Add two-factor authentication
   - Use secure session handling

3. **Data Protection**
   - Enable HTTPS/SSL
   - Implement CSRF tokens
   - Sanitize user inputs
   - Use prepared statements for DB queries

4. **Access Control**
   - Implement role-based access control (RBAC)
   - Add audit logging
   - Restrict sensitive operations

## Browser Compatibility

- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)

## Responsive Design

The system is fully responsive and works on:
- Desktop (1920px and above)
- Laptop (1024px - 1920px)
- Tablet (768px - 1024px)
- Mobile (320px - 768px)

## Performance Features

- Efficient DOM updates
- Minimal re-renders
- Optimized CSS animations
- Debounced search functionality
- Smooth scrolling

## Customization

### Change Bank Name
Edit `login.php` and `index.php`, replace "Xank" with your bank name

### Modify Service Types
In `script.js`, update the service options in the manual form:
```javascript
<option value="your-service">Your Service</option>
```

### Adjust Detection Speed
In `script.js`, find the interval function:
```javascript
setInterval(() => {
    simulateDetection();
}, 3000); // Change 3000 to desired milliseconds
```

### Change Color Scheme
Edit `style.css` CSS variables:
```css
:root {
    --primary-color: #your-color;
    --secondary-color: #your-color;
    /* ... more colors ... */
}
```

## Future Enhancement Ideas

1. **Database Integration** - Persistent customer data
2. **SMS Notifications** - Alert customers when queue shortens
3. **Mobile App** - Dedicated mobile application
4. **Analytics Dashboard** - Customer flow analytics
5. **Print Receipts** - Queue ticket printing
6. **Video Integration** - Real-time camera detection
7. **Multi-Branch** - Support multiple bank branches
8. **AI Analytics** - Predictive queue timing
9. **Appointment System** - Schedule customer visits
10. **Integration APIs** - Connect with core banking systems

## Troubleshooting

### Session Not Working
- Ensure PHP sessions are enabled in php.ini
- Check that temp directory has write permissions
- Clear browser cookies

### JavaScript Not Running
- Check browser console for errors (F12)
- Ensure script.js is in the same directory
- Clear browser cache

### Styles Not Applying
- Verify style.css file location
- Clear browser cache (Ctrl+Shift+Delete)
- Check CSS file permissions

### Detection Not Starting
- Click "Start Detection" button
- Check browser console for errors
- Ensure JavaScript is enabled

## Support & Feedback

For issues or suggestions:
1. Check the troubleshooting section
2. Verify all files are properly placed
3. Review the console for error messages
4. Ensure PHP is running correctly

## License

This system is provided as-is for demonstration and educational purposes.

---

**Version**: 1.0.0  
**Last Updated**: 2024  
**Developed for**: Banking Operations Queue Management
