<?php
$page_title = "Customer Dashboard";
require_once '../includes/header.php';

// Check if user is logged in and is a customer
if (!isLoggedIn()) {
    redirect('index.php');
}

if (!isCustomer()) {
    redirect('index.php');
}

// Get user's pets
$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM pets WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$pets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's bookings
$query = "SELECT b.*, s.name as service_name, s.category, sp.business_name 
          FROM bookings b
          JOIN services s ON b.service_id = s.id
          JOIN service_providers sp ON b.provider_id = sp.id
          WHERE b.user_id = :user_id
          ORDER BY b.booking_date DESC, b.booking_time DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's care plans
$query = "SELECT cp.*, p.name as pet_name, p.type as pet_type 
          FROM care_plans cp
          JOIN pets p ON cp.pet_id = p.id
          WHERE cp.user_id = :user_id AND cp.is_active = TRUE
          ORDER BY p.name";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$care_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container dashboard-container">
    <div class="row">
        <div class="col-md-12">
            <h1 class="dashboard-title">Welcome back, <?php echo $_SESSION['user_name']; ?>! <i class="fa fa-paw"></i></h1>
            <p class="dashboard-subtitle">Manage your pets, bookings, and care routines all in one place.</p>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row dashboard-stats">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-heart"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($pets); ?></h3>
                    <p>My Pets</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-calendar"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($bookings); ?></h3>
                    <p>Bookings</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-clock-o"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($care_plans); ?></h3>
                    <p>Care Plans</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-bell"></i>
                </div>
                <div class="stat-info">
                    <h3>3</h3>
                    <p>Reminders</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-content">
        <!-- My Pets Section -->
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-heart"></i> My Pets</h3>
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addPetModal">
                        <i class="fa fa-plus"></i> Add Pet
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($pets)): ?>
                        <div class="empty-state">
                            <i class="fa fa-heart-o fa-3x"></i>
                            <p>No pets added yet. Add your first pet to get started!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pets as $pet): ?>
                            <div class="pet-item">
                                <div class="pet-avatar">
                                    <i class="fa fa-<?php echo $pet['type'] == 'dog' ? 'dog' : ($pet['type'] == 'cat' ? 'cat' : 'paw'); ?>"></i>
                                </div>
                                <div class="pet-info">
                                    <h4><?php echo $pet['name']; ?></h4>
                                    <p><?php echo ucfirst($pet['type']); ?> - <?php echo $pet['breed'] ?: 'Mixed'; ?></p>
                                </div>
                                <div class="pet-actions">
                                    <button class="btn btn-sm btn-info" onclick="viewPetCare(<?php echo $pet['id']; ?>)">
                                        <i class="fa fa-calendar"></i> Care Plan
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Bookings Section -->
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-calendar"></i> Recent Bookings</h3>
                    <a href="bookings.php" class="btn btn-default btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($bookings)): ?>
                        <div class="empty-state">
                            <i class="fa fa-calendar-o fa-3x"></i>
                            <p>No bookings yet. Book your first service!</p>
                            <a href="../index.php#services" class="btn btn-primary">Browse Services</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($bookings as $booking): ?>
                            <div class="booking-item">
                                <div class="booking-service">
                                    <h4><?php echo $booking['service_name']; ?></h4>
                                    <p><?php echo $booking['business_name']; ?></p>
                                </div>
                                <div class="booking-datetime">
                                    <i class="fa fa-calendar"></i> <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                    <i class="fa fa-clock-o"></i> <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                </div>
                                <div class="booking-status">
                                    <span class="status status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Care Planner Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-clock-o"></i> Pet Care Planner</h3>
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#carePlanModal">
                        <i class="fa fa-plus"></i> Create Care Plan
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($care_plans)): ?>
                        <div class="empty-state">
                            <i class="fa fa-clock-o fa-3x"></i>
                            <p>No care plans yet. Create a routine for your pets!</p>
                        </div>
                    <?php else: ?>
                        <div class="care-plans-grid">
                            <?php foreach ($care_plans as $plan): ?>
                                <div class="care-plan-card">
                                    <div class="plan-header">
                                        <h4><?php echo $plan['pet_name']; ?></h4>
                                        <span class="plan-type"><?php echo ucfirst($plan['pet_type']); ?></span>
                                    </div>
                                    <div class="plan-schedule">
                                        <?php if ($plan['feeding_time']): ?>
                                            <div class="schedule-item">
                                                <i class="fa fa-cutlery"></i>
                                                <span>Feeding: <?php echo date('h:i A', strtotime($plan['feeding_time'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($plan['walking_time']): ?>
                                            <div class="schedule-item">
                                                <i class="fa fa-walking"></i>
                                                <span>Walk: <?php echo date('h:i A', strtotime($plan['walking_time'])); ?> (<?php echo $plan['walking_duration_minutes']; ?> min)</span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($plan['grooming_frequency']): ?>
                                            <div class="schedule-item">
                                                <i class="fa fa-shower"></i>
                                                <span>Grooming: <?php echo ucfirst($plan['grooming_frequency']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="plan-actions">
                                        <button class="btn btn-sm btn-info" onclick="setReminder(<?php echo $plan['id']; ?>)">
                                            <i class="fa fa-bell"></i> Set Reminder
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="editCarePlan(<?php echo $plan['id']; ?>)">
                                            <i class="fa fa-edit"></i> Edit
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Pet Modal -->
<div class="modal fade" id="addPetModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-plus"></i> Add New Pet</h4>
            </div>
            <div class="modal-body">
                <form id="addPetForm">
                    <div class="form-group">
                        <label>Pet Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Pet Type *</label>
                        <select name="type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="dog">Dog</option>
                            <option value="cat">Cat</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Breed</label>
                        <input type="text" name="breed" class="form-control">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Age (years)</label>
                                <input type="number" name="age" class="form-control" min="0" max="30">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Weight (kg)</label>
                                <input type="number" name="weight" class="form-control" min="0" step="0.1">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Gender *</label>
                        <select name="gender" class="form-control" required>
                            <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Special Needs</label>
                        <textarea name="special_needs" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addPet()">Add Pet</button>
            </div>
        </div>
    </div>
</div>

<!-- Care Plan Modal -->
<div class="modal fade" id="carePlanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-clock-o"></i> Create Care Plan</h4>
            </div>
            <div class="modal-body">
                <form id="carePlanForm">
                    <div class="form-group">
                        <label>Select Pet *</label>
                        <select name="pet_id" class="form-control" required>
                            <option value="">Select Pet</option>
                            <?php foreach ($pets as $pet): ?>
                                <option value="<?php echo $pet['id']; ?>"><?php echo $pet['name']; ?> (<?php echo ucfirst($pet['type']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Plan Name *</label>
                        <input type="text" name="plan_name" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Feeding Time</label>
                                <input type="time" name="feeding_time" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Walking Time</label>
                                <input type="time" name="walking_time" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Walking Duration (minutes)</label>
                        <input type="number" name="walking_duration_minutes" class="form-control" min="5" max="180">
                    </div>
                    <div class="form-group">
                        <label>Grooming Frequency</label>
                        <select name="grooming_frequency" class="form-control">
                            <option value="">Select Frequency</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Vet Reminder Date</label>
                        <input type="date" name="vet_reminder_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Medication Instructions</label>
                        <textarea name="medication_schedule" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createCarePlan()">Create Plan</button>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    padding: 20px 0;
}

.dashboard-title {
    color: var(--primary);
    margin-bottom: 10px;
}

.dashboard-subtitle {
    color: var(--muted);
    margin-bottom: 30px;
}

.dashboard-stats {
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: var(--radius-md);
    padding: 20px;
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    margin-bottom: 20px;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
}

.stat-icon i {
    font-size: 20px;
}

.stat-info h3 {
    margin: 0;
    font-size: 24px;
    color: var(--text);
}

.stat-info p {
    margin: 0;
    color: var(--muted);
}

.dashboard-card {
    background: white;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    margin-bottom: 20px;
}

.card-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    color: var(--text);
}

.card-body {
    padding: 20px;
}

.pet-item {
    display: flex;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
}

.pet-item:last-child {
    border-bottom: none;
}

.pet-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--secondary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
}

.pet-info h4 {
    margin: 0;
    color: var(--text);
}

.pet-info p {
    margin: 0;
    color: var(--muted);
    font-size: 14px;
}

.booking-item {
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
}

.booking-item:last-child {
    border-bottom: none;
}

.booking-service h4 {
    margin: 0;
    color: var(--text);
}

.booking-service p {
    margin: 0;
    color: var(--muted);
    font-size: 14px;
}

.booking-datetime {
    margin: 5px 0;
    color: var(--muted);
    font-size: 14px;
}

.booking-datetime i {
    margin-right: 5px;
}

.status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-pending {
    background: #ffc107;
    color: #856404;
}

.status-confirmed {
    background: #28a745;
    color: white;
}

.status-completed {
    background: #6c757d;
    color: white;
}

.status-cancelled {
    background: #dc3545;
    color: white;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--muted);
}

.empty-state i {
    margin-bottom: 15px;
    color: var(--secondary);
}

.care-plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.care-plan-card {
    border: 1px solid #eee;
    border-radius: var(--radius-sm);
    padding: 20px;
}

.plan-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.plan-header h4 {
    margin: 0;
    color: var(--text);
}

.plan-type {
    background: var(--secondary);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
}

.schedule-item {
    display: flex;
    align-items: center;
    margin-bottom: 8px;
    color: var(--muted);
    font-size: 14px;
}

.schedule-item i {
    margin-right: 8px;
    width: 16px;
}

.plan-actions {
    margin-top: 15px;
    display: flex;
    gap: 10px;
}
</style>

<script>
function addPet() {
    const formData = new FormData(document.getElementById('addPetForm'));
    
    $.ajax({
        url: '../api/pets.php?action=add',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(function(response) {
        swal("Success!", "Pet added successfully!", "success");
        $('#addPetModal').modal('hide');
        location.reload();
    }).fail(function(xhr) {
        const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to add pet';
        swal("Error!", error, "error");
    });
}

function createCarePlan() {
    const formData = new FormData(document.getElementById('carePlanForm'));
    
    $.ajax({
        url: '../api/care_plans.php?action=add',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(function(response) {
        swal("Success!", "Care plan created successfully!", "success");
        $('#carePlanModal').modal('hide');
        location.reload();
    }).fail(function(xhr) {
        const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to create care plan';
        swal("Error!", error, "error");
    });
}

function setReminder(planId) {
    swal({
        title: "Set Reminder",
        text: "Would you like to set a reminder for this care plan?",
        type: "info",
        showCancelButton: true,
        confirmButtonText: "Set Reminder",
        cancelButtonText: "Cancel"
    }, function() {
        // Implementation for setting reminders
        swal("Success!", "Reminder set successfully!", "success");
    });
}

function editCarePlan(planId) {
    // Implementation for editing care plans
    swal("Coming Soon!", "Care plan editing will be available soon.", "info");
}

function viewPetCare(petId) {
    // Implementation for viewing pet care details
    swal("Coming Soon!", "Detailed pet care view will be available soon.", "info");
}
</script>

<?php require_once '../includes/footer.php'; ?>
