<?php
/**
 * AuctionAtlas - Submit Lead Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/includes/leads-db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

echo json_encode(submitLead($_POST));