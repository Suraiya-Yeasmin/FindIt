<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'FAQ'; $activeNav = '';
$faqs = [
 ['How do I report a lost item?', 'Create a free account, choose Report Lost Item, fill in the details and optionally upload photos. We will look for possible matches immediately.'],
 ['I found something. What should I do?', 'Use Report Found Item and describe it. Keep the item safe. Do not publish secret identifying marks in the description; there is a separate private field for them.'],
 ['How does smart matching work?', 'Each lost report is compared with found reports using weighted scores for name similarity, category, description, location and date. Matches above the threshold are shown as suggestions with the reasons. A match is never proof of ownership.'],
 ['How do claims work?', 'Open the item and submit a claim with identifying details and evidence. The reporter or an administrator marks it Under Review and then Approved or Rejected. Only one claim can be approved per item.'],
 ['Who can see my email and phone number?', 'Nobody on the public site. Reporters only see your email if you send them a message through the Contact Reporter form.'],
 ['Can I edit or delete my report?', 'Yes, from My Reports. Returned items are kept as history and cannot be deleted.'],
 ['What image formats can I upload?', 'JPG, PNG or WEBP, up to 2 MB each and 4 photos per report.'],
 ['I think a listing is fake.', 'Open it and choose Report suspicious listing. Administrators review every report.'],
];
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl py-5" style="max-width:860px">
  <div class="section-title"><span class="eyebrow">Help</span><h1 class="h2">Frequently Asked Questions</h1></div>
  <div class="accordion" id="faq">
    <?php foreach ($faqs as $i => $f): ?>
      <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#f<?= $i ?>"><?= e($f[0]) ?></button></h2>
        <div id="f<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq"><div class="accordion-body text-muted"><?= e($f[1]) ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <p class="text-center mt-4 text-muted">Still need help? <a href="<?= url('contact.php') ?>">Contact us</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
