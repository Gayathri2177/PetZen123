# PetZen Database Setup Guide

## Database Information
- **Database Name**: `petzen`
- **Host**: `localhost`
- **User**: `root`
- **Password**: (empty for XAMPP default)

## Step-by-Step Setup

### 1. Start XAMPP
- Open XAMPP Control Panel
- Start Apache service
- Start MySQL service

### 2. Open phpMyAdmin
- Go to: http://localhost/phpmyadmin/
- Click on "Databases" tab

### 3. Create Database
- In "Create database" field, type: `petzen`
- Click "Create"

### 4. Import Database Schema
- Select the `petzen` database
- Click "Import" tab
- Choose file: `config/database_schema.sql`
- Click "Go"

### 5. Verify Tables
You should see these tables:
- `users` (customers, providers, admin)
- `service_providers` (provider business info)
- `services` (services offered by providers)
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

## Default Admin Account
- **Email**: admin@petzen.com
- **Password**: password123

## Sample Data
The database includes:
- 10 sample services
- 5 adoption pets
- 1 admin account

## Troubleshooting
- If import fails, check MySQL version compatibility
- Ensure all SQL syntax is correct for your MySQL version
- Make sure file permissions allow reading the SQL file
