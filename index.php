<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Lost Something? Let\'s Help You Find It'; $activeNav = 'home'; $extraScripts = ['assets/js/search.js'];
$stats = platform_stats();
$recent = db()->query(ITEM_SELECT . " WHERE i.status IN ('active','claimed','returned') ORDER BY i.created_at DESC, i.item_id DESC LIMIT 6")->fetchAll();
$cats = db()->query("SELECT c.*, (SELECT COUNT(*) FROM items i WHERE i.category_id = c.category_id AND i.status IN ('active','claimed')) AS n
                     FROM categories c WHERE c.is_active = 1 ORDER BY c.category_id")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container-xl">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="eyebrow"><i class="fa-solid fa-sparkles me-1"></i>Smart Lost &amp; Found</span>
        <h1 class="mb-3">Lost Something? <em>Let's Help You Find It.</em></h1>
        <p class="lead mb-4">A smarter way to report lost belongings, discover found items, and reconnect people with what matters.</p>
        <form class="hero-search mb-4 position-relative" action="<?= url('browse.php') ?>" method="get" role="search">
          <input class="form-control" type="search" name="q" id="heroSearch" placeholder="Search e.g. black wallet, keys, ID card" autocomplete="off" aria-label="Search items" data-suggest>
          <button class="btn btn-fi px-4" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button>
          <div class="suggest-box d-none" id="suggestBox"></div>
        </form>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= url('browse.php') ?>" class="btn btn-fi-outline"><i class="fa-solid fa-grip me-2"></i>Browse Items</a>
          <a href="<?= url('user/report-lost.php') ?>" class="btn btn-fi"><i class="fa-solid fa-circle-exclamation me-2"></i>Report Lost Item</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero-illus">
          <svg viewBox="0 0 480 400" class="w-100" role="img" aria-label="Illustration of a magnifying glass finding a wallet, keys and a phone">
            <defs>
              <linearGradient id="g1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7cc4f5"/><stop offset="1" stop-color="#2563eb"/></linearGradient>
              <linearGradient id="g2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#14366b"/><stop offset="1" stop-color="#0b2447"/></linearGradient>
            </defs>
            <circle cx="240" cy="200" r="170" fill="#fff" opacity=".7"/>
            <circle cx="240" cy="200" r="130" fill="#e6f4fe"/>
            <rect x="120" y="230" width="120" height="80" rx="14" fill="url(#g2)"/>
            <rect x="120" y="248" width="120" height="14" fill="#7cc4f5" opacity=".6"/>
            <circle cx="214" cy="270" r="9" fill="#7cc4f5"/>
            <rect x="262" y="120" width="70" height="130" rx="12" fill="#fff" stroke="#14366b" stroke-width="5"/>
            <rect x="272" y="134" width="50" height="78" rx="6" fill="url(#g1)"/>
            <circle cx="297" cy="230" r="5" fill="#14366b"/>
            <circle cx="170" cy="150" r="14" fill="none" stroke="#f59e0b" stroke-width="6"/>
            <rect x="162" y="160" width="16" height="46" rx="4" fill="#f59e0b"/>
            <circle cx="320" cy="260" r="62" fill="none" stroke="url(#g2)" stroke-width="14"/>
            <circle cx="320" cy="260" r="52" fill="#fff" opacity=".35"/>
            <rect x="362" y="302" width="22" height="80" rx="11" transform="rotate(-45 362 302)" fill="url(#g2)"/>
          </svg>
          <div class="float-chip" style="top:8%;left:2%"><i class="fa-solid fa-circle-check text-success"></i>Item matched</div>
          <div class="float-chip c2" style="top:44%;right:-2%"><i class="fa-solid fa-bell text-primary"></i>New claim approved</div>
          <div class="float-chip c3" style="bottom:6%;left:8%"><i class="fa-solid fa-wand-magic-sparkles" style="color:#7c3aed"></i>88% match</div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="container-xl">
  <div class="stats-band">
    <div class="row text-center g-3">
      <div class="col-6 col-md-3"><div class="num" data-count="<?= $stats['total'] ?>"><?= $stats['total'] ?></div><div class="lbl">Total Reports</div></div>
      <div class="col-6 col-md-3"><div class="num"><?= $stats['lost'] ?></div><div class="lbl">Lost Items</div></div>
      <div class="col-6 col-md-3"><div class="num"><?= $stats['found'] ?></div><div class="lbl">Found Items</div></div>
      <div class="col-6 col-md-3"><div class="num"><?= $stats['returned'] ?></div><div class="lbl">Successfully Returned</div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container-xl">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
      <div><span class="eyebrow">Latest activity</span><h2 class="h3 mb-0">Recently Reported Items</h2></div>
      <a href="<?= url('browse.php') ?>" class="btn btn-fi-outline btn-sm">View all items <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <?php if ($recent): ?>
      <div class="row g-4"><?php foreach ($recent as $it): ?><div class="col-sm-6 col-lg-4"><?= item_card($it) ?></div><?php endforeach; ?></div>
    <?php else: ?>
      <?= empty_state('box-open', 'No reports yet', 'Be the first to report a lost or found item.', '<a class="btn btn-fi" href="' . e(url('user/report-found.php')) . '">Report an item</a>') ?>
    <?php endif; ?>
  </div>
</section>

<section class="section pt-0">
  <div class="container-xl">
    <div class="section-title"><span class="eyebrow">Categories</span><h2>Browse by Category</h2><p>Jump straight to the kind of item you are looking for.</p></div>
    <div class="row g-3">
      <?php foreach ($cats as $c): ?>
        <div class="col-6 col-md-3"><a class="cat-card" href="<?= url('browse.php?category=' . (int)$c['category_id']) ?>">
          <div class="ico"><i class="fa-solid <?= e($c['icon']) ?>"></i></div><span><?= e($c['name']) ?></span>
          <small class="text-muted"><?= (int)$c['n'] ?> open report<?= $c['n'] == 1 ? '' : 's' ?></small></a></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="how-it-works" style="background:#fff">
  <div class="container-xl">
    <div class="section-title"><span class="eyebrow">How it works</span><h2>Four simple steps to recover what matters</h2><p>From the first report to the final handover, everything is tracked in one place.</p></div>
    <div class="row g-4">
      <?php foreach ([
        ['1','fa-pen-to-square','Report','Lost something or found something? Create a report with photos, location and date in a minute.'],
        ['2','fa-magnifying-glass','Search & Match','Browse and filter reports. Our smart matching suggests likely lost and found pairs for you.'],
        ['3','fa-clipboard-check','Claim','Submit a claim with identifying details and evidence. The reporter or an administrator reviews it.'],
        ['4','fa-handshake','Return','Once a claim is approved, the item is marked as returned and everyone is notified.'],
      ] as $s): ?>
        <div class="col-md-6 col-lg-3"><div class="fi-card step-card"><div class="step-num"><?= $s[0] ?></div><h5><i class="fa-solid <?= $s[1] ?> me-2 text-primary"></i><?= $s[2] ?></h5><p class="text-muted mb-0 small"><?= $s[3] ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container-xl">
    <div class="section-title"><span class="eyebrow">Why FindIt</span><h2>Built for campuses and communities</h2></div>
    <div class="row g-3">
      <?php foreach ([
        ['fa-wand-magic-sparkles','Smart matching','A weighted algorithm compares names, categories, descriptions, places and dates to suggest likely matches.'],
        ['fa-user-shield','Privacy first','Email addresses and phone numbers are never shown publicly. Ownership details are only seen by reviewers.'],
        ['fa-scale-balanced','Fair claim process','Evidence-based claims, admin review and protection against conflicting approvals.'],
        ['fa-bell','Instant notifications','Get alerted about claims, decisions, matches and returns without leaving the site.'],
        ['fa-mobile-screen','Works everywhere','Fully responsive design for phones, tablets and desktops.'],
        ['fa-lock','Secure by design','CSRF protection, hashed passwords, validated uploads and role-based access control.'],
      ] as $w): ?>
        <div class="col-md-6 col-lg-4"><div class="why-item"><div class="stat-ico ico-sky"><i class="fa-solid <?= $w[0] ?>"></i></div><div><h6 class="mb-1"><?= $w[1] ?></h6><p class="small text-muted mb-0"><?= $w[2] ?></p></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container-xl">
    <div class="section-title"><span class="eyebrow">Testimonials</span><h2>What users might say <span class="demo-tag align-middle">DEMO CONTENT</span></h2><p>These are sample testimonials for demonstration only. They will be replaced with real feedback.</p></div>
    <div class="row g-4">
      <?php foreach ([
        ['Sample Student','I reported my wallet and got a match suggestion the same evening.'],
        ['Sample Teacher','Reviewing claims with evidence made handing items back simple and safe.'],
        ['Sample Staff Member','The dashboard shows everything I reported and every claim in one place.'],
      ] as $t): ?>
        <div class="col-md-4"><div class="fi-card testi"><div class="text-warning mb-2"><?php for ($i = 0; $i < 5; $i++) echo '<i class="fa-solid fa-star"></i>'; ?></div>
          <p>&ldquo;<?= e($t[1]) ?>&rdquo;</p><div class="d-flex align-items-center gap-2"><span class="avatar"><?= e(mb_substr($t[0], 7, 1)) ?></span><div><strong class="small d-block"><?= e($t[0]) ?></strong><span class="demo-tag">Demonstration</span></div></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="container-xl">
  <div class="cta-band">
    <h2 class="mb-2">Lost Something? Find It. Return Something? Make Someone's Day.</h2>
    <p class="mb-4" style="color:#b9cbe9">Join FindIt today. It takes less than a minute.</p>
    <a href="<?= url('auth/register.php') ?>" class="btn btn-sky btn-lg px-4">Get Started</a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
