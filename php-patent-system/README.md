# 🌾 Agricultural Patent Registry System (PHP Version)

A comprehensive web-based system for registering, managing, and publicly displaying agricultural patents and intellectual property. This is a PHP/JavaScript/Bootstrap/CSS implementation with XAMPP database support, featuring a beautiful agricultural-themed design.

## 🚀 Features

- **User Management**: Role-based authentication (Admin, Inventor, Public)
- **Patent Submission**: Complete application system with file uploads
- **Admin Dashboard**: Review and approve/reject patent applications
- **Public Search**: Browse and search approved patents
- **Document Management**: Upload and download supporting documents
- **Notification System**: Real-time notifications for users
- **Audit Logging**: Complete activity tracking
- **Responsive Design**: Mobile-friendly Bootstrap interface

## 🛠 Technology Stack

- **Backend**: Pure PHP with PDO database abstraction
- **Frontend**: Vanilla JavaScript with Bootstrap 5.3
- **Database**: MySQL (XAMPP compatible)
- **Styling**: Bootstrap CSS framework
- **Icons**: Font Awesome 6.0
- **File Uploads**: Native PHP file handling

## 📋 Prerequisites

- XAMPP (PHP 8.0+ recommended)
- MySQL Database
- Web browser with modern JavaScript support

## ⚡ Quick Start

### 1. Database Setup

1. Start XAMPP and ensure Apache and MySQL are running
2. Open your browser and go to: `http://localhost/php-patent-system/database_setup.php`
3. The setup script will create the database and tables automatically
4. Default login credentials will be displayed

### 2. Default Accounts

After running the database setup, you can login with:

**Administrators:**
- **System Admin:** `admin@agripatent.com` / `admin123`
- **Agricultural Admin:** `agriadmin@agripatent.com` / `admin123`

**Other Users:**
- **Inventor:** `inventor@agripatent.com` / `inventor123`
- **Public User:** `farmer@agripatent.com` / `inventor123`

### 3. File Structure

```
php-patent-system/
├── index.php              # Homepage
├── login.php              # User login
├── register.php           # User registration
├── dashboard.php          # User dashboard
├── apply.php              # Patent application form
├── search.php             # Public patent search
├── patent.php             # Patent details view
├── admin.php              # Admin dashboard
├── profile.php            # User profile management
├── logout.php             # User logout
├── database_setup.php     # Database initialization
├── uploads/               # File uploads directory
└── README.md              # This file
```

## 🎯 User Roles

### Administrator
- Review and approve/reject patent applications
- View system statistics and audit logs
- Manage all system aspects

### Inventor/Researcher
- Submit patent applications
- Upload supporting documents
- Track application status
- Manage personal profile

### Public User
- Search and view approved patents
- Browse patent database
- View patent details and documents

## 📊 Database Schema

### Core Tables
- `users` - User accounts and profiles
- `patent_applications` - Patent submissions and status
- `documents` - Supporting document uploads
- `reviews` - Admin review decisions
- `notifications` - User notifications
- `audit_logs` - System activity tracking

## 🔧 Configuration

### Database Connection
The system uses PDO for database connections. Update the connection parameters in each PHP file:

```php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "agri_patent_system";
```

### File Upload Settings
- Maximum file size: 5MB per file
- Allowed types: PDF, DOC, DOCX, JPG, PNG
- Upload directory: `uploads/patents/`

## 🌟 Key Features Explained

### Patent Application Process
1. Inventor fills out application form
2. Uploads supporting documents
3. Application goes to admin review
4. Admin approves or rejects with comments
5. Inventor receives notification
6. Approved patents become publicly searchable

### Search Functionality
- Full-text search across titles and descriptions
- Filter by category
- Filter by inventor name
- Sort by approval date

### Document Management
- Drag-and-drop file uploads
- Multiple file support
- File type validation
- Secure file storage

## 🔒 Security Features

- Password hashing with PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- File upload validation
- Session-based authentication
- Role-based access control

## 📱 Responsive Design

The system uses Bootstrap 5.3 for responsive design:
- Mobile-first approach
- Tablet and desktop optimized
- Touch-friendly interface
- Cross-browser compatibility

## 🚨 Troubleshooting

### Common Issues

**Database Connection Error:**
- Ensure XAMPP MySQL is running
- Check database credentials
- Verify database exists

**File Upload Issues:**
- Check `uploads/` directory permissions (755 or 777)
- Verify file size limits in PHP configuration
- Ensure proper file type validation

**Session Problems:**
- Check PHP session configuration
- Verify session directory permissions
- Clear browser cookies if needed

## 🔄 Updates and Maintenance

### Adding New Features
1. Follow the existing code structure
2. Use prepared statements for database queries
3. Implement proper error handling
4. Add audit logging for new actions
5. Update this README

### Database Changes
1. Create backup before modifications
2. Test changes on development environment
3. Update database setup script if needed
4. Document schema changes

## 📞 Support

For issues or questions:
1. Check the troubleshooting section
2. Review PHP error logs in XAMPP
3. Verify all prerequisites are met
4. Check file permissions

## 📄 License

This project is developed for agricultural patent management and intellectual property protection.

---

**Note**: This is a complete rewrite of the original Laravel + React system using pure PHP, JavaScript, Bootstrap, and CSS with XAMPP database support as requested.
