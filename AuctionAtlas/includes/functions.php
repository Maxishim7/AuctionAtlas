<?php
/**
 * Auction Atlas - Core Functions
 * 
 * Central data loading and utility functions for the platform.
 * All pages use this file to access auction data from the JSON source.
 */

// Cache loaded data to avoid redundant file reads within a single request
$GLOBALS['_auction_data_cache'] = null;

/**
 * Load auction data from JSON file
 * Implements single-load caching to prevent redundant file reads
 * 
 * @return array Array of auction house data
 */
function loadAuctionData() {
    if ($GLOBALS['_auction_data_cache'] !== null) {
        return $GLOBALS['_auction_data_cache'];
    }
    
    $jsonPath = __DIR__ . '/../data/auctions.json';
    
    if (!file_exists($jsonPath)) {
        return [];
    }
    
    $json = file_get_contents($jsonPath);
    $data = json_decode($json, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [];
    }
    
    $GLOBALS['_auction_data_cache'] = $data;
    return $data;
}

/**
 * Get a single auction by ID
 * 
 * @param int $id Auction ID
 * @return array|null Auction data or null if not found
 */
function getAuctionById($id) {
    $data = loadAuctionData();
    foreach ($data as $auction) {
        if (isset($auction['id']) && (int)$auction['id'] === (int)$id) {
            return $auction;
        }
    }
    return null;
}

/**
 * Get all unique provinces from auction data
 * 
 * @return array Sorted array of province names
 */
function getAllProvinces() {
    $data = loadAuctionData();
    $provinces = [];
    foreach ($data as $auction) {
        if (!empty($auction['provincial_reach'])) {
            foreach ($auction['provincial_reach'] as $province) {
                if (!empty($province) && $province !== 'National') {
                    $provinces[$province] = true;
                }
            }
        }
    }
    $result = array_keys($provinces);
    sort($result);
    return $result;
}

/**
 * Get all unique categories from auction data
 * 
 * @return array Sorted array of category names
 */
function getAllCategories() {
    $data = loadAuctionData();
    $categories = [];
    foreach ($data as $auction) {
        if (!empty($auction['categories_auctioned'])) {
            foreach ($auction['categories_auctioned'] as $cat) {
                if (!empty($cat)) {
                    // Normalize category to unified name
                    $normalized = normalizeCategory($cat);
                    $categories[$normalized] = true;
                }
            }
        }
    }
    $result = array_keys($categories);
    sort($result);
    return $result;
}

/**
 * Normalize a raw category name to unified master category
 * Uses the canonical categories from category-map.php
 * 
 * @param string $category Raw category name
 * @return string Unified category name
 */
function normalizeCategory($category) {
    require_once __DIR__ . '/category-map.php';
    return normaliseCategory($category);
}

/**
 * Extract numeric premium value from string like "10-15%" or "10%"
 * Returns the average if a range, or the single value
 * 
 * @param string|null $premium Premium string
 * @return float Numeric premium percentage
 */
function parsePremium($premium) {
    if (empty($premium)) return 10; // Default
    
    // Remove % sign
    $clean = str_replace('%', '', $premium);
    
    // Check for range (e.g., "10-15")
    if (strpos($clean, '-') !== false) {
        $parts = explode('-', $clean);
        $low = floatval(trim($parts[0]));
        $high = floatval(trim($parts[1]));
        return ($low + $high) / 2;
    }
    
    return floatval(trim($clean));
}

/**
 * Parse years operating string to numeric value
 * 
 * @param string|null $years Years string like "50+" or "10+"
 * @return int Numeric years
 */
function parseYears($years) {
    if (empty($years)) return 0;
    return intval(str_replace('+', '', $years));
}

/**
 * Paginate an array of results
 * 
 * @param array $items All items
 * @param int $page Current page (1-based)
 * @param int $perPage Items per page
 * @return array ['items' => array, 'total' => int, 'pages' => int, 'current' => int]
 */
function paginate($items, $page = 1, $perPage = 9) {
    $total = count($items);
    $pages = max(1, ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'items' => array_slice($items, $offset, $perPage),
        'total' => $total,
        'pages' => $pages,
        'current' => $page
    ];
}

/**
 * Sanitize output for HTML display
 * 
 * @param string $str Input string
 * @return string Escaped string safe for HTML output
 */
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Get the current page name for navigation highlighting
 * 
 * @return string Current page filename
 */
function getCurrentPage() {
    return basename($_SERVER['PHP_SELF']);
}

/**
 * Generate pagination HTML
 * 
 * @param int $currentPage Current page number
 * @param int $totalPages Total number of pages
 * @param string $baseUrl Base URL for pagination links
 * @return string HTML pagination markup
 */
function renderPagination($currentPage, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return '';
    
    // Ensure baseUrl has proper query string separator
    $separator = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    
    $html = '<nav class="flex justify-center mt-8" aria-label="Pagination">';
    $html .= '<div class="flex items-center gap-2">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . ($currentPage - 1) . '" class="px-4 py-2 rounded-lg bg-slate-800/10 backdrop-blur border border-white/20 text-slate-300 hover:bg-[#1F4E79] hover:text-white transition-all">';
        $html .= '<i data-lucide="chevron-left" class="w-4 h-4"></i></a>';
    }
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $html .= '<a href="' . $baseUrl . $separator . 'page=1" class="px-4 py-2 rounded-lg bg-slate-800/10 backdrop-blur border border-white/20 text-slate-300 hover:bg-[#1F4E79] hover:text-white transition-all">1</a>';
        if ($start > 2) {
            $html .= '<span class="px-2 text-slate-400">...</span>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i === $currentPage) {
            $html .= '<span class="px-4 py-2 rounded-lg bg-[#1F4E79] text-white font-semibold">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $baseUrl . $separator . 'page=' . $i . '" class="px-4 py-2 rounded-lg bg-slate-800/10 backdrop-blur border border-white/20 text-slate-300 hover:bg-[#1F4E79] hover:text-white transition-all">' . $i . '</a>';
        }
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<span class="px-2 text-slate-400">...</span>';
        }
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . $totalPages . '" class="px-4 py-2 rounded-lg bg-slate-800/10 backdrop-blur border border-white/20 text-slate-300 hover:bg-[#1F4E79] hover:text-white transition-all">' . $totalPages . '</a>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . $separator . 'page=' . ($currentPage + 1) . '" class="px-4 py-2 rounded-lg bg-slate-800/10 backdrop-blur border border-white/20 text-slate-300 hover:bg-[#1F4E79] hover:text-white transition-all">';
        $html .= '<i data-lucide="chevron-right" class="w-4 h-4"></i></a>';
    }
    
    $html .= '</div></nav>';
    
    return $html;
}

/**
 * Map auction house names to their logo slugs
 * This handles special cases where the name doesn't slugify cleanly
 * 
 * @param string $name Auction house name
 * @return string Logo slug
 */
function getAuctionLogoSlug($name) {
    $nameMappings = [
        'Aucor Auctioneers' => 'aucor-auctioneers',
        'Aucor Auctioneers Bloemfontein' => 'aucor-auctioneers',
        'Bidders Choice' => 'bidders-choice',
        'High Street Auctions' => 'high-street-auctions',
        'Prime Auctions' => 'prime-auctions',
        'Auction Nation' => 'auction-nation',
        'Auction Nation Cape Town' => 'auction-nation',
        'SA Auction Group' => 'sa-auction-group',
        'SA Group' => 'sa-auction-group',
        'Claremart Auctioneers' => 'claremart-auctioneers',
        "Van's Auctioneers" => 'vans-auctioneers',
        'Park Village Auctions' => 'auction-nation',
        'WH Auctioneers' => 'wh-auctioneers',
        'Auction Operation' => 'auction-operation',
        'GoBid' => 'gobid',
        'Johannesburg Auctioneers' => 'johannesburg-auctioneers',
        'Old Johannesburg Warehouse Auctioneers' => 'old-johanessburg-warehouse-auctioneers',
        'Marietjie Keet Auctioneers' => 'marietjie-keet-auctioneers',
        'Cahi Auctioneers' => 'cahi-auctioneers',
        'Strauss & Co Fine Art Auctioneers' => 'strauss-&-co-fine-arts-auctioneers',
        'Nuco Auctioneers' => 'nuco-auctioneers',
        'Grand Oak Auctions' => 'grand-oak-auctions',
        'Traveling Auctioneers SA' => 'traveling-auctioneers-sa',
        'Bernardi Auctioneers' => 'bernadi-auctioneers',
        'AuctionInc' => 'auctioninc',
        'Cape Auctioneers' => 'cape-auctioneers',
        'WCT Auctions' => 'wct-auctions',
        'Ambassador Auctioneers' => 'ambassador-auction',
        'Westgate Walding Auctions' => 'westgate-walding-auctions',
        'Stephan Welz & Co' => 'stephen-welz-&-co',
        'Auction 24' => 'auction-24',
        'Dynamic Auctioneers' => 'dynamic-auctioneers',
        'Riley Auctioneers' => 'riley-auctioneers',
        'Mogale Auctioneers' => 'mogale-auctioneers',
        'Home & Hectare' => 'home-&-hector',
        'Venditor Auctioneers' => 'venditor-auctioneers',
        'BidEasy Auctions' => 'bideasy-auctions',
        'Liquidity Services SA' => 'liquidity-services-sa',
        'Eli Stroh Auctioneers' => 'eli-stroh-auctioneers',
        'Broll Auctions and Sales' => 'broll-auctions-&-sales',
        'Brocor Auctioneers' => 'brocor-auctioneers',
        'Michael James Organisation' => 'michael-james-organisations',
        'Ian Wyles Auctioneers' => 'ian-wyles-auctioneers',
        'Peter Maskell Auctions cc' => 'peter-maskell-auctions-cc',
        'BidX1 South Africa' => 'bidx1-south-africa',
        'Crosstate Auctioneers' => 'crosstate-auctioneers'
    ];
    
    // Check for exact match first
    if (isset($nameMappings[$name])) {
        return $nameMappings[$name];
    }
    
    // Try partial match (contains)
    foreach ($nameMappings as $key => $slug) {
        if (strpos($name, $key) !== false || strpos($key, $name) !== false) {
            return $slug;
        }
    }
    
    // Fallback: normalize the name
    return strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($name, '-')));
}

/**
 * Get the logo path for an auction house
 * Uses the mapping for proper slug resolution
 * 
 * @param string $name Auction house name
 * @return string Logo path or default fallback
 */
function getAuctionLogo($name) {
    // Get the mapped slug
    $slug = getAuctionLogoSlug($name);
    
    $path = "/assets/logos/{$slug}.png";
    
    // Check if the file exists
    $fullPath = dirname(__FILE__, 2) . '/assets/logos/' . $slug . '.png';
    if (file_exists($fullPath)) {
        return $path;
    }
    
    // Fallback to default logo
    return "/assets/logos/default.png";
}
