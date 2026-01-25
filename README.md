# Jamoon Laundry Management System

## 🧺 Overview

**Jamoon Laundry** is a web-based platform designed to streamline and modernize laundry operations for student-run and small-scale laundry services. The system allows users to conveniently book washing machines, monitor real-time machine status, and manage laundry usage through an intuitive web interface.

Developed using PHP and MySQL, the project focuses on solving real operational problems such as machine availability conflicts, inefficient manual booking, and lack of usage tracking. It provides both user-facing features for seamless booking and monitoring, and administrative tools for managing machines, users, and operational data.

Originally created as a junior-year university project, Jamoon Laundry goes beyond an academic assignment. It represents a practical solution, a skill-building exercise before internship, and a foundation for a scalable system with potential for future real-world and business application.
> **Live Demo**: Access the system at `http://localhost/Laundry-Management-System`

## 🌐 Live Deployment

**Website is deployed and publicly accessible at:** https://jamoon.free.nf/

Hosted on **InfinityFree** hosting platform - a free web hosting service.

**Deployment Details**:
- **Platform**: InfinityFree (free hosting)
- **Domain**: jamoon.free.nf
- **Status**: ✅ Live and operational
- **Accessibility**: Public access available 24/7

## ✨ Key Features

### 👤 User Features
- **🔐 Secure Authentication**: Robust login/registration system with password hashing
- **🛒 Machine Booking**: Real-time availability checking and instant booking
- **💳 Payment Integration**: Streamlined payment processing for machine usage
- **📊 Live Monitoring**: Real-time tracking of machine status and countdown timers
- **📜 Booking History**: Comprehensive record of past laundry orders and usage statistics
- **👤 Profile Management**: Personal information and preference settings

### 👨‍💼 Admin Features
- **⚙️ Machine Control**: Add, edit, delete, and configure washing machines
- **👥 User Administration**: Manage user accounts and permissions
- **📈 Analytics Dashboard**: Real-time statistics on machine usage and revenue
- **📋 Detailed Reporting**: In-depth reports on usage patterns and business metrics
- **🔍 Status Monitoring**: Live oversight of all machines and bookings

### 🛠️ Technical Highlights
- **⚡ Real-time Updates**: WebSocket-like functionality for live status updates
- **⏰ Smart Booking**: 30-minute window for machine activation with automatic cancellation
- **🌐 Multi-language**: Thai language interface with responsive design
- **📱 Mobile Friendly**: Fully responsive layout for all device sizes
- **🔒 Enterprise Security**: Session management, SQL injection prevention, and input sanitization

## 🏗️ System Architecture

### Frontend Stack
```
├── HTML5 Semantic Markup
├── CSS3 with Flexbox/Grid Layout
├── JavaScript ES6+ (Vanilla)
├── Responsive Design Patterns
└── Chart.js for Data Visualization
```

### Backend Stack
```
├── PHP 7.x+ (Object-oriented approach)
├── MySQL 5.7+ Database
├── PDO (PHP Data Objects) for Database Abstraction
├── AJAX for Asynchronous Operations
└── Session-based Authentication
```

### Database Schema
```
├── users              # User accounts and profiles
├── machine_types      # Machine specifications (capacity, pricing)
├── washing_machines   # Physical machine inventory and status
└── bookings          # Transaction records and booking history
```

## 🚀 Quick Installation Guide

### Prerequisites
- **XAMPP** (Apache, MySQL, PHP)
- **Web Browser** (Chrome, Firefox, Edge recommended)
- **Text Editor** (VS Code, Sublime Text, etc.)

### Step-by-Step Setup

> **🎯 First-Time Setup Priority**: Always import `jamoon_laundry.sql` - it's the verified production schema!

#### 1. Install and Configure XAMPP

1. **Download XAMPP**
   - Visit [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Download the latest version for Windows
   - **Recommended version**: XAMPP 8.0+ (includes PHP 8.x)

2. **Install XAMPP**
   - Run the installer as Administrator
   - Choose installation directory: `C:\xampp` (default)
   - Select components: Apache, MySQL, PHP, phpMyAdmin
   - Complete installation with default settings

3. **Start XAMPP Services**
   - Launch **XAMPP Control Panel**
   - Start these services in order:
     1. **MySQL Database** (Click "Start")
     2. **Apache Web Server** (Click "Start")
   - Both service lights should turn **green**

4. **Verify XAMPP Installation**
   - Open browser and visit: `http://localhost`
   - You should see the XAMPP welcome page
   - Visit phpMyAdmin: `http://localhost/phpmyadmin`

#### 2. Set Up Project Files

**Option 1: Git Clone (Recommended)**
```bash
git clone https://github.com/yourusername/Laundry-Management-System.git
mv Laundry-Management-System C:\xampp\htdocs\Laundry-Management-System
```

**Option 2: Manual Download**
1. Download the project ZIP file
2. Extract to: `C:\xampp\htdocs\Laundry-Management-System\`
3. Ensure all files are in the correct directory structure

**Verify File Placement:**
- `C:\xampp\htdocs\Laundry-Management-System\index.php` ✅
- `C:\xampp\htdocs\Laundry-Management-System\jamoon_laundry.sql` ✅
- `C:\xampp\htdocs\Laundry-Management-System\connectDB.php` ✅

#### 3. Database Setup Options

**⚠️ IMPORTANT: Choose ONE of the following database setup methods**

**Option A: Clean Installation with Final Schema (Recommended)**

1. **Locate the Correct SQL File**
   - Use `jamoon_laundry.sql` (NOT `database_schema.sql`)
   - This file contains the production-ready schema with sample data

2. **Create Database via phpMyAdmin**
   - Open browser and go to: `http://localhost/phpmyadmin`
   - Click **New** to create database
   - **Database name**: `jamoon_laundry`
   - **Collation**: `utf8mb4_unicode_ci`
   - Click **Create**

3. **Import the Final Schema**
   - Select your newly created `jamoon_laundry` database
   - Click **Import** tab
   - **Choose File**: Browse and select `jamoon_laundry.sql`
   - **Format**: SQL (should auto-detect)
   - Click **Go** to execute

4. **Verify Successful Installation**
   - You should see success messages showing:
     - "✅ Jamoon Laundry Database Schema Successfully Installed!"
     - Database name and record counts
   - Four tables should be created: `users`, `machine_types`, `washing_machines`, `bookings`
   - Sample data should be pre-loaded (1 admin user, 1 test user, 3 machine types, 3 machines)

**Option B: Complete Database with Real Sample Data (Alternative)**

1. **Locate the Complete Dump File**
   - Use `jamoon_laundry.sql` for a complete database dump
   - This file contains real booking data and user activity examples

2. **Create Database via phpMyAdmin**
   - Open browser and go to: `http://localhost/phpmyadmin`
   - Click **New** to create database
   - **Database name**: `jamoon_laundry`
   - **Collation**: `utf8mb4_unicode_ci`
   - Click **Create**

3. **Import the Complete Dump**
   - Select your newly created `jamoon_laundry` database
   - Click **Import** tab
   - **Choose File**: Browse and select `jamoon_laundry.sql`
   - **Format**: SQL (should auto-detect)
   - Click **Go** to execute

4. **Verify Successful Installation**
   - Four tables should be created: `users`, `machine_types`, `washing_machines`, `bookings`
   - Sample data should be pre-loaded with real booking examples and multiple users

#### 4. Verify Database Connection Configuration

The system is pre-configured for XAMPP defaults. Verify `connectDB.php` contains:

```php
<?php
// XAMPP Default Settings (Should match your installation)
define('DB_HOST', 'localhost');      // Database server hostname
define('DB_USERNAME', 'root');       // Database username
define('DB_PASSWORD', '');           // Database password (empty for XAMPP)
define('DB_NAME', 'jamoon_laundry'); // Database name
define('DB_CHARSET', 'utf8mb4');     // Character set for full Unicode support
?>
```

**Troubleshooting Connection Issues:**
- Ensure XAMPP Apache and MySQL services are **running**
- Verify database name is exactly `jamoon_laundry`
- Check that MySQL is using default port `3306`
- Confirm `jamoon_laundry.sql` was imported successfully

#### 5. Configure Folder Permissions (Windows)

For proper file uploads and image handling:

1. **Right-click** the project folder: `C:\xampp\htdocs\Laundry-Management-System`
2. Select **Properties** → **Security** tab
3. Click **Edit** → **Add**
4. Type `Everyone` and click **Check Names** → **OK**
5. Select **Everyone** → Check **Full Control** under "Allow"
6. Click **Apply** → **OK**

> **Note**: This is for development only. Restrict permissions in production environments.

#### 6. Test Your Installation

**Access the Application:**
Open your browser and visit:
```
http://localhost/Laundry-Management-System/
```

**Expected Behavior:**
- You should see the Jamoon Laundry homepage with video background
- Click "คลิกเข้าสู่ระบบ" to access login page
- Test login with pre-configured credentials

**Quick Verification Tests:**
1. **Database Connection**: Login page should load without errors
2. **Admin Access**: Login with `admin@jamoon` / `jamoon&@jamoon`
3. **User Access**: Login with `user@test` / `password`
4. **Machine Display**: Dashboard should show 3 washing machines

**Common First-Time Issues:**
- ❌ **404 Error**: Check file placement in `htdocs` folder
- ❌ **Database Error**: Verify `jamoon_laundry.sql` was imported
- ❌ **Permission Denied**: Check folder permissions as described above
- ❌ **White Screen**: Enable PHP error display in XAMPP php.ini

### 🔐 Default Login Credentials

**Admin Account (Pre-configured):**
- Username: `admin@jamoon`
- Password: `jamoon&@jamoon`

**Test User Account (Pre-loaded):**
- Username: `user@test`
- Password: `password`

**Creating New Users:**
- Users can register through the registration page
- All passwords are securely hashed using bcrypt
- User roles: 'user' (standard) or 'admin' (administrative)

## 📖 Usage Instructions

### For End Users
1. **Registration/Login**: Create account or sign in
2. **Browse Machines**: View available washing machines
3. **Make Booking**: Select machine and confirm booking
4. **Payment**: Complete payment process
5. **Start Wash**: Proceed to physical machine within 30 minutes
6. **Monitor**: Track progress via real-time status updates

### For Administrators
1. **Login**: Use admin credentials
2. **Dashboard**: Access admin control panel
3. **Monitor**: View real-time machine usage statistics
4. **Reports**: Generate usage and revenue reports
5. **Manage**: Add/edit machines and user accounts

## 📁 Project Structure
```
Laundry-Management-System/
├── index.php              # Landing page with login option
├── login.php              # Authentication system
├── dashboard.php          # User main dashboard
├── admin.php              # Administrator panel
├── booking.php            # Machine booking interface
├── machine_status.php     # Real-time status monitoring
├── profile.php            # User profile management
├── history.php            # Booking history viewer
├── about.php              # About page
├── connectDB.php          # Database connection handler
├── jamoon_laundry.sql     # ✅ COMPLETE DATABASE DUMP WITH SAMPLE DATA (Alternative setup option)
├── update_schema.sql      # Database updates/migrations
├── style.css              # Main stylesheet
├── style1.css             # Additional styles
├── style2.css             # Additional styles
├── style3.css             # Additional styles
├── style4.css             # Additional styles
├── style5.css             # Additional styles
├── admin_styles.css       # Admin panel styling
├── admin_scripts.js       # Admin JavaScript functionality
├── logo.png               # Brand logo
├── preview.mp4            # Homepage background video
├── user.png               # Default user avatar
├── washing-machine.png    # Machine icon
├── jame.JPG              # Additional images
├── moon.JPG              # Additional images
└── README.md             # This documentation
```

## 🗃️ Database Schema Information

### Tables Structure

**1. users**
- Stores all user account information
- Fields: id, username, password, email, profile_picture, role, created_at
- Pre-loaded with admin and test user accounts

**2. machine_types**
- Defines washing machine specifications
- Fields: serial_number, model_name, capacity, price_per_use, washing_time
- Contains 3 sample machine types (5kg, 7kg, 10kg)

**3. washing_machines**
- Tracks physical machine units and status
- Fields: machine_name, serial_number, machine_images, location, status
- Pre-loaded with 3 sample machines

**4. bookings**
- Records all laundry booking transactions
- Fields: id, booking_reference, username, machine_name, booking_date, start_time, end_time, usage_status
- Populated as users make bookings

### Why Use jamoon_laundry.sql?

✅ **Fully Verified**: Tested against all PHP application files
✅ **Production Ready**: Includes proper indexes and constraints
✅ **Sample Data**: Pre-loaded accounts and machines for immediate testing
✅ **Thai Language Support**: UTF8MB4 encoding for Thai characters
✅ **Correct Relationships**: Proper foreign key constraints implemented
✅ **Performance Optimized**: Strategic indexes for common queries

> **Note**: The original `jamoon_laundry.sql` is outdated. Always use `jamoon_laundry.sql` for new installations.

### Alternative: jamoon_laundry.sql

If you prefer a complete database dump with real sample data:

✅ **Complete Dataset**: Contains actual booking records and user interactions
✅ **Real Data**: Shows the system with populated data instead of empty tables
✅ **Ready to Test**: Includes various booking statuses and user activities
✅ **Backup Format**: Standard SQL dump format compatible with all MySQL versions

> **Choice**: Use `jamoon_laundry.sql` for clean installation OR `jamoon_laundry.sql` for immediate access to a populated system.

## 🔄 Core Workflows

### Booking Lifecycle
1. **Selection** → User chooses available machine
2. **Payment** → Confirm payment for usage
3. **Reservation** → 30-minute window to activate machine
4. **Activation** → User starts physical machine
5. **Monitoring** → Real-time status tracking
6. **Completion** → Automatic status update upon finish

### Machine Status States
- `ว่าง` (**Available**) - Ready for booking
- `รอเริ่มทำงาน` (**Waiting to Start**) - Confirmed booking, awaiting user
- `กำลังทำงาน` (**In Progress**) - Wash cycle active
- `ไม่เสร็จ` (**Incomplete**) - Cycle interrupted
- `เสร็จสิ้น` (**Completed**) - Cycle finished
- `ไม่ใช้งาน` (**Out of Service**) - Maintenance mode
- `Empty` (**Ready**) - Available for next user

## 🔒 Security Implementation

### Authentication
- Password hashing with PHP's `password_hash()`
- Session-based user management
- Role-based access control (user/admin)

### Data Protection
- Prepared statements to prevent SQL injection
- Input validation and sanitization
- XSS protection through output encoding
- CSRF protection on forms

### Error Handling
- Graceful error messages for users
- Detailed logging for administrators
- Database transaction management

## 🛠️ Technology Stack Details

| Component | Version | Purpose |
|-----------|---------|---------|
| **PHP** | 7.4+ | Server-side logic and processing |
| **MySQL** | 5.7+ | Data storage and management |
| **Apache** | 2.4+ | Web server |
| **HTML** | 5 | Page structure |
| **CSS** | 3 | Styling and layout |
| **JavaScript** | ES6+ | Client-side interactivity |
| **Chart.js** | 3.x | Data visualization |
| **PDO** | Built-in | Database abstraction |

## 🆘 Troubleshooting Common Issues

### Database Connection Problems

**Symptom**: "Database connection failed" error

**Solutions**:
1. Verify XAMPP MySQL service is **running** (green light)
2. Check `connectDB.php` configuration matches XAMPP defaults
3. Confirm database name is exactly `jamoon_laundry`
4. Ensure `jamoon_laundry.sql` was imported successfully
5. Restart Apache and MySQL services in XAMPP Control Panel

### Missing Tables Error

**Symptom**: "Table 'users' doesn't exist" or similar

**Solution**:
1. Go to `http://localhost/phpmyadmin`
2. Check if `jamoon_laundry` database exists
3. If missing, re-import either `jamoon_laundry.sql` or `jamoon_laundry.sql`
4. Verify all 4 tables are present: `users`, `machine_types`, `washing_machines`, `bookings`

> **Note**: If you used `jamoon_laundry.sql`, you'll have real booking data. If you used `jamoon_laundry.sql`, you'll have clean tables with sample data.

### Login Not Working

**Symptom**: Invalid username/password errors

**Solutions**:
1. **Check which SQL file you imported**:
   - If using `jamoon_laundry.sql`: Use `admin@jamoon` / `jamoon&@jamoon` OR `user@test` / `password`
   - If using `jamoon_laundry.sql`: Use `admin@jamoon` / `jamoon&@jamoon` OR `jame` / actual password OR `jame1` / actual password
2. Check if users exist in database:
   ```sql
   SELECT username, role FROM users;
   ```
3. Reset passwords if needed through phpMyAdmin

> **Tip**: The `jamoon_laundry.sql` file contains real user accounts (`jame`, `jame1`, `jame2`) with hashed passwords, while `jamoon_laundry.sql` has the standard test accounts.

### Images Not Loading

**Symptom**: Missing images, broken icons

**Solutions**:
1. Verify file permissions on project folder
2. Check if required image files exist:
   - `logo.png`
   - `washing-machine.png`
   - `user.png`
3. Clear browser cache and refresh

### Booking System Issues

**Symptom**: Cannot book machines or status not updating

**Solutions**:
1. Verify all database tables exist and have data
2. Check machine statuses are set to 'ว่าง' (Available)
3. Ensure JavaScript is enabled in browser
4. Clear browser cookies and session data

---

## 👥 Meet Our Team

### Mr. Chhery Chorn - Full Stack Developer
- **Student ID**: 6520310203
- **Age**: 22 Years
- **Education**: Faculty of Science and Technology, Prince of Songkla University, Pattani Campus

**Project Responsibilities**:
- ER Diagram Design
- Database Architecture
- Project Design & Planning
- Frontend Development
- Backend Development
- Complete Codebase Implementation

**Contact Information**:
- [Facebook](https://www.facebook.com/chorn.chhery)
- [Instagram](https://www.instagram.com/_jame_isme?igsh=MTlwZjJtNXlnYXhocQ%3D%3D)
- Email: chherychorn@gmail.com

### Mrs. Maimoon Dangdo - UX/UI Designer & Documentation Specialist
- **Student ID**: 6520310134
- **Age**: 22 Years
- **Education**: Faculty of Science and Technology, Prince of Songkla University, Pattani Campus

**Project Responsibilities**:
- UX/UI Design
- Frontend Design Implementation
- User Interface Optimization
- Project Documentation
- Presentation Slides Creation
- Technical Writing & Reports

**Contact Information**:
- [Facebook](https://www.facebook.com/maimoon.dangdo)
- [Instagram](https://www.instagram.com/mmoonnn3?igsh=OTllZGtqNWt4ZDVl)
- Email: maimoon2546@gmail.com

## 🤝 Contributing

This project welcomes contributions! Feel free to:
- Report bugs and issues
- Suggest new features
- Submit pull requests
- Improve documentation

## 📄 License

This project is developed for **educational and personal use** purposes.

**Educational License Information**:
- This project was created during my junior year as part of a student assignment for the Web Application Development course at the Department of Mathematics and Computer Science, Faculty of Science and Technology, Prince of Songkla University, Pattani Campus.
- The project was developed collaboratively as a way to solve a real-world problem and to strengthen our technical and problem-solving skills in preparation for internship and professional work. Beyond being an academic assignment, this project also represents an original idea with potential for further development and future business application.

**Attribution Requirements**:
- Credit must be given to Mr. Chhery Chorn and Mrs. Maimoon Dangdo as the original developers
- The educational institution (Prince of Songkla University, Pattani Campus) should be acknowledged
- Any derivative works must maintain this attribution requirement 

---

<p align="center">
  <strong>Developed with ❤️ for student laundry services</strong>
</p>

<p align="center">
  <em>If you find this project helpful, please consider giving it a ⭐ star!</em>
</p>

<p align="center">
  <em>Created by Mr. Chhery Chorn & Mrs. Maimoon Dangdo | Prince of Songkla University, Pattani Campus</em>
</p>