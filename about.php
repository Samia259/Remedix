<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About Us';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / About</div><h1>About Remedix</h1></div></div>
<div class="container">
  <div class="about-grid card">
    <div>
      <h2>Making safe medicine simple</h2>
      <p>Remedix is a multi-role online pharmacy that connects customers, pharmacists and delivery riders on one platform. We built it to solve real problems with buying medicine online: unchecked prescriptions, expired stock and orders you can't follow.</p>
      <ul>
        <li><strong>Prescription verification:</strong> restricted medicines are only sold after a pharmacist approves your prescription.</li>
        <li><strong>Expiry tracking:</strong> stock is managed by batch, and expired batches can never be sold.</li>
        <li><strong>Transparent tracking:</strong> follow your order from Placed to Delivered.</li>
      </ul>
    </div>
    <img src="https://images.unsplash.com/photo-1576091358783-a212ec293ff3?auto=format&fit=crop&w=900&q=70" alt="Pharmacist helping a customer" loading="lazy" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
  </div>

  <section class="section" id="faq">
    <div class="section-head"><h2>Frequently asked questions</h2></div>
    <div class="faq">
      <details open><summary>How do I order a prescription medicine?</summary><p>Add it to your cart and upload a photo or PDF of your prescription at checkout. A pharmacist reviews it, usually within 30 minutes, and then your order is confirmed.</p></details>
      <details><summary>How do I pay?</summary><p>Remedix currently supports Cash on Delivery. You pay the rider when your order arrives.</p></details>
      <details><summary>How much is delivery?</summary><p>Delivery inside Dhaka costs <?= money(DELIVERY_FEE) ?>. Orders of <?= money(FREE_DELIVERY_MIN) ?> or more ship free.</p></details>
      <details><summary>Can I cancel my order?</summary><p>Yes, you can cancel from the order tracking page while the order is still in the "Placed" stage.</p></details>
      <details><summary>Are your medicines genuine?</summary><p>All products are sourced from licensed manufacturers and distributors, and every batch is recorded with its expiry date.</p></details>
    </div>
  </section>

  <section class="card" id="policy">
    <h2>Return &amp; refund policy</h2>
    <p>If you receive a damaged, wrong or near-expiry product, contact us within 48 hours of delivery and we will replace it or refund you. For safety reasons, opened medicines and cold-chain products cannot be returned unless they are defective.</p>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
