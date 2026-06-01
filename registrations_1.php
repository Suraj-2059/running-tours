<?php
// admin/registrations.php — Full Registration Management
$page_title   = 'Registrations';
$current_page = 'registrations';
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/admin/auth_check.php';
require_once __DIR__ . '/admin/header.php';


// Debug: show errors in browser for troubleshooting
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

function debug_log($msg) {
  $dbgDir = __DIR__ . '/logs';
  if (!is_dir($dbgDir)) @mkdir($dbgDir, 0755, true);
  @file_put_contents($dbgDir . '/registrations_debug.txt', "\n--- " . date('c') . " ---\n" . print_r($msg, true), FILE_APPEND);
}

$pdo = null;
try {
  $pdo = Database::connect();
  if (!$pdo) throw new Exception('Database connection failed');
} catch (Throwable $e) {
  debug_log('DB ERROR: ' . $e->getMessage());
  die('<div style="color:red">Database connection error: ' . htmlspecialchars($e->getMessage()) . '</div>');
}

// ---- Handle Actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $csrf   = $_POST['csrf_token'] ?? '';

    // Non-fatal CSRF check (allow graceful redirect + flash)
    if (!verify_csrf($csrf, false)) {
      $_SESSION['flash_error'] = 'Invalid CSRF token.';
      header('Location: /admin/registrations.php'); exit;
    }

    if ($action === 'update_status' && $id) {
        $status = sanitize($_POST['status'] ?? '');
        $notes  = sanitize($_POST['admin_notes'] ?? '');
        $valid  = ['pending','contacted','confirmed','cancelled','completed'];
        if (in_array($status, $valid)) {
            $pdo->prepare("UPDATE registrations SET status=?, admin_notes=? WHERE id=?")
                ->execute([$status, $notes, $id]);
                log_activity($_SESSION['admin']['id'] ?? 0, 'update_registration_status', 'registrations', $id, "Status → $status");
                $_SESSION['flash_success'] = "Registration #$id status updated to $status.";
            }
        }

        if ($action === 'delete' && $id) {
            $pdo->prepare("DELETE FROM registrations WHERE id=?")->execute([$id]);
            log_activity($_SESSION['admin']['id'] ?? 0, 'delete_registration', 'registrations', $id);
            $_SESSION['flash_success'] = "Registration deleted.";
        }
    }

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = $pdo->query("SELECT reference_no, first_name, last_name, email, phone, package_name, preferred_date, group_size, special_requirements, status, created_at FROM registrations ORDER BY created_at DESC")->fetchAll();
    export_csv($rows, 'registrations_' . date('Y-m-d') . '.csv');
}

// ---- Filters & Pagination ----
$status_filter  = sanitize($_GET['status']  ?? '');
$search         = sanitize($_GET['search']  ?? '');
$package_filter = sanitize($_GET['package'] ?? '');
$per_page       = 15;
$page           = max(1, (int)($_GET['page'] ?? 1));
$offset         = ($page - 1) * $per_page;

$where  = ['1=1'];
$params = [];

if ($status_filter) {
    $where[] = 'status = ?'; $params[] = $status_filter;
}
if ($search) {
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR reference_no LIKE ?)';
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($package_filter) {
    $where[] = 'package_name LIKE ?'; $params[] = "%$package_filter%";
}

$where_sql = implode(' AND ', $where);


$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE $where_sql");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();

$total_pages = (int)ceil($total / $per_page);

$stmt = $pdo->prepare("SELECT * FROM registrations WHERE $where_sql ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$registrations = $stmt->fetchAll();

// Packages for filter dropdown
$packages_list = $pdo->query("SELECT DISTINCT package_name FROM registrations WHERE package_name IS NOT NULL ORDER BY package_name")->fetchAll(PDO::FETCH_COLUMN);

// Single registration detail
$detail = null;
if (!empty($_GET['id'])) {
    $detail_stmt = $pdo->prepare("SELECT * FROM registrations WHERE id=? OR reference_no=? LIMIT 1");
    $detail_stmt->execute([(int)$_GET['id'], $_GET['id']]);
    $detail = $detail_stmt->fetch();
}

$csrf_token = generate_csrf();
?>

<!-- Filter Row -->
<div class="filter-row">
  <form method="GET" style="display:contents">
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="text" name="search" placeholder="Name, email, ref…" value="<?= htmlspecialchars($search) ?>">
    </div>
    <select name="status" class="filter-select" onchange="this.form.submit()">
      <option value="">All Statuses</option>
      <?php foreach (['pending','contacted','confirmed','cancelled','completed'] as $s): ?>
      <option value="<?= $s ?>" <?= $status_filter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="package" class="filter-select" onchange="this.form.submit()">
      <option value="">All Packages</option>
      <?php foreach ($packages_list as $p): ?>
      <option value="<?= htmlspecialchars($p) ?>" <?= $package_filter===$p?'selected':'' ?>><?= htmlspecialchars($p) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-ghost btn-sm">Filter</button>
    <a href="/admin/registrations.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <div style="margin-left:auto;display:flex;gap:10px">
    <a href="/admin/registrations.php?export=csv" class="btn btn-outline btn-sm">⬇ Export CSV</a>
    <span style="color:var(--muted);font-size:13px;align-self:center"><?= number_format($total) ?> total</span>
  </div>
</div>

<!-- Registrations Table -->
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Reference</th>
          <th>Name</th>
          <th>Email</th>
          <th>Package</th>
          <th>Group</th>
          <th>Pref. Date</th>
          <th>Status</th>
          <th>Registered</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($registrations)): ?>
        <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--muted)">No registrations found.</td></tr>
        <?php else: ?>
        <?php foreach ($registrations as $i => $r): ?>
        <tr>
          <td style="color:var(--muted);font-size:12px"><?= $offset + $i + 1 ?></td>
          <td><span style="font-family:monospace;font-size:11px;color:var(--gold);background:var(--gold-pale);padding:3px 8px;border-radius:4px"><?= htmlspecialchars($r['reference_no']) ?></span></td>
          <td>
            <div style="font-weight:500"><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></div>
            <?php if ($r['phone']): ?><div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($r['phone']) ?></div><?php endif; ?>
          </td>
          <td style="font-size:13px"><a href="mailto:<?= htmlspecialchars($r['email']) ?>" style="color:var(--text);text-decoration:none"><?= htmlspecialchars($r['email']) ?></a></td>
          <td style="font-size:12px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($r['package_name'] ?? '') ?>"><?= htmlspecialchars($r['package_name'] ?? '—') ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($r['group_size']) ?></td>
          <td style="font-size:12px;color:var(--muted)"><?= $r['preferred_date'] ? date('M d, Y', strtotime($r['preferred_date'])) : '—' ?></td>
          <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
          <td style="font-size:12px;color:var(--muted)"><?= date('M d, Y', strtotime($r['created_at'])) ?><br><?= date('H:i', strtotime($r['created_at'])) ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <button class="btn btn-ghost btn-sm btn-icon" title="View/Edit" onclick="openDetail(<?= htmlspecialchars(json_encode($r)) ?>)">✏️</button>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action"     value="delete">
                <input type="hidden" name="id"         value="<?= $r['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <button type="submit" class="btn btn-danger btn-sm btn-icon" data-confirm="Delete this registration? This cannot be undone." title="Delete">🗑</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($total_pages > 1): ?>
  <div style="padding:16px 22px;border-top:1px solid var(--border2);display:flex;justify-content:flex-end">
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?page=<?= $page-1 ?>&status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>" class="page-btn">‹</a>
      <?php endif; ?>
      <?php for ($p = max(1,$page-2); $p <= min($total_pages,$page+2); $p++): ?>
      <a href="?page=<?= $p ?>&status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>" class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $total_pages): ?>
      <a href="?page=<?= $page+1 ?>&status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>" class="page-btn">›</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- === DETAIL / EDIT MODAL === -->
<div class="modal-overlay" id="detailModal">
  <div class="modal" style="max-width:620px">
    <div class="modal-header">
      <span class="modal-title">Registration Detail</span>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <form method="POST" id="updateForm">
      <div class="modal-body">
        <input type="hidden" name="action"     value="update_status">
        <input type="hidden" name="id"         id="detail_id">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px">
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Reference</div>
            <div id="detail_ref" style="font-family:monospace;color:var(--gold)"></div>
          </div>
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Registered</div>
            <div id="detail_date" style="font-size:13px"></div>
          </div>
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Full Name</div>
            <div id="detail_name"></div>
          </div>
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Email</div>
            <div id="detail_email" style="font-size:13px"></div>
          </div>
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Phone</div>
            <div id="detail_phone" style="font-size:13px"></div>
          </div>
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Group Size</div>
            <div id="detail_group"></div>
          </div>
        </div>

        <div style="background:rgba(201,149,42,.06);border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:20px">
          <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:6px">Package</div>
          <div id="detail_package" style="font-weight:600"></div>
          <div id="detail_pref_date" style="font-size:12px;color:var(--muted);margin-top:4px"></div>
        </div>

        <div id="detail_special_wrap" style="margin-bottom:20px;display:none">
          <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:6px">Special Requirements</div>
          <div id="detail_special" style="font-size:13px;color:var(--muted)"></div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="form-group">
            <label class="form-label">Update Status</label>
            <select name="status" id="detail_status" class="form-control">
              <?php foreach (['pending','contacted','confirmed','cancelled','completed'] as $s): ?>
              <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div></div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Admin Notes</label>
            <textarea name="admin_notes" id="detail_notes" class="form-control" rows="3" placeholder="Internal notes…"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openDetail(r) {
  document.getElementById('detail_id').value      = r.id;
  document.getElementById('detail_ref').textContent  = r.reference_no;
  document.getElementById('detail_date').textContent = r.created_at;
  document.getElementById('detail_name').textContent = r.first_name + ' ' + r.last_name;
  document.getElementById('detail_email').textContent = r.email;
  document.getElementById('detail_phone').textContent = r.phone || '—';
  document.getElementById('detail_group').textContent = r.group_size;
  document.getElementById('detail_package').textContent = r.package_name || '—';
  document.getElementById('detail_pref_date').textContent = r.preferred_date ? 'Preferred: ' + r.preferred_date : '';
  document.getElementById('detail_status').value = r.status;
  document.getElementById('detail_notes').value  = r.admin_notes || '';
  if (r.special_requirements) {
    document.getElementById('detail_special').textContent = r.special_requirements;
    document.getElementById('detail_special_wrap').style.display = 'block';
  } else {
    document.getElementById('detail_special_wrap').style.display = 'none';
  }
  document.getElementById('detailModal').classList.add('open');
}
function closeModal() {
  document.getElementById('detailModal').classList.remove('open');
}
document.getElementById('detailModal').addEventListener('click', e => {
  if (e.target === document.getElementById('detailModal')) closeModal();
});
</script>

<?php require_once __DIR__ . '/admins/footer.php'; ?>
