<?php
$page_title = "Provider Registration";
require_once '../includes/header.php';

// Check if user is already logged in
if (isLoggedIn()) {
    if (isProvider()) {
        redirect('provider/dashboard.php');
    } else {
        redirect('dashboard/index.php');
    }
}
?>

<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="section-heading text-center">
                <h2>Join as Service Provider</h2>
                <p>Register your pet care business and start receiving bookings from pet owners in your area.</p>
            </div>

            <div class="service-card">
                <form id="providerRegistrationForm" method="POST" enctype="multipart/form-data">
                    <!-- Personal Information -->
                    <h4><i class="fa fa-user"></i> Personal Information</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email Address *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Phone Number *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Password *</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>

                    <!-- Business Information -->
                    <h4><i class="fa fa-briefcase"></i> Business Information</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Business Name *</label>
                                <input type="text" name="business_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Business Phone</label>
                                <input type="tel" name="business_phone" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Business Email</label>
                                <input type="email" name="business_email" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>License Number</label>
                                <input type="text" name="license_number" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Business Address</label>
                        <textarea name="business_address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Business Description *</label>
                        <textarea name="description" class="form-control" rows="3" required placeholder="Tell us about your pet care business, experience, and what services you offer..."></textarea>
                    </div>

                    <!-- Services Offered -->
                    <h4><i class="fa fa-list"></i> Services Offered</h4>
                    <div class="form-group">
                        <label>Select Services You Provide *</label>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="checkbox">
                                    <label><input type="checkbox" name="services[]" value="grooming"> Pet Grooming</label>
                                </div>
                                <div class="checkbox">
                                    <label><input type="checkbox" name="services[]" value="veterinary"> Veterinary Care</label>
                                </div>
                                <div class="checkbox">
                                    <label><input type="checkbox" name="services[]" value="boarding"> Pet Boarding</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="checkbox">
                                    <label><input type="checkbox" name="services[]" value="sitting"> Pet Sitting</label>
                                </div>
                                <div class="checkbox">
                                    <label><input type="checkbox" name="services[]" value="training"> Pet Training</label>
                                </div>
                                <div class="checkbox">
                                    <label><input type="checkbox" name="services[]" value="nutrition"> Nutrition Consulting</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Insurance Information -->
                    <h4><i class="fa fa-shield"></i> Insurance Information</h4>
                    <div class="form-group">
                        <label>Insurance Details</label>
                        <textarea name="insurance_details" class="form-control" rows="2" placeholder="Please provide information about your business insurance coverage..."></textarea>
                    </div>

                    <!-- Documents Upload -->
                    <h4><i class="fa fa-file"></i> Verification Documents</h4>
                    <div class="form-group">
                        <label>Upload Business License or Certificate</label>
                        <input type="file" name="license_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="help-block">PDF, JPG, or PNG files only (Max 5MB)</small>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="form-group">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="terms" required>
                                I agree to the <a href="../terms.php" target="_blank">Terms of Service</a> and <a href="../privacy.php" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="button button-primary button-lg">
                            <i class="fa fa-check"></i> Submit Registration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#providerRegistrationForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        // Validate at least one service is selected
        if (!$('input[name="services[]"]:checked').length) {
            swal("Error!", "Please select at least one service you provide.", "error");
            return;
        }
        
        swal({
            title: "Submitting Registration...",
            text: "Please wait while we process your registration.",
            type: "info",
            showConfirmButton: false
        });
        
        $.ajax({
            url: '../api/provider.php?action=register',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(response) {
            swal({
                title: "Registration Submitted!",
                text: "Your provider registration has been submitted successfully. We will review your application and contact you within 2-3 business days.",
                type: "success",
                confirmButtonText: "OK"
            }, function() {
                window.location.href = '../index.php';
            });
        }).fail(function(xhr) {
            var error = xhr.responseJSON ? xhr.responseJSON.message : 'Registration failed';
            swal("Registration Failed!", error, "error");
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
