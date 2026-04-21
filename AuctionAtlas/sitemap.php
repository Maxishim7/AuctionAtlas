<?php
/**
 * Auction Atlas - Dynamic Sitemap Generator
 * 
 * Generates XML sitemap dynamically from pages and auction data
 * Run via cron: 0 2 * * * /usr/bin/php /path/to/sitemap.php
 * 
 * @package AuctionAtlas
 * @version 2.0
 */

// Configuration
define('BASE_URL', 'https://auctionatlas.co.za');
define('CACHE_FILE', __DIR__ . '/cache/sitemap-cache.json');
define('CACHE_DURATION', 3600); // 1 hour

// Set content type
header('Content-Type: application/xml; charset=utf-8');

// Start output buffering
ob_start();

// Static pages array with SEO priorities:
// Priority levels:
// Homepage:           1.0
// Province pages:     0.9
// City pages:         0.8
// Auctioneer pages:   0.8
// City+cat pages:     0.7
// Blog posts:         0.6
// Tool pages:         0.5

$staticPages = [
    // Homepage - highest priority
    [
        'loc' => '',
        'priority' => '1.0',
        'changefreq' => 'daily',
        'lastmod' => date('Y-m-d')
    ],
    // Core pages - using routed URLs
    [
        'loc' => 'directory',
        'priority' => '0.9',
        'changefreq' => 'daily',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'best-auction-houses',
        'priority' => '0.8',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'seller-guide',
        'priority' => '0.8',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'compare',
        'priority' => '0.8',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'match',
        'priority' => '0.7',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'risk-scanner',
        'priority' => '0.6',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'fee-calculator',
        'priority' => '0.6',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'strategy-simulator',
        'priority' => '0.6',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'check',
        'priority' => '0.5',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'education',
        'priority' => '0.5',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'blog',
        'priority' => '0.5',
        'changefreq' => 'daily',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'prep-check',
        'priority' => '0.4',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'scam-awareness',
        'priority' => '0.4',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ],
    [
        'loc' => 'sell',
        'priority' => '0.7',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ]
];

// Blog posts (static examples - can be dynamic)
$blogPosts = [
    ['slug' => 'first-time-buyer-guide', 'lastmod' => '2024-01-15', 'priority' => '0.6'],
    ['slug' => 'auction-strategies-2024', 'lastmod' => '2024-02-01', 'priority' => '0.6'],
    ['slug' => 'property-auction-tips', 'lastmod' => '2024-02-15', 'priority' => '0.6']
];

// Categories - 10 canonical categories
$categories = [
    'property', 'land-farms', 'vehicles', 'agricultural-livestock', 
    'industrial-mining', 'art-antiques', 'household-furniture', 
    'salvage-liquidation', 'government-corporate', 'general-assets'
];

// Provinces
$provinces = [
    'gauteng', 'western-cape', 'kwazulu-natal', 'eastern-cape', 
    'free-state', 'mpumalanga', 'limpopo', 'north-west', 'northern-cape'
];

// Cities (44 major SA cities)
$cities = [
    'johannesburg', 'pretoria', 'centurion', 'midrand', 'cape-town', 'durban', 
    'port-elizabeth', 'east-london', 'bloemfontein', 'nelspruit', 'polokwane', 
    'rustenburg', 'kimberley', 'pietermaritzburg', 'stellenbosch', 'george', 
    'witbank', 'vanderbijlpark', 'roodepoort', 'randburg', 'sandton', 'soweto', 
    'benoni', 'boksburg', 'germiston', 'springs', 'krugersdorp', 'upington', 
    'klerksdorp', 'potchefstroom', 'paarl', 'worcester', 'knysna', 'mossel-bay', 
    'grahamstown', 'queenstown', 'umhlanga', 'ballito', 'newcastle', 'richard-bay', 
    'secunda', 'tzaneen', 'thohoyandou'
];

// Function to get auctions from CSV
function getAuctionsFromCSV($csvFile) {
    $auctions = [];
    if (file_exists($csvFile)) {
        $handle = fopen($csvFile, 'r');
        if ($handle) {
            $headers = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($headers, $row);
                $auctions[] = $data;
            }
            fclose($handle);
        }
    }
    return $auctions;
}

// Function to generate URL-safe slug
function generateSlug($name) {
    $name = strtolower($name);
    $name = preg_replace('/[^a-z0-9\s-]/', '', $name);
    $name = preg_replace('/[\s-]+/', '-', $name);
    $name = trim($name, '-');
    return $name;
}

// Build URLs array
$urls = [];

// Add static pages
foreach ($staticPages as $page) {
    $loc = $page['loc'] === '' ? BASE_URL : BASE_URL . '/' . $page['loc'];
    $urls[] = [
        'loc' => $loc,
        'priority' => $page['priority'],
        'changefreq' => $page['changefreq'],
        'lastmod' => $page['lastmod']
    ];
}

// Add blog posts
foreach ($blogPosts as $post) {
    $urls[] = [
        'loc' => BASE_URL . '/blog-post.php?slug=' . $post['slug'],
        'priority' => $post['priority'],
        'changefreq' => 'weekly',
        'lastmod' => $post['lastmod']
    ];
}

// Add categories
foreach ($categories as $category) {
    $urls[] = [
        'loc' => BASE_URL . '/category.php?type=' . $category,
        'priority' => '0.7',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ];
}

// Add province pages (9 pages) - priority 0.9
foreach ($provinces as $province) {
    $urls[] = [
        'loc' => BASE_URL . '/auctions/' . $province,
        'priority' => '0.9',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ];
}

// Add city pages (44 pages) - priority 0.8
foreach ($cities as $city) {
    $urls[] = [
        'loc' => BASE_URL . '/auctions/' . $city,
        'priority' => '0.8',
        'changefreq' => 'weekly',
        'lastmod' => date('Y-m-d')
    ];
}

// Add city+category pages (440 pages) - priority 0.7
foreach ($cities as $city) {
    foreach ($categories as $category) {
        $urls[] = [
            'loc' => BASE_URL . '/auctions/' . $city . '/' . $category,
            'priority' => '0.7',
            'changefreq' => 'weekly',
            'lastmod' => date('Y-m-d')
        ];
    }
}

// Add auctioneer profile pages (46 pages) - priority 0.8
$auctionJson = __DIR__ . '/data/auctions.json';
if (file_exists($auctionJson)) {
    $auctionData = json_decode(file_get_contents($auctionJson), true);
    foreach ($auctionData as $house) {
        $provinceSlug = strtolower(preg_replace('/[^a-z0-9]/', '-', $house['province'] ?? 'gauteng'));
        $nameSlug = strtolower(preg_replace('/[^a-z0-9]/', '-', $house['auction_house_name'] ?? ''));
        if ($provinceSlug && $nameSlug) {
            $urls[] = [
                'loc' => BASE_URL . '/auctioneer/' . $provinceSlug . '/' . $nameSlug,
                'priority' => '0.8',
                'changefreq' => 'monthly',
                'lastmod' => date('Y-m-d')
            ];
        }
    }
}

// Add auction houses from CSV (limit to 1000 for performance)
$csvFile = __DIR__ . '/data/upcoming-auctions.csv';
$auctions = getAuctionsFromCSV($csvFile);
$auctionCount = 0;
$maxAuctions = 1000;

foreach ($auctions as $auction) {
    if ($auctionCount >= $maxAuctions) break;
    
    // Use auction name for URL
    $name = $auction['auction_name'] ?? $auction['Auction'] ?? 'auction';
    $slug = generateSlug($name);
    $id = $auction['id'] ?? $auctionCount + 1;
    
    $urls[] = [
        'loc' => BASE_URL . '/profile.php?id=' . $id,
        'priority' => '0.7',
        'changefreq' => 'monthly',
        'lastmod' => date('Y-m-d')
    ];
    
    $auctionCount++;
}

// Remove duplicates
$seen = [];
$uniqueUrls = [];
foreach ($urls as $url) {
    $key = $url['loc'];
    if (!isset($seen[$key])) {
        $seen[$key] = true;
        $uniqueUrls[] = $url;
    }
}
$urls = $uniqueUrls;

// Output XML
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $url) {
    echo '  <url>' . "\n";
    echo '    <loc>' . htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8') . '</loc>' . "\n";
    echo '    <lastmod>' . $url['lastmod'] . '</lastmod>' . "\n";
    echo '    <changefreq>' . $url['changefreq'] . '</changefreq>' . "\n";
    echo '    <priority>' . $url['priority'] . '</priority>' . "\n";
    echo '  </url>' . "\n";
}

echo '</urlset>';

// Cache the output
$output = ob_get_contents();
ob_end_flush();

// Optionally save to cache file
$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}
file_put_contents(CACHE_FILE, $output);
