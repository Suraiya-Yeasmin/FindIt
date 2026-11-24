<?php
/**
 * Shared lost/found report form (create + edit).
 * Expects: $type ('lost'|'found'), $item (array|null when editing), $old (array), $errors (array), $images (array)
 */
$editing = !empty($item);
$v = fn(string $k) => e((string)($old[$k] ?? ($item[$k] ?? '')));
$cats = get_categories();
$isLost = $type === 'lost';
$cur = (int)($old['category_id'] ?? ($item['category_id'] ?? 0));
?>
<div class="page-head">
  <div><h1><?= $editing ? 'Edit Report' : ($isLost ? 'Report a Lost Item' : 'Report a Found Item') ?></h1>
    <p><?= $isLost ? 'Tell us what you lost. The more detail, the better the matches.' : 'Thank you for helping! Describe what you found. Keep the item safe.' ?></p></div>
</div>
<?php if ($errors): ?><div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="fi-card card-pad needs-validation" method="post" action="<?= url('actions/item-actions.php') ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
  <input type="hidden" name="report_type" value="<?= e($type) ?>">
  <?php if ($editing): ?><input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>"><?php endif; ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label req" for="item_name">Item name</label>
      <input class="form-control" id="item_name" name="item_name" required minlength="3" maxlength="150" value="<?= $v('item_name') ?>" placeholder="e.g. Black leather wallet">
      <div class="invalid-feedback">Enter an item name (3+ characters).</div></div>
    <div class="col-md-4"><label class="form-label req" for="category_id">Category</label>
      <select class="form-select" id="category_id" name="category_id" required><option value="">Choose...</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= $cur === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
      <div class="invalid-feedback">Please choose a category.</div></div>
    <div class="col-12"><label class="form-label req" for="description">Description</label>
      <textarea class="form-control" id="description" name="description" rows="4" required minlength="10" maxlength="2000" placeholder="Colour, brand, size, condition..."><?= $v('description') ?></textarea>
      <div class="invalid-feedback">Please describe the item (10+ characters).</div></div>
    <div class="col-md-8"><label class="form-label req" for="location"><?= $isLost ? 'Last seen location' : 'Found location' ?></label>
      <input class="form-control" id="location" name="location" required minlength="3" maxlength="200" value="<?= $v('location') ?>" placeholder="e.g. University Library, 2nd floor">
      <div class="invalid-feedback">Please enter a location.</div></div>
    <div class="col-12">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div><label class="form-label mb-0" for="locationSearch">Pinpoint on map <span class="text-muted fw-normal">(recommended)</span></label>
          <div class="form-hint">Search a place, click the map, or use your current location. Your location is only used when you request it.</div></div>
        <button type="button" class="btn btn-fi-outline btn-sm" id="useCurrentLocation"><i class="fa-solid fa-location-crosshairs me-2"></i>Use My Current Location</button>
      </div>
      <div class="input-group mb-2"><input class="form-control" id="locationSearch" type="search" placeholder="Search a place or campus building" autocomplete="off"><button class="btn btn-outline-secondary" type="button" id="searchMapLocation"><i class="fa-solid fa-magnifying-glass me-1"></i>Search</button></div>
      <div class="location-map-picker" id="locationPicker" data-location-map="picker" data-google-key="<?= e(GOOGLE_MAPS_API_KEY) ?>" aria-label="Select report location on map"></div>
      <input type="hidden" name="latitude" id="locationLatitude" value="<?= $v('latitude') ?>">
      <input type="hidden" name="longitude" id="locationLongitude" value="<?= $v('longitude') ?>">
      <input type="hidden" name="location_accuracy" id="locationAccuracy" value="<?= $v('location_accuracy') ?>">
      <div class="d-flex flex-wrap justify-content-between gap-2 mt-2"><small class="text-muted" id="selectedMapLocation">No map pin selected. You can still enter the location above.</small><button class="btn btn-link btn-sm p-0" type="button" id="clearMapLocation">Clear pin</button></div>
    </div>
    <div class="col-md-4"><label class="form-label req" for="event_date"><?= $isLost ? 'Date lost' : 'Date found' ?></label>
      <input class="form-control" type="date" id="event_date" name="event_date" required max="<?= date('Y-m-d') ?>" value="<?= $v('event_date') ?>">
      <div class="invalid-feedback">Choose a valid date (not in the future).</div></div>
    <div class="col-md-6"><label class="form-label" for="identifying_features">Identifying features</label>
      <textarea class="form-control" id="identifying_features" name="identifying_features" rows="3" maxlength="1000" placeholder="<?= $isLost ? 'Scratches, stickers, initials, contents...' : 'Details only the owner would know (kept private)...' ?>"><?= $v('identifying_features') ?></textarea>
      <div class="form-hint"><?= $isLost ? 'Shown on the public listing to help finders.' : 'Private: only you and administrators see this. Use it to verify claimants.' ?></div></div>
    <div class="col-md-6"><label class="form-label" for="additional_info">Additional information</label>
      <textarea class="form-control" id="additional_info" name="additional_info" rows="3" maxlength="1000"><?= $v('additional_info') ?></textarea></div>

    <div class="col-12"><label class="form-label">Photos <span class="text-muted fw-normal">(optional, up to <?= MAX_IMAGES ?>, JPG/PNG/WEBP, max 2 MB each)</span></label>
      <?php if ($editing && $images): ?>
        <div class="preview-grid mb-3"><?php foreach ($images as $im): ?>
          <label class="pv d-block" style="cursor:pointer"><img src="<?= e(UPLOAD_URL . $im['file_name']) ?>" alt="Current photo">
            <span class="position-absolute bottom-0 start-0 end-0 bg-white bg-opacity-90 small text-center py-1"><input type="checkbox" class="form-check-input me-1" name="remove_images[]" value="<?= (int)$im['image_id'] ?>">Remove</span></label>
        <?php endforeach; ?></div>
      <?php endif; ?>
      <div class="upload-zone" id="uploadZone"><i class="fa-solid fa-cloud-arrow-up fa-2x text-primary mb-2"></i><div class="fw-semibold">Click or drag images here</div><div class="form-hint">Previews appear below before you submit</div></div>
      <input type="file" id="imageInput" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="d-none" data-max="<?= MAX_IMAGES ?>" data-existing="<?= $editing ? count($images) : 0 ?>">
      <div class="preview-grid" id="previewGrid"></div></div>

    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
      <button class="btn btn-fi px-4" type="submit"><i class="fa-solid fa-paper-plane me-2"></i><?= $editing ? 'Save Changes' : 'Submit Report' ?></button>
      <a class="btn btn-light" href="<?= url($editing ? 'user/my-reports.php' : 'user/dashboard.php') ?>">Cancel</a>
    </div>
  </div>
</form>
