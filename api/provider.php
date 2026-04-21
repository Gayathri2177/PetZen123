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

switch ($action) {
    case 'register':
        registerProvider($db);
        break;
    case 'get_profile':
        getProviderProfile($db);
        break;
    case 'update_profile':
        updateProviderProfile($db);
        break;
    case 'get_bookings':
        getProviderBookings($db);
        break;
    case 'update_booking_status':
        updateBookingStatus($db);
        break;
    case 'get_services':
        getProviderServices($db);
        break;
    case 'add_service':
        addProviderService($db);
        break;
    case 'update_service':
        updateProviderService($db);
        break;
    case 'delete_service':
        deleteProviderService($db);
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function registerProvider($db) {
    // Personal Information
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $password = sanitizeInput($_POST['password']);
    $address = sanitizeInput($_POST['address']);
    
    // Business Information
    $business_name = sanitizeInput($_POST['business_name']);
    $business_phone = sanitizeInput($_POST['business_phone']);
    $business_email = sanitizeInput($_POST['business_email']);
    $business_address = sanitizeInput($_POST['business_address']);
    $description = sanitizeInput($_POST['description']);
    $license_number = sanitizeInput($_POST['license_number']);
    $insurance_details = sanitizeInput($_POST['insurance_details']);
    
    // Services
    $services_offered = isset($_POST['services']) ? json_encode($_POST['services']) : '[]';
    
    // Validate required fields
    if (!validateRequired($_POST, ['full_name', 'email', 'phone', 'password', 'business_name', 'description'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }
    
    // Check if email already exists
    $query = "SELECT id FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        sendResponse(400, ["message" => "Email already exists"]);
    }
    
    try {
        $db->beginTransaction();
        
        // Create user account
        $query = "INSERT INTO users (full_name, email, password, phone, address, user_type) 
                  VALUES (:full_name, :email, :password, :phone, :address, 'provider')";
        $stmt = $db->prepare($query);
        
        $hashed_password = hashPassword($password);
        
        $stmt->bindParam(":full_name", $full_name);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":address", $address);
        
        $stmt->execute();
        $user_id = $db->lastInsertId();
        
        // Handle document upload
        $document_path = '';
        if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
            $upload_result = uploadFile($_FILES['license_document'], '../uploads/documents/');
            if ($upload_result['success']) {
                $document_path = $upload_result['filename'];
            }
        }
        
        // Create provider profile
        $query = "INSERT INTO service_providers (user_id, business_name, description, services_offered, business_address, 
                  business_phone, business_email, license_number, insurance_details, verification_documents) 
                  VALUES (:user_id, :business_name, :description, :services_offered, :business_address, 
                  :business_phone, :business_email, :license_number, :insurance_details, :verification_documents)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":business_name", $business_name);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":services_offered", $services_offered);
        $stmt->bindParam(":business_address", $business_address);
        $stmt->bindParam(":business_phone", $business_phone);
        $stmt->bindParam(":business_email", $business_email);
        $stmt->bindParam(":license_number", $license_number);
        $stmt->bindParam(":insurance_details", $insurance_details);
        $stmt->bindParam(":verification_documents", $document_path);
        
        $stmt->execute();
        
        // Log activity
        logActivity($user_id, 'provider_registration', "New provider registration: $business_name");
        
        // Send notification email to admin
        $admin_email = "admin@petzen.com";
        $subject = "New Provider Registration - PetZen";
        $message = "
            <h2>New Provider Registration</h2>
            <p><strong>Business:</strong> $business_name</p>
            <p><strong>Contact:</strong> $full_name ($email)</p>
            <p><strong>Phone:</strong> $phone</p>
            <p><strong>Services:</strong> " . implode(', ', $_POST['services']) . "</p>
            <p>Please review and approve this provider registration.</p>
        ";
        sendEmail($admin_email, $subject, $message);
        
        $db->commit();
        
        sendResponse(201, [
            "message" => "Provider registration submitted successfully. Your application is under review.",
            "user_id" => $user_id
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        sendResponse(500, ["message" => "Registration failed: " . $e->getMessage()]);
    }
}

function getProviderProfile($db) {
    if (!isLoggedIn()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    if (!isProvider()) {
        sendResponse(403, ["message" => "Access denied"]);
    }
    
    $query = "SELECT u.*, sp.* FROM users u 
              JOIN service_providers sp ON u.id = sp.user_id 
              WHERE u.id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $provider = $stmt->fetch(PDO::FETCH_ASSOC);
        $provider['services_offered'] = json_decode($provider['services_offered'], true) ?: [];
        sendResponse(200, ["provider" => $provider]);
    } else {
        sendResponse(404, ["message" => "Provider profile not found"]);
    }
}

function getProviderBookings($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $query = "SELECT b.*, s.name as service_name, s.category, u.full_name as customer_name, 
              u.phone as customer_phone, p.name as pet_name, p.type as pet_type 
              FROM bookings b
              JOIN services s ON b.service_id = s.id
              JOIN users u ON b.user_id = u.id
              JOIN pets p ON b.pet_id = p.id
              WHERE b.provider_id = (SELECT id FROM service_providers WHERE user_id = :user_id)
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

function updateBookingStatus($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['booking_id', 'status'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }
    
    $booking_id = sanitizeInput($data->booking_id);
    $status = sanitizeInput($data->status);
    $notes = isset($data->notes) ? sanitizeInput($data->notes) : '';
    
    // Validate status
    $valid_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
    if (!in_array($status, $valid_statuses)) {
        sendResponse(400, ["message" => "Invalid status"]);
    }
    
    // Check if booking belongs to this provider
    $query = "SELECT id FROM bookings 
              WHERE id = :booking_id AND provider_id = (SELECT id FROM service_providers WHERE user_id = :user_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":booking_id", $booking_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Booking not found or access denied"]);
    }
    
    // Update booking status
    $query = "UPDATE bookings SET status = :status, notes = :notes WHERE id = :booking_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":status", $status);
    $stmt->bindParam(":notes", $notes);
    $stmt->bindParam(":booking_id", $booking_id);
    
    if ($stmt->execute()) {
        // Log activity
        logActivity($_SESSION['user_id'], 'booking_status_update', "Booking $booking_id status updated to $status");
        
        sendResponse(200, ["message" => "Booking status updated successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to update booking status"]);
    }
}

function getProviderServices($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $query = "SELECT * FROM services WHERE provider_id = (SELECT id FROM service_providers WHERE user_id = :user_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    
    $services = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $services[] = $row;
    }
    
    sendResponse(200, ["services" => $services]);
}

function addProviderService($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['name', 'description', 'price', 'duration_minutes', 'category'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }
    
    // Get provider ID
    $query = "SELECT id FROM service_providers WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$provider) {
        sendResponse(400, ["message" => "Provider not found"]);
    }
    
    $query = "INSERT INTO services (name, description, price, duration_minutes, category, provider_id) 
              VALUES (:name, :description, :price, :duration_minutes, :category, :provider_id)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":name", sanitizeInput($data->name));
    $stmt->bindParam(":description", sanitizeInput($data->description));
    $stmt->bindParam(":price", sanitizeInput($data->price));
    $stmt->bindParam(":duration_minutes", sanitizeInput($data->duration_minutes));
    $stmt->bindParam(":category", sanitizeInput($data->category));
    $stmt->bindParam(":provider_id", $provider['id']);
    
    if ($stmt->execute()) {
        sendResponse(201, ["message" => "Service added successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to add service"]);
    }
}

function updateProviderProfile($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    // Get provider ID
    $query = "SELECT id FROM service_providers WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$provider) {
        sendResponse(400, ["message" => "Provider not found"]);
    }
    
    // Build dynamic update query
    $update_fields = [];
    $params = [":provider_id" => $provider['id']];
    
    $allowed_fields = ['business_name', 'description', 'business_address', 'business_phone', 'business_email', 'license_number', 'insurance_details'];
    
    foreach ($allowed_fields as $field) {
        if (isset($data->$field)) {
            $update_fields[] = "$field = :$field";
            $params[":$field"] = sanitizeInput($data->$field);
        }
    }
    
    if (isset($data->services_offered)) {
        $update_fields[] = "services_offered = :services_offered";
        $params[":services_offered"] = json_encode($data->services_offered);
    }
    
    if (empty($update_fields)) {
        sendResponse(400, ["message" => "No fields to update"]);
    }
    
    $query = "UPDATE service_providers SET " . implode(", ", $update_fields) . " WHERE id = :provider_id";
    $stmt = $db->prepare($query);
    
    foreach ($params as $param => $value) {
        $stmt->bindValue($param, $value);
    }
    
    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Profile updated successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to update profile"]);
    }
}

function updateProviderService($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['service_id'])) {
        sendResponse(400, ["message" => "Service ID is required"]);
    }
    
    $service_id = sanitizeInput($data->service_id);
    
    // Check if service belongs to this provider
    $query = "SELECT id FROM services 
              WHERE id = :service_id AND provider_id = (SELECT id FROM service_providers WHERE user_id = :user_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":service_id", $service_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Service not found or access denied"]);
    }
    
    // Build dynamic update query
    $update_fields = [];
    $params = [":service_id" => $service_id];
    
    $allowed_fields = ['name', 'description', 'price', 'duration_minutes', 'category', 'is_active'];
    
    foreach ($allowed_fields as $field) {
        if (isset($data->$field)) {
            $update_fields[] = "$field = :$field";
            $params[":$field"] = sanitizeInput($data->$field);
        }
    }
    
    if (empty($update_fields)) {
        sendResponse(400, ["message" => "No fields to update"]);
    }
    
    $query = "UPDATE services SET " . implode(", ", $update_fields) . " WHERE id = :service_id";
    $stmt = $db->prepare($query);
    
    foreach ($params as $param => $value) {
        $stmt->bindValue($param, $value);
    }
    
    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Service updated successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to update service"]);
    }
}

function deleteProviderService($db) {
    if (!isLoggedIn() || !isProvider()) {
        sendResponse(401, ["message" => "Unauthorized"]);
    }
    
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['service_id'])) {
        sendResponse(400, ["message" => "Service ID is required"]);
    }
    
    $service_id = sanitizeInput($data->service_id);
    
    // Check if service belongs to this provider and has no active bookings
    $query = "SELECT id FROM services 
              WHERE id = :service_id AND provider_id = (SELECT id FROM service_providers WHERE user_id = :user_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":service_id", $service_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Service not found or access denied"]);
    }
    
    // Check for active bookings
    $query = "SELECT id FROM bookings WHERE service_id = :service_id AND status IN ('pending', 'confirmed')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":service_id", $service_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        sendResponse(400, ["message" => "Cannot delete service with active bookings"]);
    }
    
    // Delete service
    $query = "DELETE FROM services WHERE id = :service_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":service_id", $service_id);
    
    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Service deleted successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to delete service"]);
    }
}
?>
