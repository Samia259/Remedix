</main>

<!-- ===== Newsletter / app strip ===== -->
<section class="footer-cta">
  <div class="container footer-cta-inner">
    <div>
      <h3>Get health tips &amp; exclusive offers</h3>
      <p>Join thousands of families who trust Remedix for genuine medicines.</p>
    </div>
    <form class="newsletter" onsubmit="event.preventDefault(); this.innerHTML='<p class=&quot;ok&quot;>✓ Thank you for subscribing!</p>';">
      <input type="email" placeholder="Enter your email" required aria-label="Email">
      <button class="btn btn-accent" type="submit">Subscribe</button>
    </form>
  </div>
</section>

<!-- ===== Footer ===== -->
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-col footer-about">
      <a href="<?= url('index.php') ?>" class="logo logo-light">
        <img src="<?= asset('img/logo.svg') ?>" alt="" width="40" height="40">
        <span class="logo-text">Remedi<span>x</span></span>
      </a>
      <p>Remedix is a trusted online pharmacy delivering genuine medicines and healthcare products to your doorstep, with every prescription checked by a registered pharmacist.</p>
      <div class="socials">
        <a href="#" aria-label="Facebook">f</a><a href="#" aria-label="Instagram">◎</a><a href="#" aria-label="YouTube">▶</a><a href="#" aria-label="LinkedIn">in</a>
      </div>
    </div>
    <div class="footer-col">
      <h4>Shop</h4>
      <a href="<?= url('shop.php') ?>">All Medicines</a>
      <a href="<?= url('shop.php?category=1') ?>">Pain &amp; Fever</a>
      <a href="<?= url('shop.php?category=7') ?>">Vitamins &amp; Supplements</a>
      <a href="<?= url('shop.php?category=8') ?>">Baby &amp; Mom Care</a>
      <a href="<?= url('shop.php?category=10') ?>">Medical Devices</a>
    </div>
    <div class="footer-col">
      <h4>Customer Care</h4>
      <a href="<?= url('orders.php') ?>">Track Your Order</a>
      <a href="<?= url('upload-prescription.php') ?>">Upload Prescription</a>
      <a href="<?= url('about.php#faq') ?>">FAQs</a>
      <a href="<?= url('about.php#policy') ?>">Return &amp; Refund Policy</a>
      <a href="<?= url('contact.php') ?>">Contact Us</a>
    </div>
    <div class="footer-col">
      <h4>Contact</h4>
      <p>📍 House 21, Road 11, Banani, Dhaka 1213</p>
      <p>📞 <a href="tel:09610000000">09610-000000</a></p>
      <p>✉️ <a href="mailto:support@remedix.com">support@remedix.com</a></p>
      <p>🕗 Every day, 8 AM - 11 PM</p>
      <div class="pay-badges"><span>💵 Cash on Delivery</span><span>✔ 100% Genuine</span></div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container footer-bottom-inner">
      <span>&copy; <?= date('Y') ?> Remedix. All rights reserved.</span>
      <span>Product photos from <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a> (free licence).</span>
    </div>
  </div>
</footer>

<script>window.REMEDIX = { base: <?= json_encode(BASE_URL) ?> };</script>
<script src="<?= asset('js/main.js') ?>"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
