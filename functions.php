<?php
/** FindIt - shared helper functions */
require_once __DIR__ . '/database.php';

/* ---------- Output / routing ---------- */
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}
/** Only allow same-site relative redirects (prevents open redirect). */
function safe_redirect_target(?string $t, string $fallback): string
{
    if ($t && str_starts_with($t, '/') && !str_starts_with($t, '//') && !str_contains($t, '\\')) {
        return $t;
    }
    return url($fallback);
}

/* ---------- Flash messages (shown as toasts) ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_valid(?string $t = null): bool
{
    $t = $t ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
        http_response_code(419);
        flash('danger', 'Your session expired or the request was invalid. Please try again.');
        redirect('index.php');
    }
}

/* ---------- Authentication ---------- */
function is_logged_in(): bool { return !empty($_SESSION['user_id']); }
function current_user(): ?array
{
    static $cache = null;
    if (!is_logged_in()) { return null; }
    if ($cache === null || $cache['user_id'] != $_SESSION['user_id']) {
        $s = db()->prepare('SELECT user_id, full_name, student_id, email, phone, role, status, approval_status, created_at FROM users WHERE user_id = ?');
        $s->execute([$_SESSION['user_id']]);
        $cache = $s->fetch() ?: null;
    }
    return $cache;
}
function is_admin(): bool { $u = current_user(); return $u && $u['role'] === 'admin' && $u['status'] === 'active'; }

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['user_id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function logout_user(): void
{
    if (is_logged_in()) {
        db()->prepare('UPDATE users SET remember_token = NULL WHERE user_id = ?')->execute([$_SESSION['user_id']]);
    }
    setcookie('findit_remember', '', time() - 3600, '/', '', !empty($_SERVER['HTTPS']), true);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
/** Remember-me: cookie holds "userId:token"; DB stores only sha256(token). */
function set_remember_cookie(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET remember_token = ? WHERE user_id = ?')->execute([hash('sha256', $token), $userId]);
    setcookie('findit_remember', $userId . ':' . $token, [
        'expires' => time() + 30 * 86400, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']),
    ]);
}
function try_remember_login(): void
{
    if (is_logged_in() || empty($_COOKIE['findit_remember'])) { return; }
    $parts = explode(':', (string)$_COOKIE['findit_remember'], 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) { return; }
    $s = db()->prepare("SELECT * FROM users WHERE user_id = ? AND status = 'active' AND remember_token IS NOT NULL");
    $s->execute([(int)$parts[0]]);
    $u = $s->fetch();
    if ($u && $u['approval_status'] === 'approved' && hash_equals($u['remember_token'], hash('sha256', $parts[1]))) { login_user($u); }
}
try_remember_login();

function require_login(): void
{
    if (is_logged_in()) {
        $last = (int)($_SESSION['last_activity'] ?? time());
        if (time() - $last > SESSION_IDLE_TIMEOUT) {
            logout_user(); session_start();
            flash('warning', 'Your session expired due to inactivity. Please log in again.');
            redirect('auth/login.php');
        }
        $_SESSION['last_activity'] = time();
    }
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect('auth/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    $u = current_user();
    if (!$u || $u['status'] !== 'active' || ($u['role'] !== 'admin' && ($u['approval_status'] ?? 'approved') !== 'approved')) {
        logout_user();
        session_start();
        flash('danger', 'Your account is not active. Please contact support.');
        redirect('auth/login.php');
    }
}
function require_admin(): void
{
    require_login();
    if (!is_admin()) { http_response_code(403); include ROOT_PATH . '/403.php'; exit; }
}

/* ---------- Validation ---------- */
function clean(?string $v): string { return trim(preg_replace('/\s+/u', ' ', (string)$v)); }
function clean_text(?string $v): string { return trim((string)$v); }
function password_errors(string $p): array
{
    $err = [];
    if (strlen($p) < 8)              { $err[] = 'at least 8 characters'; }
    if (!preg_match('/[A-Z]/', $p))  { $err[] = 'an uppercase letter'; }
    if (!preg_match('/[a-z]/', $p))  { $err[] = 'a lowercase letter'; }
    if (!preg_match('/\d/', $p))     { $err[] = 'a number'; }
    return $err;
}

/* ---------- Categories / lookups ---------- */
function get_categories(bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM categories' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY category_id';
    return db()->query($sql)->fetchAll();
}
function status_label(string $s): string
{
    return ['active' => 'Active', 'claimed' => 'Claim in progress', 'returned' => 'Returned', 'closed' => 'Closed',
            'pending' => 'Pending', 'under_review' => 'Under Review', 'approved' => 'Approved', 'rejected' => 'Rejected'][$s] ?? ucfirst($s);
}
function status_badge(string $s): string
{
    $c = ['active' => 'success', 'claimed' => 'warning', 'returned' => 'primary', 'closed' => 'secondary',
          'pending' => 'warning', 'under_review' => 'info', 'approved' => 'success', 'rejected' => 'danger'][$s] ?? 'secondary';
    return '<span class="badge badge-soft-' . $c . '">' . e(status_label($s)) . '</span>';
}
function type_badge(string $t): string
{
    return '<span class="badge type-badge type-' . e($t) . '">' . ($t === 'lost' ? '<i class="fa-solid fa-magnifying-glass me-1"></i>Lost' : '<i class="fa-solid fa-hand-holding-heart me-1"></i>Found') . '</span>';
}
function time_ago(string $dt): string
{
    $d = time() - strtotime($dt);
    if ($d < 60) { return 'just now'; }
    if ($d < 3600) { return floor($d / 60) . ' min ago'; }
    if ($d < 86400) { return floor($d / 3600) . ' hr ago'; }
    if ($d < 86400 * 7) { return floor($d / 86400) . ' day' . (floor($d / 86400) > 1 ? 's' : '') . ' ago'; }
    return date('M j, Y', strtotime($dt));
}
function fmt_date(?string $d): string { return $d ? date('M j, Y', strtotime($d)) : '-'; }

/* ---------- Images ---------- */
function item_primary_image(int $itemId): ?string
{
    $s = db()->prepare('SELECT file_name FROM item_images WHERE item_id = ? ORDER BY is_primary DESC, image_id LIMIT 1');
    $s->execute([$itemId]);
    $f = $s->fetchColumn();
    return $f ? UPLOAD_URL . $f : null;
}
function item_images(int $itemId): array
{
    $s = db()->prepare('SELECT * FROM item_images WHERE item_id = ? ORDER BY is_primary DESC, image_id');
    $s->execute([$itemId]);
    return $s->fetchAll();
}
/**
 * Validate and store uploaded images. Returns [savedFileNames, errors].
 * Checks real MIME type with finfo (not the client-supplied one), size,
 * and re-encodes nothing but renames to a random name with a fixed extension.
 */
function handle_image_uploads(string $field, int $alreadyHave = 0): array
{
    $saved = []; $errors = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) { return [$saved, $errors]; }
    $f = $_FILES[$field];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if (!is_dir(UPLOAD_DIR)) { mkdir(UPLOAD_DIR, 0755, true); }
    foreach ($f['name'] as $i => $origName) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
        if ($alreadyHave + count($saved) >= MAX_IMAGES) { $errors[] = 'You can upload at most ' . MAX_IMAGES . ' images.'; break; }
        if ($f['error'][$i] === UPLOAD_ERR_INI_SIZE || $f['error'][$i] === UPLOAD_ERR_FORM_SIZE) { $errors[] = '"' . $origName . '" is larger than 2 MB.'; continue; }
        if ($f['error'][$i] !== UPLOAD_ERR_OK) { $errors[] = 'Upload failed for "' . $origName . '".'; continue; }
        if ($f['size'][$i] > MAX_IMAGE_SIZE) { $errors[] = '"' . $origName . '" is larger than 2 MB.'; continue; }
        if (!is_uploaded_file($f['tmp_name'][$i]) && !(defined('FINDIT_TESTING') && FINDIT_TESTING)) { $errors[] = 'Invalid upload.'; continue; }
        $mime = $finfo->file($f['tmp_name'][$i]);
        if (!isset(ALLOWED_IMAGE_TYPES[$mime]) || @getimagesize($f['tmp_name'][$i]) === false) {
            $errors[] = '"' . $origName . '" is not a valid JPG, PNG or WEBP image.'; continue;
        }
        $name = bin2hex(random_bytes(12)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
        $ok = defined('FINDIT_TESTING') && FINDIT_TESTING ? copy($f['tmp_name'][$i], UPLOAD_DIR . $name) : move_uploaded_file($f['tmp_name'][$i], UPLOAD_DIR . $name);
        if ($ok) { $saved[] = $name; } else { $errors[] = 'Could not save "' . $origName . '".'; }
    }
    return [$saved, $errors];
}
function delete_image_file(string $fileName): void
{
    $p = UPLOAD_DIR . basename($fileName);
    if (is_file($p)) { @unlink($p); }
}

/* ---------- Notifications ---------- */
function notify(int $userId, string $type, string $message, ?string $link = null): void
{
    db()->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?,?,?,?)')
        ->execute([$userId, $type, mb_substr($message, 0, 300), $link]);
}
function unread_count(int $userId): int
{
    $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $s->execute([$userId]);
    return (int)$s->fetchColumn();
}

/* ---------- Admin audit trail ---------- */

/** Store face enrollment encrypted at rest using AES-256-GCM. */
function store_biometric_image(string $bytes, int $userId): string
{
    if (!is_file(FINDIT_BIOMETRIC_KEY_FILE)) {
        throw new RuntimeException('Private biometric encryption key is missing. Run the one-time installer.');
    }
    $key = file_get_contents(FINDIT_BIOMETRIC_KEY_FILE);
    if ($key === false || strlen($key) !== 32) throw new RuntimeException('Biometric encryption key is invalid.');
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($bytes, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'findit-user:' . $userId);
    if ($cipher === false) throw new RuntimeException('Could not encrypt biometric image.');
    if (!is_dir(FINDIT_BIOMETRIC_DIR) && !mkdir(FINDIT_BIOMETRIC_DIR, 0700, true) && !is_dir(FINDIT_BIOMETRIC_DIR)) {
        throw new RuntimeException('Private biometric storage could not be created.');
    }
    $name = bin2hex(random_bytes(24)) . '.bin';
    $path = FINDIT_BIOMETRIC_DIR . DIRECTORY_SEPARATOR . $name;
    if (file_put_contents($path, "FBI1" . $iv . $tag . $cipher, LOCK_EX) === false) throw new RuntimeException('Could not save biometric image.');
    @chmod($path, 0600);
    return $name;
}
function read_biometric_image(string $name, int $userId): ?string
{
    if (!preg_match('/^[a-f0-9]{48}\.bin$/', $name) || !is_file(FINDIT_BIOMETRIC_KEY_FILE)) return null;
    $key = file_get_contents(FINDIT_BIOMETRIC_KEY_FILE);
    $raw = @file_get_contents(FINDIT_BIOMETRIC_DIR . DIRECTORY_SEPARATOR . $name);
    if ($key === false || strlen($key) !== 32 || $raw === false || strlen($raw) < 32 || substr($raw,0,4) !== 'FBI1') return null;
    return openssl_decrypt(substr($raw,32), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw,4,12), substr($raw,16,16), 'findit-user:' . $userId) ?: null;
}
function delete_biometric_image(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{48}\.bin$/', $name)) {
        $path = FINDIT_BIOMETRIC_DIR . DIRECTORY_SEPARATOR . $name;
        if (is_file($path)) @unlink($path);
    }
}
function admin_log(string $action, string $targetType, ?int $targetId, ?string $details = null): void
{
    db()->prepare('INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([$_SESSION['user_id'] ?? null, $action, $targetType, $targetId, $details ? mb_substr($details, 0, 300) : null, $_SERVER['REMOTE_ADDR'] ?? null]);
}

/* ---------- Smart matching ---------- */
const MATCH_WEIGHTS = ['name' => 35, 'category' => 20, 'description' => 15, 'location' => 20, 'date' => 10];
const MATCH_THRESHOLD = 45;
const MATCH_STOPWORDS = ['a','an','the','of','with','and','in','on','at','to','for','my','is','was','it','near','found','lost'];

function match_tokens(string $s): array
{
    $s = mb_strtolower($s);
    preg_match_all('/[\p{L}\p{N}]+/u', $s, $m);
    $out = [];
    foreach ($m[0] as $w) {
        if (mb_strlen($w) < 2 || in_array($w, MATCH_STOPWORDS, true)) { continue; }
        // light stemming: plural "s"
        if (mb_strlen($w) > 3 && str_ends_with($w, 's')) { $w = mb_substr($w, 0, -1); }
        $out[$w] = true;
    }
    return array_keys($out);
}
/** Overlap coefficient of two token sets (0..1): shared / smaller set. */
function token_overlap(array $a, array $b): float
{
    if (!$a || !$b) { return 0.0; }
    $shared = count(array_intersect($a, $b));
    return $shared / min(count($a), count($b));
}
/** Returns ['score' => 0..100, 'reasons' => [...]] comparing a lost and a found item row. */
function compute_match(array $lost, array $found): array
{
    $score = 0.0; $reasons = [];

    $nameSim = token_overlap(match_tokens($lost['item_name']), match_tokens($found['item_name']));
    if ($nameSim == 0.0) { // fall back to character similarity for typos / near words
        similar_text(mb_strtolower($lost['item_name']), mb_strtolower($found['item_name']), $pct);
        $nameSim = $pct >= 70 ? $pct / 100 * 0.7 : 0.0;
    }
    if ($nameSim > 0) { $score += MATCH_WEIGHTS['name'] * $nameSim; }
    if ($nameSim >= 0.5) { $reasons[] = 'Similar item name'; }

    if ((int)$lost['category_id'] === (int)$found['category_id']) { $score += MATCH_WEIGHTS['category']; $reasons[] = 'Same category'; }

    $descSim = token_overlap(
        match_tokens($lost['description'] . ' ' . ($lost['identifying_features'] ?? '')),
        match_tokens($found['description'] . ' ' . ($found['identifying_features'] ?? ''))
    );
    if ($descSim > 0) { $score += MATCH_WEIGHTS['description'] * min(1, $descSim * 1.5); }
    if ($descSim >= 0.3) { $reasons[] = 'Similar description'; }

    $hasGps = isset($lost['latitude'], $lost['longitude'], $found['latitude'], $found['longitude'])
        && $lost['latitude'] !== null && $lost['longitude'] !== null
        && $found['latitude'] !== null && $found['longitude'] !== null;
    if ($hasGps) {
        $lat1 = deg2rad((float)$lost['latitude']); $lat2 = deg2rad((float)$found['latitude']);
        $dLat = $lat2 - $lat1; $dLon = deg2rad((float)$found['longitude'] - (float)$lost['longitude']);
        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;
        $distanceKm = 6371 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
        if ($distanceKm <= 0.5) { $score += MATCH_WEIGHTS['location']; $reasons[] = 'GPS locations within 500 m'; }
        elseif ($distanceKm <= 1) { $score += MATCH_WEIGHTS['location'] * 0.85; $reasons[] = 'GPS locations within 1 km'; }
        elseif ($distanceKm <= 5) { $score += MATCH_WEIGHTS['location'] * 0.65; $reasons[] = 'GPS locations within 5 km'; }
        elseif ($distanceKm <= 10) { $score += MATCH_WEIGHTS['location'] * 0.4; $reasons[] = 'GPS locations within 10 km'; }
        else {
            $la = mb_strtolower(trim($lost['location'])); $lb = mb_strtolower(trim($found['location']));
            if ($la === $lb) { $score += MATCH_WEIGHTS['location'] * 0.35; $reasons[] = 'Same named location'; }
        }
    } else {
        $la = mb_strtolower(trim($lost['location'])); $lb = mb_strtolower(trim($found['location']));
        if ($la === $lb) { $score += MATCH_WEIGHTS['location']; $reasons[] = 'Same location'; }
        else {
            $locSim = token_overlap(match_tokens($la), match_tokens($lb));
            if ($locSim > 0) { $score += MATCH_WEIGHTS['location'] * min(1, $locSim) * 0.8; $reasons[] = 'Nearby location'; }
        }
    }

    $days = abs((strtotime($lost['event_date']) - strtotime($found['event_date'])) / 86400);
    if ($days <= 1)       { $score += MATCH_WEIGHTS['date']; $reasons[] = 'Reported within 1 day'; }
    elseif ($days <= 3)   { $score += MATCH_WEIGHTS['date'] * 0.7; $reasons[] = 'Reported within 3 days'; }
    elseif ($days <= 7)   { $score += MATCH_WEIGHTS['date'] * 0.4; $reasons[] = 'Reported within a week'; }

    return ['score' => (int)round(min(100, $score)), 'reasons' => $reasons];
}
/** Compare one new/updated item against the opposite type; store matches and notify owners. */
function run_matching(int $itemId): int
{
    $pdo = db();
    $s = $pdo->prepare('SELECT * FROM items WHERE item_id = ?');
    $s->execute([$itemId]);
    $item = $s->fetch();
    if (!$item || !in_array($item['status'], ['active', 'claimed'], true)) { return 0; }
    $opp = $item['report_type'] === 'lost' ? 'found' : 'lost';
    $c = $pdo->prepare("SELECT * FROM items WHERE report_type = ? AND status IN ('active','claimed') AND item_id <> ? AND user_id <> ?");
    $c->execute([$opp, $itemId, $item['user_id']]);
    $created = 0;
    foreach ($c->fetchAll() as $other) {
        [$lost, $found] = $item['report_type'] === 'lost' ? [$item, $other] : [$other, $item];
        $r = compute_match($lost, $found);
        if ($r['score'] < MATCH_THRESHOLD) { continue; }
        $ins = $pdo->prepare('INSERT INTO matches (lost_item_id, found_item_id, score, reasons) VALUES (?,?,?,?)
                              ON DUPLICATE KEY UPDATE score = VALUES(score), reasons = VALUES(reasons)');
        $ins->execute([$lost['item_id'], $found['item_id'], $r['score'], implode('; ', $r['reasons'])]);
        if ($ins->rowCount() === 1) { // newly inserted
            $created++;
            notify((int)$lost['user_id'], 'match_found',
                'Possible match (' . $r['score'] . '%) for your lost item "' . $lost['item_name'] . '". This is a suggestion only.',
                '/item-details.php?id=' . $found['item_id']);
            notify((int)$found['user_id'], 'match_found',
                'Possible owner match (' . $r['score'] . '%) for the item you found ("' . $found['item_name'] . '"): a lost report "' . $lost['item_name'] . '" looks similar. This is a suggestion only.',
                '/item-details.php?id=' . $lost['item_id']);
        }
    }
    return $created;
}
/** Matches for display on an item page / dashboard. */
function matches_for_item(int $itemId, string $type): array
{
    $col = $type === 'lost' ? 'lost_item_id' : 'found_item_id';
    $oth = $type === 'lost' ? 'found_item_id' : 'lost_item_id';
    $s = db()->prepare("SELECT m.score, m.reasons, i.item_id, i.item_name, i.location, i.event_date, i.report_type
                        FROM matches m JOIN items i ON i.item_id = m.$oth
                        WHERE m.$col = ? AND i.status IN ('active','claimed') ORDER BY m.score DESC LIMIT 5");
    $s->execute([$itemId]);
    return $s->fetchAll();
}

/* ---------- Statistics ---------- */
function platform_stats(): array
{
    $r = db()->query("SELECT COUNT(*) total,
        COALESCE(SUM(report_type='lost'),0) lost,
        COALESCE(SUM(report_type='found'),0) found,
        COALESCE(SUM(status='returned'),0) returned FROM items")->fetch();
    return array_map('intval', $r);
}

/* ---------- Pagination ---------- */
function render_pagination(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) { return ''; }
    $link = fn(int $p) => '?' . http_build_query(array_merge($query, ['page' => $p]));
    $h = '<nav aria-label="Pagination"><ul class="pagination justify-content-center flex-wrap">';
    $h .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($link(max(1, $page - 1))) . '">&laquo;</a></li>';
    for ($p = 1; $p <= $pages; $p++) {
        if ($p === 1 || $p === $pages || abs($p - $page) <= 2) {
            $h .= '<li class="page-item' . ($p === $page ? ' active' : '') . '"><a class="page-link" href="' . e($link($p)) . '">' . $p . '</a></li>';
        } elseif (abs($p - $page) === 3) {
            $h .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
    }
    $h .= '<li class="page-item' . ($page >= $pages ? ' disabled' : '') . '"><a class="page-link" href="' . e($link(min($pages, $page + 1))) . '">&raquo;</a></li>';
    return $h . '</ul></nav>';
}

/* ---------- Simple rate limiting (login attempts) ---------- */
function login_rate_limit_hit(string $identity, int $max = 8, int $windowSec = 600): bool
{
    $ipHash=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'));
    $identityHash=hash('sha256',mb_strtolower(trim($identity)));
    $pdo=db();
    $mins=max(1,(int)ceil($windowSec/60));
    $sql="INSERT INTO auth_login_attempts(ip_hash,identity_hash,attempts,window_started) VALUES(?,?,1,NOW())
          ON DUPLICATE KEY UPDATE attempts=IF(window_started < DATE_SUB(NOW(), INTERVAL {$mins} MINUTE),1,attempts+1),
          window_started=IF(window_started < DATE_SUB(NOW(), INTERVAL {$mins} MINUTE),NOW(),window_started)";
    $pdo->prepare($sql)->execute([$ipHash,$identityHash]);
    $q=$pdo->prepare('SELECT attempts FROM auth_login_attempts WHERE ip_hash=? AND identity_hash=?');
    $q->execute([$ipHash,$identityHash]);
    return (int)$q->fetchColumn() <= $max;
}
function clear_login_rate_limit(string $identity): void
{
    $ipHash=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'));
    $identityHash=hash('sha256',mb_strtolower(trim($identity)));
    db()->prepare('DELETE FROM auth_login_attempts WHERE ip_hash=? AND identity_hash=?')->execute([$ipHash,$identityHash]);
}
function throttle_hit(string $key, int $max, int $windowSec): bool
{
    $now = time();
    $_SESSION['throttle'][$key] = array_values(array_filter($_SESSION['throttle'][$key] ?? [], fn($t) => $t > $now - $windowSec));
    if (count($_SESSION['throttle'][$key]) >= $max) { return false; }
    $_SESSION['throttle'][$key][] = $now;
    return true;
}

/* ---------- Items: shared queries and rendering ---------- */
const ITEM_SELECT = "SELECT i.*, c.name AS category_name, c.icon AS category_icon, u.full_name AS reporter_name,
    (SELECT im.file_name FROM item_images im WHERE im.item_id = i.item_id ORDER BY im.is_primary DESC, im.image_id LIMIT 1) AS image
    FROM items i JOIN categories c ON c.category_id = i.category_id JOIN users u ON u.user_id = i.user_id";

function get_item(int $id): ?array
{
    $s = db()->prepare(ITEM_SELECT . ' WHERE i.item_id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}
/** Only first name + last initial is shown publicly. */
function reporter_public_name(string $full): string
{
    $p = preg_split('/\s+/', trim($full));
    $n = $p[0] ?? 'User';
    if (count($p) > 1) { $n .= ' ' . mb_strtoupper(mb_substr(end($p), 0, 1)) . '.'; }
    return $n;
}
function date_label(string $type): string { return $type === 'lost' ? 'Date lost' : 'Date found'; }
function location_label(string $type): string { return $type === 'lost' ? 'Last seen location' : 'Found location'; }

function item_card(array $it): string
{
    $img = !empty($it['image']) ? '<img src="' . e(UPLOAD_URL . $it['image']) . '" alt="' . e($it['item_name']) . '" loading="lazy">'
                                : '<span class="ph"><i class="fa-solid ' . e($it['category_icon'] ?? 'fa-box') . '"></i></span>';
    $status = $it['status'] !== 'active' ? '<span class="position-absolute top-0 end-0 m-2">' . status_badge($it['status']) . '</span>' : '';
    return '<div class="item-card"><div class="item-thumb">' . $img . type_badge($it['report_type']) . $status . '</div>'
        . '<div class="item-body"><h5 class="text-truncate" title="' . e($it['item_name']) . '">' . e($it['item_name']) . '</h5>'
        . '<div class="item-meta"><span><i class="fa-solid fa-tag"></i>' . e($it['category_name']) . '</span>'
        . '<span><i class="fa-solid fa-location-dot"></i>' . e($it['location']) . '</span>'
        . '<span><i class="fa-regular fa-calendar"></i>' . e(fmt_date($it['event_date'])) . '</span></div>'
        . '<a class="btn btn-fi-outline btn-sm" href="' . e(url('item-details.php?id=' . (int)$it['item_id'])) . '">View Details</a></div></div>';
}
function empty_state(string $icon, string $title, string $text, string $btnHtml = ''): string
{
    return '<div class="empty-state"><div class="empty-ill"><i class="fa-solid ' . e($icon) . '"></i></div><h5>' . e($title) . '</h5><p class="text-muted mb-3">' . e($text) . '</p>' . $btnHtml . '</div>';
}
/** Validates the lost/found report form. Returns [cleanData, errors]. */
function validate_item_input(array $in): array
{
    $d = [
        'item_name' => clean($in['item_name'] ?? ''),
        'category_id' => (int)($in['category_id'] ?? 0),
        'description' => clean_text($in['description'] ?? ''),
        'location' => clean($in['location'] ?? ''),
        'latitude' => trim((string)($in['latitude'] ?? '')) === '' ? null : (float)$in['latitude'],
        'longitude' => trim((string)($in['longitude'] ?? '')) === '' ? null : (float)$in['longitude'],
        'location_accuracy' => trim((string)($in['location_accuracy'] ?? '')) === '' ? null : (float)$in['location_accuracy'],
        'event_date' => trim((string)($in['event_date'] ?? '')),
        'identifying_features' => clean_text($in['identifying_features'] ?? ''),
        'additional_info' => clean_text($in['additional_info'] ?? ''),
    ];
    $err = [];
    if (mb_strlen($d['item_name']) < 3 || mb_strlen($d['item_name']) > 150) { $err[] = 'Item name must be 3 to 150 characters.'; }
    $c = db()->prepare('SELECT 1 FROM categories WHERE category_id = ? AND is_active = 1');
    $c->execute([$d['category_id']]);
    if (!$c->fetchColumn()) { $err[] = 'Please choose a valid category.'; }
    if (mb_strlen($d['description']) < 10 || mb_strlen($d['description']) > 2000) { $err[] = 'Description must be 10 to 2000 characters.'; }
    if (mb_strlen($d['location']) < 3 || mb_strlen($d['location']) > 200) { $err[] = 'Location must be 3 to 200 characters.'; }
    $latRaw = trim((string)($in['latitude'] ?? '')); $lngRaw = trim((string)($in['longitude'] ?? ''));
    if (($latRaw === '') !== ($lngRaw === '')) { $err[] = 'Please select a complete map location (latitude and longitude).'; }
    if ($latRaw !== '' && (!is_numeric($latRaw) || (float)$latRaw < -90 || (float)$latRaw > 90)) { $err[] = 'Map latitude must be between -90 and 90.'; }
    if ($lngRaw !== '' && (!is_numeric($lngRaw) || (float)$lngRaw < -180 || (float)$lngRaw > 180)) { $err[] = 'Map longitude must be between -180 and 180.'; }
    $accRaw = trim((string)($in['location_accuracy'] ?? ''));
    if ($accRaw !== '' && (!is_numeric($accRaw) || (float)$accRaw < 0 || (float)$accRaw > 100000)) { $err[] = 'Location accuracy is invalid.'; }
    $dt = DateTime::createFromFormat('Y-m-d', $d['event_date']);
    if (!$dt || $dt->format('Y-m-d') !== $d['event_date']) { $err[] = 'Please enter a valid date.'; }
    elseif ($d['event_date'] > date('Y-m-d')) { $err[] = 'The date cannot be in the future.'; }
    elseif ($d['event_date'] < date('Y-m-d', strtotime('-2 years'))) { $err[] = 'The date is too far in the past.'; }
    if (mb_strlen($d['identifying_features']) > 1000) { $err[] = 'Identifying features must be under 1000 characters.'; }
    if (mb_strlen($d['additional_info']) > 1000) { $err[] = 'Additional information must be under 1000 characters.'; }
    return [$d, $err];
}
function is_owner(array $item): bool { return is_logged_in() && (int)$item['user_id'] === (int)$_SESSION['user_id']; }

/** Delete an item and its image files (DB rows cascade). */
function delete_item_completely(int $itemId): void
{
    $files = array_column(item_images($itemId), 'file_name');
    db()->prepare('DELETE FROM items WHERE item_id = ?')->execute([$itemId]);
    foreach ($files as $f) { delete_image_file($f); }
}
/** Similar items by the same weighted algorithm (same category, any type), best first. */
function similar_items(array $item, int $limit = 4): array
{
    $s = db()->prepare(ITEM_SELECT . " WHERE i.category_id = ? AND i.item_id <> ? AND i.status IN ('active','claimed') ORDER BY i.created_at DESC LIMIT 60");
    $s->execute([$item['category_id'], $item['item_id']]);
    $out = [];
    foreach ($s->fetchAll() as $o) {
        [$a, $b] = [$item, $o];
        $r = compute_match($a, $b);
        $o['sim'] = $r['score'];
        $out[] = $o;
    }
    usort($out, fn($x, $y) => $y['sim'] <=> $x['sim']);
    return array_slice($out, 0, $limit);
}
function claim_for_user(int $itemId, int $userId): ?array
{
    $s = db()->prepare('SELECT * FROM claims WHERE item_id = ? AND claimant_id = ?');
    $s->execute([$itemId, $userId]);
    return $s->fetch() ?: null;
}
function flash_form_state(array $errors, array $old): void { $_SESSION['form_errors'] = $errors; $_SESSION['form_old'] = $old; }
function pull_form_state(): array
{
    $r = [$_SESSION['form_errors'] ?? [], $_SESSION['form_old'] ?? []];
    unset($_SESSION['form_errors'], $_SESSION['form_old']);
    return $r;
}
