<?php
/**
 * RunningTours Nepal — Admin Header / Layout Top
 * --------------------------------------------------
 * Included at the top of every protected page AFTER auth.php.
 *
 * Expects:
 *   $page_title  (string) — shown in <title> and topbar
 *   $page_sub    (string) — subtitle shown in topbar
 *   $active_nav  (string) — nav key matching NAV_ITEMS below (e.g. 'dashboard')
 */

declare(strict_types=1);

// Defaults if the page didn't define these
$page_title ??= 'Dashboard';
$page_sub   ??= 'Welcome back';
$active_nav ??= 'dashboard';

$admin = current_admin();
$initials = implode('', array_map(fn($n) => strtoupper($n[0]), explode(' ', $admin['name'] ?? 'SA')));
$role_label_str = role_label((int)($admin['role'] ?? 3));

// Count pending items for badges (cached briefly in session)
$badge_cache_key = 'nav_badges';
$badge_ttl       = 120; // seconds

if (
    empty($_SESSION[$badge_cache_key]['generated_at']) ||
    (time() - $_SESSION[$badge_cache_key]['generated_at']) > $badge_ttl
) {
    try {
        $_SESSION[$badge_cache_key] = [
            'pending_bookings' => db_fetch('SELECT COUNT(*) AS n FROM bookings WHERE status = "Pending"')['n'] ?? 0,
            'unread_inquiries' => db_fetch('SELECT COUNT(*) AS n FROM inquiries WHERE status = "unread"')['n'] ?? 0,
            'generated_at'     => time(),
        ];
    } catch (Exception) {
        $_SESSION[$badge_cache_key] = ['pending_bookings' => 0, 'unread_inquiries' => 0, 'generated_at' => time()];
    }
}
$badges = $_SESSION[$badge_cache_key];

// Navigation structure: key => [label, icon SVG path, module permission, url]
$nav_items = [
    'main' => [
        'dashboard' => ['Dashboard', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z', 'dashboard', 'index.php'],
    ],
    'Operations' => [
        'bookings' => ['Bookings',  'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'bookings', 'pages/bookings.php'],
        'packages' => ['Packages',  'M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z M9 22V12h6v10',                                                                                   'packages', 'pages/packages.php'],
        'calendar' => ['Calendar',  'M3 4h18a2 2 0 012 2v14a2 2 0 01-2 2H3a2 2 0 01-2-2V6a2 2 0 012-2z M16 2v4M8 2v4M2 10h20',                                                     'calendar', 'pages/calendar.php'],
        'finance'  => ['Revenue',   'M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6',                                                                                        'finance',  'pages/finance.php'],
    ],
    'Customers' => [
        'customers' => ['Customers',    'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2 M9 7a4 4 0 100 8 4 4 0 000-8z M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75', 'customers', 'pages/customers.php'],
        'inquiries' => ['Inquiries',    'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z',                                                                  'inquiries', 'pages/inquiries.php'],
        'emails'    => ['Email System', 'M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z M22 6l-10 7L2 6',                             'emails',    'pages/emails.php'],
    ],
    'Content' => [
        'cms' => ['CMS', 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z M14 2v6h6 M16 13H8M16 17H8M10 9H8', 'cms', 'pages/cms.php'],
    ],
    'System' => [
        'users'     => ['Users & Roles', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',                                      'users',     'pages/users.php'],
        'marketing' => ['Marketing',     'M22 12l-4 0m-3 9-3-9-3 9-3-9-3 0m16 0H2',                                           'marketing', 'pages/marketing.php'],
        'settings'  => ['Settings',      'M12 15a3 3 0 100-6 3 3 0 000 6z M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z', 'settings', 'pages/settings.php'],
        'logs'      => ['Activity Logs', 'M22 12l-4 0m-3 9-3-9-3 9-3-9-3 0m16 0H2',                                           'logs',      'pages/logs.php'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e($page_title) ?> — <?= APP_NAME ?> Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="admin-wrap">

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-mark">RT</div>
    <div class="sb-logo-text"><?= APP_NAME ?><span>Admin Panel</span></div>
  </div>

  <?php foreach ($nav_items as $section_label => $items): ?>
  <div class="sb-section">
    <?php if ($section_label !== 'main'): ?>
      <div class="sb-label"><?= e($section_label) ?></div>
    <?php endif; ?>

    <?php foreach ($items as $key => [$label, $icon, $module, $url]):
        if (!can_access($module)) continue; // Hide links the role can't use
        $is_active = ($active_nav === $key);
        $badge_html = '';
        if ($key === 'bookings' && $badges['pending_bookings'] > 0) {
            $badge_html = '<span class="badge">' . (int)$badges['pending_bookings'] . '</span>';
        }
        if ($key === 'inquiries' && $badges['unread_inquiries'] > 0) {
            $badge_html = '<span class="badge">' . (int)$badges['unread_inquiries'] . '</span>';
        }
    ?>
    <a href="<?= APP_URL . '/' . $url ?>"
       class="nav-item<?= $is_active ? ' active' : '' ?>"
       title="<?= e($label) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="18" height="18" aria-hidden="true">
        <path d="<?= e($icon) ?>"/>
      </svg>
      <span><?= e($label) ?></span>
      <?= $badge_html ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

  <!-- Sidebar User -->
  <div class="sb-user">
    <div class="sb-avatar"><?= e($initials) ?></div>
    <div class="sb-uinfo">
      <div class="sb-uname"><?= e($admin['name'] ?? 'Admin') ?></div>
      <div class="sb-urole"><?= e($role_label_str) ?></div>
    </div>
  </div>
</aside>

<!-- ===== MAIN AREA ===== -->
<div class="main-area">

  <!-- TOPBAR -->
  <header class="topbar" role="banner">
    <button class="tb-toggle" id="sidebarToggle" aria-label="Toggle sidebar" aria-expanded="true">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>

    <div class="tb-breadcrumb">
      <div class="page-title"><?= e($page_title) ?></div>
      <div class="page-sub"><?= e($page_sub) ?></div>
    </div>

    <div class="tb-search" role="search">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input type="text" placeholder="Search..." aria-label="Search admin panel" id="globalSearch" autocomplete="off">
    </div>

    <!-- Notifications bell -->
    <button class="tb-icon-btn" aria-label="Notifications" id="notifBtn">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/>
      </svg>
      <?php if ($badges['pending_bookings'] + $badges['unread_inquiries'] > 0): ?>
        <span class="tb-notif-dot" aria-label="<?= $badges['pending_bookings'] + $badges['unread_inquiries'] ?> unread"></span>
      <?php endif; ?>
    </button>

    <!-- Admin profile / logout dropdown -->
    <div class="tb-profile" id="profileMenu" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false">
      <div class="sb-avatar" style="width:32px;height:32px;font-size:12px;"><?= e($initials) ?></div>
      <span class="tb-pname"><?= e($admin['name'] ?? 'Admin') ?></span>
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <polyline points="6 9 12 15 18 9"/>
      </svg>
      <div class="profile-dropdown" role="menu">
        <a href="<?= APP_URL ?>/pages/profile.php" role="menuitem">⚙ My Profile</a>
        <a href="<?= APP_URL ?>/pages/settings.php" role="menuitem">🔧 Settings</a>
        <div class="profile-divider"></div>
        <a href="<?= APP_URL ?>/logout.php"
           role="menuitem"
           onclick="return confirm('Are you sure you want to log out?')"
           class="logout-link">🚪 Logout</a>
      </div>
    </div>
  </header>

  <!-- Flash Messages -->
  <div class="flash-container" aria-live="polite">
    <?php render_flash(); ?>
  </div>

  <!-- CONTENT -->
  <div class="content-wrap" id="mainContent" role="main">
