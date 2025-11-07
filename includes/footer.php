<?php
// includes/footer.php
?>
    </main>

    <!-- Footer -->
    <footer class="netflix-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-logo">
                        <i class="fas fa-film"></i>
                        <span>NEXTFLIX</span>
                    </div>
                    <p>Your ultimate movie booking experience with premium features and exclusive offers.</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/netflix/"><i class="fab fa-facebook"></i></a>
                        <a href="https://x.com/netflix"><i class="fab fa-twitter"></i></a>
                        <a href="https://www.instagram.com/netflix/"><i class="fab fa-instagram"></i></a>
                        <a href="https://www.youtube.com/@Netflix"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>">Home</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/movies.php">Movies</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/offers.php">Offers</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/cinemas.php">Cinemas</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <div class="contact-info">
                        <p><i class="fas fa-map-marker-alt"></i> 123 Cinema Street, Lahore</p>
                        <p><i class="fas fa-phone"></i> +92 300 1234567</p>
                        <p><i class="fas fa-envelope"></i> support@nextflix.com</p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 Nextflix. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
    // Global JavaScript functionality
    $(document).ready(function() {
        // Login required functionality
        $('.require-login').click(function(e) {
            <?php if (!isset($_SESSION['user_id'])): ?>
                e.preventDefault();
                $('#loginModal').modal('show');
            <?php endif; ?>
        });

        // Navbar scroll effect
        $(window).scroll(function() {
            if ($(window).scrollTop() > 50) {
                $('.navbar').addClass('scrolled');
            } else {
                $('.navbar').removeClass('scrolled');
            }
        });

        // Show login popup function
        window.showLoginPopup = function() {
            $('#loginModal').modal('show');
        };
    });
    </script>
</body>
</html>