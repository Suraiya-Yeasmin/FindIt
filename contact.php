<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Contact Us'; $activeNav = 'contact';
$me = current_user();
$old = ['name' => $me['full_name'] ?? '', 'email' => $me['email'] ?? '', 'subject' => '', 'message' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name', 'email', 'subject'] as $k) { $old[$k] = clean($_POST[$k] ?? ''); }
    $old['message'] = clean_text($_POST['message'] ?? '');
    if (!csrf_valid()) { $errors[] = 'Invalid request. Please refresh and try again.'; }
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) { $errors[] = 'Please enter your name.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) { $errors[] = 'Please enter a valid email address.'; }
    if (mb_strlen($old['subject']) < 3 || mb_strlen($old['subject']) > 150) { $errors[] = 'Subject must be 3 to 150 characters.'; }
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 2000) { $errors[] = 'Message must be 10 to 2000 characters.'; }
    if (!$errors && !throttle_hit('contact_form', 5, 3600)) { $errors[] = 'Too many messages. Please try again later.'; }
    if (!$errors) {
        db()->prepare("INSERT INTO contact_messages (user_id, kind, name, email, subject, message) VALUES (?,?,?,?,?,?)")
            ->execute([$me['user_id'] ?? null, 'general', $old['name'], $old['email'], $old['subject'], $old['message']]);
        flash('success', 'Thank you! Your message was sent. We will get back to you soon.');
        redirect('contact.php');
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl py-5">
  <div class="section-title mb-4"><span class="eyebrow">Contact</span><h1 class="h2">We'd love to hear from you</h1><p>Questions, feedback or need help with a report? Send us a message.</p></div>
  <div class="row g-4 justify-content-center">
    <div class="col-lg-4">
      <div class="fi-card card-pad h-100">
        <h5 class="mb-3">Get in touch</h5>
        <p class="mb-2"><i class="fa-solid fa-envelope text-primary me-2"></i>Use the contact form to send us a message.</p>
        <p class="mb-2"><i class="fa-solid fa-location-dot text-primary me-2"></i>Campus-based Lost &amp; Found support</p>
        <p class="mb-3"><i class="fa-solid fa-clock text-primary me-2"></i>Messages are stored securely for administrator review.</p>
        <div class="claim-box small">Found a suspicious listing? Open the item and use <strong>Report suspicious listing</strong> so admins can act quickly.</div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="fi-card card-pad">
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label req" for="name">Name</label><input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($old['name']) ?>"><div class="invalid-feedback">Please enter your name.</div></div>
            <div class="col-md-6"><label class="form-label req" for="email">Email</label><input class="form-control" type="email" id="email" name="email" required maxlength="150" value="<?= e($old['email']) ?>"><div class="invalid-feedback">Enter a valid email.</div></div>
            <div class="col-12"><label class="form-label req" for="subject">Subject</label><input class="form-control" id="subject" name="subject" required minlength="3" maxlength="150" value="<?= e($old['subject']) ?>"><div class="invalid-feedback">Please add a subject.</div></div>
            <div class="col-12"><label class="form-label req" for="message">Message</label><textarea class="form-control" id="message" name="message" rows="5" required minlength="10" maxlength="2000"><?= e($old['message']) ?></textarea><div class="invalid-feedback">Please write at least 10 characters.</div></div>
            <div class="col-12"><button class="btn btn-fi px-4" type="submit"><i class="fa-solid fa-paper-plane me-2"></i>Send Message</button></div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
