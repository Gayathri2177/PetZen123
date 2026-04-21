<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Check if user is authenticated
if (!isset($_SESSION['user_id'])) {
    sendResponse(401, ["message" => "Unauthorized"]);
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get_all':
        getUserPets($db);
        break;
    case 'add':
        addPet($db);
        break;
    case 'update':
        updatePet($db);
        break;
    case 'delete':
        deletePet($db);
        break;
    case 'get_by_id':
        getPetById($db);
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function getUserPets($db) {
    $query = "SELECT * FROM pets WHERE user_id = :user_id ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    $pets = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pets[] = $row;
    }

    sendResponse(200, ["pets" => $pets]);
}

function addPet($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['name', 'type', 'breed', 'age', 'gender'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }

    $name = sanitizeInput($data->name);
    $type = sanitizeInput($data->type);
    $breed = sanitizeInput($data->breed);
    $age = sanitizeInput($data->age);
    $weight = isset($data->weight) ? sanitizeInput($data->weight) : '';
    $gender = sanitizeInput($data->gender);
    $photo = isset($data->photo) ? sanitizeInput($data->photo) : '';
    $special_needs = isset($data->special_needs) ? sanitizeInput($data->special_needs) : '';

    $query = "INSERT INTO pets (user_id, name, type, breed, age, weight, gender, photo, special_needs) 
              VALUES (:user_id, :name, :type, :breed, :age, :weight, :gender, :photo, :special_needs)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":type", $type);
    $stmt->bindParam(":breed", $breed);
    $stmt->bindParam(":age", $age);
    $stmt->bindParam(":weight", $weight);
    $stmt->bindParam(":gender", $gender);
    $stmt->bindParam(":photo", $photo);
    $stmt->bindParam(":special_needs", $special_needs);

    if ($stmt->execute()) {
        $pet_id = $db->lastInsertId();
        sendResponse(201, [
            "message" => "Pet added successfully",
            "pet_id" => $pet_id
        ]);
    } else {
        sendResponse(500, ["message" => "Failed to add pet"]);
    }
}

function updatePet($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['pet_id'])) {
        sendResponse(400, ["message" => "Pet ID is required"]);
    }

    $pet_id = sanitizeInput($data->pet_id);

    // Verify pet belongs to user
    $query = "SELECT id FROM pets WHERE id = :pet_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Pet not found or permission denied"]);
    }

    // Build dynamic update query
    $update_fields = [];
    $params = [":pet_id" => $pet_id];

    $allowed_fields = ['name', 'type', 'breed', 'age', 'weight', 'gender', 'photo', 'special_needs'];
    
    foreach ($allowed_fields as $field) {
        if (isset($data->$field)) {
            $update_fields[] = "$field = :$field";
            $params[":$field"] = sanitizeInput($data->$field);
        }
    }

    if (empty($update_fields)) {
        sendResponse(400, ["message" => "No fields to update"]);
    }

    $query = "UPDATE pets SET " . implode(", ", $update_fields) . " WHERE id = :pet_id";
    $stmt = $db->prepare($query);

    foreach ($params as $param => $value) {
        $stmt->bindValue($param, $value);
    }

    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Pet updated successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to update pet"]);
    }
}

function deletePet($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['pet_id'])) {
        sendResponse(400, ["message" => "Pet ID is required"]);
    }

    $pet_id = sanitizeInput($data->pet_id);

    // Verify pet belongs to user
    $query = "SELECT id FROM pets WHERE id = :pet_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Pet not found or permission denied"]);
    }

    // Check for existing bookings
    $query = "SELECT id FROM bookings WHERE pet_id = :pet_id AND status IN ('pending', 'confirmed')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        sendResponse(400, ["message" => "Cannot delete pet with active bookings"]);
    }

    // Delete pet
    $query = "DELETE FROM pets WHERE id = :pet_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);

    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Pet deleted successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to delete pet"]);
    }
}

function getPetById($db) {
    $pet_id = isset($_GET['pet_id']) ? sanitizeInput($_GET['pet_id']) : '';

    if (empty($pet_id)) {
        sendResponse(400, ["message" => "Pet ID is required"]);
    }

    $query = "SELECT * FROM pets WHERE id = :pet_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $pet = $stmt->fetch(PDO::FETCH_ASSOC);
        sendResponse(200, ["pet" => $pet]);
    } else {
        sendResponse(404, ["message" => "Pet not found"]);
    }
}
?>
