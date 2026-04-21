<?php
$page_title = "Home";
require_once 'includes/header.php';
?>

  <div class="page-shell" style="padding-top: 80px;">

    <main>
      <!-- Centered Hero -->
      <section class="hero-centered text-center">
        <div class="hero-content">
          <span class="eyebrow"><i class="fa fa-sun-o"></i> Warm & stress-free support</span>
          <h1>Care, bookings, routines, and adoption in one cheerful home.</h1>
          <p class="lead-text">
            PetZen helps pet owners book trusted services, manage daily routines, and discover the right care decisions without the usual stress.
          </p>
          <div class="hero-actions center-block" style="margin-top: 24px;">
            <a href="#" class="button button-primary button-lg" data-toggle="modal" data-target="#bookingModal">Start caring smarter</a>
          </div>
        </div>

        <div class="hero-blobs">
          <div class="stats-card stat-cyan">
            <strong>5</strong>
            <span>Core Services</span>
          </div>
          <div class="stats-card stat-teal">
            <strong>24/7</strong>
            <span>Smart Planner</span>
          </div>
          <div class="stats-card stat-indigo">
            <strong>100%</strong>
            <span>Joyful Pets</span>
          </div>
        </div>
      </section>

      <!-- Services Section -->
      <section class="services-zigzag" id="services">
        <div class="section-heading">
          <h2>Everything your pet needs, all in one place.</h2>
          <p>From routine grooming to adoption support, we bring essential pet care services into a warm experience.</p>
        </div>

        <div class="services-grid">
          <div class="service-card">
            <div class="service-icon">
              <i class="fa fa-scissors"></i>
            </div>
            <h3>Pet Grooming</h3>
            <p>Book refresh sessions that keep pets clean, comfortable, and happy. Professional grooming services for all breeds.</p>
            <a href="#" class="button button-ghost" data-toggle="modal" data-target="#bookingModal">Book Groomer</a>
          </div>

          <div class="service-card">
            <div class="service-icon">
              <i class="fa fa-heartbeat"></i>
            </div>
            <h3>Veterinary Care</h3>
            <p>Schedule veterinary appointments, reminders, and checkups with complete confidence. Your pet's health is our priority.</p>
            <a href="#" class="button button-ghost" data-toggle="modal" data-target="#bookingModal">Book Vet</a>
          </div>

          <div class="service-card">
            <div class="service-icon">
              <i class="fa fa-home"></i>
            </div>
            <h3>Pet Boarding</h3>
            <p>Find safe and caring spaces for overnight stays and longer visits. Trusted pet sitters ready to help.</p>
            <a href="#" class="button button-ghost" data-toggle="modal" data-target="#bookingModal">Find Boarding</a>
          </div>

          <div class="service-card">
            <div class="service-icon">
              <i class="fa fa-user"></i>
            </div>
            <h3>Pet Sitting</h3>
            <p>Arrange trusted support when your pets need company and supervision. In-home care available.</p>
            <a href="#" class="button button-ghost" data-toggle="modal" data-target="#bookingModal">Find Sitter</a>
          </div>

          <div class="service-card">
            <div class="service-icon">
              <i class="fa fa-cutlery"></i>
            </div>
            <h3>Nutrition Planning</h3>
            <p>Get personalized nutrition plans and dietary recommendations for your pet's specific needs and health goals.</p>
            <a href="#" class="button button-ghost" data-toggle="modal" data-target="#bookingModal">Get Plan</a>
          </div>

          <div class="service-card">
            <div class="service-icon">
              <i class="fa fa-graduation-cap"></i>
            </div>
            <h3>Training Classes</h3>
            <p>Professional training classes for obedience, behavior modification, and skill development. All ages welcome.</p>
            <a href="#" class="button button-ghost" data-toggle="modal" data-target="#bookingModal">Book Training</a>
          </div>
        </div>
      </section>

      <!-- Feature Narrative -->
      <section class="feature-narrative" id="features">
        <div class="section-heading">
          <h2>Smart Features for Happy Pets</h2>
          <p>Intelligent tools and personalized support to make pet care effortless and enjoyable.</p>
        </div>

        <div class="features-grid">
          <div class="feature-card feature-teal">
            <span class="eyebrow"><i class="fa fa-check-circle-o"></i> Smart Feature</span>
            <h2>Pet Care Planner</h2>
            <p>Create routines for feeding, walking, grooming, and vet visits so daily care feels calm, consistent, and organized.</p>
            <ul class="checklist-smart">
              <li><i class="fa fa-check"></i> Morning feeding reminder</li>
              <li><i class="fa fa-check"></i> Afternoon walk schedule</li>
              <li><i class="fa fa-check"></i> Vet follow-ups</li>
            </ul>
            <a href="#" class="button button-primary mt-3">Start Planning</a>
          </div>

          <div class="feature-card feature-indigo" id="adoption">
            <span class="eyebrow"><i class="fa fa-heart"></i> Personalized support</span>
            <h2>Pet Match & Adoption Assistant</h2>
            <p>Answer a few simple questions and get thoughtful matches based on your lifestyle, home, and preferences.</p>
            <div class="match-card-demo">
              <h4>Suggested match: Milo, 2 yrs</h4>
              <p>Playful, apartment-friendly, ideal for active evenings.</p>
            </div>
            <a href="#" class="button button-primary mt-3" id="adoptMatchBtn">See adoption options</a>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- Booking Modal -->
  <div class="modal fade custom-modal" id="bookingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><i class="fa fa-calendar-plus-o"></i> Book a Service</h4>
        </div>
        <div class="modal-body">
          <form id="bookingForm">
            <div class="form-group">
              <label>Select Your Pet</label>
              <select id="petSelect" class="form-control" required>
                <option value="">Select your pet...</option>
              </select>
            </div>
            <div class="form-group">
              <label>Select Service</label>
              <select id="serviceSelect" class="form-control" style="width:100%;" required>
                <option value="">Loading services...</option>
              </select>
            </div>
            <div class="form-group">
              <label>Date</label>
              <input type="date" class="form-control" id="bookingDate" required>
            </div>
            <div class="form-group">
              <label>Preferred Time</label>
              <input type="time" class="form-control" id="bookingTime" value="10:00">
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="button button-ghost" data-dismiss="modal">Close</button>
          <button type="button" class="button button-primary" id="submitBooking">Confirm Booking</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Auth Modal (Login/Signup) -->
  <div class="modal fade custom-modal" id="authModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm">
      <div class="modal-content">
        <div class="modal-header auth-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <!-- Nav tabs -->
          <ul class="nav nav-tabs auth-tabs" role="tablist">
            <li role="presentation" class="active"><a href="#loginTab" aria-controls="loginTab" role="tab" data-toggle="tab">Log In</a></li>
            <li role="presentation"><a href="#signupTab" aria-controls="signupTab" role="tab" data-toggle="tab">Sign Up</a></li>
          </ul>
        </div>
        <div class="modal-body">
          <!-- Tab panes -->
          <div class="tab-content">
            <div role="tabpanel" class="tab-pane active fade in" id="loginTab">
              <form id="loginForm">
                <div class="form-group">
                  <label>Email Address</label>
                  <input type="email" class="form-control" id="loginEmail" placeholder="milo@example.com" required>
                </div>
                <div class="form-group">
                  <label>Password</label>
                  <input type="password" class="form-control" id="loginPass" placeholder="********" required>
                </div>
                <button type="submit" class="button button-primary btn-block" style="margin-top: 20px;">Secure Login</button>
              </form>
            </div>
            <div role="tabpanel" class="tab-pane fade" id="signupTab">
              <form id="signupForm">
                <div class="form-group">
                  <label>Full Name</label>
                  <input type="text" class="form-control" id="signupName" placeholder="Luna Doe" required>
                </div>
                <div class="form-group">
                  <label>Email Address</label>
                  <input type="email" class="form-control" id="signupEmail" placeholder="luna@example.com" required>
                </div>
                <div class="form-group">
                  <label>Password</label>
                  <input type="password" class="form-control" id="signupPass" placeholder="********" required>
                </div>
                <button type="submit" class="button button-primary btn-block" style="margin-top: 20px;">Create Account</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require_once 'includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // Login form submission
    $('#loginForm').submit(function(e) {
        e.preventDefault();
        
        const email = $('#loginEmail').val();
        const password = $('#loginPass').val();
        
        if (!email || !password) {
            swal('Error', 'Please fill in all fields', 'error');
            return;
        }
        
        // Show loading
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.html('<i class="fa fa-spinner fa-spin"></i> Logging in...').prop('disabled', true);
        
        login(email, password).done(function(response) {
            swal('Success!', response.message, 'success');
            $('#authModal').modal('hide');
            // Redirect is handled in the login function
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Login failed';
            swal('Error', error, 'error');
            submitBtn.text(originalText).prop('disabled', false);
        });
    });
    
    // Signup form submission
    $('#signupForm').submit(function(e) {
        e.preventDefault();
        
        const fullName = $('#signupName').val();
        const email = $('#signupEmail').val();
        const password = $('#signupPass').val();
        
        if (!fullName || !email || !password) {
            swal('Error', 'Please fill in all fields', 'error');
            return;
        }
        
        // Show loading
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.html('<i class="fa fa-spinner fa-spin"></i> Creating account...').prop('disabled', true);
        
        register(fullName, email, password).done(function(response) {
            swal('Success!', response.message, 'success');
            $('#authModal').modal('hide');
            // Clear form
            $('#signupForm')[0].reset();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Registration failed';
            swal('Error', error, 'error');
            submitBtn.text(originalText).prop('disabled', false);
        });
    });
    
    // Load services for booking modal
    $('#bookingModal').on('show.bs.modal', function() {
        loadServices();
        loadUserPets();
    });
    
    // Booking form submission
    $('#submitBooking').click(function() {
        const petId = $('#petSelect').val();
        const serviceId = $('#serviceSelect').val();
        const date = $('#bookingDate').val();
        const time = $('#bookingTime').val();
        
        if (!petId || !serviceId || !date || !time) {
            swal('Error', 'Please fill in all fields', 'error');
            return;
        }
        
        const bookingData = {
            pet_id: petId,
            service_id: serviceId,
            booking_date: date,
            booking_time: time
        };
        
        $.ajax({
            url: API_BASE + 'services.php?action=book',
            method: 'POST',
            data: JSON.stringify(bookingData),
            contentType: 'application/json',
            dataType: 'json'
        }).done(function(response) {
            swal('Success!', response.message, 'success');
            $('#bookingModal').modal('hide');
            // Clear form
            $('#bookingForm')[0].reset();
        }).fail(function(xhr) {
            const error = xhr.responseJSON ? xhr.responseJSON.message : 'Booking failed';
            swal('Error', error, 'error');
        });
    });
    
    // Helper functions
    function loadServices() {
        getServices().done(function(response) {
            const serviceSelect = $('#serviceSelect');
            serviceSelect.empty().append('<option value="">Select a service...</option>');
            
            response.services.forEach(function(service) {
                serviceSelect.append(`<option value="${service.id}">${service.name} - $${service.price}</option>`);
            });
            
            serviceSelect.select2({
                placeholder: 'Select a service',
                theme: 'bootstrap'
            });
        });
    }
    
    function loadUserPets() {
        checkAuth().done(function(response) {
            if (response.authenticated) {
                $.ajax({
                    url: API_BASE + 'pets.php?action=get_user_pets',
                    method: 'GET',
                    dataType: 'json'
                }).done(function(response) {
                    const petSelect = $('#petSelect');
                    petSelect.empty().append('<option value="">Select your pet...</option>');
                    
                    response.pets.forEach(function(pet) {
                        petSelect.append(`<option value="${pet.id}">${pet.name} (${pet.type})</option>`);
                    });
                    
                    petSelect.select2({
                        placeholder: 'Select your pet',
                        theme: 'bootstrap'
                    });
                });
            } else {
                $('#petSelect').empty().append('<option value="">Please login to select a pet</option>');
            }
        });
    }
});
</script>
