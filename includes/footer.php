<!-- Footer -->
    <footer class="site-footer">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-brand">
                    <div class="brand-icon">
                        <i class="fa fa-paw"></i>
                    </div>
                    <div class="brand-text">PetZen</div>
                </div>
                <p>Where Pet Care Meets Simplicity. Your complete solution for all pet care needs.</p>
                <div class="social-links">
                    <a href="#" aria-label="Facebook"><i class="fa fa-facebook"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fa fa-twitter"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fa fa-instagram"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fa fa-linkedin"></i></a>
                </div>
            </div>

            <div class="footer-section">
                <h4>Services</h4>
                <ul>
                    <li><a href="#services">Pet Grooming</a></li>
                    <li><a href="#services">Veterinary Care</a></li>
                    <li><a href="#services">Pet Boarding</a></li>
                    <li><a href="#services">Pet Sitting</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h4>Features</h4>
                <ul>
                    <li><a href="#features">Care Planner</a></li>
                    <li><a href="#adoption">Pet Adoption</a></li>
                    <li><a href="dashboard/pets.php">Pet Profiles</a></li>
                    <li><a href="dashboard/bookings.php">Appointment Booking</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h4>Support</h4>
                <ul>
                    <li><a href="help.php">Help Center</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="privacy.php">Privacy Policy</a></li>
                    <li><a href="terms.php">Terms of Service</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2024 PetZen. All rights reserved. Made with <i class="fa fa-heart" style="color: var(--coral);"></i> for pet lovers.</p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://unpkg.com/sweetalert@1.1.3/dist/sweetalert.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php echo $extra_js; ?>
    <?php endif; ?>
</body>
</html>
