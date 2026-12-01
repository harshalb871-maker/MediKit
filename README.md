# HealthLock - Patient Authentication System

A secure, PHP-based patient authentication system with admin panel for healthcare management.

## Features

### Patient Features
- **Secure Registration & Login**: Password hashing and session management
- **Comprehensive Profile Management**: Store medical information, allergies, medications
- **Responsive Dashboard**: Modern UI with mobile-friendly design
- **Session Security**: Token-based authentication with expiration

### Admin Features
- **Admin Dashboard**: Overview of system statistics
- **Patient Management**: View, manage, and monitor patient accounts
- **Audit Logging**: Track all system activities
- **User Management**: Create and manage admin accounts

### Security Features
- **Password Hashing**: Bcrypt encryption for all passwords
- **SQL Injection Protection**: Prepared statements throughout
- **Session Management**: Secure token-based sessions
- **Audit Trail**: Complete logging of all actions

## System Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher (or MariaDB 10.2+)
- **Web Server**: Apache/Nginx with PHP support
- **Extensions**: PDO, PDO_MySQL, OpenSSL

## Installation Guide

### Step 1: Database Setup

1. **Create Database**
   ```sql
   -- Run the database.sql file in your MySQL/phpMyAdmin
   -- This will create the healthlock_db database with all necessary tables
   ```

2. **Database Configuration**
   - Edit `config/database.php`
   - Update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'healthlock_db');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     ```

### Step 2: File Structure

Ensure your file structure looks like this:
```
medikit/
├── config/
│   └── database.php
├── includes/
│   ├── PatientAuth.php
│   └── AdminAuth.php
├── api/
│   └── auth.php
├── admin/
│   ├── index.php
│   ├── login.php
│   └── logout.php
├── patient-auth.php
├── patient.php
├── logout.php
├── database.sql
└── README.md
```

### Step 3: Web Server Configuration

1. **Apache Configuration**
   - Ensure mod_rewrite is enabled
   - Set document root to the medikit folder
   - Ensure PHP is properly configured

2. **Nginx Configuration**
   - Configure PHP-FPM
   - Set up proper location blocks for PHP files

### Step 4: Initial Setup

1. **Access the System**
   - Patient Portal: `http://yoursite.com/patient-auth.php`
   - Admin Panel: `http://yoursite.com/admin/login.php`

2. **Default Admin Credentials**
   - Username: `admin`
   - Password: `admin123`

3. **First Login**
   - Change the default admin password immediately
   - Create additional admin users as needed

## Usage Guide

### For Patients

1. **Registration**
   - Visit `patient-auth.php`
   - Click "Register" tab
   - Fill in required information
   - Submit to create account

2. **Login**
   - Use registered email and password
   - Access patient dashboard
   - View and manage health information

3. **Profile Management**
   - Update personal information
   - Manage medical details
   - View login history

### For Administrators

1. **Admin Login**
   - Visit `admin/login.php`
   - Use admin credentials
   - Access admin dashboard

2. **Patient Management**
   - View all registered patients
   - Monitor patient activities
   - Manage patient accounts

3. **System Monitoring**
   - View system statistics
   - Monitor audit logs
   - Track user activities

## API Endpoints

### Authentication API (`api/auth.php`)

- **POST** `/api/auth.php`
  - Action: `login` - Patient login
  - Action: `register` - Patient registration
  - Action: `logout` - Patient logout

**Example Login Request:**
```json
{
  "action": "login",
  "email": "patient@example.com",
  "password": "password123"
}
```

**Example Registration Request:**
```json
{
  "action": "register",
  "full_name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "date_of_birth": "1990-01-01",
  "phone": "+1234567890"
}
```

## Database Schema

### Core Tables

1. **patients** - Patient information and medical data
2. **patient_sessions** - Active patient sessions
3. **admin_users** - Administrator accounts
4. **audit_log** - System activity logging

### Key Fields

- **Patient Data**: Personal info, medical history, emergency contacts
- **Security**: Password hashes, session tokens, IP tracking
- **Audit**: User actions, timestamps, IP addresses

## Security Considerations

### Password Security
- All passwords are hashed using PHP's `password_hash()`
- Minimum 8 character requirement
- Bcrypt algorithm with cost factor 10

### Session Security
- 24-hour session expiration
- Secure token generation
- IP address tracking
- User agent logging

### Data Protection
- SQL injection prevention via prepared statements
- XSS protection with `htmlspecialchars()`
- CSRF protection through session validation

## Customization

### Styling
- Modify CSS in individual files
- Update color schemes in CSS variables
- Customize layouts and components

### Functionality
- Add new patient features in `PatientAuth.php`
- Extend admin capabilities in `AdminAuth.php`
- Create additional API endpoints

### Database
- Add new fields to existing tables
- Create additional tables for new features
- Modify audit logging as needed

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Verify database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Check database permissions

2. **Session Issues**
   - Verify PHP session configuration
   - Check cookie settings
   - Ensure proper file permissions

3. **API Errors**
   - Check PHP error logs
   - Verify JSON request format
   - Ensure proper HTTP headers

### Debug Mode

Enable error reporting in PHP:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Maintenance

### Regular Tasks

1. **Database Maintenance**
   - Monitor database size
   - Clean expired sessions
   - Archive old audit logs

2. **Security Updates**
   - Keep PHP version updated
   - Monitor security advisories
   - Regular password policy reviews

3. **Backup Procedures**
   - Regular database backups
   - File system backups
   - Configuration backups

## Support

### Documentation
- This README file
- Code comments throughout
- Database schema documentation

### Development
- PHP 7.4+ compatibility
- MySQL 5.7+ compatibility
- Modern web standards

## License

This project is for educational and demonstration purposes. Please ensure compliance with local healthcare data protection regulations before using in production.

## Version History

- **v1.0.0** - Initial release with basic authentication
- **v1.1.0** - Added admin panel and audit logging
- **v1.2.0** - Enhanced security and mobile responsiveness

---

**Note**: This system is designed for educational purposes. For production use in healthcare, ensure compliance with HIPAA, GDPR, or other applicable regulations.

