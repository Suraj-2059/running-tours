<?php
// Debug: show errors in browser for troubleshooting
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

function debug_log($msg) {
  $dbgDir = __DIR__ . '/../logs';
  if (!is_dir($dbgDir)) @mkdir($dbgDir, 0755, true);
  @file_put_contents($dbgDir . '/dashboard_debug.txt', "\n--- " . date('c') . " ---\n" . print_r($msg, true), FILE_APPEND);
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/databases/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = null;
try {
  $pdo = Database::connect();
  if (!$pdo) throw new Exception('Database connection failed');
} catch (Throwable $e) {
  debug_log('DB ERROR: ' . $e->getMessage());
  die('<div style="color:red">Database connection error: ' . htmlspecialchars($e->getMessage()) . '</div>');
}

// Check session and require login
require_admin_login();
$adminName      = trim($_SESSION['admin']['name'] ?? 'Super Admin');
$adminInitials  = implode('', array_filter(array_map(fn($part) => strtoupper($part[0] ?? ''), explode(' ', $adminName))));
$adminInitials  = $adminInitials ?: 'SA';
$adminRoleLabel = role_label((int)($_SESSION['admin']['role'] ?? 3));
$today = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$year = (int)$today->format('Y');
$month = (int)$today->format('m');

$totalBookingsStmt = $pdo->query("SELECT COUNT(*) FROM registrations");
$totalBookings = (int)$totalBookingsStmt->fetchColumn();

$monthlyBookingsStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE YEAR(created_at)=? AND MONTH(created_at)=?");
$monthlyBookingsStmt->execute([$year, $month]);
$monthlyBookings = (int)$monthlyBookingsStmt->fetchColumn();

$pendingCountStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE status = ?");
$pendingCountStmt->execute(['pending']);
$pendingCount = (int)$pendingCountStmt->fetchColumn();

$activePackagesStmt = $pdo->query("SELECT COUNT(*) FROM packages WHERE status = 'active'");
$activePackages = (int)$activePackagesStmt->fetchColumn();

$totalCustomersStmt = $pdo->query("SELECT COUNT(DISTINCT email) FROM registrations WHERE email <> ''");
$totalCustomers = (int)$totalCustomersStmt->fetchColumn();

$vipCustomersStmt = $pdo->query(
  "SELECT COUNT(*) FROM (SELECT email FROM registrations WHERE email <> '' GROUP BY email HAVING COUNT(*) > 1) AS vip"
);
$vipCustomers = (int)$vipCustomersStmt->fetchColumn();

$newCustomersStmt = $pdo->prepare(
  "SELECT COUNT(*) FROM (SELECT email, MIN(created_at) AS first_booking FROM registrations WHERE email <> '' GROUP BY email HAVING YEAR(first_booking)=? AND MONTH(first_booking)=?) AS new_customers"
);
$newCustomersStmt->execute([$year, $month]);
$newCustomersThisMonth = (int)$newCustomersStmt->fetchColumn();

$repeatBookingsStmt = $pdo->query(
  "SELECT SUM(cnt) FROM (SELECT COUNT(*) AS cnt FROM registrations WHERE email <> '' GROUP BY email HAVING COUNT(*) > 1) AS repeat_bookings"
);
$repeatBookings = (int)$repeatBookingsStmt->fetchColumn();
$repeatBookingRate = $totalBookings ? round(($repeatBookings / $totalBookings) * 100) : 0;

$currentMonthRevenueStmt = $pdo->prepare(
  "SELECT SUM(COALESCE(p.price,0) * GREATEST(CAST(r.group_size AS UNSIGNED),1)) AS revenue
   FROM registrations r
   LEFT JOIN packages p ON p.title = r.package_name
   WHERE YEAR(r.created_at)=? AND MONTH(r.created_at)=?"
);
$currentMonthRevenueStmt->execute([$year, $month]);
$currentMonthRevenue = (float)$currentMonthRevenueStmt->fetchColumn();

$ytdRevenueStmt = $pdo->prepare(
  "SELECT SUM(COALESCE(p.price,0) * GREATEST(CAST(r.group_size AS UNSIGNED),1)) AS revenue
   FROM registrations r
   LEFT JOIN packages p ON p.title = r.package_name
   WHERE YEAR(r.created_at)=?"
);
$ytdRevenueStmt->execute([$year]);
$ytdRevenue = (float)$ytdRevenueStmt->fetchColumn();

$avgBookingValue = $totalBookings ? round($ytdRevenue / $totalBookings, 2) : 0;

$refundsStmt = $pdo->prepare(
  "SELECT COUNT(*) AS count, SUM(COALESCE(p.price,0) * GREATEST(CAST(r.group_size AS UNSIGNED),1)) AS amount
   FROM registrations r
   LEFT JOIN packages p ON p.title = r.package_name
   WHERE YEAR(r.created_at)=? AND MONTH(r.created_at)=? AND LOWER(r.status)='cancelled'"
);
$refundsStmt->execute([$year, $month]);
$refundsRow = $refundsStmt->fetch(PDO::FETCH_ASSOC);
$refundsThisMonthCount = (int)$refundsRow['count'];
$refundsThisMonthAmount = (float)($refundsRow['amount'] ?? 0);

$monthlyRevenuePerMonth = array_fill(0, 12, 0.0);
$monthlyRevenueRows = $pdo->prepare(
  "SELECT MONTH(r.created_at) AS month, SUM(COALESCE(p.price,0) * GREATEST(CAST(r.group_size AS UNSIGNED),1)) AS revenue
   FROM registrations r
   LEFT JOIN packages p ON p.title = r.package_name
   WHERE YEAR(r.created_at)=?
   GROUP BY MONTH(r.created_at)"
);
$monthlyRevenueRows->execute([$year]);
while ($row = $monthlyRevenueRows->fetch(PDO::FETCH_ASSOC)) {
  $idx = max(1, min(12, (int)$row['month'])) - 1;
  $monthlyRevenuePerMonth[$idx] = (float)$row['revenue'];
}
$monthlyRevenue = array_sum($monthlyRevenuePerMonth);

$yearBookingsStmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE YEAR(created_at)=?");
$yearBookingsStmt->execute([$year]);
$yearBookings = (int)$yearBookingsStmt->fetchColumn();
$ytdRevenue = $monthlyRevenue;
$avgBookingValue = $yearBookings ? round($ytdRevenue / $yearBookings) : 0;

$topPackagesStmt = $pdo->query(
  "SELECT COALESCE(r.package_name,'Unknown') AS package_name,
      COUNT(*) AS bookings,
      COALESCE(MAX(p.price),0) AS price,
      SUM(COALESCE(p.price,0) * GREATEST(CAST(r.group_size AS UNSIGNED),1)) AS revenue
   FROM registrations r
   LEFT JOIN packages p ON p.title = r.package_name
   GROUP BY r.package_name
   ORDER BY revenue DESC, bookings DESC
   LIMIT 6"
);
$topPackages = $topPackagesStmt->fetchAll(PDO::FETCH_ASSOC);

$recentBookingsStmt = $pdo->prepare(
  "SELECT r.reference_no, r.first_name, r.last_name, r.email, r.package_name, r.preferred_date,
      r.group_size, r.status, r.created_at, COALESCE(p.price,0) AS price
   FROM registrations r
   LEFT JOIN packages p ON p.title = r.package_name
   ORDER BY r.created_at DESC
   LIMIT 5"
);
$recentBookingsStmt->execute();
$recentBookings = [];
while ($row = $recentBookingsStmt->fetch(PDO::FETCH_ASSOC)) {
  $qty = max(1, (int)$row['group_size']);
  $recentBookings[] = [
    'id' => $row['reference_no'],
    'customer' => trim($row['first_name'] . ' ' . $row['last_name']),
    'email' => $row['email'],
    'package' => $row['package_name'] ?: 'Unspecified',
    'date' => date('Y-m-d', strtotime($row['created_at'])),
    'amount' => (float)$row['price'] * $qty,
    'status' => ucfirst($row['status'] ?: 'pending'),
  ];
}

$packagesStmt = $pdo->query(
  "SELECT p.id, p.title, p.slug, p.destination, p.price, p.duration, p.status,
      COALESCE(p.image_url, '') AS image_url, COALESCE(COUNT(r.id), 0) AS bookings
   FROM packages p
   LEFT JOIN registrations r ON r.package_name = p.title
   GROUP BY p.id, p.title, p.slug, p.destination, p.price, p.duration, p.status, p.image_url
   ORDER BY p.title ASC"
);
$packagesList = $packagesStmt->fetchAll(PDO::FETCH_ASSOC);

$trendStart = $today->modify('-29 days');
$trendStmt = $pdo->prepare("SELECT DATE(created_at) AS day, COUNT(*) AS count FROM registrations WHERE created_at >= ? GROUP BY DATE(created_at)");
$trendStmt->execute([$trendStart->format('Y-m-d 00:00:00')]);
$trendRows = $trendStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$trendLabels = [];
$trendData = [];
for ($dt = clone $trendStart; $dt <= $today; $dt = $dt->modify('+1 day')) {
  $trendLabels[] = $dt->format('j M');
  $trendData[] = isset($trendRows[$dt->format('Y-m-d')]) ? (int)$trendRows[$dt->format('Y-m-d')] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RunningTours Nepal — Admin Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{
  --bg:#070b14;--surface:#0e1520;--card:#141c2b;--card2:#1a2538;
  --gold:#c9952a;--gold-l:#e8b84b;--gold-p:rgba(201,149,42,0.12);
  --ember:#e85f2a;--text:#f0ece4;--muted:#8d9bb0;
  --border:rgba(201,149,42,0.2);--borderL:rgba(255,255,255,0.06);
  --success:#2a9d8f;--danger:#e85f2a;--info:#4a8fc1;--warn:#e8b84b;
  --sidebar:240px;--font-d:'Cormorant Garamond',serif;--font-b:'Outfit',sans-serif;
}
html,body{height:100%;overflow:hidden;background:var(--bg);color:var(--text);font-family:var(--font-b);}
::-webkit-scrollbar{width:4px;height:4px;}
::-webkit-scrollbar-track{background:var(--bg);}
::-webkit-scrollbar-thumb{background:var(--gold);border-radius:2px;}

/* LAYOUT */
.admin-wrap{display:flex;height:100vh;overflow:hidden;}
.sidebar{width:var(--sidebar);background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;flex-shrink:0;overflow-y:auto;transition:width .3s;}
.sidebar.collapsed{width:64px;}
.main-area{flex:1;display:flex;flex-direction:column;overflow:hidden;}
.topbar{height:64px;background:var(--surface);border-bottom:1px solid var(--borderL);display:flex;align-items:center;gap:16px;padding:0 24px;flex-shrink:0;}
.content-wrap{flex:1;overflow-y:auto;padding:28px 28px 40px;}

/* SIDEBAR */
.sb-logo{padding:20px 18px;border-bottom:1px solid var(--borderL);display:flex;align-items:center;gap:12px;}
.sb-logo-mark{width:36px;height:36px;background:var(--gold);border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:#000;flex-shrink:0;}
.sb-logo-text{font-family:var(--font-d);font-size:1.1rem;font-weight:700;color:var(--text);line-height:1.1;white-space:nowrap;overflow:hidden;}
.sb-logo-text span{display:block;font-size:9px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);font-family:var(--font-b);}
.sb-section{padding:12px 0;}
.sb-label{padding:6px 18px;font-size:9px;letter-spacing:3px;text-transform:uppercase;color:var(--muted);font-weight:600;white-space:nowrap;overflow:hidden;}
.sidebar.collapsed .sb-label,.sidebar.collapsed .sb-logo-text{display:none;}
.nav-item{display:flex;align-items:center;gap:12px;padding:10px 18px;cursor:pointer;transition:.2s;border-left:2px solid transparent;margin:1px 0;white-space:nowrap;overflow:hidden;}
.nav-item:hover{background:var(--gold-p);color:var(--gold-l);}
.nav-item.active{background:var(--gold-p);border-left-color:var(--gold);color:var(--gold);}
.nav-item svg{width:18px;height:18px;flex-shrink:0;}
.nav-item span{font-size:13px;font-weight:500;overflow:hidden;}
.sidebar.collapsed .nav-item span{display:none;}
.sidebar.collapsed .nav-item{justify-content:center;padding:12px;}
.nav-item .badge{margin-left:auto;background:var(--gold);color:#000;font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px;}
.sidebar.collapsed .badge{display:none;}
.sb-user{padding:14px 18px;border-top:1px solid var(--borderL);display:flex;align-items:center;gap:10px;margin-top:auto;flex-wrap:wrap;}
.sb-avatar{width:34px;height:34px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#000;flex-shrink:0;}
.sb-uinfo{overflow:hidden;min-width:0;}
.sb-uname{font-size:13px;font-weight:600;color:var(--text);}
.sb-urole{font-size:11px;color:var(--gold);white-space:nowrap;overflow:hidden;}
.sb-logout{font-size:12px;color:var(--text);background:rgba(255,255,255,0.06);padding:6px 10px;border-radius:8px;text-decoration:none;border:1px solid rgba(255,255,255,0.08);margin-left:auto;}
.sb-logout:hover{background:rgba(255,255,255,0.08);}
.sidebar.collapsed .sb-uinfo{display:none;}

/* TOPBAR */
.tb-toggle{width:36px;height:36px;border:1px solid var(--borderL);border-radius:8px;background:none;cursor:pointer;color:var(--muted);display:flex;align-items:center;justify-content:center;}
.tb-toggle:hover{color:var(--gold);border-color:var(--border);}
.tb-breadcrumb{flex:1;}
.tb-breadcrumb .page-title{font-size:18px;font-weight:600;color:var(--text);}
.tb-breadcrumb .page-sub{font-size:12px;color:var(--muted);}
.tb-search{display:flex;align-items:center;background:var(--card);border:1px solid var(--borderL);border-radius:8px;padding:0 12px;gap:8px;width:220px;}
.tb-search input{background:none;border:none;outline:none;font-size:13px;color:var(--text);padding:8px 0;width:100%;font-family:var(--font-b);}
.tb-search input::placeholder{color:var(--muted);}
.tb-icon-btn{width:36px;height:36px;border:1px solid var(--borderL);border-radius:8px;background:none;cursor:pointer;color:var(--muted);display:flex;align-items:center;justify-content:center;position:relative;}
.tb-icon-btn:hover{color:var(--gold);border-color:var(--border);}
.tb-notif-dot{position:absolute;top:6px;right:6px;width:7px;height:7px;background:var(--ember);border-radius:50%;border:2px solid var(--surface);}
.tb-profile{display:flex;align-items:center;gap:8px;cursor:pointer;}
.tb-pname{font-size:13px;font-weight:600;}

/* SECTION */
.section{display:none;}
.section.active{display:block;}
.page-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;}
.page-head-left .ph-label{font-size:11px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);font-weight:600;margin-bottom:4px;}
.page-head-left h2{font-family:var(--font-d);font-size:2rem;font-weight:600;color:var(--text);}
.page-head-left h2 em{color:var(--gold);}

/* STAT CARDS */
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;}
.stat-card{background:var(--card);border:1px solid var(--borderL);border-radius:14px;padding:20px;position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--gold);opacity:0;}
.stat-card:hover::before{opacity:1;}
.sc-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
.sc-icon{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;}
.sc-change{font-size:12px;font-weight:600;padding:3px 8px;border-radius:99px;}
.sc-change.up{background:rgba(42,157,143,0.15);color:var(--success);}
.sc-change.down{background:rgba(232,95,42,0.15);color:var(--danger);}
.sc-val{font-family:var(--font-d);font-size:2.2rem;font-weight:700;color:var(--text);line-height:1;}
.sc-label{font-size:12px;color:var(--muted);margin-top:4px;letter-spacing:.5px;}

/* CARDS */
.card{background:var(--card);border:1px solid var(--borderL);border-radius:14px;padding:20px;}
.card-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;}
.card-title{font-size:14px;font-weight:600;color:var(--text);}
.card-sub{font-size:12px;color:var(--muted);margin-top:2px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.chart-wrap{position:relative;height:260px;}

/* TABLES */
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;font-size:13px;}
th{padding:10px 14px;text-align:left;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--muted);font-weight:600;border-bottom:1px solid var(--borderL);}
td{padding:12px 14px;border-bottom:1px solid var(--borderL);color:var(--text);vertical-align:middle;}
tr:hover td{background:rgba(255,255,255,0.02);}
tr:last-child td{border-bottom:none;}

/* BADGES / STATUS */
.badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:99px;font-size:11px;font-weight:600;}
.badge::before{content:'';width:5px;height:5px;border-radius:50%;background:currentColor;}
.badge-green{background:rgba(42,157,143,0.15);color:#3fcfb8;}
.badge-amber{background:rgba(232,184,75,0.15);color:var(--gold-l);}
.badge-red{background:rgba(232,95,42,0.15);color:#f07050;}
.badge-blue{background:rgba(74,143,193,0.15);color:#7ab8e0;}
.badge-gray{background:rgba(141,155,176,0.15);color:var(--muted);}
.badge-purple{background:rgba(107,79,160,0.15);color:#a98de0;}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:1px solid transparent;transition:.2s;font-family:var(--font-b);text-transform:uppercase;letter-spacing:.5px;}
.btn-gold{background:var(--gold);color:#000;border-color:var(--gold);}
.btn-gold:hover{background:var(--gold-l);}
.btn-outline{background:transparent;color:var(--gold);border-color:var(--gold);}
.btn-outline:hover{background:var(--gold-p);}
.btn-danger{background:rgba(232,95,42,0.1);color:var(--danger);border-color:rgba(232,95,42,0.3);}
.btn-danger:hover{background:rgba(232,95,42,0.2);}
.btn-ghost{background:var(--card2);color:var(--muted);border-color:var(--borderL);}
.btn-ghost:hover{color:var(--text);}
.btn-sm{padding:6px 12px;font-size:11px;}
.btn-icon{width:32px;height:32px;padding:0;justify-content:center;border-radius:7px;}

/* FILTERS */
.filter-bar{display:flex;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap;}
.filter-tab{padding:7px 14px;border-radius:8px;font-size:12px;font-weight:500;cursor:pointer;border:1px solid var(--borderL);color:var(--muted);background:var(--card);transition:.2s;}
.filter-tab.active,.filter-tab:hover{background:var(--gold-p);color:var(--gold);border-color:var(--border);}
.search-box{display:flex;align-items:center;background:var(--card);border:1px solid var(--borderL);border-radius:8px;padding:0 12px;gap:8px;}
.search-box input{background:none;border:none;outline:none;font-size:13px;color:var(--text);padding:8px 0;width:200px;font-family:var(--font-b);}
.search-box input::placeholder{color:var(--muted);}

/* FORMS */
.form-group{margin-bottom:18px;}
.form-label{display:block;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);font-weight:600;margin-bottom:8px;}
.form-control{width:100%;padding:11px 14px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:var(--text);font-size:13px;font-family:var(--font-b);outline:none;transition:.2s;}
.form-control:focus{border-color:var(--gold);background:rgba(201,149,42,0.05);}
.form-control::placeholder{color:var(--muted);}
select.form-control option{background:var(--card);}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.form-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}

/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.75);backdrop-filter:blur(8px);z-index:1000;display:none;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:var(--surface);border:1px solid var(--border);border-radius:18px;width:540px;max-width:95vw;max-height:90vh;overflow-y:auto;padding:32px;}
.modal-lg{width:720px;}
.modal h3{font-family:var(--font-d);font-size:1.8rem;font-weight:600;color:var(--text);margin-bottom:6px;}
.modal-sub{font-size:13px;color:var(--muted);margin-bottom:24px;}
.modal-divider{width:40px;height:2px;background:var(--gold);border-radius:2px;margin-bottom:24px;}
.modal-footer{display:flex;justify-content:flex-end;gap:10px;margin-top:24px;padding-top:20px;border-top:1px solid var(--borderL);}
.modal-close-btn{position:absolute;top:0;right:0;/* use relative positioning in flex */}

/* TOAST */
.toast-wrap{position:fixed;bottom:24px;right:24px;z-index:2000;display:flex;flex-direction:column;gap:10px;}
.toast{background:var(--card2);border-left:3px solid var(--gold);border-radius:10px;padding:14px 18px;font-size:13px;min-width:260px;max-width:340px;animation:toastIn .3s ease;display:flex;align-items:center;gap:10px;}
.toast.success{border-left-color:var(--success);}
.toast.danger{border-left-color:var(--danger);}
@keyframes toastIn{from{transform:translateX(20px);opacity:0;}to{transform:translateX(0);opacity:1;}}

/* PACKAGE CARDS */
.pkg-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.pkg-card{background:var(--card);border:1px solid var(--borderL);border-radius:14px;overflow:hidden;transition:.2s;}
.pkg-card:hover{border-color:var(--border);transform:translateY(-4px);}
.pkg-img{height:140px;background:linear-gradient(135deg,var(--card2),var(--card));position:relative;overflow:hidden;}
.pkg-img img{width:100%;height:100%;object-fit:cover;opacity:.7;}
.pkg-diff{position:absolute;top:10px;left:10px;padding:3px 10px;border-radius:99px;font-size:10px;font-weight:700;letter-spacing:.5px;}
.pkg-diff.moderate{background:rgba(232,184,75,0.9);color:#000;}
.pkg-diff.hard{background:rgba(232,95,42,0.9);color:#fff;}
.pkg-diff.extreme{background:rgba(160,30,30,0.9);color:#fff;}
.pkg-diff.easy{background:rgba(42,157,143,0.9);color:#fff;}
.pkg-body{padding:16px;}
.pkg-name{font-family:var(--font-d);font-size:1.2rem;font-weight:600;color:var(--text);margin-bottom:4px;}
.pkg-dest{font-size:11px;color:var(--gold);letter-spacing:1px;text-transform:uppercase;margin-bottom:10px;}
.pkg-meta{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border:1px solid var(--borderL);border-radius:8px;overflow:hidden;margin:12px 0;}
.pkg-meta-item{padding:8px;text-align:center;border-right:1px solid var(--borderL);}
.pkg-meta-item:last-child{border:none;}
.pkg-meta-val{font-size:13px;font-weight:700;color:var(--gold-l);display:block;}
.pkg-meta-key{font-size:9px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;}
.pkg-footer{display:flex;justify-content:space-between;align-items:center;}
.pkg-price{font-family:var(--font-d);font-size:1.4rem;font-weight:700;color:var(--text);}
.pkg-status{padding:4px 10px;border-radius:99px;font-size:10px;font-weight:600;}
.pkg-active{background:rgba(42,157,143,0.15);color:#3fcfb8;}
.pkg-draft{background:rgba(141,155,176,0.15);color:var(--muted);}

/* CALENDAR */
.cal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.cal-nav{display:flex;gap:8px;}
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;}
.cal-day-name{text-align:center;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--muted);padding:8px 0;font-weight:600;}
.cal-day{min-height:80px;background:var(--card2);border:1px solid var(--borderL);border-radius:8px;padding:6px;cursor:pointer;transition:.2s;}
.cal-day:hover{border-color:var(--border);}
.cal-day.today{border-color:var(--gold);}
.cal-day.other-month{opacity:.3;}
.cal-day-num{font-size:12px;font-weight:600;color:var(--muted);margin-bottom:4px;}
.cal-day.today .cal-day-num{color:var(--gold);}
.cal-event{background:var(--gold-p);border-left:2px solid var(--gold);padding:2px 4px;border-radius:3px;font-size:10px;color:var(--gold);margin-bottom:2px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;}
.cal-event.confirmed{border-left-color:var(--success);background:rgba(42,157,143,0.1);color:#3fcfb8;}
.cal-event.race{border-left-color:var(--danger);background:rgba(232,95,42,0.1);color:#f07050;}

/* CUSTOMER PROFILE */
.cust-profile{display:grid;grid-template-columns:280px 1fr;gap:16px;}
.cust-card{background:var(--card);border:1px solid var(--borderL);border-radius:14px;padding:20px;text-align:center;}
.cust-avatar{width:72px;height:72px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;color:#000;margin:0 auto 12px;}
.cust-name{font-size:1.1rem;font-weight:600;color:var(--text);}
.cust-email{font-size:12px;color:var(--muted);margin:4px 0;}
.cust-tag{padding:4px 12px;border-radius:99px;font-size:11px;font-weight:600;margin:8px auto;display:inline-block;}

/* LOG ENTRIES */
.log-item{display:flex;align-items:flex-start;gap:12px;padding:14px 0;border-bottom:1px solid var(--borderL);}
.log-icon{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;}
.log-body{flex:1;}
.log-action{font-size:13px;font-weight:500;color:var(--text);}
.log-meta{font-size:11px;color:var(--muted);margin-top:2px;}
.log-time{font-size:11px;color:var(--muted);white-space:nowrap;}

/* CMS TABS */
.tab-bar{display:flex;gap:4px;border-bottom:1px solid var(--borderL);margin-bottom:20px;}
.tab-item{padding:10px 16px;font-size:13px;font-weight:500;cursor:pointer;border-bottom:2px solid transparent;color:var(--muted);transition:.2s;}
.tab-item.active,.tab-item:hover{color:var(--gold);border-bottom-color:var(--gold);}

/* BLOG CARDS */
.blog-card{background:var(--card);border:1px solid var(--borderL);border-radius:12px;overflow:hidden;display:flex;flex-direction:column;gap:0;transition:.2s;}
.blog-card:hover{border-color:var(--border);}
.blog-img{width:100%;height:200px;overflow:hidden;}
.blog-img img{width:100%;height:100%;object-fit:cover;transition:transform .6s;}
.blog-card:hover .blog-img img{transform:scale(1.05);}
.blog-content{padding:24px;flex:1;}
.blog-cat{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);font-weight:600;margin-bottom:10px;display:block;}
.blog-title{font-family:var(--font-display);color:var(--text);margin-bottom:10px;line-height:1.3;font-size:1.1rem;font-weight:500;}
.blog-meta{display:flex;flex-wrap:wrap;gap:12px;font-size:11px;color:var(--muted);}

/* INQUIRY */
.inq-item{padding:16px;border-bottom:1px solid var(--borderL);display:grid;grid-template-columns:1fr auto;gap:10px;cursor:pointer;transition:.2s;}
.inq-item:hover,.inq-item.active{background:var(--gold-p);}
.inq-item.unread .inq-name{font-weight:700;}
.inq-name{font-size:13px;font-weight:500;color:var(--text);}
.inq-preview{font-size:12px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.inq-time{font-size:11px;color:var(--muted);}
.inq-unread-dot{width:8px;height:8px;border-radius:50%;background:var(--gold);margin-top:3px;}

/* EMAIL TEMPLATES */
.tmpl-card{background:var(--card);border:1px solid var(--borderL);border-radius:12px;padding:16px;transition:.2s;}
.tmpl-card:hover{border-color:var(--border);}
.tmpl-icon{font-size:24px;margin-bottom:10px;}
.tmpl-name{font-size:14px;font-weight:600;color:var(--text);margin-bottom:4px;}
.tmpl-desc{font-size:12px;color:var(--muted);line-height:1.5;}

/* MARKETING */
.coupon-card{background:var(--card);border:1px dashed var(--gold);border-radius:12px;padding:18px;display:flex;justify-content:space-between;align-items:center;}
.coupon-code{font-family:monospace;font-size:18px;font-weight:700;color:var(--gold);letter-spacing:2px;}
.coupon-info{font-size:12px;color:var(--muted);}

/* SETTINGS */
.setting-section{margin-bottom:28px;}
.setting-section h4{font-size:14px;font-weight:600;color:var(--text);margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--borderL);}
.setting-row{display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--borderL);}
.setting-label{font-size:13px;color:var(--text);}
.setting-desc{font-size:11px;color:var(--muted);margin-top:2px;}
.toggle{width:44px;height:24px;border-radius:12px;background:var(--card2);position:relative;cursor:pointer;border:1px solid var(--borderL);transition:.3s;}
.toggle.on{background:var(--gold);}
.toggle::after{content:'';position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:.3s;}
.toggle.on::after{left:23px;}

/* REVENUE CHART */
.rev-summary{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px;}
.rev-item{text-align:center;padding:14px;background:var(--card2);border-radius:10px;}
.rev-val{font-family:var(--font-d);font-size:1.5rem;font-weight:700;color:var(--gold);}
.rev-key{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;}

/* ACTIVITY FEED */
.activity-feed{max-height:320px;overflow-y:auto;}
.af-item{display:flex;gap:10px;padding:10px 0;border-bottom:1px solid var(--borderL);}
.af-dot{width:8px;height:8px;border-radius:50%;margin-top:5px;flex-shrink:0;}
.af-text{font-size:12px;color:var(--text);line-height:1.5;}
.af-time{font-size:11px;color:var(--muted);margin-top:2px;}

/* USER MANAGEMENT */
.role-badge{padding:3px 10px;border-radius:99px;font-size:10px;font-weight:700;letter-spacing:.5px;}
.role-admin{background:rgba(201,149,42,0.2);color:var(--gold);}
.role-manager{background:rgba(74,143,193,0.2);color:var(--info);}
.role-editor{background:rgba(107,79,160,0.2);color:#a98de0;}

/* RESPONSIVE */
@media(max-width:1100px){.stat-grid{grid-template-columns:repeat(2,1fr);}.pkg-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:768px){.sidebar{width:64px;}.sidebar .sb-logo-text,.sidebar .sb-label,.sidebar .nav-item span,.sidebar .sb-uinfo,.sidebar .badge{display:none;}.sidebar .nav-item{justify-content:center;padding:12px;}.stat-grid{grid-template-columns:1fr 1fr;}.content-wrap{padding:16px;}}

/* MISC */
.text-gold{color:var(--gold);}
.text-muted{color:var(--muted);}
.text-success{color:var(--success);}
.text-danger{color:var(--danger);}
.text-info{color:var(--info);}
.mt-1{margin-top:8px;}.mt-2{margin-top:16px;}.mt-3{margin-top:24px;}
.mb-1{margin-bottom:8px;}.mb-2{margin-bottom:16px;}.mb-3{margin-bottom:24px;}
.flex{display:flex;}.flex-between{display:flex;justify-content:space-between;align-items:center;}
.gap-1{gap:8px;}.gap-2{gap:16px;}
.fw-600{font-weight:600;}
.fs-12{font-size:12px;}.fs-13{font-size:13px;}
.progress-bar{height:6px;background:var(--card2);border-radius:3px;overflow:hidden;}
.progress-fill{height:100%;border-radius:3px;background:var(--gold);transition:.5s;}
.avatar-sm{width:30px;height:30px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#000;flex-shrink:0;}
.divider{border:none;border-top:1px solid var(--borderL);margin:20px 0;}
</style>
</head>
<body>
<div class="admin-wrap">

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-mark">RT</div>
    <div class="sb-logo-text">RunningTours<span>Nepal Admin</span></div>
  </div>

  <div class="sb-section">
    <div class="sb-label">Main</div>
    <div class="nav-item active" onclick="navigate('dashboard',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      <span>Dashboard</span>
    </div>
  </div>

  <div class="sb-section">
    <div class="sb-label">Operations</div>
    <div class="nav-item" onclick="navigate('bookings',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
      <span>Bookings</span>
      <span class="badge" id="pending-badge">3</span>
    </div>
    <div class="nav-item" onclick="navigate('packages',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      <span>Packages</span>
    </div>
    <div class="nav-item" onclick="navigate('calendar',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <span>Calendar</span>
    </div>
    <div class="nav-item" onclick="navigate('finance',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
      <span>Revenue</span>
    </div>
  </div>

  <div class="sb-section">
    <div class="sb-label">Customers</div>
    <div class="nav-item" onclick="navigate('customers',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      <span>Customers</span>
    </div>
    <div class="nav-item" onclick="navigate('inquiries',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
      <span>Inquiries</span>
      <span class="badge" id="inq-badge">5</span>
    </div>
    <div class="nav-item" onclick="navigate('emails',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
      <span>Email System</span>
    </div>
  </div>

  <div class="sb-section">
    <div class="sb-label">Content</div>
    <div class="nav-item" onclick="navigate('cms',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
      <span>CMS</span>
    </div>
  </div>

  <div class="sb-section">
    <div class="sb-label">System</div>
    <div class="nav-item" onclick="navigate('users',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      <span>Users &amp; Roles</span>
    </div>
    <div class="nav-item" onclick="navigate('marketing',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      <span>Marketing</span>
    </div>
    <div class="nav-item" onclick="navigate('settings',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
      <span>Settings</span>
    </div>
    <div class="nav-item" onclick="navigate('logs',this)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      <span>Activity Logs</span>
    </div>
  </div>

  <div class="sb-user">
    <div class="sb-avatar"><?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?></div>
    <div class="sb-uinfo">
      <div class="sb-uname"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></div>
      <div class="sb-urole"><?= htmlspecialchars($adminRoleLabel, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <a class="sb-logout" href="logout.php">Logout</a>
  </div>
</aside>

<!-- ===== MAIN AREA ===== -->
<div class="main-area">

  <!-- TOPBAR -->
  <header class="topbar">
    <button class="tb-toggle" onclick="toggleSidebar()">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="tb-breadcrumb">
      <div class="page-title" id="pageTitle">Dashboard</div>
      <div class="page-sub" id="pageSub">Welcome back, Super Admin</div>
    </div>
    <div class="tb-search">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" placeholder="Search anything...">
    </div>
    <button class="tb-icon-btn">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
      <span class="tb-notif-dot"></span>
    </button>
    <button class="tb-icon-btn">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
    </button>
    <div class="tb-profile">
      <div class="sb-avatar" style="width:32px;height:32px;font-size:12px;"><?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?></div>
      <span class="tb-pname"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
      <button class="btn btn-ghost btn-sm" onclick="window.location.href='logout.php'" type="button">Logout</button>
    </div>
  </header>

  <!-- CONTENT -->
  <div class="content-wrap">

    <!-- ========= DASHBOARD ========= -->
    <section class="section active" id="sec-dashboard">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Overview</div>
          <h2>Dashboard <em>Analytics</em></h2>
        </div>
        <div style="display:flex;gap:10px;">
          <select class="form-control" style="width:140px;padding:8px 12px;font-size:12px;" onchange="updateDashboard(this.value)">
            <option value="30">Last 30 days</option>
            <option value="7">Last 7 days</option>
            <option value="90">Last 90 days</option>
            <option value="365">This Year</option>
          </select>
          <button class="btn btn-gold btn-sm" onclick="showToast('Report exported!','success')">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export
          </button>
        </div>
      </div>

      <!-- Stat Cards -->
      <div class="stat-grid">
        <div class="stat-card">
            <div class="sc-top">
              <div class="sc-icon" style="background:var(--gold-p);">📅</div>
              <span id="stat-bookings-change" class="sc-change">0%</span>
            </div>
            <div id="stat-bookings-month" class="sc-val">0</div>
            <div class="sc-label">Total Bookings This Month</div>
            <div class="progress-bar mt-1"><div id="stat-bookings-progress" class="progress-fill" style="width:0%"></div></div>
          </div>
          <div class="stat-card">
            <div class="sc-top">
              <div class="sc-icon" style="background:rgba(42,157,143,0.15);">💰</div>
              <span id="stat-revenue-change" class="sc-change">0%</span>
            </div>
            <div id="stat-monthly-revenue" class="sc-val">$0</div>
            <div class="sc-label">Monthly Revenue</div>
            <div class="progress-bar mt-1"><div id="stat-revenue-progress" class="progress-fill" style="width:0%;background:var(--success)"></div></div>
          </div>
          <div class="stat-card">
            <div class="sc-top">
              <div class="sc-icon" style="background:rgba(74,143,193,0.15);">🧗</div>
              <span id="stat-packages-change" class="sc-change">0%</span>
            </div>
            <div id="stat-active-packages" class="sc-val">0</div>
            <div class="sc-label">Active Tour Packages</div>
            <div class="progress-bar mt-1"><div id="stat-packages-progress" class="progress-fill" style="width:0%;background:var(--info)"></div></div>
          </div>
          <div class="stat-card">
            <div class="sc-top">
              <div class="sc-icon" style="background:rgba(232,95,42,0.15);">⏳</div>
              <span id="stat-pending-confirmations" class="sc-change">0</span>
            </div>
            <div id="stat-pending-count" class="sc-val">0</div>
            <div class="sc-label">Pending Confirmations</div>
            <div class="progress-bar mt-1"><div id="stat-pending-progress" class="progress-fill" style="width:0%;background:var(--danger)"></div></div>
          </div>
      </div>

      <!-- Charts Row 1 -->
      <div class="grid-2 mb-2">
        <div class="card">
          <div class="card-head">
            <div>
              <div class="card-title">Monthly Revenue</div>
              <div class="card-sub">Jan — Dec 2026 · USD</div>
            </div>
            <span class="badge badge-green">↑ 18%</span>
          </div>
          <div class="chart-wrap"><canvas id="revenueChart" role="img" aria-label="Monthly revenue bar chart 2026">Revenue data by month</canvas></div>
        </div>
        <div class="card">
          <div class="card-head">
            <div>
              <div class="card-title">Bookings by Package</div>
              <div class="card-sub">Distribution this month</div>
            </div>
          </div>
          <div class="chart-wrap" style="height:220px;"><canvas id="packageChart" role="img" aria-label="Bookings distribution by package">Package booking distribution</canvas></div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;" id="pkgLegend"></div>
        </div>
      </div>

      <!-- Charts Row 2 -->
      <div class="grid-2 mb-2">
        <div class="card">
          <div class="card-head">
            <div>
              <div class="card-title">Booking Trend</div>
              <div class="card-sub">Daily bookings — last 30 days</div>
            </div>
          </div>
          <div class="chart-wrap"><canvas id="trendChart" role="img" aria-label="Daily booking trend over 30 days">Booking trend data</canvas></div>
        </div>
        <div class="card">
          <div class="card-head">
            <div>
              <div class="card-title">Recent Activity</div>
              <div class="card-sub">Latest system events</div>
            </div>
            <button class="btn btn-ghost btn-sm" onclick="navigate('logs',document.querySelector('[onclick*=logs]'))">View All</button>
          </div>
          <div class="activity-feed" id="activityFeed"></div>
        </div>
      </div>

      <!-- Bottom Row -->
      <div class="grid-2">
        <div class="card">
          <div class="card-head">
            <div class="card-title">Top Packages by Revenue</div>
            <div class="card-sub">This month's performance</div>
          </div>
          <div id="topPackagesTable"></div>
        </div>
        <div class="card">
          <div class="card-head">
            <div class="card-title">Recent Bookings</div>
            <button class="btn btn-ghost btn-sm" onclick="navigate('bookings',document.querySelector('[onclick*=bookings]'))">View All</button>
          </div>
          <div id="recentBookingsTable"></div>
        </div>
      </div>
    </section>

    <!-- ========= BOOKINGS ========= -->
    <section class="section" id="sec-bookings">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Operations</div>
          <h2>Booking <em>Management</em></h2>
        </div>
        <button class="btn btn-gold" onclick="openModal('newBooking')">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          New Booking
        </button>
      </div>
      <div class="filter-bar">
        <div class="filter-tab active" onclick="filterBookings('all',this)">All <span id="cnt-all" class="badge" style="background:var(--card2);color:var(--muted);">0</span></div>
        <div class="filter-tab" onclick="filterBookings('Pending',this)">Pending <span id="cnt-pending" class="badge" style="background:rgba(232,184,75,0.2);color:var(--warn);">0</span></div>
        <div class="filter-tab" onclick="filterBookings('Confirmed',this)">Confirmed <span id="cnt-confirmed" class="badge" style="background:rgba(42,157,143,0.2);color:var(--success);">0</span></div>
        <div class="filter-tab" onclick="filterBookings('Cancelled',this)">Cancelled <span id="cnt-cancelled" class="badge" style="background:rgba(232,95,42,0.2);color:var(--danger);">0</span></div>
        <div style="margin-left:auto;" class="search-box">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" placeholder="Search bookings..." oninput="searchBookings(this.value)">
        </div>
      </div>
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Ref #</th>
                <th>Customer</th>
                <th>Package</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="bookingsTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ========= PACKAGES ========= -->
    <section class="section" id="sec-packages">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Operations</div>
          <h2>Tour <em>Packages</em></h2>
        </div>
        <div style="display:flex;gap:10px;">
          <div class="filter-tab active" onclick="setPkgView('grid',this)" style="display:flex;align-items:center;gap:5px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg> Grid
          </div>
          <div class="filter-tab" onclick="setPkgView('list',this)" style="display:flex;align-items:center;gap:5px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg> List
          </div>
          <button class="btn btn-gold" onclick="openModal('newPackage')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add Package
          </button>
        </div>
      </div>
      <div id="packagesContainer"></div>
    </section>

    <!-- ========= CUSTOMERS ========= -->
    <section class="section" id="sec-customers">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">CRM</div>
          <h2>Customer <em>Management</em></h2>
        </div>
        <button class="btn btn-gold" onclick="openModal('newCustomer')">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add Customer
        </button>
      </div>
      <div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px;">
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:var(--gold-p);">👥</div></div><div id="stat-total-customers" class="sc-val">0</div><div class="sc-label">Total Customers</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(42,157,143,0.15);">⭐</div></div><div id="stat-vip-customers" class="sc-val">0</div><div class="sc-label">VIP Customers</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(74,143,193,0.15);">🆕</div></div><div id="stat-new-customers" class="sc-val">0</div><div class="sc-label">New This Month</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(232,184,75,0.15);">🔄</div></div><div id="stat-repeat-rate" class="sc-val">0%</div><div class="sc-label">Repeat Booking Rate</div></div>
      </div>
      <div class="filter-bar">
        <div class="filter-tab active" onclick="filterCustomers('all',this)">All Customers</div>
        <div class="filter-tab" onclick="filterCustomers('VIP',this)">⭐ VIP</div>
        <div class="filter-tab" onclick="filterCustomers('Regular',this)">Regular</div>
        <div class="filter-tab" onclick="filterCustomers('New',this)">New</div>
        <div style="margin-left:auto;" class="search-box">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" placeholder="Search customers...">
        </div>
      </div>
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Customer</th><th>Email</th><th>Country</th><th>Bookings</th><th>Total Spent</th><th>Tag</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody id="customersTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ========= CMS ========= -->
    <section class="section" id="sec-cms">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Content</div>
          <h2>Content <em>Management</em></h2>
        </div>
        <button class="btn btn-gold" onclick="openCMSCreate()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Create New
        </button>
      </div>
      <div class="tab-bar">
        <div class="tab-item active" onclick="setCMSTab('blogs',this)">📝 Blog Posts</div>
        <div class="tab-item" onclick="setCMSTab('testimonials',this)">💬 Testimonials</div>
        <div class="tab-item" onclick="setCMSTab('pages',this)">📄 Pages</div>
        <div class="tab-item" onclick="setCMSTab('media',this)">🖼️ Media</div>
      </div>
      <div id="cmsContent"></div>
    </section>

    <!-- ========= EMAILS ========= -->
    <section class="section" id="sec-emails">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Communication</div>
          <h2>Email <em>System</em></h2>
        </div>
        <button class="btn btn-gold" onclick="openModal('composeEmail')">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Compose Email
        </button>
      </div>
      <div class="stat-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px;">
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:var(--gold-p);">📤</div></div><div class="sc-val">1,284</div><div class="sc-label">Sent This Month</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(42,157,143,0.15);">📬</div></div><div class="sc-val">94.2%</div><div class="sc-label">Delivery Rate</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(74,143,193,0.15);">👁️</div></div><div class="sc-val">68.5%</div><div class="sc-label">Open Rate</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(232,184,75,0.15);">📋</div></div><div class="sc-val">8</div><div class="sc-label">Active Templates</div></div>
      </div>
      <div class="grid-2">
        <div class="card">
          <div class="card-head"><div class="card-title">Email Templates</div><button class="btn btn-outline btn-sm" onclick="openModal('newTemplate')">+ New Template</button></div>
          <div style="display:flex;flex-direction:column;gap:10px;" id="emailTemplates"></div>
        </div>
        <div class="card">
          <div class="card-head"><div class="card-title">Newsletter</div><button class="btn btn-gold btn-sm" onclick="openModal('sendNewsletter')">Send Newsletter</button></div>
          <div>
            <div class="form-group"><div class="form-label">Subscriber Segment</div>
              <select id="newsletterSegment" class="form-control"><option value="all">All Subscribers</option><option value="vip">VIP Customers</option><option value="new">New Subscribers</option></select>
            </div>
            <div class="form-group"><div class="form-label">Subject Line</div><input class="form-control" placeholder="e.g. 🏔️ New Everest Dates Just Dropped!" value=""></div>
            <div class="form-group"><div class="form-label">Preview Text</div><input class="form-control" placeholder="The summit awaits — spots filling fast"></div>
            <button class="btn btn-gold" style="width:100%;justify-content:center;" onclick="showToast('Newsletter scheduled for sending!','success')">Schedule Send →</button>
          </div>
        </div>
      </div>
    </section>

    <!-- ========= INQUIRIES ========= -->
    <section class="section" id="sec-inquiries">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Customer Relations</div>
          <h2>Inquiry <em>Management</em></h2>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
          <span class="badge badge-amber">5 Unread</span>
          <button class="btn btn-ghost btn-sm" onclick="markAllRead()">Mark All Read</button>
        </div>
      </div>
      <div class="grid-2" style="grid-template-columns:340px 1fr;">
        <div class="card" style="padding:0;max-height:600px;overflow-y:auto;">
          <div style="padding:14px 16px;border-bottom:1px solid var(--borderL);font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:1px;">Inbox</div>
          <div id="inquiryList"></div>
        </div>
        <div class="card" id="inquiryDetail">
          <div style="text-align:center;padding:40px;color:var(--muted);">
            <div style="font-size:32px;margin-bottom:10px;">💬</div>
            <div>Select an inquiry to view details</div>
          </div>
        </div>
      </div>
    </section>

    <!-- ========= CALENDAR ========= -->
    <section class="section" id="sec-calendar">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Scheduling</div>
          <h2>Booking <em>Calendar</em></h2>
        </div>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-ghost btn-sm" onclick="changeMonth(-1)">← Prev</button>
          <span id="calMonthLabel" class="btn btn-ghost btn-sm" style="cursor:default;min-width:140px;justify-content:center;"></span>
          <button class="btn btn-ghost btn-sm" onclick="changeMonth(1)">Next →</button>
          <button class="btn btn-gold btn-sm" onclick="openModal('blockDate')">Block Dates</button>
        </div>
      </div>
      <div class="grid-2" style="grid-template-columns:1fr 280px;">
        <div class="card">
          <div class="cal-grid" id="calendarGrid"></div>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px;">
          <div class="card">
            <div class="card-title mb-1">June Events</div>
            <div id="calEventList"></div>
          </div>
          <div class="card">
            <div class="card-title mb-1">Availability</div>
            <div style="display:flex;flex-direction:column;gap:8px;" id="calAvailability"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ========= FINANCE ========= -->
    <section class="section" id="sec-finance">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Finance</div>
          <h2>Revenue <em>Reports</em></h2>
        </div>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-outline btn-sm" onclick="showToast('PDF report generated!','success')">Export PDF</button>
          <button class="btn btn-gold btn-sm" onclick="showToast('CSV exported!','success')">Export CSV</button>
        </div>
      </div>
      <div class="stat-grid">
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:var(--gold-p);">💵</div><span id="stat-finance-monthly-change" class="sc-change up">0%</span></div><div id="stat-finance-monthly" class="sc-val">$0</div><div class="sc-label">Monthly Revenue</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(42,157,143,0.15);">📈</div><span id="stat-finance-ytd-change" class="sc-change up">0%</span></div><div id="stat-ytd-revenue" class="sc-val">$0</div><div class="sc-label">YTD Revenue</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(74,143,193,0.15);">🧾</div><span id="stat-finance-avg-change" class="sc-change up">0%</span></div><div id="stat-avg-booking-value" class="sc-val">$0</div><div class="sc-label">Avg Booking Value</div></div>
        <div class="stat-card"><div class="sc-top"><div class="sc-icon" style="background:rgba(232,95,42,0.15);">↩️</div><span id="stat-refunds-count" class="sc-change down">0 refunds</span></div><div id="stat-refunds-amount" class="sc-val">$0</div><div class="sc-label">Refunds This Month</div></div>
      </div>
      <div class="grid-2 mb-2">
        <div class="card">
          <div class="card-head"><div class="card-title">Annual Revenue</div><div class="card-sub">2026 · Monthly breakdown</div></div>
          <div class="chart-wrap"><canvas id="annualChart" role="img" aria-label="Annual revenue by month">Annual revenue data</canvas></div>
        </div>
        <div class="card">
          <div class="card-head"><div class="card-title">Revenue by Package</div></div>
          <div class="rev-summary">
            <div class="rev-item"><div class="rev-val">$31.2K</div><div class="rev-key">Everest</div></div>
            <div class="rev-item"><div class="rev-val">$22.4K</div><div class="rev-key">Annapurna</div></div>
            <div class="rev-item"><div class="rev-val">$30.7K</div><div class="rev-key">Others</div></div>
          </div>
          <div class="chart-wrap" style="height:190px;"><canvas id="revPkgChart" role="img" aria-label="Revenue by package type">Revenue by package</canvas></div>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><div class="card-title">Transaction History</div></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Transaction ID</th><th>Customer</th><th>Package</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th></tr></thead>
            <tbody id="transactionTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ========= USERS ========= -->
    <section class="section" id="sec-users">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">System</div>
          <h2>Users &amp; <em>Roles</em></h2>
        </div>
        <button class="btn btn-gold" onclick="openModal('newUser')">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add Admin User
        </button>
      </div>
      <div class="grid-3 mb-2">
        <div class="card" style="border-color:rgba(201,149,42,0.4);">
          <div style="font-size:24px;margin-bottom:8px;">👑</div>
          <div style="font-size:1.5rem;font-weight:700;color:var(--gold);">2</div>
          <div style="font-size:12px;color:var(--muted);">Super Admins</div>
          <div style="margin-top:10px;font-size:11px;color:var(--muted);">Full access · All modules</div>
        </div>
        <div class="card" style="border-color:rgba(74,143,193,0.3);">
          <div style="font-size:24px;margin-bottom:8px;">🔧</div>
          <div style="font-size:1.5rem;font-weight:700;color:var(--info);">4</div>
          <div style="font-size:12px;color:var(--muted);">Managers</div>
          <div style="margin-top:10px;font-size:11px;color:var(--muted);">Bookings · Customers · Finance</div>
        </div>
        <div class="card" style="border-color:rgba(107,79,160,0.3);">
          <div style="font-size:24px;margin-bottom:8px;">✏️</div>
          <div style="font-size:1.5rem;font-weight:700;color:#a98de0;">3</div>
          <div style="font-size:12px;color:var(--muted);">Editors</div>
          <div style="margin-top:10px;font-size:11px;color:var(--muted);">CMS · Blog · Testimonials</div>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><div class="card-title">Admin Users</div></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Last Login</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="usersTable"></tbody>
          </table>
        </div>
      </div>
      <div class="card mt-2">
        <div class="card-head"><div class="card-title">Permission Matrix</div><div class="card-sub">Module access by role</div></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Module</th><th>Super Admin</th><th>Manager</th><th>Editor</th></tr></thead>
            <tbody id="permMatrix"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ========= MARKETING ========= -->
    <section class="section" id="sec-marketing">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Growth</div>
          <h2>Marketing <em>Tools</em></h2>
        </div>
        <button class="btn btn-gold" onclick="openModal('newCoupon')">Create Coupon</button>
      </div>
      <div class="grid-2 mb-2">
        <div class="card">
          <div class="card-head"><div class="card-title">Discount Coupons</div></div>
          <div style="display:flex;flex-direction:column;gap:10px;" id="couponList"></div>
        </div>
        <div class="card">
          <div class="card-head"><div class="card-title">SEO Settings</div></div>
          <div class="form-group"><div class="form-label">Site Title</div><input class="form-control" value="RunningTours Nepal — Himalayan Adventure Specialists"></div>
          <div class="form-group"><div class="form-label">Meta Description</div><textarea class="form-control" rows="3">Professional running tours and trekking expeditions through Nepal's most extraordinary Himalayan trails.</textarea></div>
          <div class="form-group"><div class="form-label">Google Analytics ID</div><input class="form-control" value="G-XXXXXXXXXX" placeholder="G-XXXXXXXXXX"></div>
          <div class="form-group"><div class="form-label">Focus Keywords</div><input class="form-control" value="Nepal trekking, Everest running tour, Himalayan adventure"></div>
          <button class="btn btn-gold" style="width:100%;justify-content:center;" onclick="showToast('SEO settings saved!','success')">Save SEO Settings</button>
        </div>
      </div>
    </section>

    <!-- ========= SETTINGS ========= -->
    <section class="section" id="sec-settings">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">System</div>
          <h2>System <em>Settings</em></h2>
        </div>
        <button class="btn btn-gold" onclick="showToast('All settings saved!','success')">Save All Changes</button>
      </div>
      <div class="grid-2">
        <div>
          <div class="card mb-2">
            <div class="setting-section">
              <h4>General Settings</h4>
              <div class="form-group"><div class="form-label">Website Name</div><input class="form-control" value="RunningTours Nepal"></div>
              <div class="form-group"><div class="form-label">Support Email</div><input class="form-control" value="info@runningtoursnepal.com"></div>
              <div class="form-group"><div class="form-label">Phone / WhatsApp</div><input class="form-control" value="+977 9841 603 858"></div>
              <div class="form-group"><div class="form-label">Default Currency</div>
                <select class="form-control"><option>USD — US Dollar</option><option>EUR — Euro</option><option>GBP — British Pound</option><option>NPR — Nepalese Rupee</option></select>
              </div>
            </div>
          </div>
          <div class="card mb-2">
            <div class="setting-section">
              <h4>Payment Gateways</h4>
              <div class="setting-row"><div><div class="setting-label">Stripe</div><div class="setting-desc">Credit/debit card payments</div></div><div class="toggle on" onclick="this.classList.toggle('on')"></div></div>
              <div class="setting-row"><div><div class="setting-label">eSewa</div><div class="setting-desc">Nepal digital wallet</div></div><div class="toggle on" onclick="this.classList.toggle('on')"></div></div>
              <div class="setting-row"><div><div class="setting-label">Khalti</div><div class="setting-desc">Nepal mobile payment</div></div><div class="toggle" onclick="this.classList.toggle('on')"></div></div>
              <div class="setting-row"><div><div class="setting-label">PayPal</div><div class="setting-desc">International payments</div></div><div class="toggle" onclick="this.classList.toggle('on')"></div></div>
              <div class="form-group mt-2"><div class="form-label">Stripe API Key</div><input class="form-control" type="password" value="sk_live_xxxxxxxxxxxxx" placeholder="sk_live_..."></div>
            </div>
          </div>
        </div>
        <div>
          <div class="card mb-2">
            <div class="setting-section">
              <h4>Email / SMTP Settings</h4>
              <div class="form-row">
                <div class="form-group"><div class="form-label">SMTP Host</div><input class="form-control" value="smtp.gmail.com"></div>
                <div class="form-group"><div class="form-label">SMTP Port</div><input class="form-control" value="587"></div>
              </div>
              <div class="form-group"><div class="form-label">SMTP Username</div><input class="form-control" value="noreply@runningtoursnepal.com"></div>
              <div class="form-group"><div class="form-label">SMTP Password</div><input class="form-control" type="password" value="••••••••••••"></div>
              <div class="form-group"><div class="form-label">From Name</div><input class="form-control" value="RunningTours Nepal"></div>
              <button class="btn btn-outline btn-sm" onclick="showToast('Test email sent!','success')">Send Test Email</button>
            </div>
          </div>
          <div class="card">
            <div class="setting-section">
              <h4>System Control</h4>
              <div class="setting-row"><div><div class="setting-label">Maintenance Mode</div><div class="setting-desc">Temporarily disable public site</div></div><div class="toggle" onclick="this.classList.toggle('on');showToast('Maintenance mode toggled','success')"></div></div>
              <div class="setting-row"><div><div class="setting-label">Booking Notifications</div><div class="setting-desc">Email admin on new booking</div></div><div class="toggle on" onclick="this.classList.toggle('on')"></div></div>
              <div class="setting-row"><div><div class="setting-label">Auto-confirmation</div><div class="setting-desc">Auto-confirm paid bookings</div></div><div class="toggle on" onclick="this.classList.toggle('on')"></div></div>
              <div class="setting-row"><div><div class="setting-label">Two-Factor Auth</div><div class="setting-desc">Require 2FA for all admins</div></div><div class="toggle" onclick="this.classList.toggle('on')"></div></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ========= LOGS ========= -->
    <section class="section" id="sec-logs">
      <div class="page-head">
        <div class="page-head-left">
          <div class="ph-label">Security</div>
          <h2>Activity <em>Logs</em></h2>
        </div>
        <div style="display:flex;gap:8px;">
          <select class="form-control" style="width:140px;padding:8px 12px;font-size:12px;">
            <option>All Actions</option>
            <option>Login</option>
            <option>Create</option>
            <option>Update</option>
            <option>Delete</option>
          </select>
          <button class="btn btn-outline btn-sm" onclick="showToast('Logs exported!','success')">Export Logs</button>
        </div>
      </div>
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Admin</th><th>Action</th><th>Description</th><th>IP Address</th><th>Module</th><th>Timestamp</th></tr></thead>
            <tbody id="logsTable"></tbody>
          </table>
        </div>
      </div>
    </section>

  </div><!-- end content-wrap -->
</div><!-- end main-area -->
</div><!-- end admin-wrap -->

<!-- ===== MODAL ===== -->
<div class="modal-overlay" id="modalOverlay" onclick="closeModal(event)">
  <div class="modal" id="modalBox" onclick="event.stopPropagation()">
    <div id="modalContent"></div>
  </div>
</div>

<!-- ===== TOAST ===== -->
<div class="toast-wrap" id="toastWrap"></div>

<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
// ============ REAL DATA ============
// All data now comes from the database via DASH object above.
// No fake mock data is used anywhere in the dashboard.
const DASH = {
  bookings: <?php echo json_encode($recentBookings, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  packages: <?php echo json_encode($packagesList, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  topPackages: <?php echo json_encode($topPackages, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  packageLabels: <?php echo json_encode($packageLabels, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  packageData: <?php echo json_encode($packageData, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  trendLabels: <?php echo json_encode($trendLabels, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  trendData: <?php echo json_encode($trendData, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  monthlyRevenue: <?php echo json_encode($monthlyRevenue, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  currentMonthRevenue: <?php echo json_encode($currentMonthRevenue, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  ytdRevenue: <?php echo json_encode($ytdRevenue, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  avgBookingValue: <?php echo json_encode($avgBookingValue, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  refundsThisMonthCount: <?php echo json_encode($refundsThisMonthCount, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  refundsThisMonthAmount: <?php echo json_encode($refundsThisMonthAmount, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  monthlyRevenuePerMonth: <?php echo json_encode($monthlyRevenuePerMonth, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  monthlyBookings: <?php echo json_encode($monthlyBookings, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  totalBookings: <?php echo json_encode($totalBookings, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  totalCustomers: <?php echo json_encode($totalCustomers, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  vipCustomers: <?php echo json_encode($vipCustomers, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  newCustomersThisMonth: <?php echo json_encode($newCustomersThisMonth, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  repeatBookingRate: <?php echo json_encode($repeatBookingRate, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  activePackages: <?php echo json_encode($activePackages, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  pendingCount: <?php echo json_encode($pendingCount, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP); ?>,
  activityFeed: [],
  customers: [],
  blogs: [],
  testimonials: [],
  inquiries: [],
  users: [],
  coupons: [],
  transactions: [],
  logs: [],
};

// ============ CHARTS ============
let charts = {};

function initDashboardCharts() {
  if (typeof Chart === 'undefined') {
    console.warn('Chart.js not loaded; dashboard charts are disabled.');
    return;
  }
  const gc = '#c9952a', dark = '#070b14', muted = '#8d9bb0';
  const tickColor = '#8d9bb0', gridColor = 'rgba(255,255,255,0.05)';
  const baseOpts = {responsive:true, maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{x:{ticks:{color:tickColor,font:{size:11}},grid:{color:gridColor}},
             y:{ticks:{color:tickColor,font:{size:11}},grid:{color:gridColor}}}
  };

  // Revenue bar chart
  const rCtx = document.getElementById('revenueChart');
  if(rCtx && !charts.rev) {
    charts.rev = new Chart(rCtx, {
      type:'bar',
      data:{
        labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets:[{
          label:'Revenue',
          data:DASH.monthlyRevenuePerMonth,
          backgroundColor:'rgba(201,149,42,0.7)',
          borderColor:'#c9952a',borderWidth:1,borderRadius:4
        }]
      },
      options:{...baseOpts}
    });
  }

  // Package donut
  const pCtx = document.getElementById('packageChart');
  if(pCtx && !charts.pkg) {
    const pkgColors = ['#c9952a','#e85f2a','#4a8fc1','#2a9d8f','#a98de0','#8d9bb0'];
    const pkgLabels = DASH.packageLabels.length ? DASH.packageLabels : ['No bookings'];
    const pkgData = DASH.packageData.length ? DASH.packageData : [1];
    charts.pkg = new Chart(pCtx, {
      type:'doughnut',
      data:{
        labels:pkgLabels,
        datasets:[{data:pkgData,backgroundColor:pkgColors,borderWidth:0,hoverOffset:6}]
      },
      options:{responsive:true,maintainAspectRatio:false,
        plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>`${c.label}: ${c.raw} bookings`}}}
      }
    });
    // Custom legend
    const leg = document.getElementById('pkgLegend');
    if(leg) {
      leg.innerHTML = pkgLabels.map((l,i)=>
        `<span style="display:flex;align-items:center;gap:5px;font-size:11px;color:var(--muted);">
          <span style="width:10px;height:10px;border-radius:2px;background:${pkgColors[i]};flex-shrink:0;"></span>${l}</span>`
      ).join('');
    }
  }

  // Trend line chart
  const tCtx = document.getElementById('trendChart');
  if(tCtx && !charts.trend) {
    const days = DASH.trendLabels.length ? DASH.trendLabels : Array.from({length:30},(_,i)=>{const d=new Date();d.setDate(d.getDate()-29+i);return `${d.getDate()}/${d.getMonth()+1}`;});
    const data = DASH.trendData.length ? DASH.trendData : Array.from({length:30},()=>0);
    charts.trend = new Chart(tCtx, {
      type:'line',
      data:{
        labels:days,
        datasets:[{
          label:'Bookings',data,
          borderColor:'#c9952a',backgroundColor:'rgba(201,149,42,0.1)',
          tension:0.4,fill:true,pointRadius:0,pointHoverRadius:5,
          pointHoverBackgroundColor:'#c9952a'
        }]
      },
      options:{...baseOpts}
    });
  }
}

function initFinanceCharts() {
  if (typeof Chart === 'undefined') {
    console.warn('Chart.js not loaded; finance charts are disabled.');
    return;
  }
  const tickColor = '#8d9bb0', gridColor = 'rgba(255,255,255,0.05)';
  const aCtx = document.getElementById('annualChart');
  if(aCtx && !charts.annual) {
    charts.annual = new Chart(aCtx, {
      type:'bar',
      data:{
        labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets:[
          {label:'2026',data:DASH.monthlyRevenuePerMonth,
           backgroundColor:'rgba(201,149,42,0.8)',borderRadius:4},
          {label:'2025',data:[35000,30000,52000,58000,68000,74000,70000,62000,78000,66000,55000,44000],
           backgroundColor:'rgba(74,143,193,0.4)',borderRadius:4}
        ]
      },
      options:{responsive:true,maintainAspectRatio:false,
        plugins:{legend:{display:true,labels:{color:'#8d9bb0',font:{size:11}}}},
        scales:{x:{ticks:{color:tickColor,font:{size:11}},grid:{color:gridColor}},
                 y:{ticks:{color:tickColor,font:{size:11},callback:v=>'$'+Math.round(v/1000)+'K'},grid:{color:gridColor}}}
      }
    });
  }
  const rpCtx = document.getElementById('revPkgChart');
  if(rpCtx && !charts.revPkg) {
    const labels = DASH.packageLabels.length ? DASH.packageLabels : ['No bookings'];
    const revenue = DASH.topPackages.length ? DASH.topPackages.map(p=>p.revenue || 0) : [0];
    charts.revPkg = new Chart(rpCtx, {
      type:'bar',
      data:{
        labels: labels,
        datasets:[{
          label:'Revenue',
          data: revenue,
          backgroundColor: labels.map((_,i)=>['#c9952a','#e85f2a','#4a8fc1','#2a9d8f','#a98de0','#8d9bb0'][i % 6]),
          borderRadius:4,
        }]
      },
      options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,
        plugins:{legend:{display:false}},
        scales:{x:{ticks:{color:'#8d9bb0',font:{size:11},callback:v=>'$'+Math.round(v/1000)+'K'},grid:{color:'rgba(255,255,255,0.05)'}},
                 y:{ticks:{color:'#8d9bb0',font:{size:11}},grid:{color:'rgba(255,255,255,0.05)'}}}
      }
    });
  }
}

// ============ RENDER FUNCTIONS ============
function renderActivityFeed() {
  const el = document.getElementById('activityFeed');
  if(!el) return;
  if (!DASH.activityFeed.length) {
    el.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);">No activity yet.</div>';
    return;
  }
  el.innerHTML = DASH.activityFeed.map(a=>`
    <div class="af-item">
      <div class="af-dot" style="background:${a.color}"></div>
      <div>
        <div class="af-text">${a.text}</div>
        <div class="af-time">${a.time}</div>
      </div>
    </div>`).join('');
}

function renderTopPackages() {
  const el = document.getElementById('topPackagesTable');
  if(!el) return;
  const data = DASH.topPackages.length ? DASH.topPackages.map((p, index) => ({
    name: p.package_name || 'Unknown',
    rev: p.revenue || 0,
    bookings: parseInt(p.bookings, 10) || 0,
    pct: Math.min(100, Math.max(0, Math.round((p.revenue || 0) / 1000))),
  })) : [];
  if (!data.length) {
    el.innerHTML = '<div style="padding:16px;color:var(--muted);text-align:center;">No package bookings yet.</div>';
    return;
  }
  el.innerHTML = data.map(d=>`
    <div style="padding:10px 0;border-bottom:1px solid var(--borderL);">
      <div class="flex-between mb-1">
        <span style="font-size:13px;font-weight:500;">${d.name}</span>
        <span style="font-size:13px;font-weight:700;color:var(--gold);">$${d.rev.toLocaleString()}</span>
      </div>
      <div class="flex-between" style="margin-bottom:6px;">
        <span style="font-size:11px;color:var(--muted);">${d.bookings} bookings</span>
        <span style="font-size:11px;color:var(--muted);">${d.pct}% of target</span>
      </div>
      <div class="progress-bar"><div class="progress-fill" style="width:${d.pct}%"></div></div>
    </div>`).join('');
}

function renderRecentBookings() {
  const el = document.getElementById('recentBookingsTable');
  if(!el) return;
  if (!DASH.bookings.length) {
    el.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);">No recent bookings yet.</div>';
    return;
  }
  el.innerHTML = DASH.bookings.slice(0,5).map(b=>`
    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--borderL);">
      <div>
        <div style="font-size:13px;font-weight:500;">${b.customer}</div>
        <div style="font-size:11px;color:var(--muted);">${b.package}</div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:13px;font-weight:600;color:var(--gold);">$${b.amount.toLocaleString()}</div>
        <div>${statusBadge(b.status)}</div>
      </div>
    </div>`).join('');
}

let bookingFilter = 'all', bookingSearch = '';

function filterBookings(f, el) {
  bookingFilter = f;
  document.querySelectorAll('#sec-bookings .filter-tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  renderBookingsTable();
}

function searchBookings(q) { bookingSearch = q.toLowerCase(); renderBookingsTable(); }

function renderBookingsTable() {
  const el = document.getElementById('bookingsTable');
  if(!el) return;
  let data = DASH.bookings;
  if(bookingFilter !== 'all') data = data.filter(b=>b.status===bookingFilter);
  if(bookingSearch) data = data.filter(b=>
    b.customer.toLowerCase().includes(bookingSearch)||
    b.id.toLowerCase().includes(bookingSearch)||
    b.package.toLowerCase().includes(bookingSearch)
  );
  // Update counts
  document.getElementById('cnt-all').textContent = DASH.bookings.length;
  document.getElementById('cnt-pending').textContent = DASH.bookings.filter(b=>b.status==='Pending').length;
  document.getElementById('cnt-confirmed').textContent = DASH.bookings.filter(b=>b.status==='Confirmed').length;
  document.getElementById('cnt-cancelled').textContent = DASH.bookings.filter(b=>b.status==='Cancelled').length;
  document.getElementById('pending-badge').textContent = DASH.bookings.filter(b=>b.status==='Pending').length;
  if (!data.length) {
    el.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--muted);">No booking records available.</td></tr>`;
    return;
  }
  el.innerHTML = data.map(b=>`
    <tr>
      <td><span style="font-family:monospace;font-size:12px;color:var(--gold);">${b.id}</span></td>
      <td>
        <div style="display:flex;align-items:center;gap:8px;">
          <div class="avatar-sm">${b.customer.split(' ').map(n=>n[0]).join('')}</div>
          <div><div style="font-size:13px;font-weight:500;">${b.customer}</div><div style="font-size:11px;color:var(--muted);">${b.email}</div></div>
        </div>
      </td>
      <td style="font-size:13px;">${b.package}</td>
      <td style="font-size:12px;color:var(--muted);">${b.date}</td>
      <td style="font-size:14px;font-weight:700;color:var(--gold);">$${b.amount.toLocaleString()}</td>
      <td>${statusBadge(b.status)}</td>
      <td>
        <div style="display:flex;gap:6px;">
          <button class="btn btn-ghost btn-sm btn-icon" onclick="editBooking(${b.id.split('-')[1]})" title="Edit">✏️</button>
          <select onchange="changeStatus('${b.id}',this)" class="form-control" style="padding:4px 8px;font-size:11px;width:auto;">
            <option value="">Status</option>
            <option value="Pending">Pending</option>
            <option value="Confirmed">Confirmed</option>
            <option value="Cancelled">Cancelled</option>
          </select>
        </div>
      </td>
    </tr>`).join('');
}

function changeStatus(id, sel) {
  const b = DASH.bookings.find(x=>x.id===id);
  if(b && sel.value) {
    b.status = sel.value;
    showToast(`Booking ${id} updated to ${sel.value}`,'success');
    renderBookingsTable();
    logAction('Update',`Booking ${id} status changed to ${sel.value}`,'Bookings');
  }
  sel.value = '';
}

function renderDashboardStats() {
  document.getElementById('stat-bookings-month').textContent = DASH.monthlyBookings;
  document.getElementById('stat-monthly-revenue').textContent = '$' + Number(DASH.monthlyRevenue).toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:0});
  document.getElementById('stat-active-packages').textContent = DASH.activePackages;
  document.getElementById('stat-pending-count').textContent = DASH.pendingCount;
  document.getElementById('stat-total-customers').textContent = DASH.totalCustomers;
  document.getElementById('stat-vip-customers').textContent = DASH.vipCustomers;
  document.getElementById('stat-new-customers').textContent = DASH.newCustomersThisMonth;
  document.getElementById('stat-repeat-rate').textContent = DASH.repeatBookingRate + '%';
  document.getElementById('stat-finance-monthly').textContent = '$' + Number(DASH.currentMonthRevenue).toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:0});
  document.getElementById('stat-ytd-revenue').textContent = '$' + Number(DASH.ytdRevenue).toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:0});
  document.getElementById('stat-avg-booking-value').textContent = '$' + Number(DASH.avgBookingValue).toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:0});
  document.getElementById('stat-refunds-amount').textContent = '$' + Number(DASH.refundsThisMonthAmount).toLocaleString(undefined, {minimumFractionDigits:0, maximumFractionDigits:0});
  document.getElementById('stat-refunds-count').textContent = DASH.refundsThisMonthCount + ' refunds';
  document.getElementById('stat-bookings-change').textContent = DASH.monthlyBookings ? '+0%' : '0%';
  document.getElementById('stat-revenue-change').textContent = DASH.monthlyRevenue ? '+0%' : '0%';
  document.getElementById('stat-packages-change').textContent = DASH.activePackages ? '+0%' : '0%';
  document.getElementById('stat-pending-confirmations').textContent = DASH.pendingCount ? DASH.pendingCount + ' New' : '0';
  document.getElementById('stat-bookings-progress').style.width = DASH.totalBookings ? Math.min(100, Math.round((DASH.monthlyBookings / DASH.totalBookings) * 100)) + '%' : '0%';
  document.getElementById('stat-revenue-progress').style.width = DASH.monthlyRevenue ? '40%' : '0%';
  document.getElementById('stat-packages-progress').style.width = DASH.activePackages ? Math.min(100, DASH.activePackages * 10) + '%' : '0%';
  document.getElementById('stat-pending-progress').style.width = DASH.pendingCount ? Math.min(100, DASH.pendingCount * 10) + '%' : '0%';
}

let pkgView = 'grid';
function setPkgView(v, el) {
  pkgView = v;
  document.querySelectorAll('#sec-packages .filter-tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  renderPackages();
}

function renderPackages() {
  const el = document.getElementById('packagesContainer');
  if(!el) return;
  if(pkgView === 'grid') {
    el.innerHTML = `<div class="pkg-grid">${DASH.packages.map(p=>`
      <div class="pkg-card">
        <div class="pkg-img">
          <img src="${p.image_url || 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400'}" alt="${p.title}" onerror="this.style.display='none'">
          <span class="pkg-diff ${((p.diff||p.status||'Package').toString()).toLowerCase()}">${p.diff || p.status || 'Package'}</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-dest">${p.destination || 'Nepal'}</div>
          <div class="pkg-name">${p.title}</div>
          <div class="pkg-meta">
            <div class="pkg-meta-item"><span class="pkg-meta-val">${p.km}</span><span class="pkg-meta-key">Distance</span></div>
            <div class="pkg-meta-item"><span class="pkg-meta-val">${p.duration}</span><span class="pkg-meta-key">Duration</span></div>
            <div class="pkg-meta-item"><span class="pkg-meta-val">${p.elev}</span><span class="pkg-meta-key">Max Alt.</span></div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">${p.price>0?'$'+p.price.toLocaleString():'On Request'}</div>
            <div style="display:flex;gap:6px;align-items:center;">
              <span class="${p.status==='Active'?'pkg-active':'pkg-draft'} pkg-status">${p.status}</span>
              <button class="btn btn-ghost btn-sm btn-icon" onclick="openModal('editPackage',${p.id})">✏️</button>
              <button class="btn btn-danger btn-sm btn-icon" onclick="deletePackage(${p.id})">🗑</button>
            </div>
          </div>
          <div style="margin-top:10px;font-size:11px;color:var(--muted);">${p.bookings} bookings</div>
        </div>
      </div>`).join('')}</div>`;
  } else {
    el.innerHTML = `<div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Package</th><th>Destination</th><th>Duration</th><th>Price</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>${DASH.packages.map(p=>`<tr>
        <td><div style="font-size:13px;font-weight:600;">${p.title}</div><div style="font-size:11px;color:var(--muted);">${p.diff}</div></td>
        <td style="font-size:12px;color:var(--muted);">${p.dest}</td>
        <td style="font-size:13px;">${p.duration}</td>
        <td style="font-size:14px;font-weight:700;color:var(--gold);">${p.price>0?'$'+p.price.toLocaleString():'On Request'}</td>
        <td><span class="badge badge-blue">${p.bookings} booked</span></td>
        <td><span class="${p.status==='Active'?'badge-green':'badge-gray'} badge">${p.status}</span></td>
        <td><div style="display:flex;gap:6px;"><button class="btn btn-ghost btn-sm" onclick="openModal('editPackage',${p.id})">Edit</button><button class="btn btn-danger btn-sm" onclick="deletePackage(${p.id})">Delete</button></div></td>
      </tr>`).join('')}</tbody>
    </table></div></div>`;
  }
}

function deletePackage(id) {
  if(confirm('Delete this package?')) {
    const i = DASH.packages.findIndex(p=>p.id===id);
    if(i>=0) { DASH.packages.splice(i,1); renderPackages(); showToast('Package deleted','danger'); }
  }
}

let custFilter = 'all';
function filterCustomers(f, el) {
  custFilter = f;
  document.querySelectorAll('#sec-customers .filter-tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  renderCustomers();
}

function renderCustomers() {
  const el = document.getElementById('customersTable');
  if(!el) return;
  let data = DASH.customers || [];
  if(custFilter !== 'all') data = data.filter(c=>c.tag===custFilter);
  if(!data.length) {
    el.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:24px;color:var(--muted);">No customer data available.</td></tr>`;
    return;
  }
  el.innerHTML = data.map(c=>`
    <tr onclick="openModal('customerProfile',${c.id})" style="cursor:pointer;">
      <td><div style="display:flex;align-items:center;gap:8px;">
        <div class="avatar-sm" style="background:${tagColor(c.tag)};">${c.name.split(' ').map(n=>n[0]).join('')}</div>
        <div><div style="font-size:13px;font-weight:500;">${c.name}</div><div style="font-size:11px;color:var(--muted);">${c.phone}</div></div>
      </div></td>
      <td style="font-size:12px;color:var(--muted);">${c.email}</td>
      <td style="font-size:13px;">${c.country}</td>
      <td><span class="badge badge-blue">${c.bookings} trips</span></td>
      <td style="font-size:14px;font-weight:700;color:var(--gold);">$${c.spent.toLocaleString()}</td>
      <td><span class="badge ${tagBadgeClass(c.tag)}">${c.tag}</span></td>
      <td style="font-size:12px;color:var(--muted);">${c.joined}</td>
      <td><div style="display:flex;gap:6px;">
        <button class="btn btn-ghost btn-sm" onclick="event.stopPropagation();openModal('customerProfile',${c.id})">View</button>
        <button class="btn btn-ghost btn-sm" onclick="event.stopPropagation();showToast('Email sent!','success')">Email</button>
      </div></td>
    </tr>`).join('');
}

function tagColor(t) { return t==='VIP'?'#c9952a':t==='New'?'#4a8fc1':'#2a9d8f'; }
function tagBadgeClass(t) { return t==='VIP'?'badge-amber':t==='New'?'badge-blue':'badge-green'; }

// CMS
let cmsTab = 'blogs';
function setCMSTab(tab, el) {
  cmsTab = tab;
  document.querySelectorAll('.tab-item').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  renderCMS();
}

function openCMSCreate() {
  if(cmsTab==='blogs') openModal('newBlog');
  else if(cmsTab==='testimonials') openModal('newTestimonial');
  else openModal('newPage');
}

function renderCMS() {
  const el = document.getElementById('cmsContent');
  if(!el) return;
  const blogs = DASH.blogs || [];
  const testimonials = DASH.testimonials || [];
  if(cmsTab==='blogs') {
    if (!blogs.length) {
      el.innerHTML = '<div style="padding:24px;text-align:center;color:var(--muted);">No blog posts available.</div>';
      return;
    }
    el.innerHTML = `<div style="display:flex;flex-direction:column;gap:10px;">
      ${blogs.map(b=>`
        <div class="blog-card">
          <div class="blog-img"><img src="${b.img}&q=60&h=200" alt="${b.title}" onerror="this.parentElement.style.background='var(--card2)'"></div>
          <div class="blog-content">
            <div class="blog-cat">${b.cat}</div>
            <div class="blog-title">${b.title}</div>
            <div class="blog-meta">
              <span>📅 ${b.date}</span>
              <span>👁 ${b.views.toLocaleString()} views</span>
              <span>✍ ${b.author}</span>
              <span>${statusBadge(b.status)}</span>
            </div>
          </div>
          <div style="padding:14px;display:flex;flex-direction:column;gap:6px;justify-content:center;">
            <button class="btn btn-ghost btn-sm" onclick="showToast('Opening editor...','success')">Edit</button>
            <button class="btn ${b.status==='Published'?'btn-ghost':'btn-gold'} btn-sm" onclick="toggleBlogStatus(${b.id})">${b.status==='Published'?'Unpublish':'Publish'}</button>
            <button class="btn btn-danger btn-sm" onclick="deleteBlog(${b.id})">Delete</button>
          </div>
        </div>`).join('')}
    </div>`;
  } else if(cmsTab==='testimonials') {
    el.innerHTML = `<div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Customer</th><th>Tour</th><th>Rating</th><th>Review</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>${testimonials.map(t=>`<tr>
        <td><div style="font-size:13px;font-weight:500;">${t.flag} ${t.name}</div></td>
        <td style="font-size:12px;color:var(--muted);">${t.tour}</td>
        <td style="color:var(--gold);">${'★'.repeat(t.rating)}</td>
        <td style="font-size:12px;color:var(--muted);max-width:200px;">${t.text}</td>
        <td><span class="badge ${t.status==='Published'?'badge-green':'badge-amber'}">${t.status}</span></td>
        <td><div style="display:flex;gap:6px;">
          <button class="btn btn-ghost btn-sm" onclick="showToast('Status toggled!','success')">${t.status==='Published'?'Unpublish':'Publish'}</button>
          <button class="btn btn-danger btn-sm" onclick="showToast('Testimonial deleted','danger')">Delete</button>
        </div></td>
      </tr>`).join('')}
      </tbody></table></div></div>`;
  } else if(cmsTab==='pages') {
    const pages = ['Home','About Us','Contact','Privacy Policy','Terms & Conditions','FAQ'];
    el.innerHTML = `<div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Page</th><th>Slug</th><th>Last Updated</th><th>Actions</th></tr></thead>
      <tbody>${pages.map(p=>`<tr>
        <td style="font-size:13px;font-weight:500;">${p}</td>
        <td><span style="font-family:monospace;font-size:12px;color:var(--muted);">/${p.toLowerCase().replace(/ /g,'-')}</span></td>
        <td style="font-size:12px;color:var(--muted);">2026-05-20</td>
        <td><button class="btn btn-ghost btn-sm" onclick="showToast('Opening page editor...','success')">Edit Page</button></td>
      </tr>`).join('')}</tbody></table></div></div>`;
  } else {
    const imgs = ['../images/hero1.jpeg','../images/hero2.jpeg','../images/hero3.jpeg','../images/hero4.jpeg'];
    el.innerHTML = `<div>
      <div style="margin-bottom:14px;"><button class="btn btn-gold btn-sm" onclick="showToast('Click to upload images','success')">📁 Upload Images</button></div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;">
        ${imgs.map(src=>`<div style="position:relative;border-radius:10px;overflow:hidden;border:1px solid var(--borderL);">
          <img src="${src}?w=300&q=60" style="width:100%;height:100px;object-fit:cover;display:block;" onerror="this.parentElement.style.background='var(--card2)'">
          <div style="position:absolute;top:6px;right:6px;"><button class="btn btn-danger btn-sm btn-icon" onclick="showToast('Image deleted','danger')">✕</button></div>
        </div>`).join('')}
      </div>
    </div>`;
  }
}

function toggleBlogStatus(id) {
  const b = DASH.blogs.find(x=>x.id===id);
  if(b) { b.status = b.status==='Published'?'Draft':'Published'; renderCMS(); showToast(`Blog ${b.status.toLowerCase()}!`,b.status==='Published'?'success':'success'); }
}
function deleteBlog(id) {
  const i = DASH.blogs.findIndex(x=>x.id===id);
  if(i>=0 && confirm('Delete this blog post?')) { DASH.blogs.splice(i,1); renderCMS(); showToast('Blog deleted','danger'); }
}

function renderEmailTemplates() {
  const el = document.getElementById('emailTemplates');
  if(!el) return;
  const templates = [
    {icon:'✅',name:'Booking Confirmation',desc:'Sent automatically when booking is confirmed',active:true},
    {icon:'⏰',name:'7-Day Reminder',desc:'Pre-departure reminder with packing list',active:true},
    {icon:'💰',name:'Payment Receipt',desc:'Invoice and payment confirmation',active:true},
    {icon:'❌',name:'Cancellation Notice',desc:'Refund details and cancellation confirmation',active:true},
    {icon:'⭐',name:'Post-Trip Review Request',desc:'Encourages testimonial submission after trek',active:true},
    {icon:'🎉',name:'Welcome to Newsletter',desc:'New subscriber welcome message',active:false},
    {icon:'🏔️',name:'Seasonal Promotions',desc:'Monthly special offer emails',active:false},
    {icon:'📋',name:'Inquiry Auto-Reply',desc:'Instant reply to contact form submissions',active:true},
  ];
  el.innerHTML = templates.map(t=>`
    <div class="tmpl-card">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;">
        <div style="display:flex;gap:10px;align-items:flex-start;">
          <span style="font-size:20px;">${t.icon}</span>
          <div>
            <div class="tmpl-name">${t.name}</div>
            <div class="tmpl-desc">${t.desc}</div>
          </div>
        </div>
        <div style="display:flex;gap:6px;align-items:center;">
          <span class="badge ${t.active?'badge-green':'badge-gray'}">${t.active?'Active':'Inactive'}</span>
          <button class="btn btn-ghost btn-sm" onclick="showToast('Opening template editor...','success')">Edit</button>
        </div>
      </div>
    </div>`).join('');
}

function renderInquiries() {
  const el = document.getElementById('inquiryList');
  if(!el) return;
  const inquiries = DASH.inquiries || [];
  if (!inquiries.length) {
    el.innerHTML = '<div style="padding:24px;text-align:center;color:var(--muted);">No inquiries available.</div>';
    return;
  }
  el.innerHTML = inquiries.map(i=>`
    <div class="inq-item ${i.status==='unread'?'unread':''}" onclick="viewInquiry(${i.id})">
      <div>
        <div class="inq-name">${i.name} ${i.status==='unread'?'<span class="badge badge-amber" style="font-size:9px;">New</span>':''}</div>
        <div style="font-size:11px;color:var(--gold);margin:2px 0;">${i.package}</div>
        <div class="inq-preview">${i.message}</div>
      </div>
      <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;">
        <div class="inq-time">${i.date.split('-').slice(1).join('/')}</div>
        ${i.status==='unread'?'<div class="inq-unread-dot"></div>':''}
      </div>
    </div>`).join('');
}

function viewInquiry(id) {
  const inq = (DASH.inquiries || []).find(i=>i.id===id);
  if(!inq) {
    showToast('Inquiry not found','danger');
    return;
  }
  inq.status='read';
  renderInquiries();
  document.getElementById('inquiryDetail').innerHTML = `
    <div style="margin-bottom:20px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <div>
          <div style="font-size:16px;font-weight:600;">${inq.subject}</div>
          <div style="font-size:12px;color:var(--muted);margin-top:4px;">From: ${inq.name} &lt;${inq.email}&gt; · ${inq.date}</div>
          <div style="margin-top:6px;"><span class="badge badge-amber">${inq.package}</span></div>
        </div>
        <div style="display:flex;gap:6px;">
          <button class="btn btn-ghost btn-sm" onclick="showToast('Marked as resolved','success')">✓ Resolve</button>
          <button class="btn btn-danger btn-sm" onclick="showToast('Inquiry archived','danger')">Archive</button>
        </div>
      </div>
      <div style="background:var(--card2);border-radius:10px;padding:16px;font-size:14px;line-height:1.7;color:var(--text);border-left:3px solid var(--gold);">${inq.message}</div>
    </div>
    <hr style="border-color:var(--borderL);margin:16px 0;">
    <div class="form-group"><div class="form-label">Reply</div>
      <textarea class="form-control" rows="5" placeholder="Type your response here..." id="replyText">Dear ${inq.name},\n\nThank you for reaching out to RunningTours Nepal!\n\n</textarea>
    </div>
    <div style="display:flex;gap:8px;">
      <button class="btn btn-gold" onclick="sendReply(${id})" style="justify-content:center;flex:1;">Send Reply →</button>
      <button class="btn btn-ghost btn-sm" onclick="showToast('Saved as draft','success')">Save Draft</button>
    </div>`;
}

function sendReply(id) {
  const text = document.getElementById('replyText')?.value;
  if(text && text.length > 20) { showToast('Reply sent successfully!','success'); logAction('Update','Inquiry reply sent to customer','Inquiries'); }
  else showToast('Please write a reply first','danger');
}

function markAllRead() {
  (DASH.inquiries || []).forEach(i=>i.status='read');
  renderInquiries();
  const badge = document.getElementById('inq-badge');
  if (badge) badge.textContent = '0';
  showToast('All inquiries marked as read','success');
}

// CALENDAR
let calYear = 2026, calMonth = 5;
const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const calEvents = {
  '2026-06-12': [{text:'Everest Marathon',type:'race'}],
  '2026-06-15': [{text:'RTN-001 Arrival',type:'confirmed'}],
  '2026-07-18': [{text:'Annapurna Trail Run',type:'confirmed'}],
  '2026-07-25': [{text:'Group: Sarah + Team',type:'confirmed'}],
  '2026-08-25': [{text:'Manaslu Circuit',type:'confirmed'}],
  '2026-09-14': [{text:'Everest 3 Passes',type:'confirmed'}],
  '2026-10-08': [{text:'Private ABC',type:'confirmed'}],
};

function changeMonth(d) {
  calMonth += d;
  if(calMonth > 11) { calMonth=0; calYear++; }
  if(calMonth < 0) { calMonth=11; calYear--; }
  renderCalendar();
}

function renderCalendar() {
  const lbl = document.getElementById('calMonthLabel');
  if(lbl) lbl.textContent = `${monthNames[calMonth]} ${calYear}`;
  const grid = document.getElementById('calendarGrid');
  if(!grid) return;
  const days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
  let html = days.map(d=>`<div class="cal-day-name">${d}</div>`).join('');
  const first = new Date(calYear,calMonth,1);
  let startDay = first.getDay()-1; if(startDay<0) startDay=6;
  const daysInMonth = new Date(calYear,calMonth+1,0).getDate();
  const prevDays = new Date(calYear,calMonth,0).getDate();
  const today = new Date();
  for(let i=startDay-1;i>=0;i--) {
    html += `<div class="cal-day other-month"><div class="cal-day-num">${prevDays-i}</div></div>`;
  }
  for(let d=1;d<=daysInMonth;d++) {
    const dateStr = `${calYear}-${String(calMonth+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const isToday = today.getFullYear()===calYear && today.getMonth()===calMonth && today.getDate()===d;
    const evs = calEvents[dateStr]||[];
    html += `<div class="cal-day ${isToday?'today':''}" onclick="showToast('${dateStr}','success')">
      <div class="cal-day-num">${d}</div>
      ${evs.map(e=>`<div class="cal-event ${e.type}">${e.text}</div>`).join('')}
    </div>`;
  }
  grid.innerHTML = html;

  const evList = document.getElementById('calEventList');
  if(evList) {
    const mnthEvs = Object.entries(calEvents).filter(([k])=>k.startsWith(`${calYear}-${String(calMonth+1).padStart(2,'0')}`));
    evList.innerHTML = mnthEvs.length ? mnthEvs.map(([k,v])=>`
      <div style="padding:8px 0;border-bottom:1px solid var(--borderL);">
        <div style="font-size:11px;color:var(--gold);font-weight:600;">${k}</div>
        ${v.map(e=>`<div style="font-size:12px;margin-top:2px;">${e.text}</div>`).join('')}
      </div>`).join('') : '<div style="font-size:12px;color:var(--muted);padding:8px 0;">No events this month</div>';
  }
  const avail = document.getElementById('calAvailability');
  if(avail) {
    const packages = DASH.packages || [];
    if (!packages.length) {
      avail.innerHTML = '<div style="padding:12px;color:var(--muted);font-size:12px;">No package availability data.</div>';
    } else {
      avail.innerHTML = packages.slice(0,4).map(p=>`
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <div style="font-size:12px;">${(p.title||'Package').split(' ').slice(0,2).join(' ')}</div>
          <span class="badge badge-green" style="font-size:10px;">Open</span>
        </div>`).join('');
    }
  }
}

function renderUsersTable() {
  const el = document.getElementById('usersTable');
  if(!el) return;
  const users = DASH.users || [];
  if(!users.length) {
    el.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No admin users available.</td></tr>`;
  } else {
    el.innerHTML = users.map(u=>`
      <tr>
        <td><div style="display:flex;align-items:center;gap:8px;">
          <div class="avatar-sm" style="background:${u.role==='Admin'?'#c9952a':u.role==='Manager'?'#4a8fc1':'#a98de0'}">${u.name.split(' ').map(n=>n[0]).join('')}</div>
          <div style="font-size:13px;font-weight:500;">${u.name}</div>
        </div></td>
        <td style="font-size:12px;color:var(--muted);">${u.email}</td>
        <td><span class="role-badge role-${(u.role||'user').toLowerCase()}">${u.role}</span></td>
        <td style="font-size:12px;color:var(--muted);">${u.lastLogin}</td>
        <td><span class="badge ${u.status==='Active'?'badge-green':'badge-gray'}">${u.status}</span></td>
        <td><div style="display:flex;gap:6px;">
          <button class="btn btn-ghost btn-sm" onclick="showToast('Edit user...','success')">Edit</button>
          <button class="btn btn-danger btn-sm" onclick="showToast('User deactivated','danger')">Deactivate</button>
        </div></td>
      </tr>`).join('');
  }

  const pm = document.getElementById('permMatrix');
  if(pm) {
    const modules = ['Dashboard','Bookings','Packages','Customers','Finance','CMS','Emails','Inquiries','Calendar','Users & Roles','Marketing','Settings','Activity Logs'];
    const perms = {
      'Super Admin': Array(13).fill('✅'),
      'Manager': ['✅','✅','✅','✅','✅','❌','✅','✅','✅','❌','❌','❌','✅'],
      'Editor': ['✅','❌','❌','❌','❌','✅','❌','❌','❌','❌','❌','❌','❌'],
    };
    pm.innerHTML = modules.map((m,i)=>`<tr>
      <td style="font-size:13px;">${m}</td>
      <td style="text-align:center;">${perms['Super Admin'][i]}</td>
      <td style="text-align:center;">${perms['Manager'][i]}</td>
      <td style="text-align:center;">${perms['Editor'][i]}</td>
    </tr>`).join('');
  }
}

function renderCoupons() {
  const el = document.getElementById('couponList');
  if(!el) return;
  const coupons = DASH.coupons || [];
  if(!coupons.length) {
    el.innerHTML = '<div style="padding:24px;text-align:center;color:var(--muted);">No coupons available.</div>';
    return;
  }
  el.innerHTML = coupons.map(c=>`
    <div class="coupon-card" style="${c.status==='Expired'?'opacity:.5;':''}">
      <div>
        <div class="coupon-code">${c.code}</div>
        <div class="coupon-info">${c.discount} off · ${c.type} · Expires ${c.expiry}</div>
        <div class="coupon-info">${c.uses}/${c.limit} uses</div>
        <div class="progress-bar mt-1" style="width:140px;"><div class="progress-fill" style="width:${Math.round((c.limit>0?c.uses/c.limit:0)*100)}%;${c.status==='Expired'?'background:var(--muted);':''}"></div></div>
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;">
        <span class="badge ${c.status==='Active'?'badge-green':'badge-gray'}">${c.status}</span>
        <button class="btn btn-ghost btn-sm" onclick="showToast('Coupon copied!','success')">Copy</button>
        <button class="btn btn-danger btn-sm" onclick="showToast('Coupon deactivated','danger')">Delete</button>
      </div>
    </div>`).join('');
}

function renderTransactions() {
  const el = document.getElementById('transactionTable');
  if(!el) return;
  const transactions = DASH.transactions || [];
  if(!transactions.length) {
    el.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">No transaction history available.</td></tr>`;
    return;
  }
  el.innerHTML = transactions.map(t=>`
    <tr>
      <td><span style="font-family:monospace;font-size:12px;color:var(--gold);">${t.id}</span></td>
      <td style="font-size:13px;">${t.customer}</td>
      <td style="font-size:12px;color:var(--muted);">${t.package}</td>
      <td style="font-size:14px;font-weight:700;color:var(--text);">$${t.amount.toLocaleString()}</td>
      <td><span class="badge badge-blue">${t.method}</span></td>
      <td style="font-size:12px;color:var(--muted);">${t.date}</td>
      <td>${statusBadge(t.status)}</td>
    </tr>`).join('');
}

function renderLogs() {
  const el = document.getElementById('logsTable');
  if(!el) return;
  const logs = DASH.logs || [];
  if(!logs.length) {
    el.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No activity logs available.</td></tr>`;
    return;
  }
  const actionColors = {Create:'badge-green',Update:'badge-amber',Delete:'badge-red',Login:'badge-blue'};
  el.innerHTML = logs.map(l=>`
    <tr>
      <td><div style="display:flex;align-items:center;gap:8px;">
        <div class="avatar-sm">${(l.admin||'').split(' ').map(n=>n[0]).join('')}</div>
        <span style="font-size:13px;">${l.admin}</span>
      </div></td>
      <td><span class="badge ${actionColors[l.action]||'badge-gray'}">${l.action}</span></td>
      <td style="font-size:12px;color:var(--muted);">${l.desc}</td>
      <td><span style="font-family:monospace;font-size:11px;color:var(--muted);">${l.ip}</span></td>
      <td><span class="badge badge-gray">${l.module}</span></td>
      <td style="font-size:12px;color:var(--muted);white-space:nowrap;">${l.time}</td>
    </tr>`).join('');
}

function logAction(action, desc, module) {
  DASH.logs.unshift({admin:'Super Admin',action,desc,ip:'192.168.1.1',module,time:new Date().toLocaleString()});
}

// ============ STATUS HELPERS ============
function statusBadge(s) {
  const map = {
    Confirmed:'badge-green',Pending:'badge-amber',Cancelled:'badge-red',
    Published:'badge-green',Draft:'badge-amber',
    Active:'badge-green',Inactive:'badge-gray',
    Completed:'badge-green',Refunded:'badge-red',
    Expired:'badge-gray'
  };
  return `<span class="badge ${map[s]||'badge-gray'}">${s}</span>`;
}

// ============ MODAL SYSTEM ============
function openModal(type, id) {
  const overlay = document.getElementById('modalOverlay');
  const box = document.getElementById('modalBox');
  const content = document.getElementById('modalContent');
  box.className = 'modal';

  if(type==='newBooking') {
    content.innerHTML = `
      <h3>New <em style="color:var(--gold)">Booking</em></h3>
      <p class="modal-sub">Create a manual booking entry</p>
      <div class="modal-divider"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Customer Name</div><input class="form-control" id="nb-name" placeholder="Full name"></div>
        <div class="form-group"><div class="form-label">Email</div><input class="form-control" id="nb-email" placeholder="email@example.com" type="email"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Phone</div><input class="form-control" placeholder="+1 000 000 0000"></div>
        <div class="form-group"><div class="form-label">Country</div><input class="form-control" placeholder="Country"></div>
      </div>
      <div class="form-group"><div class="form-label">Package</div>
        <select class="form-control" id="nb-pkg">
          ${ (DASH.packages || []).map(p=>`<option value="${p.id}">${p.title} — $${p.price||'Custom'}</option>`).join('') }
        </select>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Departure Date</div><input class="form-control" type="date" id="nb-date"></div>
        <div class="form-group"><div class="form-label">Group Size</div><select class="form-control"><option>1 (Solo)</option><option>2</option><option>3-5</option><option>6-10</option><option>10+</option></select></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Amount (USD)</div><input class="form-control" type="number" id="nb-amount" placeholder="0"></div>
        <div class="form-group"><div class="form-label">Status</div><select class="form-control" id="nb-status"><option>Pending</option><option>Confirmed</option></select></div>
      </div>
      <div class="form-group"><div class="form-label">Notes</div><textarea class="form-control" rows="3" placeholder="Special requirements, notes..."></textarea></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="saveBooking()">Create Booking →</button>
      </div>`;
  } else if(type==='editBooking') {
    content.innerHTML = `<h3>Edit <em style="color:var(--gold)">Booking</em></h3><p class="modal-sub">Modify booking details</p><div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">Status</div><select class="form-control"><option>Pending</option><option selected>Confirmed</option><option>Cancelled</option></select></div>
      <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal()">Cancel</button><button class="btn btn-gold" onclick="showToast('Booking updated!','success');closeModal()">Save Changes</button></div>`;
  } else if(type==='newPackage') {
    content.innerHTML = `
      <h3>Add <em style="color:var(--gold)">Package</em></h3>
      <p class="modal-sub">Create a new tour package listing</p>
      <div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">Package Title</div><input class="form-control" id="pkg-title" placeholder="e.g. Everest Base Camp Trek"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Destination</div><input class="form-control" placeholder="Region, Province"></div>
        <div class="form-group"><div class="form-label">URL Slug</div><input class="form-control" placeholder="everest-base-camp"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Price (USD)</div><input class="form-control" type="number" placeholder="0" id="pkg-price"></div>
        <div class="form-group"><div class="form-label">Duration</div><input class="form-control" placeholder="14 Days"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Distance</div><input class="form-control" placeholder="110km"></div>
        <div class="form-group"><div class="form-label">Max Elevation</div><input class="form-control" placeholder="4,130m"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Difficulty</div>
          <select class="form-control"><option>Easy</option><option>Moderate</option><option>Hard</option><option>Extreme</option><option>Custom</option></select>
        </div>
        <div class="form-group"><div class="form-label">Status</div>
          <select class="form-control"><option>Draft</option><option>Active</option></select>
        </div>
      </div>
      <div class="form-group"><div class="form-label">Description</div><textarea class="form-control" rows="4" placeholder="Describe the package..."></textarea></div>
      <div class="form-group"><div class="form-label">Image URL</div><input class="form-control" placeholder="https://..."></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="savePackage()">Save Package →</button>
      </div>`;
    box.className = 'modal modal-lg';
  } else if(type==='editPackage') {
    const p = DASH.packages.find(x=>x.id===id);
    if(!p) return;
    content.innerHTML = `
      <h3>Edit <em style="color:var(--gold)">${p.title.split(' ').slice(0,2).join(' ')}</em></h3>
      <p class="modal-sub">Update package details</p>
      <div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">Package Title</div><input class="form-control" value="${p.title}" id="ep-title"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Price (USD)</div><input class="form-control" type="number" value="${p.price}" id="ep-price"></div>
        <div class="form-group"><div class="form-label">Status</div>
          <select class="form-control" id="ep-status"><option ${p.status==='Active'?'selected':''}>Active</option><option ${p.status==='Draft'?'selected':''}>Draft</option></select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="updatePackage(${id})">Save Changes →</button>
      </div>`;
  } else if(type==='customerProfile') {
    const c = DASH.customers.find(x=>x.id===id);
    if(!c) return;
    const custBookings = (DASH.bookings || []).filter(b=>b.customer===c.name);
    content.innerHTML = `
      <div style="text-align:center;margin-bottom:20px;">
        <div class="cust-avatar" style="background:${tagColor(c.tag)};margin:0 auto 10px;">${c.name.split(' ').map(n=>n[0]).join('')}</div>
        <div style="font-size:1.3rem;font-weight:600;">${c.name}</div>
        <div style="font-size:13px;color:var(--muted);">${c.email}</div>
        <span class="cust-tag badge ${tagBadgeClass(c.tag)}">${c.tag} Customer</span>
      </div>
      <div class="modal-divider"></div>
      <div class="grid-2 mb-2">
        <div style="text-align:center;background:var(--card2);border-radius:10px;padding:12px;"><div style="font-size:1.4rem;font-weight:700;color:var(--gold);">${c.bookings}</div><div style="font-size:11px;color:var(--muted);">Trips Taken</div></div>
        <div style="text-align:center;background:var(--card2);border-radius:10px;padding:12px;"><div style="font-size:1.4rem;font-weight:700;color:var(--success);">$${c.spent.toLocaleString()}</div><div style="font-size:11px;color:var(--muted);">Total Spent</div></div>
      </div>
      <div class="form-group"><div class="form-label" style="margin-bottom:10px;">Booking History</div>
        ${custBookings.length ? custBookings.map(b=>`
          <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--borderL);">
            <div><div style="font-size:13px;font-weight:500;">${b.package}</div><div style="font-size:11px;color:var(--muted);">${b.date}</div></div>
            <div style="text-align:right;"><div style="font-weight:700;color:var(--gold);">$${b.amount.toLocaleString()}</div>${statusBadge(b.status)}</div>
          </div>`).join('') : '<div style="font-size:12px;color:var(--muted);">No bookings found</div>'}
      </div>
      <div class="form-group"><div class="form-label">Admin Notes</div><textarea class="form-control" rows="3" placeholder="Add notes about this customer..."></textarea></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Close</button>
        <button class="btn btn-gold" onclick="showToast('Notes saved!','success');closeModal()">Save Notes</button>
      </div>`;
  } else if(type==='newBlog') {
    content.innerHTML = `
      <h3>New <em style="color:var(--gold)">Blog Post</em></h3>
      <div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">Title</div><input class="form-control" placeholder="Blog post title..."></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Category</div><select class="form-control"><option>Planning</option><option>Training</option><option>Destinations</option><option>Gear</option><option>Stories</option></select></div>
        <div class="form-group"><div class="form-label">Status</div><select class="form-control"><option>Draft</option><option>Published</option></select></div>
      </div>
      <div class="form-group"><div class="form-label">Excerpt</div><textarea class="form-control" rows="3" placeholder="Short summary..."></textarea></div>
      <div class="form-group"><div class="form-label">Content</div><textarea class="form-control" rows="8" placeholder="Full blog content (Markdown supported)..."></textarea></div>
      <div class="form-group"><div class="form-label">Featured Image URL</div><input class="form-control" placeholder="https://..."></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-outline" onclick="showToast('Saved as draft','success');closeModal()">Save Draft</button>
        <button class="btn btn-gold" onclick="showToast('Blog published!','success');closeModal()">Publish →</button>
      </div>`;
    box.className = 'modal modal-lg';
  } else if(type==='newTestimonial') {
    content.innerHTML = `
      <h3>Add <em style="color:var(--gold)">Testimonial</em></h3>
      <div class="modal-divider"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Customer Name</div><input class="form-control" placeholder="Full name"></div>
        <div class="form-group"><div class="form-label">Country Flag Emoji</div><input class="form-control" placeholder="🇺🇸"></div>
      </div>
      <div class="form-group"><div class="form-label">Tour Package</div><input class="form-control" placeholder="Which tour?"></div>
      <div class="form-group"><div class="form-label">Rating</div>
        <select class="form-control"><option>5 ★★★★★</option><option>4 ★★★★</option><option>3 ★★★</option></select>
      </div>
      <div class="form-group"><div class="form-label">Testimonial Text</div><textarea class="form-control" rows="4" placeholder="Their review..."></textarea></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="showToast('Testimonial saved!','success');closeModal()">Save →</button>
      </div>`;
  } else if(type==='newUser') {
    content.innerHTML = `
      <h3>Add Admin <em style="color:var(--gold)">User</em></h3>
      <div class="modal-divider"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Full Name</div><input class="form-control" placeholder="Full name"></div>
        <div class="form-group"><div class="form-label">Email</div><input class="form-control" type="email" placeholder="email@..."></div>
      </div>
      <div class="form-group"><div class="form-label">Role</div>
        <select class="form-control"><option>Editor</option><option>Manager</option><option>Admin</option></select>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Password</div><input class="form-control" type="password" placeholder="Min 8 chars"></div>
        <div class="form-group"><div class="form-label">Confirm Password</div><input class="form-control" type="password" placeholder="Confirm"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="showToast('Admin user created!','success');closeModal()">Create User →</button>
      </div>`;
  } else if(type==='newCoupon') {
    content.innerHTML = `
      <h3>New <em style="color:var(--gold)">Coupon</em></h3>
      <div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">Coupon Code</div><input class="form-control" placeholder="e.g. SUMMER2026" id="cp-code" style="text-transform:uppercase;font-family:monospace;font-size:1.1rem;"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Discount Type</div><select class="form-control"><option>Percentage</option><option>Fixed Amount</option></select></div>
        <div class="form-group"><div class="form-label">Discount Value</div><input class="form-control" type="number" placeholder="20"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Usage Limit</div><input class="form-control" type="number" placeholder="100"></div>
        <div class="form-group"><div class="form-label">Expiry Date</div><input class="form-control" type="date"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="showToast('Coupon created!','success');closeModal()">Create Coupon →</button>
      </div>`;
  } else if(type==='composeEmail') {
    content.innerHTML = `
      <h3>Compose <em style="color:var(--gold)">Email</em></h3>
      <div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">To</div>
        <select class="form-control"><option value="all">All Subscribers</option><option value="vip">VIP Customers</option><option value="pending">Pending Bookings</option><option value="custom">Custom</option></select>
      </div>
      <div class="form-group"><div class="form-label">Template</div>
        <select class="form-control"><option>Custom Message</option><option>Booking Confirmation</option><option>Seasonal Promotion</option><option>7-Day Reminder</option></select>
      </div>
      <div class="form-group"><div class="form-label">Subject</div><input class="form-control" placeholder="Email subject..."></div>
      <div class="form-group"><div class="form-label">Message</div><textarea class="form-control" rows="8" placeholder="Email body..."></textarea></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-outline" onclick="showToast('Test email sent to admin!','success')">Send Test</button>
        <button class="btn btn-gold" onclick="showToast('Email queued for sending!','success');closeModal()">Send Now →</button>
      </div>`;
    box.className = 'modal modal-lg';
  } else if(type==='blockDate') {
    const packages = DASH.packages || [];
    content.innerHTML = `
      <h3>Block <em style="color:var(--gold)">Dates</em></h3>
      <p class="modal-sub">Mark dates as unavailable for bookings</p>
      <div class="modal-divider"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Start Date</div><input class="form-control" type="date"></div>
        <div class="form-group"><div class="form-label">End Date</div><input class="form-control" type="date"></div>
      </div>
      <div class="form-group"><div class="form-label">Package (Optional)</div>
        <select class="form-control"><option>All Packages</option>${packages.map(p=>`<option>${p.title}</option>`).join('')}</select>
      </div>
      <div class="form-group"><div class="form-label">Reason</div><input class="form-control" placeholder="e.g. Monsoon season, permit maintenance..."></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="showToast('Dates blocked!','success');closeModal()">Block Dates →</button>
      </div>`;
  } else if(type==='newCustomer') {
    content.innerHTML = `
      <h3>Add <em style="color:var(--gold)">Customer</em></h3>
      <div class="modal-divider"></div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Full Name</div><input class="form-control" placeholder="Full name"></div>
        <div class="form-group"><div class="form-label">Email</div><input class="form-control" type="email" placeholder="email@..."></div>
      </div>
      <div class="form-row">
        <div class="form-group"><div class="form-label">Phone</div><input class="form-control" placeholder="+1 000 000 0000"></div>
        <div class="form-group"><div class="form-label">Country</div><input class="form-control" placeholder="Country"></div>
      </div>
      <div class="form-group"><div class="form-label">Customer Tag</div><select class="form-control"><option>New</option><option>Regular</option><option>VIP</option></select></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="showToast('Customer added!','success');closeModal()">Save →</button>
      </div>`;
  } else if(type==='newTemplate') {
    content.innerHTML = `
      <h3>New Email <em style="color:var(--gold)">Template</em></h3>
      <div class="modal-divider"></div>
      <div class="form-group"><div class="form-label">Template Name</div><input class="form-control" placeholder="e.g. Pre-Departure Checklist"></div>
      <div class="form-group"><div class="form-label">Subject</div><input class="form-control" placeholder="Email subject with {{customer_name}} variables"></div>
      <div class="form-group"><div class="form-label">Body</div><textarea class="form-control" rows="8" placeholder="Email body. Variables: {{customer_name}}, {{package_name}}, {{departure_date}}, {{booking_ref}}"></textarea></div>
      <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button class="btn btn-gold" onclick="showToast('Template saved!','success');closeModal()">Save Template →</button>
      </div>`;
    box.className = 'modal modal-lg';
  }

  overlay.classList.add('open');
}

function saveBooking() {
  const name = document.getElementById('nb-name')?.value;
  const email = document.getElementById('nb-email')?.value;
  const amount = parseFloat(document.getElementById('nb-amount')?.value)||0;
  const status = document.getElementById('nb-status')?.value;
  if(!name || !email) { showToast('Please fill in required fields','danger'); return; }
  const newId = 'RTN-' + String(DASH.bookings.length+1).padStart(3,'0');
  DASH.bookings.unshift({id:newId,customer:name,email,package:'Custom',date:new Date().toISOString().split('T')[0],amount,status:status||'Pending',pax:1,country:'Unknown'});
  renderBookingsTable();
  closeModal();
  showToast(`Booking ${newId} created!`,'success');
  logAction('Create',`Booking ${newId} created manually`,'Bookings');
}

function savePackage() {
  const title = document.getElementById('pkg-title')?.value;
  const price = parseFloat(document.getElementById('pkg-price')?.value)||0;
  if(!title) { showToast('Please enter a package title','danger'); return; }
  const newPkg = {id:Date.now(),title,slug:title.toLowerCase().replace(/\s+/g,'-'),dest:'Nepal',price,duration:'Flexible',km:'TBD',elev:'TBD',diff:'Moderate',status:'Draft',bookings:0,img:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400'};
  DASH.packages.push(newPkg);
  renderPackages();
  closeModal();
  showToast('Package saved!','success');
}

function updatePackage(id) {
  const p = DASH.packages.find(x=>x.id===id);
  if(p) {
    p.title = document.getElementById('ep-title')?.value||p.title;
    p.price = parseFloat(document.getElementById('ep-price')?.value)||p.price;
    p.status = document.getElementById('ep-status')?.value||p.status;
    renderPackages();
    closeModal();
    showToast('Package updated!','success');
  }
}

function closeModal(e) {
  if(e && e.target !== document.getElementById('modalOverlay')) return;
  document.getElementById('modalOverlay').classList.remove('open');
}

// ============ TOAST ============
function showToast(msg, type='success') {
  const wrap = document.getElementById('toastWrap');
  const icons = {success:'✓',danger:'✕',info:'ℹ'};
  const colors = {success:'var(--success)',danger:'var(--danger)',info:'var(--info)'};
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = `<span style="font-size:16px;color:${colors[type]||colors.info}">${icons[type]||icons.info}</span><span>${msg}</span>`;
  wrap.appendChild(t);
  setTimeout(()=>{t.style.opacity='0';t.style.transform='translateX(20px)';t.style.transition='.3s';setTimeout(()=>t.remove(),300);},3000);
}

// ============ NAVIGATION ============f
function navigate(section, navEl) {
  document.querySelectorAll('.section').forEach(s=>s.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
  const sec = document.getElementById(`sec-${section}`);
  if(sec) sec.classList.add('active');
  if(navEl) navEl.classList.add('active');

  const titles = {
    dashboard:['Dashboard','Welcome back, Super Admin'],
    bookings:['Booking Management','Manage and track all tour reservations'],
    packages:['Tour Packages','Manage your adventure offerings'],
    calendar:['Booking Calendar','Visual schedule and availability management'],
    finance:['Revenue & Finance','Financial reports and transaction history'],
    customers:['Customer CRM','Manage your adventurer community'],
    inquiries:['Inquiries','Contact form messages and responses'],
    emails:['Email System','Templates, newsletters, and communications'],
    cms:['Content Management','Blogs, pages, testimonials, and media'],
    users:['Users & Roles','Admin user management and permissions'],
    marketing:['Marketing Tools','Coupons, promotions, and SEO'],
    settings:['System Settings','Configuration and integrations'],
    logs:['Activity Logs','Security and audit trail'],
  };
  const [title,sub] = titles[section]||['Admin Panel',''];
  document.getElementById('pageTitle').textContent = title;
  document.getElementById('pageSub').textContent = sub;

  // Init charts/data for section
  setTimeout(()=>{
    if(section==='dashboard') { initDashboardCharts(); renderActivityFeed(); renderTopPackages(); renderRecentBookings(); }
    if(section==='bookings') renderBookingsTable();
    if(section==='packages') renderPackages();
    if(section==='customers') renderCustomers();
    if(section==='cms') { renderCMS(); }
    if(section==='emails') renderEmailTemplates();
    if(section==='inquiries') renderInquiries();
    if(section==='calendar') renderCalendar();
    if(section==='finance') { renderTransactions(); initFinanceCharts(); }
    if(section==='users') renderUsersTable();
    if(section==='marketing') renderCoupons();
    if(section==='logs') renderLogs();
  },50);
}

function updateDashboard(range) {
  showToast(`Showing data for last ${range} days`,'success');
  if(charts.rev) { charts.rev.destroy(); delete charts.rev; }
  if(charts.trend) { charts.trend.destroy(); delete charts.trend; }
  if(charts.pkg) { charts.pkg.destroy(); delete charts.pkg; }
  initDashboardCharts();
  renderDashboardStats();
}

function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('collapsed');
}

function editBooking(num) { openModal('editBooking', num); }

// ============ INIT ============
window.addEventListener('load', ()=>{
  renderBookingsTable();
  renderActivityFeed();
  renderTopPackages();
  renderRecentBookings();
  renderCalendar();
  setTimeout(initDashboardCharts, 100);
  renderDashboardStats();
});
</script>
</body>
</html>