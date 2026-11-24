<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Browse Items'; $activeNav = 'browse'; $extraScripts = ['assets/js/search.js'];

/* ---- read & sanitise filters ---- */
$q        = clean($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$location = clean($_GET['location'] ?? '');
$type     = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$status   = in_array($_GET['status'] ?? '', ['active', 'claimed', 'returned'], true) ? $_GET['status'] : '';
$validDate = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) && strtotime((string)$d) !== false ? $d : '';
$from     = $validDate($_GET['from'] ?? '');
$to       = $validDate($_GET['to'] ?? '');
$sort     = ($_GET['sort'] ?? 'newest') === 'oldest' ? 'oldest' : 'newest';
$page     = max(1, (int)($_GET['page'] ?? 1));

/* ---- build WHERE with prepared parameters ---- */
$where = ["i.status IN ('active','claimed','returned')"]; $params = [];
if ($q !== '') {
    foreach (array_slice(preg_split('/\s+/', $q), 0, 6) as $w) {
        $like = '%' . addcslashes($w, '%_\\') . '%';
        $where[] = '(i.item_name LIKE ? OR i.description LIKE ? OR i.identifying_features LIKE ? OR i.location LIKE ? OR c.name LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
}
if ($category) { $where[] = 'i.category_id = ?'; $params[] = $category; }
if ($location !== '') { $where[] = 'i.location LIKE ?'; $params[] = '%' . addcslashes($location, '%_\\') . '%'; }
if ($type) { $where[] = 'i.report_type = ?'; $params[] = $type; }
if ($status) { $where[] = 'i.status = ?'; $params[] = $status; }
if ($from) { $where[] = 'i.event_date >= ?'; $params[] = $from; }
if ($to) { $where[] = 'i.event_date <= ?'; $params[] = $to; }
$W = implode(' AND ', $where);
$order = $sort === 'oldest' ? 'i.event_date ASC, i.item_id ASC' : 'i.event_date DESC, i.item_id DESC';

$cnt = db()->prepare("SELECT COUNT(*) FROM items i JOIN categories c ON c.category_id = i.category_id WHERE $W");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / ITEMS_PER_PAGE));
$page = min($page, $pages);
$offset = ($page - 1) * ITEMS_PER_PAGE;
$st = db()->prepare(ITEM_SELECT . " WHERE $W ORDER BY $order LIMIT " . ITEMS_PER_PAGE . " OFFSET $offset");
$st->execute($params);
$rows = $st->fetchAll();

$cats = get_categories();
$locs = db()->query("SELECT DISTINCT location FROM items WHERE status IN ('active','claimed','returned') ORDER BY location LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
$hasFilters = $q !== '' || $category || $location !== '' || $type || $status || $from || $to;
$qs = array_filter(['q' => $q, 'category' => $category ?: '', 'location' => $location, 'type' => $type, 'status' => $status, 'from' => $from, 'to' => $to, 'sort' => $sort !== 'newest' ? $sort : ''], fn($v) => $v !== '');

include __DIR__ . '/includes/header.php';
?>
<div class="container-xl py-4">
  <div class="page-head">
    <div><h1>Browse Items</h1><p>Search lost and found reports from your community.</p></div>
    <a class="btn btn-fi" href="<?= url('user/report-lost.php') ?>"><i class="fa-solid fa-plus me-2"></i>New Report</a>
  </div>
  <div class="row g-4">
    <aside class="col-lg-3">
      <form class="fi-card card-pad filter-card" id="browseForm" method="get" action="<?= url('browse.php') ?>">
        <div class="mb-3 position-relative"><label class="form-label" for="q">Keywords</label>
          <input class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. black wallet" autocomplete="off" data-suggest>
          <div class="suggest-box d-none"></div></div>
        <div class="mb-3"><label class="form-label" for="category">Category</label>
          <select class="form-select" id="category" name="category"><option value="">All categories</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= $category === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label" for="location">Location</label>
          <input class="form-control" id="location" name="location" list="locList" value="<?= e($location) ?>" placeholder="e.g. Library">
          <datalist id="locList"><?php foreach ($locs as $l): ?><option value="<?= e($l) ?>"><?php endforeach; ?></datalist></div>
        <div class="mb-3"><label class="form-label" for="type">Report type</label>
          <select class="form-select" id="type" name="type"><option value="">Lost &amp; Found</option>
            <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option><option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option></select></div>
        <div class="mb-3"><label class="form-label" for="status">Status</label>
          <select class="form-select" id="status" name="status"><option value="">Any status</option>
            <?php foreach (['active', 'claimed', 'returned'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-3"><div class="col-6"><label class="form-label" for="from">From</label><input class="form-control px-2" type="date" id="from" name="from" value="<?= e($from) ?>"></div>
          <div class="col-6"><label class="form-label" for="to">To</label><input class="form-control px-2" type="date" id="to" name="to" value="<?= e($to) ?>"></div></div>
        <div class="mb-3"><label class="form-label" for="sort">Sort by</label>
          <select class="form-select" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option></select></div>
        <button class="btn btn-fi w-100 mb-2" type="submit"><i class="fa-solid fa-filter me-2"></i>Apply Filters</button>
        <a class="btn btn-light w-100 <?= $hasFilters ? '' : 'disabled' ?>" href="<?= url('browse.php') ?>"><i class="fa-solid fa-xmark me-2"></i>Clear Filters</a>
      </form>
    </aside>
    <section class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="text-muted" id="resultCount" aria-live="polite"><strong class="text-dark"><?= $total ?></strong> item<?= $total === 1 ? '' : 's' ?> found<?= $total ? ' &middot; page ' . $page . ' of ' . $pages : '' ?></div>
        <?php if ($hasFilters): ?><span class="badge badge-soft-info">Filters active</span><?php endif; ?>
      </div>
      <div id="browseResults">
        <?php if ($rows): ?>
          <div class="row g-4"><?php foreach ($rows as $it): ?><div class="col-sm-6 col-xl-4"><?= item_card($it) ?></div><?php endforeach; ?></div>
          <div class="mt-4"><?= render_pagination($page, $pages, $qs) ?></div>
        <?php else: ?>
          <div class="fi-card"><?= empty_state('magnifying-glass', 'No items match your search', 'Try different keywords or clear some filters. You can also report your lost item so a match can find you.',
            '<a class="btn btn-fi-outline me-2" href="' . e(url('browse.php')) . '">Clear filters</a><a class="btn btn-fi" href="' . e(url('user/report-lost.php')) . '">Report lost item</a>') ?></div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
