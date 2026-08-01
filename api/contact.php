<?php
$page_title = 'Contact Us';
require_once __DIR__ . '/includes/header.php';
ensure_contact_schema();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name    = trim($_POST['name'] ?? '');
    $email   = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone   = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || !$email || $subject === '' || $message === '') {
        flash('error', 'Please fill in your name, a valid email, a subject, and your message.');
    } else {
        $stmt = db()->prepare(
            'INSERT INTO contact_messages (user_id, name, email, phone, subject, message)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['user_id'] ?? null,
            $name,
            $email,
            $phone !== '' ? $phone : null,
            $subject,
            $message,
        ]);
        flash('success', "Thanks {$name}! Your message has been sent — our team will get back to you within 24 hours.");
        redirect('contact.php');
    }
}
?>

<div class="container section-pad">

    <!-- BREADCRUMB -->
    <nav class="breadcrumb">
        <a href="index.php">Home</a>
        <i class="bi bi-chevron-right breadcrumb-sep"></i>
        <span class="breadcrumb-current">Contact Us</span>
    </nav>

    <div class="section-head fade-up" style="margin-top:18px;">
        <span class="section-label"><i class="bi bi-headset"></i> We're Here to Help</span>
        <h1 class="section-title">Get in Touch</h1>
        <p style="color:var(--text3);max-width:560px;margin-top:8px;">
            Questions about an order, a product, or a warranty claim? Send us a message
            and our support team will reply within 24 hours.
        </p>
    </div>

    <div class="contact-layout fade-up" style="display:grid;grid-template-columns:1fr 1.3fr;gap:28px;align-items:start;">

        <!-- LEFT: CONTACT INFO -->
        <div style="display:grid;gap:18px;">

            <div class="panel">
                <div class="panel-title"><i class="bi bi-info-circle-fill" style="color:var(--blue2);"></i> Contact Information</div>

                <div style="display:grid;gap:18px;">
                    <div style="display:flex;gap:14px;align-items:flex-start;">
                        <div class="metric-icon blue"><i class="bi bi-geo-alt-fill"></i></div>
                        <div>
                            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.9rem;">Our Address</div>
                            <div style="color:var(--text3);font-size:.85rem;margin-top:2px;">
                                123 Galle Road, Colombo 03, Sri Lanka
                            </div>
                        </div>
                    </div>

                    <div style="display:flex;gap:14px;align-items:flex-start;">
                        <div class="metric-icon cyan"><i class="bi bi-telephone-fill"></i></div>
                        <div>
                            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.9rem;">Call Us</div>
                            <div style="color:var(--text3);font-size:.85rem;margin-top:2px;">+94 77 100 2000</div>
                        </div>
                    </div>

                    <div style="display:flex;gap:14px;align-items:flex-start;">
                        <div class="metric-icon green"><i class="bi bi-envelope-fill"></i></div>
                        <div>
                            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.9rem;">Email Us</div>
                            <div style="color:var(--text3);font-size:.85rem;margin-top:2px;">info@smarttech.lk</div>
                        </div>
                    </div>

                    <div style="display:flex;gap:14px;align-items:flex-start;">
                        <div class="metric-icon orange"><i class="bi bi-clock-fill"></i></div>
                        <div>
                            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.9rem;">Working Hours</div>
                            <div style="color:var(--text3);font-size:.85rem;margin-top:2px;">Mon – Sat: 9:00 AM – 8:00 PM</div>
                        </div>
                    </div>
                </div>

                <div class="mt-3" style="border-top:1px solid var(--border);padding-top:16px;">
                    <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.85rem;margin-bottom:10px;">Follow Us</div>
                    <div style="display:flex;gap:10px;">
                        <a href="#" class="btn-secondary btn-sm" style="padding:8px 11px;"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="btn-secondary btn-sm" style="padding:8px 11px;"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="btn-secondary btn-sm" style="padding:8px 11px;"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="btn-secondary btn-sm" style="padding:8px 11px;"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>
            </div>

            <div class="panel" style="padding:0;overflow:hidden;">
                <iframe
                    src="https://www.google.com/maps?q=Colombo,Sri%20Lanka&output=embed"
                    width="100%" height="220" style="border:0;display:block;filter:grayscale(0.3) contrast(1.1);"
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    title="SmartTech Store location"></iframe>
            </div>
        </div>

        <!-- RIGHT: MESSAGE FORM -->
        <div class="panel">
            <div class="panel-title"><i class="bi bi-send-fill" style="color:var(--blue2);"></i> Send Us a Message</div>

            <form method="post" style="display:grid;gap:14px;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="checkout-field-pair" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-person"></i> Full Name *</label>
                        <input class="form-control" name="name" placeholder="Your full name" required
                               value="<?= e($_POST['name'] ?? ($user['name'] ?? '')) ?>">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-envelope"></i> Email Address *</label>
                        <input class="form-control" type="email" name="email" placeholder="you@example.com" required
                               value="<?= e($_POST['email'] ?? ($user['email'] ?? '')) ?>">
                    </div>
                </div>

                <div class="checkout-field-pair" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-telephone"></i> Phone Number</label>
                        <input class="form-control" name="phone" placeholder="+94 77 XXX XXXX"
                               value="<?= e($_POST['phone'] ?? ($user['phone'] ?? '')) ?>">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label"><i class="bi bi-tag"></i> Subject *</label>
                        <input class="form-control" name="subject" placeholder="Order issue, product question…" required
                               value="<?= e($_POST['subject'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group" style="margin:0;">
                    <label class="form-label"><i class="bi bi-chat-left-text"></i> Message *</label>
                    <textarea class="form-control" name="message" rows="6"
                              placeholder="Tell us how we can help…" required><?= e($_POST['message'] ?? '') ?></textarea>
                </div>

                <button class="btn-primary" style="justify-content:center;font-size:.95rem;padding:13px;">
                    <i class="bi bi-send-fill"></i> Send Message
                </button>
            </form>
        </div>
    </div>

    <!-- TRUST STRIP (reuses homepage perk styling) -->
    <div class="grid-4 mt-3 fade-up">
        <div class="panel" style="text-align:center;padding:20px;">
            <div class="metric-icon blue" style="margin:0 auto 10px;"><i class="bi bi-truck"></i></div>
            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.85rem;">Free Delivery</div>
            <div style="color:var(--text3);font-size:.75rem;">On orders over Rs. 15,000</div>
        </div>
        <div class="panel" style="text-align:center;padding:20px;">
            <div class="metric-icon cyan" style="margin:0 auto 10px;"><i class="bi bi-shield-check"></i></div>
            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.85rem;">Secure Payment</div>
            <div style="color:var(--text3);font-size:.75rem;">100% secure checkout</div>
        </div>
        <div class="panel" style="text-align:center;padding:20px;">
            <div class="metric-icon green" style="margin:0 auto 10px;"><i class="bi bi-arrow-repeat"></i></div>
            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.85rem;">Easy Returns</div>
            <div style="color:var(--text3);font-size:.75rem;">30-day return policy</div>
        </div>
        <div class="panel" style="text-align:center;padding:20px;">
            <div class="metric-icon orange" style="margin:0 auto 10px;"><i class="bi bi-headset"></i></div>
            <div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:.85rem;">24/7 Support</div>
            <div style="color:var(--text3);font-size:.75rem;">Dedicated support team</div>
        </div>
    </div>
</div>

<style>
@media (max-width: 900px) {
    .contact-layout { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


