<?php
/**
 * RunningTours Nepal — Admin Footer / Layout Bottom
 * --------------------------------------------------
 * Closes the content-wrap, main-area, and admin-wrap
 * divs opened by header.php.
 */
?>

  </div><!-- /.content-wrap -->

  <!-- ===== FOOTER BAR ===== -->
  <footer class="admin-footer" role="contentinfo">
    <div class="footer-left">
      <span><?= APP_NAME ?> Admin Panel</span>
      <span class="footer-sep">·</span>
      <span>v<?= APP_VERSION ?></span>
      <?php if (APP_DEBUG): ?>
        <span class="footer-sep">·</span>
        <span class="footer-env">⚠ Development Mode</span>
      <?php endif; ?>
    </div>
    <div class="footer-right">
      <span>Logged in as <strong><?= e(current_admin()['name'] ?? '') ?></strong>
        &mdash; <?= e(role_label((int)(current_admin()['role'] ?? 3))) ?>
      </span>
      <span class="footer-sep">·</span>
      <span id="footerClock"></span>
    </div>
  </footer>

</div><!-- /.main-area -->
</div><!-- /.admin-wrap -->

<!-- ===== MODAL OVERLAY ===== -->
<div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" id="modalBox">
    <button class="modal-x-btn" id="modalCloseBtn" aria-label="Close modal">×</button>
    <div id="modalContent"></div>
  </div>
</div>

<!-- ===== TOAST CONTAINER ===== -->
<div class="toast-wrap" id="toastWrap" aria-live="polite" aria-atomic="false"></div>

<!-- ===== CONFIRM DIALOG ===== -->
<div class="modal-overlay" id="confirmOverlay" role="alertdialog" aria-modal="true" aria-hidden="true">
  <div class="modal" style="max-width:400px;text-align:center;padding:36px;">
    <div style="font-size:2rem;margin-bottom:12px;" id="confirmIcon">⚠️</div>
    <h3 id="confirmTitle" style="margin-bottom:8px;font-family:var(--font-d);font-size:1.5rem;"></h3>
    <p id="confirmMessage" style="color:var(--muted);font-size:13px;margin-bottom:24px;"></p>
    <div style="display:flex;gap:10px;justify-content:center;">
      <button class="btn btn-ghost" id="confirmCancel">Cancel</button>
      <button class="btn btn-danger" id="confirmOk">Confirm</button>
    </div>
  </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" defer></script>
<!-- Admin core JS -->
<script src="<?= APP_URL ?>/assets/js/admin.js" defer></script>

<script>
// ─── Live Clock ──────────────────────────────────────────────────────────────
(function() {
  const clock = document.getElementById('footerClock');
  if (!clock) return;
  function tick() {
    clock.textContent = new Date().toLocaleString('en-US', {
      weekday: 'short', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit', second: '2-digit',
    });
  }
  tick(); setInterval(tick, 1000);
})();

// ─── Sidebar Toggle ──────────────────────────────────────────────────────────
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
  const sidebar = document.getElementById('sidebar');
  const expanded = !sidebar.classList.contains('collapsed');
  sidebar.classList.toggle('collapsed');
  this.setAttribute('aria-expanded', String(!expanded));
});

// ─── Profile Dropdown ────────────────────────────────────────────────────────
const profileMenu = document.getElementById('profileMenu');
profileMenu?.addEventListener('click', function(e) {
  e.stopPropagation();
  const expanded = this.getAttribute('aria-expanded') === 'true';
  this.setAttribute('aria-expanded', String(!expanded));
  this.classList.toggle('open');
});
document.addEventListener('click', () => {
  profileMenu?.classList.remove('open');
  profileMenu?.setAttribute('aria-expanded', 'false');
});

// ─── Toast Utility ───────────────────────────────────────────────────────────
function showToast(message, type = 'success') {
  const wrap  = document.getElementById('toastWrap');
  const icons = { success: '✓', danger: '✕', warning: '⚠', info: 'ℹ' };
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.setAttribute('role', 'alert');
  t.innerHTML = `<span style="font-size:16px;">${icons[type] ?? icons.info}</span><span>${message}</span>
                 <button onclick="this.parentElement.remove()" style="margin-left:auto;background:none;border:none;cursor:pointer;color:inherit;font-size:16px;" aria-label="Dismiss">×</button>`;
  wrap.appendChild(t);
  setTimeout(() => {
    t.style.cssText += 'opacity:0;transform:translateX(20px);transition:.3s;';
    setTimeout(() => t.remove(), 300);
  }, 3500);
}

// ─── Modal Utility ───────────────────────────────────────────────────────────
const modalOverlay = document.getElementById('modalOverlay');
const modalBox     = document.getElementById('modalBox');

function openModal(html, large = false) {
  document.getElementById('modalContent').innerHTML = html;
  modalBox.className = large ? 'modal modal-lg' : 'modal';
  modalOverlay.classList.add('open');
  modalOverlay.setAttribute('aria-hidden', 'false');
  document.getElementById('modalCloseBtn')?.focus();
}
function closeModal() {
  modalOverlay.classList.remove('open');
  modalOverlay.setAttribute('aria-hidden', 'true');
}
document.getElementById('modalCloseBtn')?.addEventListener('click', closeModal);
modalOverlay?.addEventListener('click', e => { if (e.target === modalOverlay) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// ─── Confirm Dialog ──────────────────────────────────────────────────────────
function confirmAction(title, message, onConfirm, icon = '⚠️') {
  const overlay = document.getElementById('confirmOverlay');
  document.getElementById('confirmIcon').textContent    = icon;
  document.getElementById('confirmTitle').textContent   = title;
  document.getElementById('confirmMessage').textContent = message;
  overlay.classList.add('open');
  overlay.setAttribute('aria-hidden', 'false');
  document.getElementById('confirmOk').onclick = () => {
    overlay.classList.remove('open');
    overlay.setAttribute('aria-hidden', 'true');
    onConfirm();
  };
  document.getElementById('confirmCancel').onclick = () => {
    overlay.classList.remove('open');
    overlay.setAttribute('aria-hidden', 'true');
  };
}
</script>
</body>
</html>
