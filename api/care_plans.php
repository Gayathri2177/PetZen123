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
        getUserCarePlans($db);
        break;
    case 'add':
        addCarePlan($db);
        break;
    case 'update':
        updateCarePlan($db);
        break;
    case 'delete':
        deleteCarePlan($db);
        break;
    case 'get_by_id':
        getCarePlanById($db);
        break;
    case 'get_by_pet':
        getCarePlansByPet($db);
        break;
    default:
        sendResponse(404, ["message" => "Action not found"]);
        break;
}

function getUserCarePlans($db) {
    $query = "SELECT cp.*, p.name as pet_name, p.type as pet_type 
              FROM care_plans cp
              JOIN pets p ON cp.pet_id = p.id
              WHERE cp.user_id = :user_id
              ORDER BY cp.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    $plans = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $plans[] = $row;
    }

    sendResponse(200, ["care_plans" => $plans]);
}

function addCarePlan($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['pet_id', 'plan_name'])) {
        sendResponse(400, ["message" => "Missing required fields"]);
    }

    $pet_id = sanitizeInput($data->pet_id);
    $plan_name = sanitizeInput($data->plan_name);
    $feeding_time = isset($data->feeding_time) ? sanitizeInput($data->feeding_time) : '';
    $feeding_notes = isset($data->feeding_notes) ? sanitizeInput($data->feeding_notes) : '';
    $walking_time = isset($data->walking_time) ? sanitizeInput($data->walking_time) : '';
    $walking_duration = isset($data->walking_duration) ? sanitizeInput($data->walking_duration) : '';
    $grooming_frequency = isset($data->grooming_frequency) ? sanitizeInput($data->grooming_frequency) : '';
    $vet_reminder_date = isset($data->vet_reminder_date) ? sanitizeInput($data->vet_reminder_date) : '';
    $medication_schedule = isset($data->medication_schedule) ? sanitizeInput($data->medication_schedule) : '';

    // Verify pet belongs to user
    $query = "SELECT id FROM pets WHERE id = :pet_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Invalid pet or permission denied"]);
    }

    $query = "INSERT INTO care_plans (user_id, pet_id, plan_name, feeding_time, feeding_notes, walking_time, walking_duration_minutes, grooming_frequency, vet_reminder_date, medication_schedule) 
              VALUES (:user_id, :pet_id, :plan_name, :feeding_time, :feeding_notes, :walking_time, :walking_duration, :grooming_frequency, :vet_reminder_date, :medication_schedule)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":plan_name", $plan_name);
    $stmt->bindParam(":feeding_time", $feeding_time);
    $stmt->bindParam(":feeding_notes", $feeding_notes);
    $stmt->bindParam(":walking_time", $walking_time);
    $stmt->bindParam(":walking_duration", $walking_duration);
    $stmt->bindParam(":grooming_frequency", $grooming_frequency);
    $stmt->bindParam(":vet_reminder_date", $vet_reminder_date);
    $stmt->bindParam(":medication_schedule", $medication_schedule);

    if ($stmt->execute()) {
        $plan_id = $db->lastInsertId();
        sendResponse(201, [
            "message" => "Care plan created successfully",
            "plan_id" => $plan_id
        ]);
    } else {
        sendResponse(500, ["message" => "Failed to create care plan"]);
    }
}

function updateCarePlan($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['plan_id'])) {
        sendResponse(400, ["message" => "Plan ID is required"]);
    }

    $plan_id = sanitizeInput($data->plan_id);

    // Verify plan belongs to user
    $query = "SELECT id FROM care_plans WHERE id = :plan_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":plan_id", $plan_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Care plan not found or permission denied"]);
    }

    // Build dynamic update query
    $update_fields = [];
    $params = [":plan_id" => $plan_id];

    $allowed_fields = ['plan_name', 'feeding_time', 'feeding_notes', 'walking_time', 'walking_duration_minutes', 'grooming_frequency', 'vet_reminder_date', 'medication_schedule', 'is_active'];
    
    foreach ($allowed_fields as $field) {
        if (isset($data->$field)) {
            $update_fields[] = "$field = :$field";
            $params[":$field"] = sanitizeInput($data->$field);
        }
    }

    if (empty($update_fields)) {
        sendResponse(400, ["message" => "No fields to update"]);
    }

    $query = "UPDATE care_plans SET " . implode(", ", $update_fields) . " WHERE id = :plan_id";
    $stmt = $db->prepare($query);

    foreach ($params as $param => $value) {
        $stmt->bindValue($param, $value);
    }

    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Care plan updated successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to update care plan"]);
    }
}

function deleteCarePlan($db) {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!validateRequired($data, ['plan_id'])) {
        sendResponse(400, ["message" => "Plan ID is required"]);
    }

    $plan_id = sanitizeInput($data->plan_id);

    // Verify plan belongs to user
    $query = "SELECT id FROM care_plans WHERE id = :plan_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":plan_id", $plan_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Care plan not found or permission denied"]);
    }

    // Delete care plan
    $query = "DELETE FROM care_plans WHERE id = :plan_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":plan_id", $plan_id);

    if ($stmt->execute()) {
        sendResponse(200, ["message" => "Care plan deleted successfully"]);
    } else {
        sendResponse(500, ["message" => "Failed to delete care plan"]);
    }
}

function getCarePlanById($db) {
    $plan_id = isset($_GET['plan_id']) ? sanitizeInput($_GET['plan_id']) : '';

    if (empty($plan_id)) {
        sendResponse(400, ["message" => "Plan ID is required"]);
    }

    $query = "SELECT cp.*, p.name as pet_name, p.type as pet_type 
              FROM care_plans cp
              JOIN pets p ON cp.pet_id = p.id
              WHERE cp.id = :plan_id AND cp.user_id = :user_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":plan_id", $plan_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        sendResponse(200, ["care_plan" => $plan]);
    } else {
        sendResponse(404, ["message" => "Care plan not found"]);
    }
}

function getCarePlansByPet($db) {
    $pet_id = isset($_GET['pet_id']) ? sanitizeInput($_GET['pet_id']) : '';

    if (empty($pet_id)) {
        sendResponse(400, ["message" => "Pet ID is required"]);
    }

    // Verify pet belongs to user
    $query = "SELECT id FROM pets WHERE id = :pet_id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        sendResponse(400, ["message" => "Pet not found or permission denied"]);
    }

    $query = "SELECT * FROM care_plans WHERE pet_id = :pet_id AND user_id = :user_id ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":pet_id", $pet_id);
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->execute();

    $plans = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $plans[] = $row;
    }

    sendResponse(200, ["care_plans" => $plans]);
}
?>
