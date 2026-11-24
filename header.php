<?php
/**
 * Shared header. Set before including:
 *   $pageTitle (string), $layout ('public' | 'user' | 'admin'), $activeNav (string)
 */
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? APP_NAME;
$layout    = $layout ?? 'public';
$activeNav = $activeNav ?? '';
$me        = current_user();
$unread    = $me ? unread_count((int)$me['user_id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  <meta name="description" content="FindIt is a smart lost and found platform to report, search and recover belongings.">
  <link rel="icon" href="<?= url('assets/images/favicon.svg') ?>" type="image/svg+xml">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
  <script>
    (function(){try{var t=localStorage.getItem('findit-theme')||'classic';var z=localStorage.getItem('findit-font-scale')||'1';document.documentElement.dataset.theme=t;document.documentElement.style.setProperty('--fi-font-scale',z);}catch(e){}})();
  </script>
</head>
<body class="layout-<?= e($layout) ?>" data-base="<?= e(BASE_URL) ?>" data-csrf="<?= e(csrf_token()) ?>">

<nav class="navbar navbar-expand-lg fi-navbar sticky-top">
  <div class="container-xl">
    <a class="navbar-brand fi-brand" href="<?= url('index.php') ?>">
      <span class="fi-brand-mark"><i class="fa-solid fa-location-crosshairs"></i></span>Find<span>It</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <i class="fa-solid fa-ellipsis-vertical"></i>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'browse' ? 'active' : '' ?>" href="<?= url('browse.php') ?>">Browse Items</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'map' ? 'active' : '' ?>" href="<?= url('map.php') ?>"><i class="fa-solid fa-map-location-dot me-1"></i>Explore Map</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'how' ? 'active' : '' ?>" href="<?= url('index.php#how-it-works') ?>">How It Works</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'about' ? 'active' : '' ?>" href="<?= url('about.php') ?>">About</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>" href="<?= url('contact.php') ?>">Contact</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2 navbar-actions">
        <div class="dropdown" id="appearanceSettings">
          <button class="btn btn-icon" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Appearance settings" title="Appearance settings">
            <i class="fa-solid fa-sliders"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end appearance-menu p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <strong class="appearance-title"><i class="fa-solid fa-palette me-2"></i>Appearance</strong>
              <span class="small text-muted">Personal settings</span>
            </div>
            <div class="appearance-label">Choose a theme</div>
            <div class="theme-options" role="group" aria-label="Choose theme">
              <button type="button" class="theme-option" data-theme-choice="classic"><span class="theme-swatch swatch-classic"></span><span>Classic Blue</span><i class="fa-solid fa-check theme-check"></i></button>
              <button type="button" class="theme-option" data-theme-choice="emerald"><span class="theme-swatch swatch-emerald"></span><span>Emerald</span><i class="fa-solid fa-check theme-check"></i></button>
              <button type="button" class="theme-option" data-theme-choice="violet"><span class="theme-swatch swatch-violet"></span><span>Violet</span><i class="fa-solid fa-check theme-check"></i></button>
              <button type="button" class="theme-option" data-theme-choice="rose"><span class="theme-swatch swatch-rose"></span><span>Rose</span><i class="fa-solid fa-check theme-check"></i></button>
              <button type="button" class="theme-option" data-theme-choice="dark"><span class="theme-swatch swatch-dark"></span><span>Dark</span><i class="fa-solid fa-check theme-check"></i></button>
            </div>
            <hr class="my-3">
            <div class="d-flex align-items-center justify-content-between mb-2"><div><div class="appearance-label mb-0">Font size</div><small class="text-muted">Adjust text across the website</small></div><span class="font-size-value" id="fontSizeValue">100%</span></div>
            <div class="font-controls">
              <button class="btn btn-light btn-sm" type="button" id="fontDecrease" aria-label="Decrease font size" title="Decrease font size"><i class="fa-solid fa-minus"></i><span class="ms-1">A</span></button>
              <input type="range" class="form-range" id="fontSizeRange" min="85" max="120" step="5" value="100" aria-label="Font size">
              <button class="btn btn-light btn-sm" type="button" id="fontIncrease" aria-label="Increase font size" title="Increase font size"><i class="fa-solid fa-plus"></i><span class="ms-1">A</span></button>
            </div>
            <button type="button" class="btn btn-link btn-sm p-0 mt-2" id="resetAppearance"><i class="fa-solid fa-rotate-left me-1"></i>Reset appearance</button>
          </div>
        </div>
        <?php if ($me): ?>
          <div class="dropdown" id="notifWrap">
            <button class="btn btn-icon position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications" id="notifBtn">
              <i class="fa-regular fa-bell"></i>
              <span class="notif-count<?= $unread ? '' : ' d-none' ?>" id="notifCount"><?= $unread > 99 ? '99+' : $unread ?></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
              <div class="notif-head d-flex justify-content-between align-items-center">
                <strong>Notifications</strong>
                <button class="btn btn-link btn-sm p-0" id="markAllRead">Mark all as read</button>
              </div>
              <div id="notifList" class="notif-list"><div class="text-center text-muted py-4 small">Loading&hellip;</div></div>
              <a class="notif-foot" href="<?= url('user/notifications.php') ?>">View all notifications</a>
            </div>
          </div>
          <div class="dropdown">
            <button class="btn btn-user dropdown-toggle" data-bs-toggle="dropdown">
              <span class="avatar"><?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></span>
              <span class="d-none d-md-inline"><?= e(explode(' ', $me['full_name'])[0]) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-soft">
              <li><a class="dropdown-item" href="<?= url('user/dashboard.php') ?>"><i class="fa-solid fa-gauge me-2"></i>My Dashboard</a></li>
              <li><a class="dropdown-item" href="<?= url('user/profile.php') ?>"><i class="fa-solid fa-user-gear me-2"></i>Profile</a></li>
              <?php if ($me['role'] === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= url('admin/dashboard.php') ?>"><i class="fa-solid fa-shield-halved me-2"></i>Admin Panel</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><form method="post" action="<?= url('auth/logout.php') ?>" class="m-0"><?= csrf_field() ?><button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Logout</button></form></li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn btn-link fi-login" href="<?= url('auth/login.php') ?>">Login</a>
          <a class="btn btn-fi" href="<?= url('auth/register.php') ?>">Get Started</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php if ($layout === 'user' || $layout === 'admin'): ?>
<div class="app-shell app-shell-sidebar" id="appShell">
  <aside class="workspace-sidebar" id="workspaceSidebar" aria-label="Workspace navigation">
    <div class="sidebar-brand-row">
      <a class="sidebar-brand" href="<?= url('index.php') ?>" aria-label="FindIt home">
        <span class="fi-brand-mark"><i class="fa-solid fa-location-crosshairs"></i></span>
        <span class="sidebar-brand-name">Find<span>It</span></span>
      </a>
      <button class="sidebar-collapse-btn" type="button" id="sidebarCollapse" aria-label="Collapse sidebar" title="Collapse sidebar"><i class="fa-solid fa-angles-left"></i></button>
    </div>
    <div class="sidebar-workspace-label">
      <span class="sidebar-workspace-icon"><i class="fa-solid <?= $layout === 'admin' ? 'fa-shield-halved' : 'fa-user' ?>"></i></span>
      <span class="sidebar-workspace-text"><small><?= $layout === 'admin' ? 'ADMINISTRATION' : 'MEMBER AREA' ?></small><strong><?= $layout === 'admin' ? 'Admin Workspace' : 'My Workspace' ?></strong></span>
    </div>
    <div class="sidebar-section-label">MENU</div>
    <nav class="sidebar-nav">
      <?php if ($layout === 'user'): ?>
        <a class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= url('user/dashboard.php') ?>" title="Dashboard"><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a>
        <a class="sidebar-link <?= $activeNav === 'report-lost' ? 'active' : '' ?>" href="<?= url('user/report-lost.php') ?>" title="Report Lost Item"><i class="fa-solid fa-circle-exclamation"></i><span>Report Lost Item</span></a>
        <a class="sidebar-link <?= $activeNav === 'report-found' ? 'active' : '' ?>" href="<?= url('user/report-found.php') ?>" title="Report Found Item"><i class="fa-solid fa-hand-holding-heart"></i><span>Report Found Item</span></a>
        <a class="sidebar-link <?= $activeNav === 'map' ? 'active' : '' ?>" href="<?= url('map.php') ?>" title="Explore Map"><i class="fa-solid fa-map-location-dot"></i><span>Explore Map</span></a>
        <a class="sidebar-link <?= $activeNav === 'my-reports' ? 'active' : '' ?>" href="<?= url('user/my-reports.php') ?>" title="My Reports"><i class="fa-solid fa-folder-open"></i><span>My Reports</span></a>
        <a class="sidebar-link <?= $activeNav === 'my-claims' ? 'active' : '' ?>" href="<?= url('user/my-claims.php') ?>" title="My Claims"><i class="fa-solid fa-clipboard-check"></i><span>My Claims</span></a>
        <a class="sidebar-link <?= $activeNav === 'messages' ? 'active' : '' ?>" href="<?= url('user/messages.php') ?>" title="Messages"><i class="fa-regular fa-envelope"></i><span>Messages</span></a>
        <a class="sidebar-link <?= $activeNav === 'notifications' ? 'active' : '' ?>" href="<?= url('user/notifications.php') ?>" title="Notifications"><i class="fa-regular fa-bell"></i><span>Notifications</span><?php if ($unread): ?><b class="sidebar-count"><?= $unread > 99 ? '99+' : $unread ?></b><?php endif; ?></a>
        <a class="sidebar-link <?= $activeNav === 'profile' ? 'active' : '' ?>" href="<?= url('user/profile.php') ?>" title="Profile & Security"><i class="fa-solid fa-user-gear"></i><span>Profile &amp; Security</span></a>
      <?php else: ?>
        <a class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= url('admin/dashboard.php') ?>" title="Overview"><i class="fa-solid fa-chart-pie"></i><span>Overview</span></a>
        <a class="sidebar-link <?= $activeNav === 'users' ? 'active' : '' ?>" href="<?= url('admin/users.php') ?>" title="User Management"><i class="fa-solid fa-users"></i><span>User Management</span></a>
        <a class="sidebar-link <?= $activeNav === 'items-lost' ? 'active' : '' ?>" href="<?= url('admin/items.php?type=lost') ?>" title="Lost Items"><i class="fa-solid fa-magnifying-glass"></i><span>Lost Items</span></a>
        <a class="sidebar-link <?= $activeNav === 'items-found' ? 'active' : '' ?>" href="<?= url('admin/items.php?type=found') ?>" title="Found Items"><i class="fa-solid fa-hand-holding-heart"></i><span>Found Items</span></a>
        <a class="sidebar-link <?= $activeNav === 'map' ? 'active' : '' ?>" href="<?= url('map.php') ?>" title="Explore Map"><i class="fa-solid fa-map-location-dot"></i><span>Explore Map</span></a>
        <a class="sidebar-link <?= $activeNav === 'claims' ? 'active' : '' ?>" href="<?= url('admin/claims.php') ?>" title="Claim Requests"><i class="fa-solid fa-clipboard-check"></i><span>Claim Requests</span></a>
        <a class="sidebar-link <?= $activeNav === 'categories' ? 'active' : '' ?>" href="<?= url('admin/categories.php') ?>" title="Categories"><i class="fa-solid fa-tags"></i><span>Categories</span></a>
        <a class="sidebar-link <?= $activeNav === 'reports' ? 'active' : '' ?>" href="<?= url('admin/reports.php') ?>" title="Moderation & Reports"><i class="fa-solid fa-flag"></i><span>Moderation &amp; Reports</span></a>
        <a class="sidebar-link <?= $activeNav === 'statistics' ? 'active' : '' ?>" href="<?= url('admin/statistics.php') ?>" title="Statistics & Audit Log"><i class="fa-solid fa-chart-line"></i><span>Statistics &amp; Audit Log</span></a>
        <a class="sidebar-link" href="<?= url('user/dashboard.php') ?>" title="My User Dashboard"><i class="fa-solid fa-user"></i><span>My User Dashboard</span></a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-bottom">
      <a class="sidebar-link" href="<?= url('index.php') ?>" title="Visit Website"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Visit Website</span></a>
      <form method="post" action="<?= url('auth/logout.php') ?>" class="m-0"><?= csrf_field() ?><button class="sidebar-link sidebar-logout border-0 bg-transparent w-100 text-start" type="submit" title="Logout"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span></button></form>
    </div>
  </aside>
  <button class="sidebar-backdrop" type="button" id="sidebarBackdrop" aria-label="Close navigation"></button>
  <main class="app-main app-main-with-sidebar">
    <div class="workspace-mobile-bar"><button class="btn btn-icon" type="button" id="sidebarOpen" aria-label="Open navigation"><i class="fa-solid fa-bars"></i></button><span><?= $layout === 'admin' ? 'Admin Workspace' : 'My Workspace' ?></span></div>
<?php else: ?>
<main>
<?php endif; ?>
