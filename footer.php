<?php
$layout = $layout ?? 'public';
$flashes = get_flashes();
?>
<?php if ($layout === 'user' || $layout === 'admin'): ?>
  </main>
</div>
<footer class="app-footer"><span>&copy; <?= date('Y') ?> <?= APP_NAME ?> &middot; University Web Engineering Project</span></footer>
<?php else: ?>
</main>
<footer class="fi-footer">
  <div class="container-xl">
    <div class="row g-4">
      <div class="col-lg-4">
        <a class="fi-brand text-white" href="<?= url('index.php') ?>"><span class="fi-brand-mark"><i class="fa-solid fa-location-crosshairs"></i></span>Find<span>It</span></a>
        <p class="mt-3 small text-footer">A smarter way to report lost belongings, discover found items, and reconnect people with what matters.</p>
        <p class="small text-footer mb-0">Course project: Web Engineering. Built with PHP, MySQL and Bootstrap 5.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Explore</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= url('index.php') ?>">Home</a></li>
          <li><a href="<?= url('browse.php') ?>">Browse Items</a></li>
          <li><a href="<?= url('map.php') ?>">Explore Map</a></li>
          <li><a href="<?= url('index.php#how-it-works') ?>">How It Works</a></li>
          <li><a href="<?= url('faq.php') ?>">FAQ</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Company</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= url('about.php') ?>">About</a></li>
          <li><a href="<?= url('contact.php') ?>">Contact</a></li>
          <li><a href="<?= url('privacy.php') ?>">Privacy Policy</a></li>
          <li><a href="<?= url('terms.php') ?>">Terms &amp; Conditions</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6>Contact</h6>
        <ul class="list-unstyled small text-footer">
          <li><i class="fa-solid fa-envelope me-2"></i><a href="<?= url('contact.php') ?>">Send a message through our contact form</a></li>
          <li><i class="fa-solid fa-location-dot me-2"></i>Campus-based Lost &amp; Found community</li>
          <li><i class="fa-solid fa-shield-halved me-2"></i>Secure in-app reporting and claims</li>
        </ul>
      </div>
    </div>
    <hr class="border-secondary-subtle my-4">
    <div class="d-flex flex-column flex-md-row justify-content-between small text-footer">
      <span>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</span>
      <span>Lost Something? Find It. Return Something? Make Someone's Day.</span>
    </div>
  </div>
</footer>
<?php endif; ?>

<!-- Toast container -->
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastWrap" style="z-index:1100"></div>

<!-- Confirmation modal (used by any element with data-confirm) -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-soft">
      <div class="modal-body text-center p-4">
        <div class="confirm-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h5 class="mt-3" id="confirmTitle">Are you sure?</h5>
        <p class="text-muted mb-4" id="confirmText">This action cannot be undone.</p>
        <div class="d-flex gap-2 justify-content-center">
          <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger px-4" id="confirmOk">Confirm</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Page loading overlay -->
<div class="page-loader d-none" id="pageLoader"><div class="spinner-border text-primary" role="status"></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script>
  window.FINDIT_FLASH = <?= json_encode($flashes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php if (!empty($extraScripts)) { foreach ($extraScripts as $s) { echo '<script src="' . e(url($s)) . '"></script>' . "\n"; } } ?>
</body>
</html>
