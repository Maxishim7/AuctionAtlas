<?php
/**
 * AuctionAtlas - Leads Database (SQLite)
 */

function getLeadsDb(): PDO {
    $dbPath = __DIR__ . '/../data/leads.db';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS leads (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            asset_type      TEXT NOT NULL,
            value_range     TEXT NOT NULL,
            province        TEXT NOT NULL,
            timeline        TEXT,
            seller_name     TEXT NOT NULL,
            seller_phone    TEXT NOT NULL,
            seller_email    TEXT NOT NULL,
            description     TEXT,
            auction_name    TEXT,
            status          TEXT DEFAULT 'new',
            ip_address      TEXT,
            created_at      TEXT DEFAULT (datetime('now'))
        )
    ");
    return $pdo;
}

function submitLead(array $data): array {
    if (!empty($data['website'])) return ['success' => false, 'error' => 'Rejected'];
    $assetType  = trim(htmlspecialchars($data['asset_type']   ?? ''));
    $valueRange = trim(htmlspecialchars($data['value_range']  ?? ''));
    $province   = trim(htmlspecialchars($data['province']     ?? ''));
    $timeline   = trim(htmlspecialchars($data['timeline']     ?? ''));
    $name       = trim(htmlspecialchars($data['seller_name']  ?? ''));
    $phone      = trim(htmlspecialchars($data['seller_phone'] ?? ''));
    $email      = filter_var(trim($data['seller_email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $desc       = trim(htmlspecialchars($data['description']  ?? ''));
    $auctName   = trim(htmlspecialchars($data['auction_name'] ?? ''));
    $ip         = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!$assetType) return ['success' => false, 'error' => 'Please select an asset type.'];
    if (!$province)  return ['success' => false, 'error' => 'Please select your province.'];
    if (strlen($name) < 2) return ['success' => false, 'error' => 'Please enter your name.'];
    if (strlen($phone) < 9) return ['success' => false, 'error' => 'Please enter a valid phone number.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['success' => false, 'error' => 'Please enter a valid email address.'];
    $db = getLeadsDb();
    $countStmt = $db->prepare("SELECT COUNT(*) FROM leads WHERE ip_address = ? AND created_at > datetime('now', '-1 day')");
    $countStmt->execute([$ip]);
    if ($countStmt->fetchColumn() >= 5) return ['success' => false, 'error' => 'Too many submissions. Please try again tomorrow.'];
    $db->prepare("INSERT INTO leads (asset_type, value_range, province, timeline, seller_name, seller_phone, seller_email, description, auction_name, ip_address) VALUES (?,?,?,?,?,?,?,?,?,?)")
       ->execute([$assetType, $valueRange, $province, $timeline, $name, $phone, $email, $desc, $auctName, $ip]);
    return ['success' => true];
}