<?php
$page_title = "Admin Dashboard";
require_once '../includes/header.php';

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    redirect('../index.php');
}

if (!isAdmin()) {
    redirect('../index.php');
}

// Get system statistics
$database = new Database();
$db = $database->getConnection();

// Total users by type
$query = "SELECT user_type, COUNT(*) as count FROM users GROUP BY user_type";
$stmt = $db->prepare($query);
$stmt->execute();
$user_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Total bookings by status
$query = "SELECT status, COUNT(*) as count FROM bookings GROUP BY status";
$stmt = $db->prepare($query);
$stmt->execute();
$booking_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Total revenue
$query = "SELECT SUM(total_amount) as total FROM bookings WHERE payment_status = 'paid'";
$stmt = $db->prepare($query);
$stmt->execute();
$total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;

// Pending provider registrations
$query = "SELECT COUNT(*) as count FROM service_providers WHERE is_verified = FALSE";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_providers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent activity logs
$query = "SELECT al.*, u.full_name FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          ORDER BY al.created_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pending reviews
$query = "SELECT r.*, u.full_name as customer_name, sp.business_name 
          FROM reviews r
          JOIN users u ON r.user_id = u.id
          JOIN service_providers sp ON r.provider_id = sp.id
          WHERE r.is_approved = FALSE
          ORDER BY r.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent provider registrations
$query = "SELECT sp.*, u.email, u.created_at as user_created_at 
          FROM service_providers sp
          JOIN users u ON sp.user_id = u.id
          WHERE sp.is_verified = FALSE
          ORDER BY sp.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container dashboard-container">
    <div class="row">
        <div class="col-md-12">
            <h1 class="dashboard-title">Admin Dashboard <i class="fa fa-cogs"></i></h1>
            <p class="dashboard-subtitle">System management and monitoring</p>
        </div>
    </div>

    <!-- System Overview -->
    <div class="row dashboard-stats">
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo array_sum($user_stats); ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-user"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $user_stats['customer'] ?: 0; ?></h3>
                    <p>Customers</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-briefcase"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $user_stats['provider'] ?: 0; ?></h3>
                    <p>Providers</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-calendar"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo array_sum($booking_stats); ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-dollar"></i>
                </div>
                <div class="stat-info">
                    <h3>$<?php echo number_format($total_revenue, 0); ?></h3>
                    <p>Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $pending_providers; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row dashboard-content">
        <!-- Pending Approvals -->
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-clock-o"></i> Pending Provider Approvals</h3>
                    <span class="badge badge-warning"><?php echo count($pending_registrations); ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($pending_registrations)): ?>
                        <div class="empty-state">
                            <i class="fa fa-check-circle fa-2x"></i>
                            <p>No pending provider registrations</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pending_registrations as $registration): ?>
                            <div class="pending-item">
                                <div class="pending-info">
                                    <h4><?php echo $registration['business_name']; ?></h4>
                                    <p><i class="fa fa-user"></i> <?php echo $registration['email']; ?></p>
                                    <p><i class="fa fa-phone"></i> <?php echo $registration['business_phone']; ?></p>
                                    <p><i class="fa fa-map-marker"></i> <?php echo $registration['business_address']; ?></p>
                                    <p><i class="fa fa-list"></i> Services: <?php echo str_replace(['[', ']', '"'], '', $registration['services_offered']); ?></p>
                                </div>
                                <div class="pending-actions">
                                    <button class="btn btn-sm btn-success" onclick="approveProvider(<?php echo $registration['id']; ?>)">
                                        <i class="fa fa-check"></i> Approve
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="rejectProvider(<?php echo $registration['id']; ?>)">
                                        <i class="fa fa-times"></i> Reject
                                    </button>
                                    <button class="btn btn-sm btn-info" onclick="viewDocuments(<?php echo $registration['id']; ?>)">
                                        <i class="fa fa-file"></i> Docs
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pending Reviews -->
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-star"></i> Pending Review Approvals</h3>
                    <span class="badge badge-warning"><?php echo count($pending_reviews); ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($pending_reviews)): ?>
                        <div class="empty-state">
                            <i class="fa fa-check-circle fa-2x"></i>
                            <p>No pending reviews</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pending_reviews as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <strong><?php echo $review['customer_name']; ?></strong>
                                    <span>for <?php echo $review['business_name']; ?></span>
                                </div>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="review-text"><?php echo $review['review_text']; ?></p>
                                <div class="review-actions">
                                    <button class="btn btn-sm btn-success" onclick="approveReview(<?php echo $review['id']; ?>)">
                                        <i class="fa fa-check"></i> Approve
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="rejectReview(<?php echo $review['id']; ?>)">
                                        <i class="fa fa-times"></i> Reject
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Management Sections -->
    <div class="row">
        <div class="col-md-12">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-cogs"></i> System Management</h3>
                </div>
                <div class="card-body">
                    <div class="management-grid">
                        <div class="management-item" onclick="window.location.href='users.php'">
                            <div class="management-icon">
                                <i class="fa fa-users"></i>
                            </div>
                            <h4>User Management</h4>
                            <p>Manage all users, roles, and permissions</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='services.php'">
                            <div class="management-icon">
                                <i class="fa fa-list"></i>
                            </div>
                            <h4>Service Management</h4>
                            <p>Manage all services and categories</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='bookings.php'">
                            <div class="management-icon">
                                <i class="fa fa-calendar"></i>
                            </div>
                            <h4>Booking Management</h4>
                            <p>View and manage all bookings</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='payments.php'">
                            <div class="management-icon">
                                <i class="fa fa-dollar"></i>
                            </div>
                            <h4>Payment Management</h4>
                            <p>Track payments and revenue</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='adoption.php'">
                            <div class="management-icon">
                                <i class="fa fa-heart"></i>
                            </div>
                            <h4>Adoption Management</h4>
                            <p>Manage pet adoption listings</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='reports.php'">
                            <div class="management-icon">
                                <i class="fa fa-bar-chart"></i>
                            </div>
                            <h4>Reports & Analytics</h4>
                            <p>View system reports and analytics</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='notifications.php'">
                            <div class="management-icon">
                                <i class="fa fa-bell"></i>
                            </div>
                            <h4>Notifications</h4>
                            <p>Manage system notifications</p>
                        </div>
                        <div class="management-item" onclick="window.location.href='settings.php'">
                            <div class="management-icon">
                                <i class="fa fa-cog"></i>
                            </div>
                            <h4>System Settings</h4>
                            <p>Configure system settings</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-md-12">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fa fa-history"></i> Recent Activity</h3>
                    <button class="btn btn-default btn-sm" onclick="location.reload()">Refresh</button>
                </div>
                <div class="card-body">
                    <div class="activity-list">
                        <?php if (empty($recent_activities)): ?>
                            <div class="empty-state">
                                <i class="fa fa-history fa-2x"></i>
                                <p>No recent activity</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fa fa-<?php echo getActivityIcon($activity['action']); ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-header">
                                            <span class="activity-user"><?php echo $activity['full_name'] ?: 'System'; ?></span>
                                            <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                                        </div>
                                        <div class="activity-description">
                                            <?php echo $activity['description']; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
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

.pending-item {
    border: 1px solid #eee;
    border-radius: var(--radius-sm);
    padding: 20px;
    margin-bottom: 15px;
}

.pending-info h4 {
    color: var(--text);
    margin-bottom: 10px;
}

.pending-info p {
    margin: 5px 0;
    color: var(--muted);
    font-size: 14px;
}

.pending-info i {
    margin-right: 8px;
    width: 16px;
}

.pending-actions {
    margin-top: 15px;
    display: flex;
    gap: 10px;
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

.review-actions {
    margin-top: 10px;
    display: flex;
    gap: 10px;
}

.management-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.management-item {
    border: 1px solid #eee;
    border-radius: var(--radius-sm);
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.management-item:hover {
    border-color: var(--primary);
    box-shadow: var(--shadow-sm);
    transform: translateY(-2px);
}

.management-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--secondary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
}

.management-icon i {
    font-size: 24px;
}

.management-item h4 {
    color: var(--text);
    margin-bottom: 10px;
}

.management-item p {
    color: var(--muted);
    font-size: 14px;
    margin: 0;
}

.activity-list {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: flex-start;
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--secondary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 5px;
}

.activity-user {
    font-weight: bold;
    color: var(--text);
}

.activity-time {
    color: var(--muted);
    font-size: 12px;
}

.activity-description {
    color: var(--muted);
    font-size: 14px;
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

.badge {
    background: var(--primary);
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
}

.badge-warning {
    background: #ffc107;
    color: #856404;
}
</style>

<?php
// Helper functions
function getActivityIcon($action) {
    $icons = [
        'login' => 'sign-in',
        'register' => 'user-plus',
        'booking' => 'calendar',
        'payment' => 'dollar',
        'review' => 'star',
        'provider_registration' => 'briefcase',
        'admin' => 'cog'
    ];
    return $icons[$action] ?? 'circle';
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    return date('M d, Y', $time);
}
?>

<script>
function approveProvider(providerId) {
    swal({
        title: "Approve Provider",
        text: "Are you sure you want to approve this provider?",
        type: "info",
        showCancelButton: true,
        confirmButtonText: "Approve",
        cancelButtonText: "Cancel"
    }, function() {
        $.ajax({
            url: '../api/admin.php?action=approve_provider',
            method: 'POST',
            data: JSON.stringify({
                provider_id: providerId
            }),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function(response) {
            swal("Success!", "Provider approved successfully!", "success");
            location.reload();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to approve provider';
            swal("Error!", error, "error");
        });
    });
}

function rejectProvider(providerId) {
    swal({
        title: "Reject Provider",
        text: "Are you sure you want to reject this provider?",
        type: "warning",
        showCancelButton: true,
        confirmButtonText: "Reject",
        cancelButtonText: "Cancel"
    }, function() {
        $.ajax({
            url: '../api/admin.php?action=reject_provider',
            method: 'POST',
            data: JSON.stringify({
                provider_id: providerId
            }),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function(response) {
            swal("Success!", "Provider rejected successfully!", "success");
            location.reload();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to reject provider';
            swal("Error!", error, "error");
        });
    });
}

function viewDocuments(providerId) {
    swal("Coming Soon!", "Document viewer will be available soon.", "info");
}

function approveReview(reviewId) {
    swal({
        title: "Approve Review",
        text: "Are you sure you want to approve this review?",
        type: "info",
        showCancelButton: true,
        confirmButtonText: "Approve",
        cancelButtonText: "Cancel"
    }, function() {
        $.ajax({
            url: '../api/admin.php?action=approve_review',
            method: 'POST',
            data: JSON.stringify({
                review_id: reviewId
            }),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function(response) {
            swal("Success!", "Review approved successfully!", "success");
            location.reload();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to approve review';
            swal("Error!", error, "error");
        });
    });
}

function rejectReview(reviewId) {
    swal({
        title: "Reject Review",
        text: "Are you sure you want to reject this review?",
        type: "warning",
        showCancelButton: true,
        confirmButtonText: "Reject",
        cancelButtonText: "Cancel"
    }, function() {
        $.ajax({
            url: '../api/admin.php?action=reject_review',
            method: 'POST',
            data: JSON.stringify({
                review_id: reviewId
            }),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function(response) {
            swal("Success!", "Review rejected successfully!", "success");
            location.reload();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to reject review';
            swal("Error!", error, "error");
        });
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
