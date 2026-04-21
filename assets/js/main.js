// PetZen Main JavaScript File
// API Base URL
const API_BASE = '../api/';

// Check authentication status
function checkAuth() {
  return $.ajax({
    url: API_BASE + 'auth.php?action=check',
    method: 'GET',
    dataType: 'json'
  });
}

// Login function
function login(email, password) {
  return $.ajax({
    url: API_BASE + 'auth.php?action=login',
    method: 'POST',
    dataType: 'json',
    data: JSON.stringify({
      email: email,
      password: password
    }),
    contentType: 'application/json'
  }).done(function(response) {
    if (response.redirect) {
      window.location.href = response.redirect;
    }
  });
}

// Register function
function register(fullName, email, password, phone, address, userType = 'customer') {
  return $.ajax({
    url: API_BASE + 'auth.php?action=register',
    method: 'POST',
    dataType: 'json',
    data: JSON.stringify({
      full_name: fullName,
      email: email,
      password: password,
      phone: phone,
      address: address,
      user_type: userType
    }),
    contentType: 'application/json'
  });
}

// Get all services
function getServices() {
  return $.ajax({
    url: API_BASE + 'services.php?action=get_all',
    method: 'GET',
    dataType: 'json'
  });
}

// Book service
function bookService(serviceId, petId, bookingDate, bookingTime, notes) {
  return $.ajax({
    url: API_BASE + 'services.php?action=book',
    method: 'POST',
    dataType: 'json',
    data: JSON.stringify({
      service_id: serviceId,
      pet_id: petId,
      booking_date: bookingDate,
      booking_time: bookingTime,
      notes: notes
    }),
    contentType: 'application/json'
  });
}

// Get user's pets
function getUserPets() {
  return $.ajax({
    url: API_BASE + 'pets.php?action=get_all',
    method: 'GET',
    dataType: 'json'
  });
}

// Add new pet
function addPet(petData) {
  return $.ajax({
    url: API_BASE + 'pets.php?action=add',
    method: 'POST',
    dataType: 'json',
    data: JSON.stringify(petData),
    contentType: 'application/json'
  });
}

// Get adoption pets
function getAdoptionPets() {
  return $.ajax({
    url: API_BASE + 'adoption.php?action=get_all',
    method: 'GET',
    dataType: 'json'
  });
}

// Apply for adoption
function applyForAdoption(petId, applicationData) {
  return $.ajax({
    url: API_BASE + 'adoption.php?action=apply',
    method: 'POST',
    dataType: 'json',
    data: JSON.stringify({
      pet_id: petId,
      ...applicationData
    }),
    contentType: 'application/json'
  });
}

// Get pet matches
function getPetMatches(preferences) {
  return $.ajax({
    url: API_BASE + 'adoption.php?action=get_matches',
    method: 'POST',
    dataType: 'json',
    data: JSON.stringify(preferences),
    contentType: 'application/json'
  });
}

// Function definitions
const menuToggle = document.querySelector(".menu-toggle");

if (menuToggle) {
  menuToggle.addEventListener("click", () => {
    const isOpen = document.body.classList.toggle("menu-open");
    menuToggle.setAttribute("aria-expanded", String(isOpen));
  });
}

// jQuery Logic for Modal, Select2, and SweetAlert
$(document).ready(function() {
  // Check authentication on page load
  checkAuth().done(function(response) {
    if (response.authenticated) {
      updateUserUI(response.user);
    }
  }).fail(function() {
    console.log('Auth check failed');
  });

  // Initialize Select2
  $('#serviceSelect').select2({
    placeholder: "Choose a service...",
    allowClear: true,
    dropdownParent: $('#bookingModal')
  });

  // Load services for booking modal
  getServices().done(function(response) {
    if (response.services) {
      var options = '<option value=""></option>';
      response.services.forEach(function(service) {
        options += '<option value="' + service.id + '">' + service.name + ' - $' + service.price + '</option>';
      });
      $('#serviceSelect').html(options);
    }
  });

  // Load user's pets for booking
  function loadUserPets() {
    getUserPets().done(function(response) {
      if (response.pets && response.pets.length > 0) {
        var petOptions = '<option value="">Select your pet...</option>';
        response.pets.forEach(function(pet) {
          petOptions += '<option value="' + pet.id + '">' + pet.name + ' (' + pet.type + ')</option>';
        });
        if ($('#petSelect').length === 0) {
          $('#petName').replaceWith('<select id="petSelect" class="form-control" required><option value="">Select your pet...</option></select>');
        }
        $('#petSelect').html(petOptions);
      }
    });
  }

  // Handle Booking Modal Show
  $('#bookingModal').on('show.bs.modal', function() {
    loadUserPets();
  });

  // Handle Booking Form Submit
  $('#submitBooking').on('click', function(e) {
    e.preventDefault();

    const serviceId = $('#serviceSelect').val();
    const petId = $('#petSelect').val();
    const date = $('#bookingDate').val();
    const time = $('#bookingTime').val() || '10:00';

    if (serviceId && petId && date) {
      bookService(serviceId, petId, date, time, '').done(function(response) {
        swal({
          title: "Booking Confirmed!",
          text: "Your booking has been confirmed. Total amount: $" + response.total_amount,
          type: "success",
          confirmButtonText: "Great!",
          confirmButtonColor: "#4F7C82"
        }, function() {
          $('#bookingModal').modal('hide');
          $('#bookingForm')[0].reset();
          $('#serviceSelect').val(null).trigger('change');
        });
      }).fail(function(xhr) {
        var error = xhr.responseJSON ? xhr.responseJSON.message : 'Booking failed';
        swal("Booking Failed!", error, "error");
      });
    } else {
      swal("Missing Information!", "Please select a service, pet, and date.", "warning");
    }
  });

  // Handle Adopt Match Button
  $('#adoptMatchBtn').on('click', function(e) {
    e.preventDefault();
    
    swal({
      title: "Finding your perfect match...",
      text: "Analyzing adoption options based on your preferences...",
      type: "info",
      showConfirmButton: false,
      timer: 2000
    });

    getPetMatches({}).done(function(response) {
      if (response.matches && response.matches.length > 0) {
        var match = response.matches[0];
        swal({
          title: "Perfect Match Found!",
          text: match.name + " is a great match for you! " + match.description.substring(0, 100) + "...",
          type: "success",
          confirmButtonText: "View Profile",
          confirmButtonColor: "#4F7C82"
        });
      } else {
        swal("No Matches Found", "Try adjusting your preferences or check back later.", "info");
      }
    }).fail(function() {
      swal("Error", "Could not fetch adoption matches. Please try again.", "error");
    });
  });

  // Handle Login Form Submit
  $('#loginForm').on('submit', function(e) {
    e.preventDefault();
    const email = $('#loginEmail').val();
    const password = $('#loginPass').val();
    
    if (email && password) {
      login(email, password).done(function(response) {
        swal({
          title: "Welcome Back!",
          text: "You have successfully logged in.",
          type: "success",
          confirmButtonText: "Continue",
          confirmButtonColor: "#4F7C82"
        }, function() {
          $('#authModal').modal('hide');
          $('#loginForm')[0].reset();
          updateUserUI(response.user);
          // Redirect based on user type
          if (response.user.user_type === 'admin') {
            window.location.href = '../admin/';
          } else if (response.user.user_type === 'provider') {
            window.location.href = '../provider/';
          } else {
            window.location.href = '../dashboard/';
          }
        });
      }).fail(function(xhr) {
        var error = xhr.responseJSON ? xhr.responseJSON.message : 'Login failed';
        swal("Login Failed!", error, "error");
      });
    }
  });

  // Handle Signup Form Submit
  $('#signupForm').on('submit', function(e) {
    e.preventDefault();
    const name = $('#signupName').val();
    const email = $('#signupEmail').val();
    const password = $('#signupPass').val();
    const phone = $('#signupPhone').val();
    const address = $('#signupAddress').val();
    const userType = $('#signupType').val() || 'customer';
    
    if (name && email && password) {
      register(name, email, password, phone, address, userType).done(function(response) {
        swal({
          title: "Account Created!",
          text: "Welcome to PetZen, " + name + "! Let's make pet care peaceful.",
          type: "success",
          confirmButtonText: "Get Started",
          confirmButtonColor: "#4F7C82"
        }, function() {
          $('#authModal').modal('hide');
          $('#signupForm')[0].reset();
          updateUserUI(response.user);
          // Redirect based on user type
          if (response.user.user_type === 'admin') {
            window.location.href = '../admin/';
          } else if (response.user.user_type === 'provider') {
            window.location.href = '../provider/';
          } else {
            window.location.href = '../dashboard/';
          }
        });
      }).fail(function(xhr) {
        var error = xhr.responseJSON ? xhr.responseJSON.message : 'Registration failed';
        swal("Registration Failed!", error, "error");
      });
    }
  });

  // Update UI based on authentication
  function updateUserUI(user) {
    $('.button-ghost[data-target="#authModal"]').hide();
    $('.header-actions').append('<span class="user-welcome">Welcome, ' + user.full_name + '</span>');
  }
});
