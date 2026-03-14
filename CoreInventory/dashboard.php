<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

// KPI Queries
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalStock = $pdo->query("SELECT SUM(quantity) FROM stock")->fetchColumn() ?? 0;
$lowStock = $pdo->query("SELECT COUNT(DISTINCT p.id) FROM products p JOIN stock s ON p.id=s.product_id WHERE s.quantity < p.reorder_level AND s.quantity > 0")->fetchColumn();
$outOfStock = $pdo->query("SELECT COUNT(DISTINCT p.id) FROM products p LEFT JOIN stock s ON p.id=s.product_id WHERE COALESCE(s.quantity,0)=0")->fetchColumn();
$pendingReceipts = $pdo->query("SELECT COUNT(*) FROM receipts WHERE status IN ('Draft','Waiting','Ready')")->fetchColumn();
$pendingDeliveries = $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status IN ('Draft','Waiting','Ready')")->fetchColumn();
$pendingTransfers = $pdo->query("SELECT COUNT(*) FROM transfers WHERE status IN ('Draft','Waiting','Ready')")->fetchColumn();

// Recent receipts
$recentReceipts = $pdo->query("SELECT r.*, w.name as wname FROM receipts r LEFT JOIN warehouses w ON r.warehouse_id=w.id ORDER BY r.created_at DESC LIMIT 5")->fetchAll();
// Recent deliveries
$recentDeliveries = $pdo->query("SELECT d.*, w.name as wname FROM deliveries d LEFT JOIN warehouses w ON d.warehouse_id=w.id ORDER BY d.created_at DESC LIMIT 5")->fetchAll();
// Low stock products
$lowStockItems = $pdo->query("SELECT p.name, p.sku, p.unit, p.reorder_level, COALESCE(SUM(s.quantity),0) as total_qty FROM products p LEFT JOIN stock s ON p.id=s.product_id GROUP BY p.id HAVING total_qty < p.reorder_level ORDER BY total_qty ASC LIMIT 8")->fetchAll();
// Recent ledger
$ledger = $pdo->query("SELECT l.*, p.name as pname, w.name as wname FROM stock_ledger l LEFT JOIN products p ON l.product_id=p.id LEFT JOIN warehouses w ON l.warehouse_id=w.id ORDER BY l.created_at DESC LIMIT 6")->fetchAll();

function statusBadge($status) {
    $map = ['Done'=>'badge-done','Ready'=>'badge-ready','Draft'=>'badge-draft','Waiting'=>'badge-waiting','Canceled'=>'badge-canceled'];
    $cls = $map[$status] ?? 'badge-draft';
    return "<span class='badge $cls'>$status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard – CoreInventory</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap');

:root {
  --bg-dark: #060914;
  --bg-card: #0d1117;
  --bg-card2: #111827;
  --bg-hover: #1a2235;
  --sidebar-bg: #080c18;
  --sidebar-width: 255px;
  --accent: #00d4ff;
  --accent2: #7c3aed;
  --accent3: #10b981;
  --accent-danger: #ef4444;
  --accent-warn: #f59e0b;
  --border: rgba(255,255,255,0.07);
  --border-accent: rgba(0,212,255,0.25);
  --text-primary: #f0f4ff;
  --text-secondary: #8892a4;
  --text-muted: #4a5568;
  --glass: rgba(255,255,255,0.03);
  --shadow: 0 4px 24px rgba(0,0,0,0.5);
  --shadow-accent: 0 0 30px rgba(0,212,255,0.15);
  --radius: 12px;
  --radius-lg: 18px;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

html { font-size: 15px; }

body {
  font-family: 'DM Sans', sans-serif;
  background: var(--bg-dark);
  color: var(--text-primary);
  min-height: 100vh;
  display: flex;
  overflow-x: hidden;
}

/* === SCROLLBAR === */
::-webkit-scrollbar { width: 4px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: var(--accent2); border-radius: 4px; }

/* === SIDEBAR === */
.sidebar {
  width: var(--sidebar-width);
  min-height: 100vh;
  background: var(--sidebar-bg);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  overflow-y: auto;
  z-index: 100;
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 24px 20px 20px;
  border-bottom: 1px solid var(--border);
}

.brand-icon {
  width: 44px; height: 44px;
  background: rgba(0,212,255,0.1);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  border: 1px solid var(--border-accent);
}

.brand-name {
  display: block;
  font-family: 'Syne', sans-serif;
  font-weight: 700;
  font-size: 1rem;
  color: var(--text-primary);
  letter-spacing: -0.02em;
}

.brand-sub {
  display: block;
  font-size: 0.7rem;
  color: var(--accent);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-weight: 500;
}

.sidebar-user {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px 20px;
  margin: 12px 12px 0;
  background: var(--glass);
  border: 1px solid var(--border);
  border-radius: var(--radius);
}

.user-avatar {
  width: 34px; height: 34px;
  background: linear-gradient(135deg, var(--accent2), var(--accent));
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-family: 'Syne', sans-serif;
  font-weight: 700;
  font-size: 0.85rem;
}

.user-name {
  display: block;
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--text-primary);
}

.user-role {
  display: block;
  font-size: 0.7rem;
  color: var(--accent);
  text-transform: capitalize;
}

.sidebar-nav {
  padding: 12px;
  flex: 1;
}

.nav-section-label {
  font-size: 0.62rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  color: var(--text-muted);
  padding: 16px 10px 6px;
  text-transform: uppercase;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 9px;
  color: var(--text-secondary);
  text-decoration: none;
  font-size: 0.86rem;
  font-weight: 500;
  transition: all 0.2s;
  margin-bottom: 2px;
  position: relative;
}

.nav-item:hover {
  background: var(--bg-hover);
  color: var(--text-primary);
}

.nav-item.active {
  background: rgba(0,212,255,0.1);
  color: var(--accent);
  border: 1px solid var(--border-accent);
}

.nav-item.active svg { stroke: var(--accent); }

.nav-badge {
  margin-left: auto;
  font-size: 0.6rem;
  font-weight: 700;
  padding: 2px 6px;
  border-radius: 4px;
  background: rgba(0,212,255,0.15);
  color: var(--accent);
  letter-spacing: 0.05em;
}

.nav-badge.out {
  background: rgba(239,68,68,0.15);
  color: var(--accent-danger);
}

.logout-btn { color: var(--accent-danger) !important; margin-top: 8px; }
.logout-btn:hover { background: rgba(239,68,68,0.1) !important; }

/* === MAIN LAYOUT === */
.main-content {
  margin-left: var(--sidebar-width);
  flex: 1;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* === TOP BAR === */
.topbar {
  background: var(--bg-card);
  border-bottom: 1px solid var(--border);
  padding: 16px 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky;
  top: 0;
  z-index: 50;
}

.topbar-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.3rem;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.topbar-title span { color: var(--accent); }

.topbar-right {
  display: flex;
  align-items: center;
  gap: 14px;
}

.topbar-date {
  font-size: 0.78rem;
  color: var(--text-secondary);
}

.status-dot {
  display: inline-flex; align-items: center; gap: 6px;
  font-size: 0.75rem;
  color: var(--accent3);
}

.status-dot::before {
  content: '';
  width: 7px; height: 7px;
  background: var(--accent3);
  border-radius: 50%;
  box-shadow: 0 0 8px var(--accent3);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.4; }
}

/* === PAGE CONTENT === */
.page-content {
  padding: 28px 32px;
  flex: 1;
}

/* === KPI CARDS === */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 16px;
  margin-bottom: 28px;
}

.kpi-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 22px 20px;
  position: relative;
  overflow: hidden;
  transition: transform 0.2s, border-color 0.2s;
  cursor: default;
}

.kpi-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 2px;
  background: linear-gradient(90deg, transparent, var(--kpi-color, var(--accent)), transparent);
}

.kpi-card:hover {
  transform: translateY(-3px);
  border-color: var(--border-accent);
}

.kpi-icon {
  width: 40px; height: 40px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 14px;
  background: rgba(0,212,255,0.08);
}

.kpi-value {
  font-family: 'Syne', sans-serif;
  font-size: 2rem;
  font-weight: 800;
  line-height: 1;
  margin-bottom: 4px;
  color: var(--kpi-color, var(--accent));
}

.kpi-label {
  font-size: 0.75rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.06em;
  font-weight: 600;
}

.kpi-sub {
  font-size: 0.7rem;
  color: var(--text-muted);
  margin-top: 6px;
}

/* === SECTION HEADER === */
.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.section-title {
  font-family: 'Syne', sans-serif;
  font-size: 1rem;
  font-weight: 700;
  color: var(--text-primary);
  display: flex;
  align-items: center;
  gap: 8px;
}

.section-title::before {
  content: '';
  width: 3px; height: 16px;
  background: var(--accent);
  border-radius: 2px;
}

/* === BUTTONS === */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 9px 18px;
  border-radius: 9px;
  border: none;
  cursor: pointer;
  font-size: 0.83rem;
  font-weight: 600;
  font-family: 'DM Sans', sans-serif;
  text-decoration: none;
  transition: all 0.2s;
}

.btn-primary {
  background: linear-gradient(135deg, var(--accent), #0099bb);
  color: #000;
}

.btn-primary:hover { filter: brightness(1.15); transform: translateY(-1px); }

.btn-secondary {
  background: var(--bg-hover);
  color: var(--text-primary);
  border: 1px solid var(--border);
}

.btn-secondary:hover { border-color: var(--border-accent); color: var(--accent); }

.btn-danger {
  background: rgba(239,68,68,0.15);
  color: var(--accent-danger);
  border: 1px solid rgba(239,68,68,0.3);
}

.btn-success {
  background: rgba(16,185,129,0.15);
  color: var(--accent3);
  border: 1px solid rgba(16,185,129,0.3);
}

.btn-sm { padding: 5px 12px; font-size: 0.76rem; }

/* === TABLE === */
.table-wrapper {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
}

.table-toolbar {
  padding: 16px 20px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.search-box {
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--bg-dark);
  border: 1px solid var(--border);
  border-radius: 9px;
  padding: 8px 14px;
  flex: 1;
  min-width: 200px;
}

.search-box input {
  background: transparent;
  border: none;
  outline: none;
  color: var(--text-primary);
  font-family: 'DM Sans', sans-serif;
  font-size: 0.84rem;
  width: 100%;
}

.search-box input::placeholder { color: var(--text-muted); }

select.filter-select {
  background: var(--bg-dark);
  border: 1px solid var(--border);
  border-radius: 9px;
  padding: 8px 12px;
  color: var(--text-secondary);
  font-family: 'DM Sans', sans-serif;
  font-size: 0.82rem;
  cursor: pointer;
  outline: none;
}

select.filter-select:focus { border-color: var(--border-accent); color: var(--text-primary); }

table {
  width: 100%;
  border-collapse: collapse;
}

thead th {
  padding: 12px 18px;
  text-align: left;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--text-muted);
  background: var(--bg-card2);
  border-bottom: 1px solid var(--border);
}

tbody tr {
  border-bottom: 1px solid var(--border);
  transition: background 0.15s;
}

tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: var(--bg-hover); }

tbody td {
  padding: 13px 18px;
  font-size: 0.84rem;
  color: var(--text-secondary);
}

tbody td:first-child { color: var(--text-primary); font-weight: 500; }

/* === BADGES === */
.badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 9px;
  border-radius: 20px;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.03em;
}

.badge-done { background: rgba(16,185,129,0.15); color: var(--accent3); border: 1px solid rgba(16,185,129,0.25); }
.badge-ready { background: rgba(0,212,255,0.12); color: var(--accent); border: 1px solid rgba(0,212,255,0.25); }
.badge-draft { background: rgba(100,100,120,0.2); color: var(--text-muted); border: 1px solid var(--border); }
.badge-waiting { background: rgba(245,158,11,0.15); color: var(--accent-warn); border: 1px solid rgba(245,158,11,0.25); }
.badge-canceled { background: rgba(239,68,68,0.12); color: var(--accent-danger); border: 1px solid rgba(239,68,68,0.2); }
.badge-low { background: rgba(245,158,11,0.15); color: var(--accent-warn); border: 1px solid rgba(245,158,11,0.25); }
.badge-out { background: rgba(239,68,68,0.12); color: var(--accent-danger); border: 1px solid rgba(239,68,68,0.25); }
.badge-ok { background: rgba(16,185,129,0.12); color: var(--accent3); border: 1px solid rgba(16,185,129,0.25); }

/* === GRID LAYOUTS === */
.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.three-col { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }

/* === CARD === */
.card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 22px;
}

/* === FORMS === */
.form-group { margin-bottom: 16px; }

.form-label {
  display: block;
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--text-secondary);
  margin-bottom: 6px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.form-control {
  width: 100%;
  background: var(--bg-dark);
  border: 1px solid var(--border);
  border-radius: 9px;
  padding: 10px 14px;
  color: var(--text-primary);
  font-family: 'DM Sans', sans-serif;
  font-size: 0.88rem;
  outline: none;
  transition: border-color 0.2s;
}

.form-control:focus { border-color: var(--border-accent); box-shadow: 0 0 0 3px rgba(0,212,255,0.08); }

/* === MODAL === */
.modal-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.7);
  z-index: 1000;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(4px);
}

.modal-overlay.active { display: flex; }

.modal {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 28px;
  width: 90%;
  max-width: 520px;
  max-height: 85vh;
  overflow-y: auto;
  animation: modalIn 0.25s ease;
}

@keyframes modalIn {
  from { opacity: 0; transform: scale(0.95) translateY(-10px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}

.modal-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.1rem;
  font-weight: 700;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.modal-close {
  background: none; border: none; color: var(--text-muted);
  cursor: pointer; font-size: 1.3rem; padding: 0; transition: color 0.2s;
}
.modal-close:hover { color: var(--accent-danger); }

/* === ALERT === */
.alert {
  padding: 12px 16px;
  border-radius: 9px;
  font-size: 0.84rem;
  margin-bottom: 20px;
}

.alert-success { background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: var(--accent3); }
.alert-danger { background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3); color: var(--accent-danger); }
.alert-warn { background: rgba(245,158,11,0.12); border: 1px solid rgba(245,158,11,0.3); color: var(--accent-warn); }

/* === AUTH PAGE === */
.auth-page {
  min-height: 100vh;
  background: var(--bg-dark);
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
}

.auth-bg {
  position: absolute;
  inset: 0;
  background:
    radial-gradient(ellipse at 20% 50%, rgba(124,58,237,0.12) 0%, transparent 60%),
    radial-gradient(ellipse at 80% 20%, rgba(0,212,255,0.1) 0%, transparent 50%);
}

.auth-card {
  position: relative;
  z-index: 1;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 40px;
  width: 100%;
  max-width: 440px;
  box-shadow: var(--shadow), var(--shadow-accent);
}

.auth-logo {
  text-align: center;
  margin-bottom: 28px;
}

.auth-logo-icon {
  width: 60px; height: 60px;
  background: rgba(0,212,255,0.1);
  border: 1px solid var(--border-accent);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 12px;
}

.auth-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.6rem;
  font-weight: 800;
  text-align: center;
  margin-bottom: 6px;
}

.auth-sub {
  text-align: center;
  font-size: 0.83rem;
  color: var(--text-secondary);
  margin-bottom: 28px;
}

.auth-tabs {
  display: flex;
  gap: 0;
  border-radius: 10px;
  background: var(--bg-dark);
  border: 1px solid var(--border);
  padding: 4px;
  margin-bottom: 24px;
}

.auth-tab {
  flex: 1;
  text-align: center;
  padding: 8px;
  border-radius: 7px;
  font-size: 0.83rem;
  font-weight: 600;
  cursor: pointer;
  color: var(--text-muted);
  transition: all 0.2s;
  border: none;
  background: transparent;
  font-family: 'DM Sans', sans-serif;
}

.auth-tab.active {
  background: var(--bg-card);
  color: var(--accent);
  box-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

/* === EMPTY STATE === */
.empty-state {
  padding: 60px 20px;
  text-align: center;
  color: var(--text-muted);
}

.empty-state svg { margin-bottom: 14px; opacity: 0.3; }
.empty-state p { font-size: 0.9rem; }

/* === CHART CONTAINER === */
.chart-container {
  position: relative;
  height: 200px;
}

/* === MISC === */
.text-accent { color: var(--accent); }
.text-success { color: var(--accent3); }
.text-danger { color: var(--accent-danger); }
.text-warn { color: var(--accent-warn); }
.text-muted { color: var(--text-muted); }
.fw-bold { font-weight: 700; }
.mb-0 { margin-bottom: 0; }
.mt-20 { margin-top: 20px; }
.flex { display: flex; }
.flex-between { display: flex; justify-content: space-between; align-items: center; }
.gap-8 { gap: 8px; }

/* === ANIMATIONS === */
.fade-in {
  animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}

/* === LEDGER === */
.ledger-type-receipt { color: var(--accent3); }
.ledger-type-delivery { color: var(--accent-danger); }
.ledger-type-transfer { color: var(--accent); }
.ledger-type-adjustment { color: var(--accent-warn); }

@media (max-width: 900px) {
  .sidebar { display: none; }
  .main-content { margin-left: 0; }
  .two-col, .three-col { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title">Inventory <span>Dashboard</span></div>
    <div class="topbar-right">
      <span class="status-dot">Live</span>
      <span class="topbar-date" id="live-clock"></span>
      <span class="topbar-date"><?= date('d M Y') ?></span>
    </div>
  </div>

  <div class="page-content fade-in">

    <!-- KPI CARDS -->
    <div class="kpi-grid">
      <div class="kpi-card" style="--kpi-color: #00d4ff">
        <div class="kpi-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00d4ff" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
        <div class="kpi-value"><?= $totalProducts ?></div>
        <div class="kpi-label">Total Products</div>
        <div class="kpi-sub"><?= number_format($totalStock, 0) ?> units in stock</div>
      </div>

      <div class="kpi-card" style="--kpi-color: #f59e0b">
        <div class="kpi-icon" style="background:rgba(245,158,11,0.1)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <div class="kpi-value"><?= $lowStock ?></div>
        <div class="kpi-label">Low Stock</div>
        <div class="kpi-sub"><?= $outOfStock ?> items out of stock</div>
      </div>

      <div class="kpi-card" style="--kpi-color: #10b981">
        <div class="kpi-icon" style="background:rgba(16,185,129,0.1)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
        </div>
        <div class="kpi-value"><?= $pendingReceipts ?></div>
        <div class="kpi-label">Pending Receipts</div>
        <div class="kpi-sub">Awaiting validation</div>
      </div>

      <div class="kpi-card" style="--kpi-color: #ef4444">
        <div class="kpi-icon" style="background:rgba(239,68,68,0.1)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><polyline points="8 16 12 12 16 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
        </div>
        <div class="kpi-value"><?= $pendingDeliveries ?></div>
        <div class="kpi-label">Pending Deliveries</div>
        <div class="kpi-sub">Awaiting dispatch</div>
      </div>

      <div class="kpi-card" style="--kpi-color: #7c3aed">
        <div class="kpi-icon" style="background:rgba(124,58,237,0.1)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
        </div>
        <div class="kpi-value"><?= $pendingTransfers ?></div>
        <div class="kpi-label">Transfers Scheduled</div>
        <div class="kpi-sub">Internal moves pending</div>
      </div>
    </div>

    <!-- MAIN GRID -->
    <div class="two-col" style="margin-bottom:20px;">
      <!-- Recent Receipts -->
      <div class="table-wrapper">
        <div class="table-toolbar flex-between">
          <span class="section-title">Recent Receipts</span>
          <a href="receipts.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <table>
          <thead><tr><th>Supplier</th><th>Warehouse</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <?php if (empty($recentReceipts)): ?>
            <tr><td colspan="4"><div class="empty-state"><p>No receipts found</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($recentReceipts as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['supplier'] ?? '—') ?></td>
              <td><?= htmlspecialchars($r['wname'] ?? '—') ?></td>
              <td><?= statusBadge($r['status']) ?></td>
              <td><?= date('d M', strtotime($r['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Recent Deliveries -->
      <div class="table-wrapper">
        <div class="table-toolbar flex-between">
          <span class="section-title">Recent Deliveries</span>
          <a href="deliveries.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <table>
          <thead><tr><th>Customer</th><th>Warehouse</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <?php if (empty($recentDeliveries)): ?>
            <tr><td colspan="4"><div class="empty-state"><p>No deliveries found</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($recentDeliveries as $d): ?>
            <tr>
              <td><?= htmlspecialchars($d['customer'] ?? '—') ?></td>
              <td><?= htmlspecialchars($d['wname'] ?? '—') ?></td>
              <td><?= statusBadge($d['status']) ?></td>
              <td><?= date('d M', strtotime($d['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="two-col">
      <!-- Low Stock Alerts -->
      <div class="table-wrapper">
        <div class="table-toolbar flex-between">
          <span class="section-title" style="--accent:#f59e0b">⚠ Low Stock Alerts</span>
          <a href="products.php" class="btn btn-secondary btn-sm">All Products</a>
        </div>
        <table>
          <thead><tr><th>Product</th><th>SKU</th><th>Qty</th><th>Min.</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($lowStockItems)): ?>
            <tr><td colspan="5"><div class="empty-state"><p>All stock levels are healthy ✓</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($lowStockItems as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['name']) ?></td>
              <td style="font-family:monospace;font-size:0.78rem;color:var(--text-muted)"><?= $p['sku'] ?></td>
              <td class="<?= $p['total_qty'] == 0 ? 'text-danger' : 'text-warn' ?> fw-bold"><?= $p['total_qty'] ?> <?= $p['unit'] ?></td>
              <td><?= $p['reorder_level'] ?></td>
              <td><?php if ($p['total_qty'] == 0): ?><span class="badge badge-out">Out</span><?php else: ?><span class="badge badge-low">Low</span><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Stock Ledger Preview -->
      <div class="table-wrapper">
        <div class="table-toolbar flex-between">
          <span class="section-title">Stock Ledger</span>
          <a href="move_history.php" class="btn btn-secondary btn-sm">Full History</a>
        </div>
        <table>
          <thead><tr><th>Product</th><th>Type</th><th>Change</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($ledger as $l): ?>
            <tr>
              <td><?= htmlspecialchars($l['pname']) ?></td>
              <td><span class="ledger-type-<?= strtolower($l['type']) ?>"><?= $l['type'] ?></span></td>
              <td class="<?= $l['qty_change'] >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                <?= $l['qty_change'] >= 0 ? '+' : '' ?><?= $l['qty_change'] ?>
              </td>
              <td><?= date('d M', strtotime($l['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
<script>
// CoreInventory Global JS

// Live search filter for tables
function filterTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', function() {
    const val = this.value.toLowerCase();
    const rows = document.querySelectorAll(`#${tableId} tbody tr`);
    rows.forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
    });
  });
}

// Status filter
function filterByStatus(selectId, tableId) {
  const sel = document.getElementById(selectId);
  if (!sel) return;
  sel.addEventListener('change', function() {
    const val = this.value.toLowerCase();
    const rows = document.querySelectorAll(`#${tableId} tbody tr`);
    rows.forEach(row => {
      if (!val) { row.style.display = ''; return; }
      const badge = row.querySelector('.badge');
      if (badge && badge.textContent.toLowerCase().includes(val)) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  });
}

// Modal helpers
function openModal(id) {
  document.getElementById(id).classList.add('active');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('active');
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('active');
  });
});

// Auto-dismiss alerts
document.querySelectorAll('.alert').forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity 0.5s';
    alert.style.opacity = '0';
    setTimeout(() => alert.remove(), 500);
  }, 3500);
});

// Clock
function updateClock() {
  const el = document.getElementById('live-clock');
  if (el) {
    const now = new Date();
    el.textContent = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
  }
}
setInterval(updateClock, 1000);
updateClock();
</script>
</body>
</html>
