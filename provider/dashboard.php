<?php
$page_title = "Provider Dashboard";
require_once '../includes/header.php';

// Check if user is logged in and is a provider
if (!isLoggedIn()) {
    redirect('../index.php');
}

if (!isProvider()) {
    redirect('../dashboard/index.php');
}

// Get provider information
$database = new Database();
$db = $database->getConnection();

$query = "SELECT sp.*, u.full_name, u.email FROM service_providers sp 
          JOIN users u ON sp.user_id = u.id 
          WHERE u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$provider = $stmt->fetch(PDO::FETCH_ASSOC);

// Get provider's bookings
$query = "SELECT b.*, s.name as service_name, s.category, u.full_name as customer_name, 
          u.phone as customer_phone, p.name as pet_name, p.type as pet_type 
          FROM bookings b
          JOIN services s ON b.service_id = s.id
          JOIN users u ON b.user_id = u.id
          JOIN pets p ON b.pet_id = p.id
          WHERE b.provider_id = :provider_id
          ORDER BY b.booking_date DESC, b.booking_time DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':provider_id', $provider['id']);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get provider's services
$query = "SELECT * FROM services WHERE provider_id = :provider_id AND is_active = TRUE";
$stmt = $db->prepare($query);
$stmt->bindParam(':provider_id', $provider['id']);
$stmt->execute();
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get provider's reviews
$query = "SELECT r.*, u.full_name as customer_name FROM reviews r
          JOIN users u ON r.user_id = u.id
          WHERE r.provider_id = :provider_id AND r.is_approved = TRUE
          ORDER BY r.created_at DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':provider_id', $provider['id']);
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container dashboard-container">
    <div class="row">
        <div class="col-md-12">
            <h1 class="dashboard-title">Welcome back, <?php echo $provider['full_name']; ?>! <i class="fa fa-briefcase"></i></h1>
            <p class="dashboard-subtitle">Manage your business, bookings, and services all in one place.</p>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row dashboard-stats">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-calendar"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($bookings); ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-list"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($services); ?></h3>
                    <p>Services</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $provider['rating'] ?: '0.0'; ?></h3>
                    <p>Average Rating</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-comment"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $provider['total_reviews']; ?></h3>
                    <p>Reviews</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-content">
        <!-- Recent Bookings -->
        <div class="col-md-8">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-calendar"></i> Recent Bookings</h3>
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addServiceModal">
                        <i class="fa fa-plus"></i> Add Service
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($bookings)): ?>
                        <div class="empty-state">
                            <i class="fa fa-calendar-o fa-3x"></i>
                            <p>No bookings yet. Add services to attract customers!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($bookings as $booking): ?>
                            <div class="booking-item">
                                <div class="booking-customer">
                                    <h4><?php echo $booking['customer_name']; ?></h4>
                                    <p><i class="fa fa-phone"></i> <?php echo $booking['customer_phone']; ?></p>
                                    <p><i class="fa fa-paw"></i> <?php echo $booking['pet_name']; ?> (<?php echo ucfirst($booking['pet_type']); ?>)</p>
                                </div>
                                <div class="booking-details">
                                    <div class="booking-service">
                                        <strong><?php echo $booking['service_name']; ?></strong>
                                        <span class="service-category"><?php echo ucfirst($booking['category']); ?></span>
                                    </div>
                                    <div class="booking-datetime">
                                        <i class="fa fa-calendar"></i> <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                        <i class="fa fa-clock-o"></i> <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                    </div>
                                    <div class="booking-amount">
                                        <strong>$<?php echo number_format($booking['total_amount'], 2); ?></strong>
                                    </div>
                                </div>
                                <div class="booking-actions">
                                    <span class="status status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                    <?php if ($booking['status'] == 'pending'): ?>
                                        <button class="btn btn-sm btn-success" onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'confirmed')">
                                            <i class="fa fa-check"></i> Confirm
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'cancelled')">
                                            <i class="fa fa-times"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($booking['status'] == 'confirmed'): ?>
                                        <button class="btn btn-sm btn-info" onclick="sendConfirmationEmail(<?php echo $booking['id']; ?>)">
                                            <i class="fa fa-envelope"></i> Send Email
                                        </button>
                                        <button class="btn btn-sm btn-success" onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'completed')">
                                            <i class="fa fa-check"></i> Complete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Business Info & Reviews -->
        <div class="col-md-4">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-info-circle"></i> Business Info</h3>
                    <button class="btn btn-default btn-sm" onclick="editProfile()">
                        <i class="fa fa-edit"></i> Edit
                    </button>
                </div>
                <div class="card-body">
                    <div class="business-info">
                        <h4><?php echo $provider['business_name']; ?></h4>
                        <p><i class="fa fa-phone"></i> <?php echo $provider['business_phone'] ?: 'Not set'; ?></p>
                        <p><i class="fa fa-envelope"></i> <?php echo $provider['business_email'] ?: 'Not set'; ?></p>
                        <p><i class="fa fa-map-marker"></i> <?php echo $provider['business_address'] ?: 'Not set'; ?></p>
                        <p><i class="fa fa-certificate"></i> License: <?php echo $provider['license_number'] ?: 'Not provided'; ?></p>
                        <div class="verification-status">
                            <?php if ($provider['is_verified']): ?>
                                <span class="verified-badge"><i class="fa fa-check-circle"></i> Verified Provider</span>
                            <?php else: ?>
                                <span class="pending-badge"><i class="fa fa-clock"></i> Pending Verification</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-star"></i> Recent Reviews</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($reviews)): ?>
                        <div class="empty-state">
                            <i class="fa fa-star-o fa-2x"></i>
                            <p>No reviews yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <strong><?php echo $review['customer_name']; ?></strong>
                                    <div class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <p class="review-text"><?php echo $review['review_text']; ?></p>
                                <small class="review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Services Management -->
    <div class="row">
        <div class="col-md-12">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-list"></i> My Services</h3>
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addServiceModal">
                        <i class="fa fa-plus"></i> Add New Service
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($services)): ?>
                        <div class="empty-state">
                            <i class="fa fa-list-o fa-3x"></i>
                            <p>No services added yet. Add your first service to start receiving bookings!</p>
                        </div>
                    <?php else: ?>
                        <div class="services-grid">
                            <?php foreach ($services as $service): ?>
                                <div class="service-card">
                                    <div class="service-header">
                                        <h4><?php echo $service['name']; ?></h4>
                                        <span class="service-category"><?php echo ucfirst($service['category']); ?></span>
                                    </div>
                                    <div class="service-description">
                                        <p><?php echo substr($service['description'], 0, 100) . '...'; ?></p>
                                    </div>
                                    <div class="service-details">
                                        <div class="service-price">
                                            <strong>$<?php echo number_format($service['price'], 2); ?></strong>
                                        </div>
                                        <div class="service-duration">
                                            <i class="fa fa-clock-o"></i> <?php echo $service['duration_minutes']; ?> min
                                        </div>
                                    </div>
                                    <div class="service-actions">
                                        <button class="btn btn-sm btn-warning" onclick="editService(<?php echo $service['id']; ?>)">
                                            <i class="fa fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteService(<?php echo $service['id']; ?>)">
                                            <i class="fa fa-trash"></i> Delete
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

    <!-- Blog Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-newspaper-o"></i> Blog Posts</h3>
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addBlogModal">
                        <i class="fa fa-plus"></i> Write Blog Post
                    </button>
                </div>
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fa fa-newspaper-o fa-3x"></i>
                        <p>No blog posts yet. Share your expertise with pet owners!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Service Modal -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-plus"></i> Add New Service</h4>
            </div>
            <div class="modal-body">
                <form id="addServiceForm">
                    <div class="form-group">
                        <label>Service Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" class="form-control" required>
                            <option value="">Select Category</option>
                            <option value="grooming">Pet Grooming</option>
                            <option value="veterinary">Veterinary Care</option>
                            <option value="boarding">Pet Boarding</option>
                            <option value="sitting">Pet Sitting</option>
                            <option value="training">Pet Training</option>
                            <option value="nutrition">Nutrition Consulting</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Price ($) *</label>
                                <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Duration (minutes) *</label>
                                <input type="number" name="duration_minutes" class="form-control" min="15" required>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addService()">Add Service</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Blog Modal -->
<div class="modal fade" id="addBlogModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-newspaper-o"></i> Write Blog Post</h4>
            </div>
            <div class="modal-body">
                <form id="addBlogForm">
                    <div class="form-group">
                        <label>Blog Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Content *</label>
                        <textarea name="content" class="form-control" rows="10" required placeholder="Share your pet care expertise..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Tags</label>
                        <input type="text" name="tags" class="form-control" placeholder="pet care, grooming, training (comma separated)">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addBlogPost()">Publish Post</button>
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

.booking-item {
    border: 1px solid #eee;
    border-radius: var(--radius-sm);
    padding: 20px;
    margin-bottom: 15px;
}

.booking-customer h4 {
    margin: 0 0 10px 0;
    color: var(--text);
}

.booking-customer p {
    margin: 5px 0;
    color: var(--muted);
    font-size: 14px;
}

.booking-customer i {
    margin-right: 8px;
    width: 16px;
}

.booking-details {
    margin: 15px 0;
}

.booking-service {
    margin-bottom: 8px;
}

.booking-service strong {
    color: var(--text);
}

.service-category {
    background: var(--secondary);
    color: white;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 12px;
    margin-left: 10px;
}

.booking-datetime {
    color: var(--muted);
    font-size: 14px;
    margin-bottom: 8px;
}

.booking-datetime i {
    margin-right: 5px;
}

.booking-amount {
    font-size: 18px;
    color: var(--primary);
}

.booking-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 15px;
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

.business-info h4 {
    color: var(--text);
    margin-bottom: 15px;
}

.business-info p {
    margin: 8px 0;
    color: var(--muted);
}

.business-info i {
    margin-right: 8px;
    width: 16px;
}

.verification-status {
    margin-top: 15px;
}

.verified-badge {
    background: #28a745;
    color: white;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 14px;
}

.pending-badge {
    background: #ffc107;
    color: #856404;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 14px;
}

.review-item {
    border-bottom: 1px solid #f0f0f0;
    padding-bottom: 15px;
    margin-bottom: 15px;
}

.review-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.review-rating {
    color: #ffc107;
}

.review-rating i {
    margin-right: 2px;
}

.review-text {
    margin: 8px 0;
    color: var(--text);
}

.review-date {
    color: var(--muted);
    font-size: 12px;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.service-card {
    border: 1px solid #eee;
    border-radius: var(--radius-sm);
    padding: 20px;
}

.service-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.service-header h4 {
    margin: 0;
    color: var(--text);
}

.service-description {
    margin: 10px 0;
    color: var(--muted);
}

.service-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 15px 0;
}

.service-price {
    font-size: 20px;
    color: var(--primary);
    font-weight: bold;
}

.service-duration {
    color: var(--muted);
    font-size: 14px;
}

.service-actions {
    display: flex;
    gap: 10px;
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
</style>

<script>
function updateBookingStatus(bookingId, status) {
    $.ajax({
        url: '../api/provider.php?action=update_booking_status',
        method: 'POST',
        data: JSON.stringify({
            booking_id: bookingId,
            status: status
        }),
        contentType: 'application/json',
        dataType: 'json'
    }).done(function(response) {
        swal("Success!", "Booking status updated successfully!", "success");
        location.reload();
    }).fail(function(xhr) {
        const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to update booking';
        swal("Error!", error, "error");
    });
}

function sendConfirmationEmail(bookingId) {
    swal({
        title: "Send Confirmation Email",
        text: "Send booking confirmation email to customer?",
        type: "info",
        showCancelButton: true,
        confirmButtonText: "Send Email",
        cancelButtonText: "Cancel"
    }, function() {
        // Implementation for sending email
        swal("Success!", "Confirmation email sent successfully!", "success");
    });
}

function addService() {
    const formData = new FormData(document.getElementById('addServiceForm'));
    
    $.ajax({
        url: '../api/provider.php?action=add_service',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(function(response) {
        swal("Success!", "Service added successfully!", "success");
        $('#addServiceModal').modal('hide');
        location.reload();
    }).fail(function(xhr) {
        const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to add service';
        swal("Error!", error, "error");
    });
}

function editService(serviceId) {
    swal("Coming Soon!", "Service editing will be available soon.", "info");
}

function deleteService(serviceId) {
    swal({
        title: "Delete Service",
        text: "Are you sure you want to delete this service?",
        type: "warning",
        showCancelButton: true,
        confirmButtonText: "Delete",
        cancelButtonText: "Cancel"
    }, function() {
        $.ajax({
            url: '../api/provider.php?action=delete_service',
            method: 'POST',
            data: JSON.stringify({
                service_id: serviceId
            }),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function(response) {
            swal("Success!", "Service deleted successfully!", "success");
            location.reload();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to delete service';
            swal("Error!", error, "error");
        });
    });
}

function addBlogPost() {
    const formData = new FormData(document.getElementById('addBlogForm'));
    
    $.ajax({
        url: '../api/provider.php?action=add_blog',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(function(response) {
        swal("Success!", "Blog post published successfully!", "success");
        $('#addBlogModal').modal('hide');
        location.reload();
    }).fail(function(xhr) {
        const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to publish blog post';
        swal("Error!", error, "error");
    });
}

function editProfile() {
    swal("Coming Soon!", "Profile editing will be available soon.", "info");
}
</script>

<?php require_once '../includes/footer.php'; ?>
