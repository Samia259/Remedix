<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Online Pharmacy - Genuine Medicines Delivered';
$categories = q('SELECT c.*, (SELECT COUNT(*) FROM medicines m WHERE m.category_id=c.id AND m.is_active=1) AS total FROM categories c ORDER BY c.id')->fetchAll();
$popular = q(MEDICINE_SELECT . ' WHERE m.is_active=1 ORDER BY (SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi WHERE oi.medicine_id=m.id) DESC, m.id LIMIT 10')->fetchAll();
$offers  = q(MEDICINE_SELECT . ' WHERE m.is_active=1 AND m.mrp > m.price ORDER BY (m.mrp-m.price)/m.mrp DESC LIMIT 5')->fetchAll();
$wellness = q(MEDICINE_SELECT . ' WHERE m.is_active=1 AND m.category_id IN (7,8,9,10) ORDER BY m.id DESC LIMIT 5')->fetchAll();
$U = 'https://images.unsplash.com/photo-';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-main" style="--hero-img:url('<?= $U ?>1576091358783-a212ec293ff3?auto=format&fit=crop&w=1400&q=75')">
      <span class="hero-badge">✔ Licensed pharmacy · Pharmacist-verified</span>
      <h1>Genuine medicines, delivered to your door.</h1>
      <p>Order prescription and everyday medicines in minutes. Every Rx is checked by a registered pharmacist and every batch is expiry-tracked.</p>
      <div class="hero-actions">
        <a href="<?= url('shop.php') ?>" class="btn btn-accent">Order Medicines</a>
        <a href="<?= url('upload-prescription.php') ?>" class="btn btn-light">📄 Upload Prescription</a>
      </div>
    </div>
    <div class="hero-side">
      <div class="promo-card" style="background-image:url('<?= $U ?>1624362772755-4d5843e67047?auto=format&fit=crop&w=800&q=70')">
        <h3>Up to 15% off vitamins</h3>
        <p>Boost your immunity this season.</p>
        <a href="<?= url('shop.php?category=7') ?>" class="btn btn-accent btn-sm">Shop now</a>
      </div>
      <div class="promo-card" style="background-image:url('<?= $U ?>1603398938378-e54eab446dde?auto=format&fit=crop&w=800&q=70')">
        <h3>Home health devices</h3>
        <p>Thermometers, stethoscopes &amp; kits.</p>
        <a href="<?= url('shop.php?category=10') ?>" class="btn btn-light btn-sm">Explore</a>
      </div>
    </div>
  </div>

  <div class="container features">
    <div class="feature"><div class="feature-icon">🚚</div><div><h4>Fast Delivery</h4><p>Same-day inside Dhaka</p></div></div>
    <div class="feature"><div class="feature-icon">✅</div><div><h4>100% Genuine</h4><p>Sourced from licensed suppliers</p></div></div>
    <div class="feature"><div class="feature-icon">👩‍⚕️</div><div><h4>Pharmacist Checked</h4><p>Every prescription verified</p></div></div>
    <div class="feature"><div class="feature-icon">💵</div><div><h4>Cash on Delivery</h4><p>Pay when you receive</p></div></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Shop by Category</h2><p>Find what you need, fast.</p></div>
      <a href="<?= url('shop.php') ?>" class="link-arrow">View all →</a>
    </div>
    <div class="cat-grid">
      <?php foreach ($categories as $c): ?>
        <a class="cat-card" href="<?= url('shop.php?category=' . $c['id']) ?>">
          <img src="<?= e(img_src($c['image'])) ?>" alt="<?= e($c['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
          <div><span><?= e($c['icon']) ?></span> <?= e($c['name']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Popular Medicines</h2><p>Most ordered by Remedix customers.</p></div>
      <a href="<?= url('shop.php?sort=popular') ?>" class="link-arrow">See more →</a>
    </div>
    <div class="product-grid">
      <?php foreach ($popular as $m) echo product_card($m); ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container"><div class="rx-banner">
    <div class="rx-banner-text">
      <span class="badge badge-red">Rx</span>
      <h2 class="mt-2">Have a prescription? We'll handle the rest.</h2>
      <p>Upload a photo of your prescription and our pharmacists will review it, confirm your medicines and send them out for delivery.</p>
      <div class="steps">
        <div class="step"><b>1</b>Upload a clear photo or PDF of your prescription</div>
        <div class="step"><b>2</b>A pharmacist verifies it, usually within 30 minutes</div>
        <div class="step"><b>3</b>We pack and deliver; pay cash on delivery</div>
      </div>
      <a href="<?= url('upload-prescription.php') ?>" class="btn btn-primary">Upload Prescription</a>
    </div>
    <img src="<?= $U ?>1580281657527-47f249e8f4df?auto=format&fit=crop&w=900&q=70" alt="Pharmacist picking medicine from a shelf" loading="lazy" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
  </div></div>
</section>

<?php if ($offers): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>🔥 Today's Deals</h2><p>Best discounts on trusted products.</p></div>
      <a href="<?= url('shop.php?sort=discount') ?>" class="link-arrow">All deals →</a>
    </div>
    <div class="product-grid"><?php foreach ($offers as $m) echo product_card($m); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><h2>Wellness &amp; Personal Care</h2><p>Vitamins, baby care, skin care and devices.</p></div>
    </div>
    <div class="product-grid"><?php foreach ($wellness as $m) echo product_card($m); ?></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="stats-band">
      <div><strong>50K+</strong><span>Happy customers</span></div>
      <div><strong>8,000+</strong><span>Products available</span></div>
      <div><strong>30 min</strong><span>Average Rx verification</span></div>
      <div><strong>64</strong><span>Districts served</span></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><div><h2>What our customers say</h2></div></div>
    <div class="testimonials">
      <div class="testimonial"><?= stars(5) ?><p>"Ordered my mother's BP medicine at night and it arrived next morning. The pharmacist even called to confirm the dose."</p><footer><span class="avatar">S</span> Sadia, Mirpur</footer></div>
      <div class="testimonial"><?= stars(5) ?><p>"Love that I can see exactly where my order is. Uploading the prescription was super easy."</p><footer><span class="avatar">A</span> Arif, Uttara</footer></div>
      <div class="testimonial"><?= stars(4) ?><p>"Genuine products and good discounts on vitamins. Cash on delivery makes it hassle-free."</p><footer><span class="avatar">M</span> Mithila, Chattogram</footer></div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
