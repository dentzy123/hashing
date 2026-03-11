# Login and Registration System with PHP & Database

This is a secure user authentication system using PHP with MySQL database and password hashing.

## Features

- **Secure Password Hashing**: Uses PHP's `password_hash()` with bcrypt algorithm
- **Database Storage**: User accounts stored in MySQL database
- **Input Validation**: Server-side validation of usernames and passwords
- **SQL Injection Prevention**: Uses prepared statements
- **Session Management**: User sessions stored server-side
- **Responsive Design**: Mobile-friendly forms

## Requirements

- PHP 5.5+ (for password_hash support)
- MySQL/MariaDB
- Web Server (Apache, Nginx, etc.)

## Installation & Setup

### 1. Create the Database

#### Option A: Using MySQL Command Line
```bash
mysql -u root -p < setup_database.sql
```

#### Option B: Using PhpMyAdmin
1. Open PhpMyAdmin
2. Click on "SQL" tab
3. Copy and paste the contents of `setup_database.sql`
4. Click "Go"

#### Option C: Manual Creation
```sql
CREATE DATABASE login_registration;
USE login_registration;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    hashed_password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE INDEX idx_username ON users(username);
```

### 2. Configure Database Connection

Edit `config.php` and update database credentials:

```php
define('DB_HOST', 'localhost');      // Your database host
define('DB_USER', 'root');           // Your database user
define('DB_PASS', '');               // Your database password
define('DB_NAME', 'login_registration');
```

### 3. Place Files on Web Server

Place all files in your web server root directory:

```
- login.html              (Login form)
- registration.html       (Registration form)
- dashboard.html          (User dashboard after login)
- login.php              (Login handler)
- register.php           (Registration handler)
- logout.php             (Logout handler)
- config.php             (Database configuration)
- setup_database.sql     (Database schema)
```

## File Structure

- **login.html** - Login form interface
- **registration.html** - Registration form interface
- **dashboard.html** - Protected user dashboard
- **login.php** - Handles login logic with password verification
- **register.php** - Handles registration with password hashing
- **logout.php** - Handles session destruction
- **config.php** - Database connection and configuration

## Security Features

1. **Password Hashing**: Uses bcrypt (PASSWORD_BCRYPT) with cost of 10
2. **Prepared Statements**: Prevents SQL injection attacks
3. **Input Validation**: Usernames and passwords validated on server
4. **Session Management**: Credentials verified server-side, not client-side
5. **Unique Usernames**: Database constraint prevents duplicate accounts

## How It Works

### Registration Flow
1. User fills in registration form
2. Frontend validates inputs
3. Form data sent to `register.php`
4. Server validates username (must be unique, 3-50 chars)
5. Server validates password (minimum 8 characters)
6. Password hashed using bcrypt with 10 rounds
7. User inserted into database
8. User redirected to login page

### Login Flow
1. User enters username and password
2. Form data sent to `login.php`
3. Server queries database for user
4. If found, password verified using `password_verify()`
5. If correct, session created with user data
6. User redirected to dashboard
7. If incorrect, error message displayed

### Logout Flow
1. User clicks logout button
2. `logout.php` destroys session
3. User redirected to login page

## Password Hashing Details

- **Algorithm**: bcrypt (PASSWORD_BCRYPT)
- **Cost**: 10 (higher = more secure but slower)
- **Result Length**: 60 characters
- **Verification**: Uses `password_verify()` function

Example hash: 
```
$2y$10$V9UX1QVz5E8nP4Qz2c9zZu.1L7bV8z9cK2m6p8Q4R3z9H5l9z9qe
```

## Testing

### Register New User
1. Open `registration.html`
2. Enter username (min 3 characters)
3. Enter password (min 8 characters)
4. Confirm password
5. Click "Register"
6. You'll be redirected to login

### Login
1. Open `login.html`
2. Enter your registered username and password
3. Click "Login"
4. You'll be redirected to the dashboard

### Logout
1. On dashboard page, click "Logout"
2. You'll be redirected to login page

## Troubleshooting

### Database Connection Error
- Check database credentials in `config.php`
- Verify MySQL/MariaDB service is running
- Check if database `login_registration` exists

### Users Table Not Found
- Run `setup_database.sql` to create the table
- Or manually create using the SQL in setup_database.sql

### Login Always Fails
- Check if user exists in database
- Verify password matches (case-sensitive)
- Check browser console for error messages

### Files Returning Blank
- Ensure PHP is properly configured
- Check PHP error logs
- Verify all files are in correct directory

## Extending the System

You can enhance this system by:
- Adding email verification
- Implementing password reset functionality
- Adding user profile information
- Implementing role-based access control
- Adding two-factor authentication
- Creating admin dashboard

## License

This project is open source and available for educational purposes.
