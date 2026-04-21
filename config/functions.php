<?php
// Helper Functions

require_once 'database.php';

// Send JSON Response
function sendResponse($status_code, $data) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Validate Required Fields
function validateRequired($data, $fields) {
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            return false;
        }
    }
    return true;
}

// Sanitize Input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Hash Password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify Password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Check if User is Logged In
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get Current User ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get Current User Type
function getCurrentUserType() {
    return $_SESSION['user_type'] ?? null;
}

// Redirect User
function redirect($url) {
    header("Location: " . APP_URL . $url);
    exit;
}

// Send Email (Basic Implementation)
function sendEmail($to, $subject, $message) {
    $headers = "From: " . EMAIL_FROM . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Generate Random Token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Upload File
function uploadFile($file, $target_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    $file_name = basename($file['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    $new_file_name = uniqid() . '.' . $file_ext;
    $target_path = $target_dir . $new_file_name;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['success' => true, 'filename' => $new_file_name];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}

// Format Date
function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

// Format Currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Check if User is Admin
function isAdmin() {
    return getCurrentUserType() === 'admin';
}

// Check if User is Provider
function isProvider() {
    return getCurrentUserType() === 'provider';
}

// Check if User is Customer
function isCustomer() {
    return getCurrentUserType() === 'customer';
}

// Log Activity
function logActivity($user_id, $action, $description) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO activity_logs (user_id, action, description, created_at) 
              VALUES (:user_id, :action, :description, NOW())";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':description', $description);
    
    return $stmt->execute();
}
?>
