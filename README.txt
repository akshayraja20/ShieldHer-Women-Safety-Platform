╔══════════════════════════════════════════════════════════╗
║           ShieldHer — Women's Safety Platform            ║
║              Complete PHP + MySQL Project                ║
╚══════════════════════════════════════════════════════════╝

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  STEP 1 — SETUP (5 minutes)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

1. Copy this "shield" folder to:
   C:\xampp\htdocs\shield\

2. Start XAMPP → Apache + MySQL

3. Open phpMyAdmin: http://localhost/phpmyadmin
   → Click "New" → Create database: shieldher_db
   → Click "shieldher_db" → Import tab
   → Choose file: database.sql → Click Go

4. Open: http://localhost/shield/

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  STEP 2 — LOGIN
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Admin Account:
  Email:    admin@shieldher.com
  Password: password

(Register new account for normal user)

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  ALL FEATURES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

✅ User Registration + Email OTP Verification
✅ Login with Session
✅ Forgot Password (OTP Reset)
✅ Dark / Light Mode (saved in cookie)
✅ SOS Panic Button (email alerts to contacts)
✅ Emergency Call Buttons (100, 112, 1091, 102)
✅ Live Location Sharing (GPS + shareable link)
✅ Live Map Tracking Page (auto-refresh 15s)
✅ Emergency Contacts (max 3, with Call/WhatsApp)
✅ Safety Timer (auto-alert if no check-in)
✅ Trip Mode (route share + arrival timer)
✅ Nearby Police Stations (OpenStreetMap, FREE)
✅ Self Defense Tips (5 categories, 40+ tips)
✅ Chat with Contacts (email delivery)
✅ Unsafe Area Reporting (map-based)
✅ Incident Report with Photo Upload
✅ Profile Photo Upload
✅ Admin Dashboard (users, alerts, reports)
✅ Cinematic Landing Page with Animations
✅ Fully Responsive (Mobile friendly)

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  FILE STRUCTURE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

shield/
├── index.php              ← Home / Dashboard
├── login.php              ← Login
├── register.php           ← Register + OTP
├── logout.php             ← Logout
├── forgot-password.php    ← OTP Password Reset
├── database.sql           ← Import this!
├── README.txt             ← This file
│
├── includes/
│   ├── db.php             ← ⚠️ DB Config here
│   ├── functions.php      ← All helpers
│   ├── header.php         ← Navbar
│   └── footer.php         ← Footer
│
├── pages/
│   ├── contacts.php       ← Emergency Contacts
│   ├── track.php          ← Live Location
│   ├── live-map.php       ← Public Tracking
│   ├── timer.php          ← Safety Timer
│   ├── trip-mode.php      ← Trip Mode (NEW)
│   ├── police-stations.php← Nearby Police (NEW)
│   ├── self-defense.php   ← Safety Tips (NEW)
│   ├── chat.php           ← Chat (NEW)
│   ├── unsafe-areas.php   ← Unsafe Zones
│   ├── report.php         ← Incident Report
│   ├── my-reports.php     ← My Reports
│   └── profile.php        ← Profile + Photo
│
├── admin/
│   └── dashboard.php      ← Admin Panel
│
├── api/
│   ├── panic.php          ← SOS Handler
│   ├── location.php       ← GPS Handler
│   └── timer.php          ← Timer Handler
│
└── assets/
    ├── css/style.css      ← Full stylesheet
    ├── js/app.js          ← All JavaScript
    └── uploads/           ← Photos stored here
        ├── incidents/
        └── profiles/

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  UNIQUE FEATURES (Impress Mam!)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

1. NO Google Maps API needed — uses free OpenStreetMap
2. Trip Mode — share route + auto-alert contacts
3. Nearby Police Stations — real-time map search
4. Self Defense Tips — 5 categories, 40+ practical tips
5. Cinematic loading animation on homepage
6. Dark mode default with smooth toggle
7. OTP verification system (works on localhost too)
8. Profile photo upload with preview
9. Contact chat with email delivery
10. Admin dashboard with full control

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  PRESENTATION TIPS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

1. Start with Landing page hero animation
2. Register → show OTP step
3. Dashboard → show Panic Button animation
4. Demo Police Stations (allow location)
5. Demo Trip Mode (search Delhi, Mumbai etc)
6. Show Self Defense Tips categories
7. Show Admin Dashboard stats
8. Toggle Dark/Light mode

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  EMERGENCY NUMBERS (India)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  Police:         100
  Emergency:      112
  Women Helpline: 1091
  Ambulance:      102
  Cyber Crime:    1930
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
