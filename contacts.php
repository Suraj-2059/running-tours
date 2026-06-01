<?php
// admin/contacts.php
$page_title   = 'Contact Messages';
$current_page = 'contacts';
require_once __DIR__ . '/inlcudes/auth_check.php';
require_once __DIR__ . '/inlcudes/header.php';

$pdo = Database::connect();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf($csrf)) { $_SESSION['flash_error'] = 'Invalid request.'; header('Location: /admin/contacts.php'); exit; }

    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'update_status' && $id) {
        $status = sanitize($_POST['status'] ?? '');
        $notes  = sanitize($_POST['admin_notes'] ?? '');
        if (in_array($status, ['unread','read','responded','archived'])) {
            $pdo->prepare("UPDATE contacts SET status=?, admin_notes=? WHERE id=?")->execute([$status, $notes, $id]);
            log_activity($pdo, $_SESSION['admin_id'], 'update_contact', 'contacts', $id, "Status → $status");
            $_SESSION['flash_success'] = "Message #$id updated.";
        }
    }
    if ($action === 'delete' && $id) {
        $pdo->prepare("DELETE FROM contacts WHERE id=?")->execute([$id]);
        $_SESSION['flash_success'] = "Message deleted.";
    }
    if ($action === 'mark_all_read') {
        $pdo->exec("UPDATE contacts SET status='read' WHERE status='unread'");
        $_SESSION['flash_success'] = "All messages marked as read.";
    }
    header('Location: /admin/contacts.php'); exit;
}

if (isset($_GET['export'])) {
    $rows = $pdo->query("SELECT id, first_name, last_name, email, package_interest, message, status, created_at FROM contacts ORDER BY created_at DESC")->fetchAll();
    export_csv($rows, 'contacts_' . date('Y-m-d') . '.csv');
}

// Filters
$status_filter = sanitize($_GET['status'] ?? '');
$search        = sanitize($_GET['search'] ?? '');
$per_page      = 15;
$page          = max(1, (int)($_GET['page'] ?? 1));
$offset        = ($page - 1) * $per_page;

$where = ['1=1']; $params = [];
if ($status_filter) { $where[] = 'status=?'; $params[] = $status_filter; }
if ($search) {
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR message LIKE ?)';
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}
$w = implode(' AND ', $where);

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM contacts WHERE $w");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);

$stmt = $pdo->prepare("SELECT * FROM contacts WHERE $w ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$contacts = $stmt->fetchAll();

$unread_count = $pdo->query("SELECT COUNT(*) FROM contacts WHERE status='unread'")->fetchColumn();
$csrf_token = generate_csrf();
?>

<div class="filter-row">
  <form method="GET" style="display:contents">
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="text" name="search" placeholder="Name, email, message…" value="<?= htmlspecialchars($search) ?>">
    </div>
    <select name="status" class="filter-select" onchange="this.form.submit()">
      <option value="">All Statuses</option>
      <?php foreach (['unread','read','responded','archived'] as $s): ?>
      <option value="<?= $s ?>" <?= $status_filter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-ghost btn-sm">Filter</button>
    <a href="/admin/contacts.php" class="btn btn-ghost btn-sm">Reset</a>
  </form>
  <div style="margin-left:auto;display:flex;gap:10px">
    <?php if ($unread_count > 0): ?>
    <form method="POST">
      <input type="hidden" name="action" value="mark_all_read">
      <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
      <button type="submit" class="btn btn-outline btn-sm">✓ Mark All Read (<?= $unread_count ?>)</button>
    </form>
    <?php endif; ?>
    <a href="/admin/contacts.php?export=1" class="btn btn-outline btn-sm">⬇ Export CSV</a>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>From</th><th>Package Interest</th><th>Message Preview</th><th>Status</th><th>Received</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($contacts)): ?>
        <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No messages found.</td></tr>
        <?php else: ?>
        <?php foreach ($contacts as $i => $c): ?>
        <tr style="<?= $c['status']==='unread'?'background:rgba(201,149,42,.04)':'' ?>">
          <td style="color:var(--muted);font-size:12px"><?= $offset + $i + 1 ?></td>
          <td>
            <div style="font-weight:<?= $c['status']==='unread'?'600':'400' ?>"><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></div>
            <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($c['email']) ?></div>
          </td>
          <td style="font-size:12px;color:var(--gold)"><?= htmlspecialchars($c['package_interest'] ?: '—') ?></td>
          <td style="font-size:12px;color:var(--muted);max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars(substr($c['message'], 0, 90)) ?>…</td>
          <td><span class="badge badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
          <td style="font-size:12px;color:var(--muted)"><?= date('M d, Y H:i', strtotime($c['created_at'])) ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <button class="btn btn-ghost btn-sm btn-icon" onclick="openContact(<?= htmlspecialchars(json_encode($c)) ?>)" title="View">👁</button>
              <a href="mailto:<?= htmlspecialchars($c['email']) ?>?subject=Re: <?= urlencode($c['package_interest'] ?: 'Your Enquiry') ?>" class="btn btn-outline btn-sm btn-icon" title="Reply">↩</a>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action"     value="delete">
                <input type="hidden" name="id"         value="<?= $c['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <button class="btn btn-danger btn-sm btn-icon" data-confirm="Delete this message?" title="Delete">🗑</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($total_pages > 1): ?>
  <div style="padding:16px 22px;border-top:1px solid var(--border2);display:flex;justify-content:flex-end">
    <div class="pagination">
      <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>" class="page-btn">‹</a><?php endif; ?>
      <?php for ($p=max(1,$page-2); $p<=min($total_pages,$page+2); $p++): ?>
      <a href="?page=<?= $p ?>&status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>" class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $total_pages): ?><a href="?page=<?= $page+1 ?>&status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>" class="page-btn">›</a><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Detail Modal -->
<div class="modal-overlay" id="contactModal">
  <div class="modal" style="max-width:600px">
    <div class="modal-header">
      <span class="modal-title">Message Detail</span>
      <button class="modal-close" onclick="closeContactModal()">✕</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action"     value="update_status">
        <input type="hidden" name="id"         id="c_id">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px">
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">From</div>
            <div id="c_name" style="font-weight:600"></div>
            <div id="c_email" style="font-size:12px;color:var(--muted)"></div>
          </div>
          <div>
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:4px">Package Interest</div>
            <div id="c_pkg" style="color:var(--gold)"></div>
          </div>
        </div>

        <div style="background:rgba(255,255,255,.03);border:1px solid var(--border2);border-radius:8px;padding:16px;margin-bottom:20px">
          <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:8px">Message</div>
          <div id="c_message" style="font-size:14px;line-height:1.7;white-space:pre-wrap"></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div class="form-group">
            <label class="form-label">Update Status</label>
            <select name="status" id="c_status" class="form-control">
              <?php foreach (['unread','read','responded','archived'] as $s): ?>
              <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group" style="margin-top:16px">
          <label class="form-label">Admin Notes</label>
          <textarea name="admin_notes" id="c_notes" class="form-control" rows="3" placeholder="Internal notes…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <a id="c_reply_btn" href="#" class="btn btn-outline">↩ Reply by Email</a>
        <button type="button" class="btn btn-ghost" onclick="closeContactModal()">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openContact(c) {
  document.getElementById('c_id').value      = c.id;
  document.getElementById('c_name').textContent  = c.first_name + ' ' + c.last_name;
  document.getElementById('c_email').textContent = c.email;
  document.getElementById('c_pkg').textContent   = c.package_interest || '—';
  document.getElementById('c_message').textContent = c.message;
  document.getElementById('c_status').value  = c.status;
  document.getElementById('c_notes').value   = c.admin_notes || '';
  document.getElementById('c_reply_btn').href = 'mailto:' + c.email + '?subject=Re: ' + encodeURIComponent(c.package_interest || 'Your Enquiry to RunningTours Nepal');
  document.getElementById('contactModal').classList.add('open');
}
function closeContactModal() {
  document.getElementById('contactModal').classList.remove('open');
}
document.getElementById('contactModal').addEventListener('click', e => {
  if (e.target === document.getElementById('contactModal')) closeContactModal();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
