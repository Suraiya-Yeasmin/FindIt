<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Explore Map'; $activeNav = 'map'; $extraScripts = ['assets/js/location-map.js'];
$items = db()->query("SELECT i.item_id, i.item_name, i.report_type, i.location, i.latitude, i.longitude, i.status
    FROM items i WHERE i.status IN ('active','claimed') AND i.latitude IS NOT NULL AND i.longitude IS NOT NULL
    ORDER BY i.created_at DESC LIMIT 1000")->fetchAll();
$mapItems = array_map(static function (array $it): array {
    return [
        'item_id' => (int)$it['item_id'], 'item_name' => $it['item_name'], 'report_type' => $it['report_type'],
        'location' => $it['location'], 'latitude' => round((float)$it['latitude'], 3), 'longitude' => round((float)$it['longitude'], 3),
        'url' => url('item-details.php?id=' . (int)$it['item_id'])
    ];
}, $items);
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl py-4">
  <div class="page-head"><div><h1>Explore Lost &amp; Found Map</h1><p>Discover reported items by location. Red pins are lost items; green pins are found items.</p></div>
    <a class="btn btn-fi" href="<?= url('user/report-lost.php') ?>"><i class="fa-solid fa-plus me-2"></i>Report an Item</a></div>
  <div class="fi-card card-pad mb-3">
    <div class="row g-3 align-items-end">
      <div class="col-sm-4 col-lg-3"><label class="form-label" for="mapTypeFilter">Show reports</label><select class="form-select" id="mapTypeFilter"><option value="all">Lost &amp; Found</option><option value="lost">Lost only</option><option value="found">Found only</option></select></div>
      <div class="col-sm-4 col-lg-3"><label class="form-label" for="mapRadiusFilter">Nearby radius</label><select class="form-select" id="mapRadiusFilter"><option value="0" selected>All distances</option><option value="0.5">500 metres</option><option value="1">1 km</option><option value="5">5 km</option><option value="10">10 km</option></select></div>
      <div class="col-sm-4 col-lg-3"><button class="btn btn-fi-outline w-100" type="button" id="mapUseCurrent"><i class="fa-solid fa-location-crosshairs me-2"></i>Use My Location</button></div>
      <div class="col-lg-3 text-lg-end"><strong id="mapResultCount">Loading mapped items…</strong><div class="small text-muted" id="mapNearbyStatus">Your location is not being tracked.</div></div>
    </div>
  </div>
  <?php if (!$mapItems): ?><div class="alert alert-info"><i class="fa-solid fa-map-pin me-2"></i>No reports have map coordinates yet. When users pin a location while submitting a Lost or Found report, those reports will appear here.</div><?php endif; ?>
  <div class="fi-card map-explorer-card">
    <div class="map-legend"><span><i class="map-dot lost-dot"></i> Lost item</span><span><i class="map-dot found-dot"></i> Found item</span><span class="small text-muted ms-auto">Select a pin to view the report</span></div>
    <div class="location-map-explorer" id="finditExplorerMap" data-location-map="explorer" data-google-key="<?= e(GOOGLE_MAPS_API_KEY) ?>" data-focus-item="<?= (int)($_GET['item'] ?? 0) ?>"></div>
  </div>
  <div class="alert alert-light border mt-3 mb-0"><i class="fa-solid fa-shield-halved me-2 text-primary"></i><strong>Privacy:</strong> FindIt stores the location selected for an item report. Your personal current location is requested only when you press “Use My Location” and is not saved as a live tracking feed.</div>
  <div class="text-muted small mt-3">Only reports with a selected map pin appear here. Older reports without GPS coordinates remain available in Browse Items.</div>
</div>
<script type="application/json" id="mapItemsData"><?= json_encode($mapItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
