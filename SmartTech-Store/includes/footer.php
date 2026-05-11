<?php
// functions.php already loaded by header.php — no re-include needed
// No closing ?> to prevent whitespace output issues
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;flex-wrap:wrap;" class="footer-grid">
            <div>
                <div class="footer-brand" style="display:flex;align-items:center;gap:10px;">
                    <div class="brand-icon" style="width:32px;height:32px;font-size:1rem;flex-shrink:0;"><i class="bi bi-cpu-fill"></i></div>
                    SmartTech Store
                </div>
                <p class="footer-desc mt-2">Sri Lanka's premier electronics destination. Premium smartphones, laptops, gaming gear, smart home devices, and cutting-edge gadgets — delivered securely.</p>
                <div class="security-chips mt-3">
                    <span class="chip"><i class="bi bi-shield-check"></i> Secure Checkout</span>
                    <span class="chip"><i class="bi bi-lock"></i> CSRF Protected</span>
                    <span class="chip"><i class="bi bi-database-lock"></i> PDO</span>
                </div>
            </div>
            <div>
                <p class="footer-heading">Shop</p>
                <ul class="footer-links">
                    <li><a href="products.php">All Products</a></li>
                    <li><a href="products.php?category=1">Smartphones</a></li>
                    <li><a href="products.php?category=2">Laptops</a></li>
                    <li><a href="products.php?category=3">Gaming</a></li>
                    <li><a href="products.php?category=4">Smart Devices</a></li>
                </ul>
            </div>
            <div>
                <p class="footer-heading">Account</p>
                <ul class="footer-links">
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="orders.php">Order History</a></li>
                    <li><a href="wishlist.php">Wishlist</a></li>
                </ul>
            </div>
            <div>
                <p class="footer-heading">Contact</p>
                <ul class="footer-links">
                    <li><a href="#"><i class="bi bi-geo-alt"></i> Colombo, Sri Lanka</a></li>
                    <li><a href="#"><i class="bi bi-envelope"></i> info@smarttech.lk</a></li>
                    <li><a href="#"><i class="bi bi-telephone"></i> +94 77 100 2000</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> SmartTech Store. All rights reserved. | University of Ruhuna – ICT2152</p>
            <p style="color:var(--text-muted);font-size:.78rem;">Powered by PHP + MySQL | Bootstrap Icons | Syne + DM Sans</p>
        </div>
    </div>
</footer>

<script src="assets/js/app.js"></script>
</body>
</html>

<style>
@media (max-width: 768px) {
    .footer-grid { grid-template-columns: 1fr 1fr !important; }
}
@media (max-width: 480px) {
    .footer-grid { grid-template-columns: 1fr !important; }
}
</style>
