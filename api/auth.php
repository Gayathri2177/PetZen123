<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config.php';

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
        registerUser($db);
        break;
    case 'login':
        loginUser($db);
        break;
    case 'logout':
        logoutUser();
        break;
    case 'check':
        checkAuth();
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function registerUser($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['full_name', 'email', 'password'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }

    $full_name = sanitizeInput($data->full_name);
    $email = sanitizeInput($data->email);
    $password = sanitizeInput($data->password);
    $phone = isset($data->phone) ? sanitizeInput($data->phone) : '';
    $address = isset($data->address) ? sanitizeInput($data->address) : '';

    // Check if email already exists
    $query = "SELECT id FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        sendResponse(400, ["message" => "Email already exists"]);
    }

    // Create new user
    $query = "INSERT INTO users (full_name, email, password, phone, address) VALUES (:full_name, :email, :password, :phone, :address)";
    $stmt = $db->prepare($query);
    
    $hashed_password = hashPassword($password);
    
    $stmt->bindParam(":full_name", $full_name);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":password", $hashed_password);
    $stmt->bindParam(":phone", $phone);
    $stmt->bindParam(":address", $address);

    if ($stmt->execute()) {
        $user_id = $db->lastInsertId();
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $full_name;
        
        sendResponse(201, [
            "message" => "User registered successfully",
            "user" => [
                "id" => $user_id,
                "full_name" => $full_name,
                "email" => $email
            ]
        ]);
    } else {
        sendResponse(500, ["message" => "Registration failed"]);
    }
}

function loginUser($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['email', 'password'])) {
        sendResponse(400, ["message" => "Missing email or password"]);
    }

    $email = sanitizeInput($data->email);
    $password = sanitizeInput($data->password);

    $query = "SELECT id, full_name, email, password FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (verifyPassword($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_name'] = $row['full_name'];
            
            // Get user type for redirect
            $query = "SELECT user_type FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $row['id']);
            $stmt->execute();
            $user_type = $stmt->fetch(PDO::FETCH_ASSOC)['user_type'];
            
            $_SESSION['user_type'] = $user_type;
            
            // Determine redirect URL
            $redirect_url = 'index.php';
            if ($user_type == 'admin') {
                $redirect_url = 'admin/index.php';
            } elseif ($user_type == 'provider') {
                $redirect_url = 'provider/dashboard.php';
            } else {
                $redirect_url = 'dashboard/index.php';
            }
            
            sendResponse(200, [
                "message" => "Login successful",
                "redirect" => $redirect_url,
                "user" => [
                    "id" => $row['id'],
                    "full_name" => $row['full_name'],
                    "email" => $row['email'],
                    "user_type" => $user_type
                ]
            ]);
        } else {
            sendResponse(401, ["message" => "Invalid password"]);
        }
    } else {
        sendResponse(401, ["message" => "Email not found"]);
    }
}

function logoutUser() {
    session_destroy();
    sendResponse(200, ["message" => "Logged out successfully"]);
}

function checkAuth() {
    if (isset($_SESSION['user_id'])) {
        sendResponse(200, [
            "authenticated" => true,
            "user" => [
                "id" => $_SESSION['user_id'],
                "full_name" => $_SESSION['user_name'],
                "email" => $_SESSION['user_email']
            ]
        ]);
    } else {
        sendResponse(401, ["authenticated" => false]);
    }
}
?>
