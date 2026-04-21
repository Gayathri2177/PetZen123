# PetZen Complete Setup Guide

## System Overview
PetZen is a comprehensive pet care platform with three user types:
- **Customers**: Pet owners who book services and manage pet care
- **Service Providers**: Businesses that offer pet care services
- **Admin**: System administrators who manage everything

## Database Setup

### 1. Create Database
- Open phpMyAdmin: http://localhost/phpmyadmin/
- Click "Databases" tab
- Create database named: `petzen`

### 2. Import Schema
- Select the `petzen` database
- Click "Import" tab
- Choose file: `config/database_schema.sql`
- Click "Go"

### 3. Verify Tables
You should see these tables:
- `users` (all user accounts)
- `service_providers` (provider business info)
- `services` (services offered)
- `pets` (customer pets)
- `bookings` (service bookings)
- `payments` (payment records)
- `care_plans` (pet care routines)
- `adoption_pets` (pets for adoption)
- `adoption_applications` (adoption requests)
- `reviews` (customer reviews)
- `notifications` (user notifications)
- `activity_logs` (admin tracking)
- `email_queue` (email notifications)

## File Structure
```
PetZen/
|-- assets/
|   |-- css/style.css (Winter wonderland theme)
|   |-- js/main.js (Complete API integration)
|   |-- images/ (Upload directory)
|   |-- fonts/ (Font files)
|-- config/
|   |-- database.php (Database connection)
|   |-- functions.php (Helper functions)
|   |-- database_schema.sql (Complete schema)
|-- includes/
|   |-- header.php (Reusable header)
|   |-- footer.php (Reusable footer)
|-- api/ (Backend endpoints)
|   |-- auth.php (User authentication)
|   |-- services.php (Service booking)
|   |-- pets.php (Pet management)
|   |-- care_plans.php (Care planner)
|   |-- adoption.php (Adoption system)
|   |-- provider.php (Provider management)
|   |-- admin.php (Admin functions)
|   |-- email_notifications.php (Email system)
|-- admin/ (Admin panel)
|   |-- index.php (Admin dashboard)
|-- provider/ (Provider area)
|   |-- dashboard.php (Provider dashboard)
|   |-- register.php (Provider registration)
|-- dashboard/ (Customer area)
|   |-- index.php (Customer dashboard)
|-- uploads/ (File uploads)
|   |-- pets/
|   |-- providers/
|   |-- documents/
|-- index.php (Main homepage)
|-- README.md (Documentation)
|-- SETUP.md (Basic setup)
|-- COMPLETE_SETUP.md (This file)
```

## Access URLs

### Main Website
- **Homepage**: http://localhost/PetZen/
- **Customer Dashboard**: http://localhost/PetZen/dashboard/
- **Provider Registration**: http://localhost/PetZen/provider/register.php
- **Provider Dashboard**: http://localhost/PetZen/provider/dashboard.php
- **Admin Dashboard**: http://localhost/PetZen/admin/

### Default Accounts
- **Admin**: admin@petzen.com / password123
- **Sample data** is included in the database

## Features by User Type

### Customers (Pet Owners)
- **Registration & Login**: Secure authentication system
- **Pet Management**: Add multiple pets with detailed profiles
- **Service Booking**: Browse and book services from providers
- **Care Planner**: Create daily routines and set reminders
- **Pet Adoption**: Browse and apply for pet adoption
- **Email Notifications**: Receive booking confirmations and reminders

### Service Providers
- **Registration**: Complete business registration with verification
- **Service Management**: Add/update/delete services
- **Booking Management**: View customer bookings and confirm/reject
- **Email Communication**: Send confirmation emails to customers
- **Blog System**: Share expertise through blog posts (ready to implement)
- **Reviews**: Receive and manage customer reviews

### Admin
- **User Management**: Manage all users and permissions
- **Provider Approval**: Review and approve/reject provider applications
- **Review Moderation**: Approve/reject customer reviews
- **System Monitoring**: View statistics and activity logs
- **Notifications**: Send system-wide notifications
- **Complete Control**: Full system management capabilities

## Email System Features

### Automated Emails
- **Welcome Emails**: Sent when users register
- **Booking Confirmations**: Sent to customers when booking is confirmed
- **Provider Notifications**: Sent when new bookings are received
- **Care Plan Reminders**: Scheduled reminders for pet care routines
- **Adoption Updates**: Sent when adoption applications are processed

### Email Configuration
The system uses PHP's mail() function by default. For production:
- Configure SMTP settings in `config/functions.php`
- Update `sendEmail()` function with your email service provider
- Consider using services like SendGrid, Mailgun, or AWS SES

## Security Features
- **Password Hashing**: Modern PHP password functions
- **SQL Injection Protection**: Prepared statements everywhere
- **XSS Protection**: Input sanitization and validation
- **Session Management**: Secure authentication system
- **Role-Based Access**: Different permissions for each user type
- **Activity Logging**: Admin can track all system activities

## Testing Guide

### 1. Test Customer Features
1. Register as a new customer
2. Add a pet profile
3. Create a care plan with reminders
4. Browse services and book one
5. Check email for booking confirmation
6. Browse adoption pets and apply

### 2. Test Provider Features
1. Register as a service provider
2. Wait for admin approval (or approve yourself in admin)
3. Add services you offer
4. Check for new bookings
5. Confirm a booking and send email
6. View customer reviews

### 3. Test Admin Features
1. Login as admin (admin@petzen.com / password123)
2. Review pending provider applications
3. Approve/reject reviews
4. View system statistics
5. Send notifications to users
6. Monitor activity logs

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in `config/database.php`
   - Verify the `petzen` database exists

2. **Email Not Sending**
   - Check if mail() function is enabled in php.ini
   - For production, configure SMTP settings
   - Check email_queue table for failed emails

3. **File Upload Issues**
   - Ensure upload directories have write permissions
   - Check PHP upload limits in php.ini
   - Verify file types are allowed

4. **API Errors**
   - Check browser console for JavaScript errors
   - Verify API endpoints are accessible
   - Check PHP error logs

### Debug Mode
To enable debug mode, add this to `config/database.php`:
```php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Production Deployment

### 1. Server Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache or Nginx web server
- SSL certificate (HTTPS)

### 2. Security Updates
- Change default admin password
- Configure proper email settings
- Set up proper file permissions
- Enable HTTPS
- Configure firewall rules

### 3. Performance Optimization
- Enable PHP OPcache
- Configure database indexes
- Set up CDN for static assets
- Implement caching for API responses

## Support

For issues or questions:
1. Check this setup guide
2. Review the troubleshooting section
3. Check browser console for JavaScript errors
4. Review PHP error logs
5. Test with the provided sample data

---

**Your PetZen platform is now ready!** A complete, feature-rich pet care system with customer, provider, and admin functionality.
