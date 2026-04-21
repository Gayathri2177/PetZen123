-- PetZen Database Schema
-- Complete System for Customers, Providers, and Admin

CREATE DATABASE IF NOT EXISTS petzen;
USE petzen;

-- Users table (Customers and Service Providers)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    user_type ENUM('customer', 'provider', 'admin') DEFAULT 'customer',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Service Providers table (Extended info for providers)
CREATE TABLE service_providers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    business_name VARCHAR(200) NOT NULL,
    description TEXT,
    services_offered TEXT, -- JSON array of service IDs
    business_address TEXT,
    business_phone VARCHAR(20),
    business_email VARCHAR(100),
    license_number VARCHAR(100),
    insurance_details TEXT,
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_reviews INT DEFAULT 0,
    is_verified BOOLEAN DEFAULT FALSE,
    verification_documents VARCHAR(255), -- Path to uploaded documents
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Services table
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration_minutes INT NOT NULL,
    category ENUM('grooming', 'veterinary', 'boarding', 'sitting', 'training', 'nutrition') NOT NULL,
    provider_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (provider_id) REFERENCES service_providers(id) ON DELETE SET NULL
);

-- Pets table
CREATE TABLE pets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    type ENUM('dog', 'cat', 'other') NOT NULL,
    breed VARCHAR(100),
    age INT,
    weight DECIMAL(5,2),
    gender ENUM('male', 'female') NOT NULL,
    photo VARCHAR(255),
    special_needs TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Bookings table
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    provider_id INT NOT NULL,
    pet_id INT NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (provider_id) REFERENCES service_providers(id),
    FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE
);

-- Payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('credit_card', 'debit_card', 'paypal', 'cash') NOT NULL,
    transaction_id VARCHAR(255),
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Care Plans table
CREATE TABLE care_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pet_id INT NOT NULL,
    plan_name VARCHAR(100) NOT NULL,
    feeding_time TIME,
    feeding_notes TEXT,
    walking_time TIME,
    walking_duration_minutes INT,
    grooming_frequency ENUM('daily', 'weekly', 'monthly'),
    vet_reminder_date DATE,
    medication_schedule TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE
);

-- Adoption Pets table
CREATE TABLE adoption_pets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('dog', 'cat', 'other') NOT NULL,
    breed VARCHAR(100),
    age INT,
    gender ENUM('male', 'female') NOT NULL,
    size ENUM('small', 'medium', 'large') NOT NULL,
    description TEXT NOT NULL,
    photo VARCHAR(255),
    adoption_fee DECIMAL(10,2),
    is_available BOOLEAN DEFAULT TRUE,
    shelter_name VARCHAR(100),
    contact_email VARCHAR(100),
    contact_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Adoption Applications table
CREATE TABLE adoption_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pet_id INT NOT NULL,
    application_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    housing_type VARCHAR(100),
    has_yard BOOLEAN,
    other_pets BOOLEAN,
    experience TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (pet_id) REFERENCES adoption_pets(id)
);

-- Reviews and Ratings table
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider_id INT NOT NULL,
    booking_id INT,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES service_providers(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('booking', 'payment', 'review', 'system', 'adoption') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Activity Logs table (for admin tracking)
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Email Queue table (for sending notifications)
CREATE TABLE email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    to_email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    email_type VARCHAR(50) NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    attempts INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_at TIMESTAMP NULL
);

-- Insert sample admin user
INSERT INTO users (full_name, email, password, user_type) VALUES 
('Admin User', 'admin@petzen.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample services (without provider for now)
INSERT INTO services (name, description, price, duration_minutes, category) VALUES
('Basic Pet Grooming', 'Complete grooming service including bath, haircut, and nail trimming', 45.00, 90, 'grooming'),
('Veterinary Checkup', 'Comprehensive health examination and vaccinations', 75.00, 60, 'veterinary'),
('Pet Boarding - Daily', 'Overnight boarding with feeding and exercise', 35.00, 1440, 'boarding'),
('Pet Sitting - Hourly', 'In-home pet sitting service', 20.00, 60, 'sitting'),
('Dog Training - Basic', 'Basic obedience training for dogs', 50.00, 60, 'training'),
('Nutrition Consultation', 'Personalized diet plan and nutrition advice', 40.00, 45, 'nutrition'),
('Pet Boarding - Weekly', 'Weekly boarding package with discount', 210.00, 10080, 'boarding'),
('Cat Grooming Special', 'Specialized grooming for cats including bathing and brushing', 35.00, 75, 'grooming'),
('Dental Cleaning', 'Professional dental cleaning and oral health check', 60.00, 45, 'veterinary'),
('Pet Taxi Service', 'Transportation to and from vet or grooming appointments', 25.00, 30, 'sitting');

-- Insert sample adoption pets
INSERT INTO adoption_pets (name, type, breed, age, gender, size, description, adoption_fee, shelter_name, contact_email, contact_phone) VALUES
('Buddy', 'dog', 'Golden Retriever', 2, 'male', 'large', 'Friendly and energetic golden retriever looking for an active family. Loves to play fetch and go for walks.', 150.00, 'Happy Paws Shelter', 'buddy@happypaws.org', '555-0101'),
('Luna', 'cat', 'Persian', 1, 'female', 'small', 'Beautiful Persian cat with calm demeanor. Perfect for apartment living.', 100.00, 'City Animal Rescue', 'luna@cityrescue.org', '555-0102'),
('Max', 'dog', 'Mixed Breed', 3, 'male', 'medium', 'Loyal mixed breed dog. Great with children and other pets.', 75.00, 'Community Pet Center', 'max@communitypets.org', '555-0103'),
('Whiskers', 'cat', 'Siamese', 2, 'male', 'medium', 'Talkative and intelligent Siamese cat. Very social and loves attention.', 125.00, 'Feline Friends Rescue', 'whiskers@felinefriends.org', '555-0104'),
('Charlie', 'dog', 'Beagle', 4, 'male', 'medium', 'Gentle beagle with a loving nature. Good for first-time dog owners.', 85.00, 'Happy Paws Shelter', 'charlie@happypaws.org', '555-0101');
