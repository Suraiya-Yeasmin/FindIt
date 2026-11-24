<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About'; $activeNav = 'about';
$stats = platform_stats();
include __DIR__ . '/includes/header.php';
?>
<section class="hero" style="padding:3.5rem 0"><div class="container-xl"><div class="row"><div class="col-lg-8">
  <span class="eyebrow">About FindIt</span><h1 class="mb-3">Reuniting people with what matters.</h1>
  <p class="lead">FindIt is a centralized lost and found platform for university campuses, offices and communities. It replaces scattered notice boards and group chats with one searchable, secure place.</p></div></div></div></section>
<div class="container-xl py-5">
  <div class="row g-4">
    <div class="col-md-6"><div class="fi-card card-pad h-100"><h4><i class="fa-solid fa-bullseye text-primary me-2"></i>Our mission</h4>
      <p class="text-muted mb-0">Make recovering lost belongings fast, fair and safe, and make returning found items effortless for honest finders.</p></div></div>
    <div class="col-md-6"><div class="fi-card card-pad h-100"><h4><i class="fa-solid fa-eye text-primary me-2"></i>Our vision</h4>
      <p class="text-muted mb-0">A campus where nothing stays lost for long, because every report is easy to find, match and claim.</p></div></div>
  </div>
  <div class="section-title mt-5"><h2 class="h3">What makes it different</h2></div>
  <div class="row g-3">
    <?php foreach ([['fa-wand-magic-sparkles','Smart matching','Weighted comparison of item name, category, description, location and date.'],
      ['fa-clipboard-check','Evidence-based claims','Claims need identifying details and evidence, and conflicting approvals are blocked.'],
      ['fa-user-shield','Privacy by design','No public emails or phone numbers. Found-item identifying features stay private.'],
      ['fa-shield-halved','Admin oversight','Moderation tools, suspicious listing reports and a complete audit trail.']] as $f): ?>
      <div class="col-md-6 col-lg-3"><div class="why-item"><div class="stat-ico ico-sky"><i class="fa-solid <?= $f[0] ?>"></i></div><div><h6 class="mb-1"><?= $f[1] ?></h6><p class="small text-muted mb-0"><?= $f[2] ?></p></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="fi-card card-pad mt-5">
    <div class="row text-center g-3">
      <div class="col-6 col-md-3"><div class="stat-num"><?= $stats['total'] ?></div><div class="stat-label">Total reports</div></div>
      <div class="col-6 col-md-3"><div class="stat-num"><?= $stats['lost'] ?></div><div class="stat-label">Lost items</div></div>
      <div class="col-6 col-md-3"><div class="stat-num"><?= $stats['found'] ?></div><div class="stat-label">Found items</div></div>
      <div class="col-6 col-md-3"><div class="stat-num"><?= $stats['returned'] ?></div><div class="stat-label">Returned</div></div>
    </div>
  </div>
  <div class="fi-card card-pad mt-4">
    <h5>About this project</h5>
    <p class="text-muted mb-0">FindIt is a university Web Engineering course project built with HTML5, CSS3, JavaScript, Bootstrap 5, PHP 8, MySQL (PDO) and XAMPP. It demonstrates CRUD, authentication, role-based access control, secure file upload and database design.</p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
