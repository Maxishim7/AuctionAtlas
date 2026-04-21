<?php
/**
 * AuctionAtlas - Seller Data Helpers
 */

require_once __DIR__ . '/category-map.php';

function getAllSellerData(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $file = __DIR__ . '/../data/sellers.json';
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    $cache = $data['houses'] ?? [];
    return $cache;
}

/**
 * Match a seller entry to an auction house by name (partial, case-insensitive)
 * This is the canonical matching function — always use this, never hardcode IDs
 */
function findAuctionBySellerName(string $sellerName, array $allAuctions): ?array {
    $needle = strtolower(trim($sellerName));
    // Pass 1: exact match
    foreach ($allAuctions as $a) {
        $hay = strtolower(trim($a['auction_house_name'] ?? $a['name'] ?? ''));
        if ($hay === $needle) return $a;
    }
    // Pass 2: one contains the other
    foreach ($allAuctions as $a) {
        $hay = strtolower(trim($a['auction_house_name'] ?? $a['name'] ?? ''));
        if (str_contains($hay, $needle) || str_contains($needle, $hay)) return $a;
    }
    // Pass 3: first significant word match (handles "Aucor" vs "Aucor Auctioneers")
    $needleWords = explode(' ', $needle);
    $needleFirst = $needleWords[0];
    if (strlen($needleFirst) >= 4) {
        foreach ($allAuctions as $a) {
            $hay = strtolower(trim($a['auction_house_name'] ?? $a['name'] ?? ''));
            if (str_contains($hay, $needleFirst)) return $a;
        }
    }
    return null;
}

/**
 * Get all seller houses merged with scored auction data
 * Only returns houses that could be matched to auctions.json
 */
function getAllSellerHouses(): array {
    require_once __DIR__ . '/scoring.php';
    $allAuctions = getAllScoredAuctions();
    $sellerData  = getAllSellerData();

    $result = [];
    foreach ($sellerData as $s) {
        if (!($s['accepts_consignments'] ?? false)) continue;
        $auction = findAuctionBySellerName($s['name'], $allAuctions);
        if (!$auction) continue; // skip if no match found in auctions.json
        $result[] = array_merge($auction, ['seller' => $s]);
    }
    return $result;
}

/**
 * Get seller data for a single auction house by its scored auction array
 */
function getSellerDataForAuction(array $auction): ?array {
    $sellerData = getAllSellerData();
    $aName = strtolower(trim($auction['auction_house_name'] ?? $auction['name'] ?? ''));
    foreach ($sellerData as $s) {
        $sName = strtolower(trim($s['name']));
        if ($sName === $aName || str_contains($aName, $sName) || str_contains($sName, $aName)) {
            return $s;
        }
    }
    return null;
}

/**
 * Auto-generate performance badges — data-driven, never paid
 */
function getSellerBadges(array $house): array {
    $badges = [];
    $s = $house['seller'];
    if ($s['payout_days_min'] <= 7)                              $badges[] = ['label' => 'Fastest Payout',  'type' => 'fast'];
    if ($s['commission_max'] <= 10 && $s['commission_max'] > 0)  $badges[] = ['label' => 'Low Commission',  'type' => 'low'];
    if ($s['clearance_rate'] >= 82)                              $badges[] = ['label' => 'Top Clearance',   'type' => 'top'];
    if ($s['national_reach'])                                    $badges[] = ['label' => 'National Reach',  'type' => 'national'];
    if (count($s['categories']) <= 2)                            $badges[] = ['label' => 'Specialist',      'type' => 'specialist'];
    return $badges;
}

/**
 * Filter seller houses from GET params
 */
function filterSellerHouses(array $houses, array $params): array {
    return array_values(array_filter($houses, function($h) use ($params) {
        $s = $h['seller'];
        if (!empty($params['categories'])) {
            $match = false;
            foreach ($params['categories'] as $cat) {
                foreach ($s['categories'] as $sc) {
                    $normSc = normaliseCategory($sc);
                    $normCat = normaliseCategory($cat);
                    if ($normSc === $normCat) { $match = true; break 2; }
                }
            }
            if (!$match) return false;
        }
        if (!empty($params['commission_max']) && $s['commission_max'] > intval($params['commission_max']) && $s['commission_max'] > 0) return false;
        if (!empty($params['payout'])) {
            if ($params['payout'] === 'under7'  && $s['payout_days_min'] > 7)  return false;
            if ($params['payout'] === 'under14' && $s['payout_days_min'] > 14) return false;
        }
        if (!empty($params['grades'])) {
            $grade = substr($h['scores']['grade'] ?? 'C', 0, 1);
            if (!in_array($grade, $params['grades'])) return false;
        }
        if (!empty($params['clearance']) && $params['clearance'] === 'high' && $s['clearance_rate'] < 75) return false;
        return true;
    }));
}

/**
 * Sort seller houses
 */
function sortSellerHouses(array $houses, string $sort): array {
    usort($houses, function($a, $b) use ($sort) {
        return match($sort) {
            'commission_low'  => ($a['seller']['commission_max'] ?: 99) <=> ($b['seller']['commission_max'] ?: 99),
            'payout_fast'     => $a['seller']['payout_days_min'] <=> $b['seller']['payout_days_min'],
            'trust_high'      => $b['scores']['trust'] <=> $a['scores']['trust'],
            'clearance_high'  => $b['seller']['clearance_rate'] <=> $a['seller']['clearance_rate'],
            default           => ($b['seller']['featured'] <=> $a['seller']['featured'])
                              ?: ($b['scores']['trust'] <=> $a['scores']['trust']),
        };
    });
    return $houses;
}