<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Check if user is authenticated for protected endpoints
if (!isset($_SESSION['user_id']) && $method != 'GET') {
    sendResponse(401, ["message" => "Unauthorized"]);
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get_all':
        getAllServices($db);
        break;
    case 'get_by_category':
        getServicesByCategory($db);
        break;
    case 'book':
        bookService($db);
        break;
    case 'get_user_bookings':
        getUserBookings($db);
        break;
    case 'cancel_booking':
        cancelBooking($db);
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function getAllServices($db) {
    $query = "SELECT * FROM services WHERE is_active = 1 ORDER BY category, name";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $services = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $services[] = $row;
    }

    sendResponse(200, ["services" => $services]);
}

function getServicesByCategory($db) {
    $category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
    
    if (empty($category)) {
        sendResponse(400, ["message" => "Category is required"]);
    }

    $query = "SELECT * FROM services WHERE category = :category AND is_active = 1 ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":category", $category);
    $stmt->execute();

    $services = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $services[] = $row;
    }

    sendResponse(200, ["services" => $services]);
}

function bookService($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['service_id', 'pet_id', 'booking_date', 'booking_time'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }

    $service_id = sanitizeInput($data->service_id);
    $pet_id = sanitizeInput($data->pet_id);
    $booking_date = sanitizeInput($data->booking_date);
    $booking_time = sanitizeInput($data->booking_time);
    $notes = isset($data->notes) ? sanitizeInput($data->notes) : '';

    // Verify user owns the pet
    $query = "SELECT id FROM pets WHERE id = :pet_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Invalid pet or permission denied"]);
    }

    // Get service details
    $query = "SELECT price FROM services WHERE id = :service_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":service_id", $service_id);
    $stmt->execute();
    
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$service) {
        sendResponse(400, ["message" => "Service not found"]);
    }

    // Create booking
    $query = "INSERT INTO bookings (user_id, service_id, pet_id, booking_date, booking_time, notes, total_amount, status) 
              VALUES (:user_id, :service_id, :pet_id, :booking_date, :booking_time, :notes, :total_amount, 'pending')";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":service_id", $service_id);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":booking_date", $booking_date);
    $stmt->bindParam(":booking_time", $booking_time);
    $stmt->bindParam(":notes", $notes);
    $stmt->bindParam(":total_amount", $service['price']);

    if ($stmt->execute()) {
        $booking_id = $db->lastInsertId();
        sendResponse(201, [
            "message" => "Service booked successfully",
            "booking_id" => $booking_id,
            "total_amount" => $service['price']
        ]);
    } else {
        sendResponse(500, ["message" => "Booking failed"]);
    }
}

function getUserBookings($db) {
    $query = "SELECT b.*, s.name as service_name, s.category, p.name as pet_name, p.type as pet_type 
              FROM bookings b
              JOIN services s ON b.service_id = s.id
              JOIN pets p ON b.pet_id = p.id
              WHERE b.user_id = :user_id
              ORDER BY b.booking_date DESC, b.booking_time DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    $bookings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $bookings[] = $row;
    }

    sendResponse(200, ["bookings" => $bookings]);
}

function cancelBooking($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['booking_id'])) {
        sendResponse(400, ["message" => "Booking ID is required"]);
    }

    $booking_id = sanitizeInput($data->booking_id);

    // Verify booking belongs to user and is not already cancelled/completed
    $query = "SELECT id FROM bookings WHERE id = :booking_id AND user_id = :user_id AND status IN ('pending', 'confirmed')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":booking_id", $booking_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Invalid booking or cannot be cancelled"]);
    }

    // Update booking status
    $query = "UPDATE bookings SET status = 'cancelled' WHERE id = :booking_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":booking_id", $booking_id);

    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Booking cancelled successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to cancel booking"]);
    }
}
?>
