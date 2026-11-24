<?php
$layout = 'admin'; $pageTitle = 'Category Management'; $activeNav = 'categories'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['category_id'] ?? 0);
    $name = clean($_POST['name'] ?? ''); $icon = trim($_POST['icon'] ?? 'fa-box');
    $okIcon = (bool)preg_match('/^fa-[a-z0-9-]{2,40}$/', $icon);
    $dup = function (string $n, int $except) use ($pdo) { $d = $pdo->prepare('SELECT 1 FROM categories WHERE name = ? AND category_id <> ?'); $d->execute([$n, $except]); return (bool)$d->fetchColumn(); };
    if ($act === 'add' || $act === 'update') {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { flash('danger', 'Category name must be 2 to 80 characters.'); }
        elseif (!$okIcon) { flash('danger', 'Icon must be a Font Awesome class such as fa-laptop.'); }
        elseif ($dup($name, $act === 'update' ? $id : 0)) { flash('danger', 'A category with that name already exists.'); }
        elseif ($act === 'add') {
            $pdo->prepare('INSERT INTO categories (name, icon) VALUES (?,?)')->execute([$name, $icon]);
            admin_log('add_category', 'category', (int)$pdo->lastInsertId(), 'Added "' . $name . '"'); flash('success', 'Category added.');
        } else {
            $pdo->prepare('UPDATE categories SET name = ?, icon = ? WHERE category_id = ?')->execute([$name, $icon, $id]);
            admin_log('update_category', 'category', $id, 'Updated to "' . $name . '"'); flash('success', 'Category updated.');
        }
    } elseif ($act === 'toggle') {
        $pdo->prepare('UPDATE categories SET is_active = 1 - is_active WHERE category_id = ?')->execute([$id]);
        admin_log('toggle_category', 'category', $id, 'Toggled active state'); flash('success', 'Category visibility changed.');
    } elseif ($act === 'delete') {
        $n = $pdo->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?'); $n->execute([$id]);
        if ($n->fetchColumn() > 0) { flash('warning', 'This category is used by reports. Deactivate it instead of deleting.'); }
        else { $pdo->prepare('DELETE FROM categories WHERE category_id = ?')->execute([$id]); admin_log('delete_category', 'category', $id, 'Deleted category #' . $id); flash('success', 'Category deleted.'); }
    }
    redirect('admin/categories.php');
}
$rows = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM items i WHERE i.category_id = c.category_id) n FROM categories c ORDER BY c.category_id')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Category Management</h1><p>Categories are used on report forms, filters and the home page.</p></div></div>
<div class="row g-4"><div class="col-lg-8"><div class="fi-card"><div class="table-responsive"><table class="table fi-table"><thead><tr><th>Category</th><th>Icon class</th><th>Reports</th><th>Visible</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $c): ?><?php $fid = 'cf' . (int)$c['category_id']; ?><tr>
  <td><form method="post" id="<?= $fid ?>"><?= csrf_field() ?><input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>"></form><div class="d-flex align-items-center gap-2"><span class="stat-ico ico-sky" style="width:34px;height:34px;font-size:.9rem"><i class="fa-solid <?= e($c['icon']) ?>"></i></span><input form="<?= $fid ?>" class="form-control form-control-sm" name="name" value="<?= e($c['name']) ?>" maxlength="80" required></div></td>
  <td><input form="<?= $fid ?>" class="form-control form-control-sm" name="icon" value="<?= e($c['icon']) ?>" maxlength="45" required></td><td><?= (int)$c['n'] ?></td>
  <td><span class="badge badge-soft-<?= $c['is_active'] ? 'success' : 'secondary' ?>"><?= $c['is_active'] ? 'Active' : 'Hidden' ?></span></td>
  <td class="text-end text-nowrap"><button form="<?= $fid ?>" class="btn btn-sm btn-fi" name="action" value="update">Save</button>
    <button form="<?= $fid ?>" class="btn btn-sm btn-light" name="action" value="toggle"><?= $c['is_active'] ? 'Hide' : 'Show' ?></button>
    <button form="<?= $fid ?>" class="btn btn-sm btn-outline-danger" name="action" value="delete" data-confirm="Delete &quot;<?= e($c['name']) ?>&quot;? Only unused categories can be deleted." data-confirm-title="Delete category?"><i class="fa-solid fa-trash"></i></button></td></tr><?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-lg-4"><div class="fi-card card-pad"><h5 class="mb-3">Add category</h5><form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="mb-3"><label class="form-label req" for="nname">Name</label><input class="form-control" id="nname" name="name" required minlength="2" maxlength="80"></div>
    <div class="mb-3"><label class="form-label req" for="nicon">Font Awesome icon</label><input class="form-control" id="nicon" name="icon" value="fa-box" required pattern="fa-[a-z0-9-]{2,40}"><div class="form-hint">e.g. fa-laptop, fa-key, fa-umbrella</div></div>
    <button class="btn btn-fi w-100">Add category</button></form></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
