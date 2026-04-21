# PetZen - Pet Services Platform

A comprehensive pet services platform with booking, care planning, and adoption features.

## Features

- **User Authentication**: Secure login/registration system
- **Service Booking**: Book grooming, veterinary, boarding, sitting, training, and nutrition services
- **Pet Profile Management**: Add and manage your pets' information
- **Care Planner**: Create personalized care routines for your pets
- **Pet Adoption**: Browse and apply for pet adoption with matching system
- **Responsive Design**: Winter wonderland theme with modern UI

## Tech Stack

### Frontend
- HTML5
- CSS3 with Winter Wonderland color scheme
- Bootstrap 3
- jQuery
- Font Awesome 4.7
- SweetAlert 1
- Select2

### Backend
- PHP 7+
- MySQL 5.7+
- PDO for database operations
- Session management
- RESTful API architecture

## Setup Instructions

### 1. Database Setup

1. Start your XAMPP control panel
2. Start Apache and MySQL services
3. Open phpMyAdmin (http://localhost/phpmyadmin)
4. Create a new database named `petzen`
5. Import the `database.sql` file:
   ```sql
   -- Or run the SQL commands from database.sql file
   ```

### 2. File Structure

```
PetZen/
|-- api/
|   |-- config.php          # Database configuration and helpers
|   |-- auth.php            # User authentication endpoints
|   |-- services.php        # Service booking endpoints
|   |-- pets.php            # Pet management endpoints
|   |-- care_plans.php      # Care planner endpoints
|   |-- adoption.php        # Adoption system endpoints
|-- database.sql            # Database schema and sample data
|-- index.html              # Main frontend file
|-- style.css               # Styling with winter wonderland theme
|-- script.js               # JavaScript with API integration
|-- README.md               # This file
```

### 3. Configuration

The API is configured to work with XAMPP's default settings:
- Database Host: `localhost`
- Database Name: `petzen`
- Database User: `root`
- Database Password: (empty)

If your setup is different, update `api/config.php`:

```php
private $host = "localhost";
private $db_name = "petzen";
private $username = "root";
private $password = "";
```

### 4. Testing the Setup

1. Open your browser and navigate to: `http://localhost/PetZen/`
2. You should see the PetZen homepage with the winter wonderland theme
3. Test the authentication system:
   - Click "Login/Signup" in the header
   - Create a new account
   - Try logging in

## API Endpoints

### Authentication
- `POST api/auth.php?action=register` - User registration
- `POST api/auth.php?action=login` - User login
- `POST api/auth.php?action=logout` - User logout
- `GET api/auth.php?action=check` - Check authentication status

### Services
- `GET api/services.php?action=get_all` - Get all services
- `POST api/services.php?action=book` - Book a service
- `GET api/services.php?action=get_user_bookings` - Get user's bookings

### Pets
- `GET api/pets.php?action=get_all` - Get user's pets
- `POST api/pets.php?action=add` - Add new pet
- `PUT api/pets.php?action=update` - Update pet information
- `DELETE api/pets.php?action=delete` - Delete pet

### Care Plans
- `GET api/care_plans.php?action=get_all` - Get user's care plans
- `POST api/care_plans.php?action=add` - Create care plan
- `PUT api/care_plans.php?action=update` - Update care plan
- `DELETE api/care_plans.php?action=delete` - Delete care plan

### Adoption
- `GET api/adoption.php?action=get_all` - Get available adoption pets
- `POST api/adoption.php?action=apply` - Apply for adoption
- `POST api/adoption.php?action=get_matches` - Get pet matches

## Sample Data

The database includes:
- 10 sample services (grooming, veterinary, boarding, etc.)
- 5 sample adoption pets (dogs and cats)
- Ready-to-use pricing and descriptions

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in `api/config.php`
   - Verify the `petzen` database exists

2. **API Not Responding**
   - Check PHP error logs in XAMPP
   - Ensure file permissions are correct
   - Verify the `api/` folder is accessible

3. **JavaScript Errors**
   - Check browser console for errors
   - Ensure jQuery is loading properly
   - Verify API endpoints are accessible

4. **Session Issues**
   - Ensure `session_start()` is called in all API files
   - Check browser cookies are enabled
   - Verify session storage is working

### Debug Mode

To enable debug mode, add this to `api/config.php`:

```php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Security Features

- Password hashing using `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Session-based authentication
- CORS headers for API access

## Future Enhancements

- Payment integration (Stripe/PayPal)
- Email notifications
- Real-time chat support
- Mobile app development
- Admin dashboard
- Advanced analytics

## Support

For issues or questions:
1. Check the troubleshooting section above
2. Review the API documentation
3. Test with the provided sample data
4. Check browser console for JavaScript errors

---

**Enjoy using PetZen!** A modern, feature-rich pet services platform built with your favorite tech stack.
