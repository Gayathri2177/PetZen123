<?php
// Email Notification System for PetZen
require_once '../config/database.php';
require_once '../config/functions.php';

class EmailNotificationSystem {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    // Send booking confirmation to customer
    public function sendBookingConfirmation($booking_id) {
        $query = "SELECT b.*, s.name as service_name, s.price, u.full_name, u.email, 
                 sp.business_name, sp.business_phone, p.name as pet_name 
                 FROM bookings b
                 JOIN services s ON b.service_id = s.id
                 JOIN users u ON b.user_id = u.id
                 JOIN service_providers sp ON b.provider_id = sp.id
                 JOIN pets p ON b.pet_id = p.id
                 WHERE b.id = :booking_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':booking_id', $booking_id);
        $stmt->execute();
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            return false;
        }
        
        $subject = "Booking Confirmation - PetZen";
        $message = "
            <h2>Booking Confirmed! <i class='fa fa-check-circle' style='color: #28a745;'></i></h2>
            <p>Dear {$booking['full_name']},</p>
            <p>Your booking has been confirmed! Here are the details:</p>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Booking Details</h3>
                <p><strong>Service:</strong> {$booking['service_name']}</p>
                <p><strong>Provider:</strong> {$booking['business_name']}</p>
                <p><strong>Pet:</strong> {$booking['pet_name']}</p>
                <p><strong>Date:</strong> " . date('F d, Y', strtotime($booking['booking_date'])) . "</p>
                <p><strong>Time:</strong> " . date('h:i A', strtotime($booking['booking_time'])) . "</p>
                <p><strong>Total Amount:</strong> <strong>\${$booking['total_amount']}</strong></p>
                <p><strong>Provider Phone:</strong> {$booking['business_phone']}</p>
            </div>
            
            <h3>Important Information</h3>
            <ul>
                <li>Please arrive 10 minutes before your scheduled time</li>
                <li>Bring your pet's vaccination records</li>
                <li>Contact the provider if you need to reschedule</li>
            </ul>
            
            <p>Thank you for choosing PetZen for your pet care needs!</p>
            <p>Best regards,<br>PetZen Team</p>
        ";
        
        $result = sendEmail($booking['email'], $subject, $message);
        
        if ($result) {
            // Log the email
            $this->logEmail($booking['user_id'], 'booking_confirmation', $subject, $message);
        }
        
        return $result;
    }
    
    // Send booking notification to provider
    public function sendBookingNotificationToProvider($booking_id) {
        $query = "SELECT b.*, s.name as service_name, u.full_name as customer_name, 
                 u.phone as customer_phone, sp.business_name, sp.business_email, p.name as pet_name 
                 FROM bookings b
                 JOIN services s ON b.service_id = s.id
                 JOIN users u ON b.user_id = u.id
                 JOIN service_providers sp ON b.provider_id = sp.id
                 JOIN pets p ON b.pet_id = p.id
                 WHERE b.id = :booking_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':booking_id', $booking_id);
        $stmt->execute();
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            return false;
        }
        
        $subject = "New Booking Received - PetZen";
        $message = "
            <h2>New Booking! <i class='fa fa-calendar' style='color: #007bff;'></i></h2>
            <p>You have received a new booking for {$booking['service_name']}.</p>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Booking Details</h3>
                <p><strong>Customer:</strong> {$booking['customer_name']}</p>
                <p><strong>Customer Phone:</strong> {$booking['customer_phone']}</p>
                <p><strong>Pet:</strong> {$booking['pet_name']}</p>
                <p><strong>Date:</strong> " . date('F d, Y', strtotime($booking['booking_date'])) . "</p>
                <p><strong>Time:</strong> " . date('h:i A', strtotime($booking['booking_time'])) . "</p>
                <p><strong>Service:</strong> {$booking['service_name']}</p>
                <p><strong>Revenue:</strong> <strong>\${$booking['total_amount']}</strong></p>
            </div>
            
            <h3>Next Steps</h3>
            <ul>
                <li>Log in to your dashboard to confirm or reject this booking</li>
                <li>Contact the customer if you need any additional information</li>
                <li>Prepare for the appointment according to your service requirements</li>
            </ul>
            
            <p>Best regards,<br>PetZen Team</p>
        ";
        
        $result = sendEmail($booking['business_email'], $subject, $message);
        
        if ($result) {
            // Get provider user_id for logging
            $query = "SELECT user_id FROM service_providers WHERE id = :provider_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':provider_id', $booking['provider_id']);
            $stmt->execute();
            $provider = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($provider) {
                $this->logEmail($provider['user_id'], 'booking_notification', $subject, $message);
            }
        }
        
        return $result;
    }
    
    // Send care plan reminder
    public function sendCarePlanReminder($care_plan_id) {
        $query = "SELECT cp.*, u.full_name, u.email, p.name as pet_name 
                 FROM care_plans cp
                 JOIN users u ON cp.user_id = u.id
                 JOIN pets p ON cp.pet_id = p.id
                 WHERE cp.id = :care_plan_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':care_plan_id', $care_plan_id);
        $stmt->execute();
        $care_plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$care_plan) {
            return false;
        }
        
        $subject = "Pet Care Reminder - {$care_plan['plan_name']}";
        $message = "
            <h2>Pet Care Reminder <i class='fa fa-bell' style='color: #ffc107;'></i></h2>
            <p>Dear {$care_plan['full_name']},</p>
            <p>This is a friendly reminder for {$care_plan['pet_name']}'s care routine:</p>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Care Plan: {$care_plan['plan_name']}</h3>
                <p><strong>Pet:</strong> {$care_plan['pet_name']}</p>";
                
        if ($care_plan['feeding_time']) {
            $message .= "<p><strong>Feeding Time:</strong> " . date('h:i A', strtotime($care_plan['feeding_time'])) . "</p>";
        }
        if ($care_plan['walking_time']) {
            $message .= "<p><strong>Walking Time:</strong> " . date('h:i A', strtotime($care_plan['walking_time'])) . " ({$care_plan['walking_duration_minutes']} minutes)</p>";
        }
        if ($care_plan['grooming_frequency']) {
            $message .= "<p><strong>Grooming:</strong> " . ucfirst($care_plan['grooming_frequency']) . "</p>";
        }
        if ($care_plan['medication_schedule']) {
            $message .= "<p><strong>Medication:</strong> {$care_plan['medication_schedule']}</p>";
        }
        
        $message .= "
            </div>
            
            <p>Keep up the great work with your pet's care routine!</p>
            <p>Best regards,<br>PetZen Team</p>
        ";
        
        $result = sendEmail($care_plan['email'], $subject, $message);
        
        if ($result) {
            $this->logEmail($care_plan['user_id'], 'care_plan_reminder', $subject, $message);
        }
        
        return $result;
    }
    
    // Send adoption application confirmation
    public function sendAdoptionApplicationConfirmation($application_id) {
        $query = "SELECT aa.*, u.full_name, u.email, ap.name as pet_name, ap.type as pet_type 
                 FROM adoption_applications aa
                 JOIN users u ON aa.user_id = u.id
                 JOIN adoption_pets ap ON aa.pet_id = ap.id
                 WHERE aa.id = :application_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':application_id', $application_id);
        $stmt->execute();
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$application) {
            return false;
        }
        
        $subject = "Adoption Application Received - PetZen";
        $message = "
            <h2>Application Received! <i class='fa fa-heart' style='color: #e91e63;'></i></h2>
            <p>Dear {$application['full_name']},</p>
            <p>Thank you for your interest in adopting {$application['pet_name']}! We have received your application.</p>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Application Details</h3>
                <p><strong>Pet:</strong> {$application['pet_name']} (" . ucfirst($application['pet_type']) . ")</p>
                <p><strong>Application Status:</strong> Under Review</p>
                <p><strong>Submitted:</strong> " . date('F d, Y', strtotime($application['created_at'])) . "</p>
            </div>
            
            <h3>What's Next?</h3>
            <ul>
                <li>Our team will review your application within 2-3 business days</li>
                <li>We may contact you for additional information or to schedule a meet</li>
                <li>You'll receive an email with the decision on your application</li>
            </ul>
            
            <p>Thank you for choosing to adopt and give a pet a loving home!</p>
            <p>Best regards,<br>PetZen Team</p>
        ";
        
        $result = sendEmail($application['email'], $subject, $message);
        
        if ($result) {
            $this->logEmail($application['user_id'], 'adoption_application', $subject, $message);
        }
        
        return $result;
    }
    
    // Send welcome email
    public function sendWelcomeEmail($user_id, $user_type) {
        $query = "SELECT full_name, email FROM users WHERE id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return false;
        }
        
        $subject = "Welcome to PetZen!";
        
        if ($user_type == 'customer') {
            $message = "
                <h2>Welcome to PetZen! <i class='fa fa-paw' style='color: #4F7C82;'></i></h2>
                <p>Dear {$user['full_name']},</p>
                <p>Welcome to the PetZen family! We're excited to help you provide the best care for your pets.</p>
                
                <h3>What You Can Do:</h3>
                <ul>
                    <li><strong>Book Services:</strong> Find and book trusted pet care providers</li>
                    <li><strong>Manage Pets:</strong> Create profiles for all your pets</li>
                    <li><strong>Plan Care:</strong> Set up daily routines and reminders</li>
                    <li><strong>Adopt Pets:</strong> Find your perfect companion</li>
                </ul>
                
                <p>Get started by exploring our services or adding your first pet to your profile!</p>
                <p><a href='" . APP_URL . "dashboard/' style='background: #4F7C82; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Dashboard</a></p>
                
                <p>Best regards,<br>PetZen Team</p>
            ";
        } elseif ($user_type == 'provider') {
            $message = "
                <h2>Welcome to PetZen Provider Network! <i class='fa fa-briefcase' style='color: #4F7C82;'></i></h2>
                <p>Dear {$user['full_name']},</p>
                <p>Welcome to the PetZen provider community! We're thrilled to have you join our network of trusted pet care professionals.</p>
                
                <h3>Your Provider Dashboard:</h3>
                <ul>
                    <li><strong>Manage Services:</strong> Add and update your service offerings</li>
                    <li><strong>View Bookings:</strong> See all customer bookings in one place</li>
                    <li><strong>Communicate:</strong> Send confirmation emails to customers</li>
                    <li><strong>Track Reviews:</strong> Monitor customer feedback and ratings</li>
                </ul>
                
                <p>Your application is currently under review. We'll notify you once it's approved!</p>
                <p><a href='" . APP_URL . "provider/' style='background: #4F7C82; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Dashboard</a></p>
                
                <p>Best regards,<br>PetZen Team</p>
            ";
        } else {
            return false;
        }
        
        $result = sendEmail($user['email'], $subject, $message);
        
        if ($result) {
            $this->logEmail($user_id, 'welcome_email', $subject, $message);
        }
        
        return $result;
    }
    
    // Log email to database
    private function logEmail($user_id, $email_type, $subject, $message) {
        $query = "INSERT INTO email_queue (to_email, subject, message, email_type, status) 
                  VALUES ((SELECT email FROM users WHERE id = :user_id), :subject, :message, :email_type, 'sent')";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':email_type', $email_type);
        
        return $stmt->execute();
    }
    
    // Process email queue (for cron job)
    public function processEmailQueue() {
        $query = "SELECT * FROM email_queue WHERE status = 'pending' ORDER BY created_at ASC LIMIT 10";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($emails as $email) {
            $result = sendEmail($email['to_email'], $email['subject'], $email['message']);
            
            if ($result) {
                $query = "UPDATE email_queue SET status = 'sent', sent_at = NOW() WHERE id = :id";
            } else {
                $query = "UPDATE email_queue SET attempts = attempts + 1 WHERE id = :id";
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $email['id']);
            $stmt->execute();
        }
    }
}
?>
