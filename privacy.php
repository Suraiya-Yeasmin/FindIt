<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Privacy Policy'; $activeNav = '';
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl py-5" style="max-width:860px"><div class="fi-card card-pad prose">
  <h1 class="h2">Privacy Policy</h1><p class="text-muted">Last updated: <?= date('F j, Y') ?>. Demonstration policy for a university course project.</p>
  <h4>Information we collect</h4><p>Account details (name, email, optional phone), the reports and photos you submit, claims, messages and basic technical data such as session cookies.</p>
  <h4>How we use it</h4><p>To operate the lost and found service: show reports, suggest matches, process claims, send in-app notifications and keep the platform safe.</p>
  <h4>What is public</h4><p>Item details, photos and your first name with last initial. Email addresses and phone numbers are never displayed publicly. Identifying features of found items are visible only to the reporter and administrators.</p>
  <h4>Security</h4><p>Passwords are stored as salted hashes. Forms are CSRF protected, database access uses prepared statements and uploaded images are validated and renamed.</p>
  <h4>Your choices</h4><p>You can edit your profile, delete your reports and contact us to remove your account.</p>
  <h4>Contact</h4><p>See the <a href="<?= url('contact.php') ?>">Contact page</a>.</p>
</div></div>

<section class="fi-card card-pad mt-4">
  <h2 class="h5">Student enrollment and face-image privacy</h2>
  <p>When a student chooses camera enrollment and gives consent, FindIt stores the submitted face photo encrypted at rest outside the public web directory. The image is used only for manual student enrollment review by an authorized administrator. FindIt does not perform automated face recognition or treat the image as proof of identity.</p>
  <p>Students who cannot use the camera may request manual/in-person verification without submitting a face image. An administrator can delete an enrolled image through the protected approval dashboard. The deployment operator must define and communicate a retention period before collecting real student biometric information.</p>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
