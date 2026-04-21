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
        getAllAdoptionPets($db);
        break;
    case 'get_by_id':
        getAdoptionPetById($db);
        break;
    case 'get_by_type':
        getAdoptionPetsByType($db);
        break;
    case 'apply':
        applyForAdoption($db);
        break;
    case 'get_user_applications':
        getUserApplications($db);
        break;
    case 'get_matches':
        getPetMatches($db);
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function getAllAdoptionPets($db) {
    $query = "SELECT * FROM adoption_pets WHERE is_available = 1 ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $pets = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pets[] = $row;
    }

    sendResponse(200, ["pets" => $pets]);
}

function getAdoptionPetById($db) {
    $pet_id = isset($_GET['pet_id']) ? sanitizeInput($_GET['pet_id']) : '';

    if (empty($pet_id)) {
        sendResponse(400, ["message" => "Pet ID is required"]);
    }

    $query = "SELECT * FROM adoption_pets WHERE id = :pet_id AND is_available = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $pet = $stmt->fetch(PDO::FETCH_ASSOC);
        sendResponse(200, ["pet" => $pet]);
    } else {
        sendResponse(404, ["message" => "Pet not found"]);
    }
}

function getAdoptionPetsByType($db) {
    $type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';

    if (empty($type)) {
        sendResponse(400, ["message" => "Pet type is required"]);
    }

    $query = "SELECT * FROM adoption_pets WHERE type = :type AND is_available = 1 ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":type", $type);
    $stmt->execute();

    $pets = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pets[] = $row;
    }

    sendResponse(200, ["pets" => $pets]);
}

function applyForAdoption($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['pet_id'])) {
        sendResponse(400, ["message" => "Pet ID is required"]);
    }

    $pet_id = sanitizeInput($data->pet_id);
    $housing_type = isset($data->housing_type) ? sanitizeInput($data->housing_type) : '';
    $has_yard = isset($data->has_yard) ? ($data->has_yard ? 1 : 0) : 0;
    $other_pets = isset($data->other_pets) ? ($data->other_pets ? 1 : 0) : 0;
    $experience = isset($data->experience) ? sanitizeInput($data->experience) : '';

    // Check if pet is available
    $query = "SELECT id FROM adoption_pets WHERE id = :pet_id AND is_available = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Pet not available for adoption"]);
    }

    // Check if user already applied
    $query = "SELECT id FROM adoption_applications WHERE user_id = :user_id AND pet_id = :pet_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        sendResponse(400, ["message" => "You have already applied for this pet"]);
    }

    // Create application
    $query = "INSERT INTO adoption_applications (user_id, pet_id, housing_type, has_yard, other_pets, experience) 
              VALUES (:user_id, :pet_id, :housing_type, :has_yard, :other_pets, :experience)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":housing_type", $housing_type);
    $stmt->bindParam(":has_yard", $has_yard);
    $stmt->bindParam(":other_pets", $other_pets);
    $stmt->bindParam(":experience", $experience);

    if ($stmt->execute()) {
        $application_id = $db->lastInsertId();
        sendResponse(201, [
            "message" => "Application submitted successfully",
            "application_id" => $application_id
        ]);
    } else {
        sendResponse(500, ["message" => "Failed to submit application"]);
    }
}

function getUserApplications($db) {
    $query = "SELECT aa.*, ap.name as pet_name, ap.type as pet_type, ap.breed, ap.photo, ap.adoption_fee
              FROM adoption_applications aa
              JOIN adoption_pets ap ON aa.pet_id = ap.id
              WHERE aa.user_id = :user_id
              ORDER BY aa.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    $applications = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $applications[] = $row;
    }

    sendResponse(200, ["applications" => $applications]);
}

function getPetMatches($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    // Simple matching algorithm based on user preferences
    $preferences = [
        'type' => isset($data->type) ? sanitizeInput($data->type) : '',
        'size' => isset($data->size) ? sanitizeInput($data->size) : '',
        'age_max' => isset($data->age_max) ? sanitizeInput($data->age_max) : '',
        'gender' => isset($data->gender) ? sanitizeInput($data->gender) : ''
    ];

    $query = "SELECT * FROM adoption_pets WHERE is_available = 1";
    $params = [];
    
    if (!empty($preferences['type'])) {
        $query .= " AND type = :type";
        $params[':type'] = $preferences['type'];
    }
    
    if (!empty($preferences['size'])) {
        $query .= " AND size = :size";
        $params[':size'] = $preferences['size'];
    }
    
    if (!empty($preferences['age_max'])) {
        $query .= " AND age <= :age_max";
        $params[':age_max'] = $preferences['age_max'];
    }
    
    if (!empty($preferences['gender'])) {
        $query .= " AND gender = :gender";
        $params[':gender'] = $preferences['gender'];
    }

    $query .= " ORDER BY created_at DESC LIMIT 10";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $param => $value) {
        $stmt->bindValue($param, $value);
    }
    
    $stmt->execute();

    $matches = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $matches[] = $row;
    }

    sendResponse(200, ["matches" => $matches]);
}
?>
