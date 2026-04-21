<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../config/database.php';
require_once '../config/functions.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    sendResponse(401, ["message" => "Unauthorized - Admin access required"]);
}

switch ($action) {
    case 'approve_provider':
        approveProvider($db);
        break;
    case 'reject_provider':
        rejectProvider($db);
        break;
    case 'approve_review':
        approveReview($db);
        break;
    case 'reject_review':
        rejectReview($db);
        break;
    case 'get_users':
        getUsers($db);
        break;
    case 'update_user':
        updateUser($db);
        break;
    case 'delete_user':
        deleteUser($db);
        break;
    case 'get_all_bookings':
        getAllBookings($db);
        break;
    case 'get_all_services':
        getAllServices($db);
        break;
    case 'get_system_stats':
        getSystemStats($db);
        break;
    case 'send_notification':
        sendNotification($db);
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function approveProvider($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['provider_id'])) {
        sendResponse(400, ["message" => "Provider ID is required"]);
    }
    
    $provider_id = sanitizeInput($data->provider_id);
    
    try {
        $db->beginTransaction();
        
        // Update provider verification status
        $query = "UPDATE service_providers SET is_verified = TRUE WHERE id = :provider_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":provider_id", $provider_id);
        $stmt->execute();
        
        // Get provider info for notification
        $query = "SELECT sp.*, u.email, u.full_name FROM service_providers sp 
                  JOIN users u ON sp.user_id = u.id 
                  WHERE sp.id = :provider_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":provider_id", $provider_id);
        $stmt->execute();
        $provider = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Send approval email
        $subject = "Your PetZen Provider Account Has Been Approved!";
        $message = "
            <h2>Congratulations!</h2>
            <p>Dear {$provider['full_name']},</p>
            <p>Your provider account for <strong>{$provider['business_name']}</strong> has been approved and is now active.</p>
            <p>You can now start receiving bookings from customers through PetZen.</p>
            <p>Log in to your dashboard to manage your services and bookings.</p>
            <p>Best regards,<br>PetZen Team</p>
        ";
        sendEmail($provider['email'], $subject, $message);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'provider_approval', "Approved provider: {$provider['business_name']}");
        
        $db->commit();
        
        sendResponse(200, ["message" => "Provider approved successfully"]);
        
    } catch (Exception $e) {
        $db->rollback();
        sendResponse(500, ["message" => "Failed to approve provider: " . $e->getMessage()]);
    }
}

function rejectProvider($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['provider_id'])) {
        sendResponse(400, ["message" => "Provider ID is required"]);
    }
    
    $provider_id = sanitizeInput($data->provider_id);
    
    try {
        $db->beginTransaction();
        
        // Get provider info before deletion
        $query = "SELECT sp.*, u.email, u.full_name FROM service_providers sp 
                  JOIN users u ON sp.user_id = u.id 
                  WHERE sp.id = :provider_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":provider_id", $provider_id);
        $stmt->execute();
        $provider = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$provider) {
            sendResponse(404, ["message" => "Provider not found"]);
        }
        
        // Delete provider record
        $query = "DELETE FROM service_providers WHERE id = :provider_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":provider_id", $provider_id);
        $stmt->execute();
        
        // Delete user account
        $query = "DELETE FROM users WHERE id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $provider['user_id']);
        $stmt->execute();
        
        // Send rejection email
        $subject = "Your PetZen Provider Application Status";
        $message = "
            <h2>Application Status Update</h2>
            <p>Dear {$provider['full_name']},</p>
            <p>Unfortunately, your provider application for <strong>{$provider['business_name']}</strong> could not be approved at this time.</p>
            <p>If you have any questions or would like to reapply, please contact our support team.</p>
            <p>Best regards,<br>PetZen Team</p>
        ";
        sendEmail($provider['email'], $subject, $message);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'provider_rejection', "Rejected provider: {$provider['business_name']}");
        
        $db->commit();
        
        sendResponse(200, ["message" => "Provider rejected successfully"]);
        
    } catch (Exception $e) {
        $db->rollback();
        sendResponse(500, ["message" => "Failed to reject provider: " . $e->getMessage()]);
    }
}

function approveReview($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['review_id'])) {
        sendResponse(400, ["message" => "Review ID is required"]);
    }
    
    $review_id = sanitizeInput($data->review_id);
    
    try {
        // Update review approval status
        $query = "UPDATE reviews SET is_approved = TRUE WHERE id = :review_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":review_id", $review_id);
        $stmt->execute();
        
        // Update provider rating
        $query = "SELECT provider_id, rating FROM reviews WHERE id = :review_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":review_id", $review_id);
        $stmt->execute();
        $review = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($review) {
            $query = "SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews 
                      WHERE provider_id = :provider_id AND is_approved = TRUE";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":provider_id", $review['provider_id']);
            $stmt->execute();
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $query = "UPDATE service_providers 
                      SET rating = :avg_rating, total_reviews = :count 
                      WHERE id = :provider_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":avg_rating", $stats['avg_rating']);
            $stmt->bindParam(":count", $stats['count']);
            $stmt->bindParam(":provider_id", $review['provider_id']);
            $stmt->execute();
        }
        
        // Log activity
        logActivity($_SESSION['user_id'], 'review_approval', "Approved review: $review_id");
        
        sendResponse(200, ["message" => "Review approved successfully"]);
        
    } catch (Exception $e) {
        sendResponse(500, ["message" => "Failed to approve review: " . $e->getMessage()]);
    }
}

function rejectReview($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['review_id'])) {
        sendResponse(400, ["message" => "Review ID is required"]);
    }
    
    $review_id = sanitizeInput($data->review_id);
    
    try {
        // Delete rejected review
        $query = "DELETE FROM reviews WHERE id = :review_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":review_id", $review_id);
        $stmt->execute();
        
        // Log activity
        logActivity($_SESSION['user_id'], 'review_rejection', "Rejected review: $review_id");
        
        sendResponse(200, ["message" => "Review rejected successfully"]);
        
    } catch (Exception $e) {
        sendResponse(500, ["message" => "Failed to reject review: " . $e->getMessage()]);
    }
}

function getUsers($db) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT u.*, sp.business_name, sp.is_verified 
              FROM users u 
              LEFT JOIN service_providers sp ON u.id = sp.user_id 
              ORDER BY u.created_at DESC 
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $users = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $users[] = $row;
    }
    
    // Get total count
    $query = "SELECT COUNT(*) as total FROM users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    sendResponse(200, [
        "users" => $users,
        "pagination" => [
            "page" => $page,
            "limit" => $limit,
            "total" => $total,
            "pages" => ceil($total / $limit)
        ]
    ]);
}

function getAllBookings($db) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT b.*, s.name as service_name, s.category, u.full_name as customer_name, 
              u.email as customer_email, sp.business_name, p.name as pet_name, p.type as pet_type 
              FROM bookings b
              JOIN services s ON b.service_id = s.id
              JOIN users u ON b.user_id = u.id
              JOIN service_providers sp ON b.provider_id = sp.id
              JOIN pets p ON b.pet_id = p.id
              ORDER BY b.created_at DESC 
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $bookings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $bookings[] = $row;
    }
    
    // Get total count
    $query = "SELECT COUNT(*) as total FROM bookings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    sendResponse(200, [
        "bookings" => $bookings,
        "pagination" => [
            "page" => $page,
            "limit" => $limit,
            "total" => $total,
            "pages" => ceil($total / $limit)
        ]
    ]);
}

function getAllServices($db) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT s.*, sp.business_name, u.email as provider_email 
              FROM services s
              JOIN service_providers sp ON s.provider_id = sp.id
              JOIN users u ON sp.user_id = u.id
              ORDER BY s.created_at DESC 
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $services = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $services[] = $row;
    }
    
    // Get total count
    $query = "SELECT COUNT(*) as total FROM services";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    sendResponse(200, [
        "services" => $services,
        "pagination" => [
            "page" => $page,
            "limit" => $limit,
            "total" => $total,
            "pages" => ceil($total / $limit)
        ]
    ]);
}

function getSystemStats($db) {
    $stats = [];
    
    // User statistics
    $query = "SELECT user_type, COUNT(*) as count FROM users GROUP BY user_type";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['users'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Booking statistics
    $query = "SELECT status, COUNT(*) as count FROM bookings GROUP BY status";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['bookings'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Revenue statistics
    $query = "SELECT 
                SUM(total_amount) as total_revenue,
                COUNT(*) as total_bookings,
                AVG(total_amount) as avg_booking_value
              FROM bookings WHERE payment_status = 'paid'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['revenue'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Service statistics
    $query = "SELECT category, COUNT(*) as count FROM services GROUP BY category";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['services'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Pending items
    $query = "SELECT 
                (SELECT COUNT(*) FROM service_providers WHERE is_verified = FALSE) as pending_providers,
                (SELECT COUNT(*) FROM reviews WHERE is_approved = FALSE) as pending_reviews,
                (SELECT COUNT(*) FROM bookings WHERE status = 'pending') as pending_bookings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['pending'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    sendResponse(200, ["stats" => $stats]);
}

function sendNotification($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['user_id', 'title', 'message', 'type'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }
    
    $user_id = sanitizeInput($data->user_id);
    $title = sanitizeInput($data->title);
    $message = sanitizeInput($data->message);
    $type = sanitizeInput($data->type);
    
    // Validate notification type
    $valid_types = ['booking', 'payment', 'review', 'system', 'adoption'];
    if (!in_array($type, $valid_types)) {
        sendResponse(400, ["message" => "Invalid notification type"]);
    }
    
    $query = "INSERT INTO notifications (user_id, title, message, notification_type) 
              VALUES (:user_id, :title, :message, :type)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->bindParam(":title", $title);
    $stmt->bindParam(":message", $message);
    $stmt->bindParam(":type", $type);
    
    if ($stmt->execute()) {
        // Log activity
        logActivity($_SESSION['user_id'], 'notification_sent', "Sent notification: $title");
        
        sendResponse(201, ["message" => "Notification sent successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to send notification"]);
    }
}
?>
