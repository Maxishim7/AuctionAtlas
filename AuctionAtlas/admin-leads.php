<?php
/**
 * AuctionAtlas - Admin Leads Panel
 * Password-protected lead management
 */

define('ADMIN_PASSWORD', 'auctionatlas_leads_2026');

$pageTitle = 'Seller Leads — Admin';
$error = '';

// Auth check
session_start();
if (isset($_POST['password']) && $_POST['password'] === ADMIN_PASSWORD) {
    $_SESSION['leads_admin'] = true;
}
if (!($_SESSION['leads_admin'] ?? false)) {
    // Show login form
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Leads</title>
    <style>
        body { background: #0f172a; color: #e2e8f0; font-family: system-ui, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #1e293b; border: 1px solid #334155; padding: 32px; border-radius: 12px; width: 100%; max-width: 360px; }
        h1 { font-size: 1.25rem; margin-bottom: 20px; text-align: center; }
        input { width: 100%; padding: 10px 14px; margin-bottom: 14px; background: #0f172a; border: 1px solid #334155; color: #fff; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #3b82f6; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
        button:hover { background: #2563eb; }
    </style>
</head>
<body>
    <form method="POST" class="login-box">
        <h1>Leads Admin</h1>
        <input type="password" name="password" placeholder="Enter admin password" required>
        <button type="submit">Login</button>
    </form>
</body>
</html>
    <?php exit;
}

// Export CSV
if ($_GET['action'] === 'export') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="leads-' . date('Y-m-d') . '.csv"');
    $db = getLeadsDb();
    $leads = $db->query("SELECT * FROM leads ORDER BY created_at DESC")->fetchAll();
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Asset Type', 'Value', 'Province', 'Timeline', 'Auction House', 'Description', 'Status', 'Date', 'IP']);
    foreach ($leads as $l) {
        fputcsv($out, [$l['id'], $l['seller_name'], $l['seller_phone'], $l['seller_email'], $l['asset_type'], $l['value_range'], $l['province'], $l['timeline'], $l['auction_name'], $l['description'], $l['status'], $l['created_at'], $l['ip_address']]);
    }
    fclose($out);
    exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lead_id'])) {
    $db = getLeadsDb();
    $db->prepare("UPDATE leads SET status = ? WHERE id = ?")->execute([$_POST['status'], $_POST['lead_id']]);
    header('Location: /admin-leads');
    exit;
}

require_once __DIR__ . '/includes/header.php';
$db = getLeadsDb();
$filter = $_GET['status'] ?? '';
$where = $filter ? "WHERE status = '$filter'" : '';
$leads = $db->query("SELECT * FROM leads $where ORDER BY created_at DESC")->fetchAll();

$totalLeads = $db->query("SELECT COUNT(*) FROM leads")->fetchColumn();
$newLeads = $db->query("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn();
$contactedLeads = $db->query("SELECT COUNT(*) FROM leads WHERE status = 'contacted'")->fetchColumn();
$todayLeads = $db->query("SELECT COUNT(*) FROM leads WHERE date(created_at) = date('now')")->fetchColumn();
?>

<style>
.admin-leads { max-width: 1200px; margin: 32px auto; padding: 0 24px; }
.page-header { margin-bottom: 24px; }
.page-header h1 { font-size: 1.5rem; color: var(--text-primary); margin-bottom: 4px; }
.page-header p { color: var(--text-muted); font-size: 0.9rem; }
.stats-bar { display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
.stat-box { background: var(--bg-card); border: 1px solid var(--bg-border); border-radius: 10px; padding: 16px 20px; min-width: 140px; }
.stat-box .num { font-size: 1.6rem; font-weight: 700; color: var(--text-primary); }
.stat-box .lbl { font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; }
.filter-tabs { display: flex; gap: 8px; margin-bottom: 20px; }
.filter-tabs a { padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; color: var(--text-muted); background: var(--bg-card); border: 1px solid var(--bg-border); }
.filter-tabs a.active { background: var(--accent); color: #fff; border-color: var(--accent); }
.lead-card { background: var(--bg-card); border: 1px solid var(--bg-border); border-radius: 10px; padding: 18px 22px; margin-bottom: 12px; }
.lead-card .top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
.lead-card .name { font-weight: 700; color: var(--text-primary); font-size: 1rem; }
.lead-card .meta { font-size: 0.78rem; color: var(--text-muted); }
.lead-card .details { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; font-size: 0.85rem; margin-bottom: 12px; }
.lead-card .detail-row { display: flex; gap: 6px; }
.lead-card .detail-label { color: var(--text-muted); }
.lead-card .detail-val { color: var(--text-secondary); }
.lead-card .actions { display: flex; gap: 10px; align-items: center; }
.status-badge { font-size: 0.7rem; font-weight: 700; padding: 3px 8px; border-radius: 10px; text-transform: uppercase; }
.status-new { background: rgba(59,130,246,0.15); color: #3b82f6; }
.status-contacted { background: rgba(34,197,94,0.15); color: #22c55e; }
.btn-contact { background: transparent; border: 1px solid var(--bg-border); color: var(--text-secondary); padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; cursor: pointer; }
.btn-contact:hover { border-color: var(--accent); color: var(--accent); }
.btn-export { background: var(--accent); color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; text-decoration: none; display: inline-block; }
.empty-state { text-align: center; padding: 48px; color: var(--text-muted); }
</style>

<div class="admin-leads">
    <div class="page-header">
        <h1>Seller Leads Management</h1>
        <p>Track and manage consignment enquiries from sellers.</p>
    </div>

    <div class="stats-bar">
        <div class="stat-box"><div class="num"><?= $totalLeads ?></div><div class="lbl">Total Leads</div></div>
        <div class="stat-box"><div class="num" style="color:#3b82f6"><?= $newLeads ?></div><div class="lbl">New</div></div>
        <div class="stat-box"><div class="num" style="color:#22c55e"><?= $contactedLeads ?></div><div class="lbl">Contacted</div></div>
        <div class="stat-box"><div class="num" style="color:var(--accent)"><?= $todayLeads ?></div><div class="lbl">Today's</div></div>
    </div>

    <div class="filter-tabs">
        <a href="/admin-leads" class="<?= !$filter ? 'active' : '' ?>">All</a>
        <a href="/admin-leads?status=new" class="<?= $filter === 'new' ? 'active' : '' ?>">New</a>
        <a href="/admin-leads?status=contacted" class="<?= $filter === 'contacted' ? 'active' : '' ?>">Contacted</a>
        <a href="/admin-leads?action=export" class="btn-export" style="margin-left:auto;">Export CSV</a>
    </div>

    <?php if (empty($leads)): ?>
    <div class="empty-state">No leads found.</div>
    <?php else: ?>
    <?php foreach ($leads as $lead): ?>
    <div class="lead-card">
        <div class="top">
            <div>
                <div class="name"><?= htmlspecialchars($lead['seller_name']) ?></div>
                <div class="meta"><?= date('M j, Y g:i a', strtotime($lead['created_at'])) ?></div>
            </div>
            <span class="status-badge status-<?= $lead['status'] ?>"><?= $lead['status'] ?></span>
        </div>
        <div class="details">
            <div class="detail-row"><span class="detail-label">Phone:</span><span class="detail-val"><?= htmlspecialchars($lead['seller_phone']) ?></span></div>
            <div class="detail-row"><span class="detail-label">Email:</span><span class="detail-val"><?= htmlspecialchars($lead['seller_email']) ?></span></div>
            <div class="detail-row"><span class="detail-label">Asset:</span><span class="detail-val"><?= htmlspecialchars($lead['asset_type']) ?></span></div>
            <div class="detail-row"><span class="detail-label">Province:</span><span class="detail-val"><?= htmlspecialchars($lead['province']) ?></span></div>
            <?php if ($lead['auction_name']): ?>
            <div class="detail-row"><span class="detail-label">Target:</span><span class="detail-val"><?= htmlspecialchars($lead['auction_name']) ?></span></div>
            <?php endif; ?>
        </div>
        <div class="actions">
            <?php if ($lead['status'] === 'new'): ?>
            <form method="POST" style="display:inline"><input type="hidden" name="lead_id" value="<?= $lead['id'] ?>"><input type="hidden" name="status" value="contacted"><button type="submit" class="btn-contact">Mark Contacted</button></form>
            <?php endif; ?>
            <a href="mailto:<?= htmlspecialchars($lead['seller_email']) ?>" class="btn-contact">Email</a>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>