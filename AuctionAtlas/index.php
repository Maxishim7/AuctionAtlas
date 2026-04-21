<?php
/**
 * Auction Atlas - Homepage
 * 
 * Hero section, feature grid, category preview,
 * trust map preview, and CTA section.
 */

$pageTitle = 'Home';
require_once __DIR__ . '/includes/scoring.php';
require_once __DIR__ . '/includes/riskLogic.php';

// Load all scored auctions
$auctions = getAllScoredAuctions();
$nationalAverages = getNationalRiskAverages();
$allCategories = getAllCategories();

// Calculate stats
$totalAuctions = count($auctions);
$avgTrust = $nationalAverages['avgTrust'];
$avgRisk = $nationalAverages['avgRisk'];
$categoryCount = count($allCategories);

// Seller stats for the sell snippet
$sellerHousesCount = 31;
$minPayoutDays = 7;

// Prepare map data
$mapData = [];
foreach ($auctions as $a) {
    foreach ($a['branches'] as $branch) {
        $mapData[] = [
            'name' => $a['name'],
            'city' => $branch,
            'province' => $a['province'],
            'trust' => $a['scores']['trust'],
        ];
    }
}

// Load upcoming auctions from CSV
$auctionEvents = [];
$csvFile = __DIR__ . '/data/Upcoming-Auctions-In-SA.csv';

/**
 * Parse the new CSV date format: "MON 20 APR AT 11:00"
 * Also handles prefixes like "ONLINE AUCTION LOTS CLOSING: TUE 05 MAY AT 12:00"
 * Returns ['date' => 'YYYY-MM-DD', 'time' => 'HH:MM'] or null on failure.
 */
function parseAuctionDateTime(string $raw): ?array {
    if (empty(trim($raw))) return null;

    // Extract the date pattern wherever it appears in the string
    if (!preg_match(
        '/\b(MON|TUE|WED|THU|FRI|SAT|SUN)\s+(\d{1,2})\s+(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC)\s+AT\s+(\d{1,2}:\d{2})/i',
        $raw, $m
    )) {
        return null;
    }

    $day  = (int)$m[2];
    $mon  = strtoupper($m[3]);
    $time = $m[4];
    $year = (int)date('Y');

    $monthMap = [
        'JAN'=>1,'FEB'=>2,'MAR'=>3,'APR'=>4,'MAY'=>5,'JUN'=>6,
        'JUL'=>7,'AUG'=>8,'SEP'=>9,'OCT'=>10,'NOV'=>11,'DEC'=>12,
    ];
    if (!isset($monthMap[$mon])) return null;
    $mth = $monthMap[$mon];

    // If the date has already passed this year, push to next year
    $today     = (int)date('Ymd');
    $candidate = (int)sprintf('%04d%02d%02d', $year, $mth, $day);
    if ($candidate < $today - 1) {
        $year++;
    }

    $dateStr = date('Y-m-d', mktime(0, 0, 0, $mth, $day, $year));
    if (!$dateStr) return null;

    return ['date' => $dateStr, 'time' => $time];
}

/**
 * Map the verbose CSV category string to one of the 10 canonical
 * calendar category slugs used by auction-calendar.js.
 * The CSV category field may contain multiple comma-separated values.
 */
function mapAuctionCategory(string $csvCat): string {
    $c = strtolower($csvCat);

    // Fine art / antiques / jewellery — check before property
    if (str_contains($c, 'fine art')
     || str_contains($c, 'antique')
     || str_contains($c, 'jewel')
     || str_contains($c, 'collectable')
     || str_contains($c, 'numismatic')) return 'art';

    // Agricultural / livestock — check before industrial
    if (str_contains($c, 'livestock')
     || str_contains($c, 'agricultural products')
     || str_contains($c, 'agricultural vehicle')
     || str_contains($c, 'agricultural machine')
     || str_contains($c, 'agricultural property')) return 'agri';

    // Industrial / mining / plant
    if (str_contains($c, 'mining')
     || str_contains($c, 'industrial machinery')
     || str_contains($c, 'plant, machinery')
     || str_contains($c, 'construction')
     || str_contains($c, 'petrochemical')
     || str_contains($c, 'industrial property')) return 'industrial';

    // Salvage / liquidation / repossessed
    if (str_contains($c, 'salvage')
     || str_contains($c, 'liquidat')
     || str_contains($c, 'repossessed')
     || str_contains($c, 'business rescue')) return 'salvage';

    // Government / municipal
    if (str_contains($c, 'government')
     || str_contains($c, 'municipal')
     || str_contains($c, 'corporate surplus')) return 'gov';

    // Vehicles — retail or commercial
    if (str_contains($c, 'retail vehicle')
     || str_contains($c, 'commercial vehicle')) return 'vehicles';

    // Household / furniture / general room / catering
    if (str_contains($c, 'household')
     || str_contains($c, 'furniture')
     || str_contains($c, 'appliance')
     || str_contains($c, 'catering')
     || str_contains($c, 'general auction room')) return 'household';

    // Property (residential, commercial, development, investment, retail)
    if (str_contains($c, 'residential property')
     || str_contains($c, 'commercial property')
     || str_contains($c, 'development property')
     || str_contains($c, 'investment property')
     || str_contains($c, 'retail property')) return 'property';

    // Land / farms / vacant stands
    if (str_contains($c, 'agricultural property')
     || str_contains($c, 'vacant')) return 'land';

    return 'general';
}

if (file_exists($csvFile) && ($handle = fopen($csvFile, 'r')) !== false) {
    $rawHeaders = fgetcsv($handle);
    if ($rawHeaders) {
        $headers = array_map('trim', $rawHeaders);

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) continue;

            // Pad short rows so array_combine never fails
            $padded = array_pad($row, count($headers), '');
            $data   = array_combine($headers, $padded);

            $rawDateTime = trim($data['Date and Time']            ?? '');
            $rawTitle    = trim($data['Description']              ?? '');
            $rawLocation = trim($data['Location']                 ?? '');
            $rawCategory = trim($data['Category']                 ?? '');
            $rawSource   = trim($data['Location - Auction House'] ?? '');
            $bidOnline   = strtolower(trim($data['Bid online']    ?? '')) === 'yes';

            $parsed = parseAuctionDateTime($rawDateTime);
            if (!$parsed) continue; // skip unparseable rows silently

            $auctionEvents[] = [
                'title'        => $rawTitle ?: 'Auction',
                'start'        => $parsed['date'],               // YYYY-MM-DD for JS
                'time'         => $parsed['time'],               // HH:MM for display
                'location'     => $rawLocation,
                'category'     => mapAuctionCategory($rawCategory), // canonical slug
                'source'       => $rawSource,
                'bid_online'   => $bidOnline,
                'raw_category' => $rawCategory,                  // original text
            ];
        }
    }
    fclose($handle);
}

// ============================================================
// Computed variables for redesigned homepage
// ============================================================

// Category counts
$catCounts = [];
foreach ($allCategories as $cat) {
    $catCounts[$cat] = count(array_filter($auctions, function($a) use ($cat) {
        return in_array($cat, $a['categories'] ?? []);
    }));
}

// Ensure Vehicle is in categories (second position)
if (!in_array('Vehicle', $allCategories)) {
    array_splice($allCategories, 1, 0, ['Vehicle']);
}

// Re-count total after potential additions
$totalAuctions = count($auctions);

require_once __DIR__ . '/includes/header.php'; ?>

<!-- ============================================================
     Section 1: Hero
     ============================================================ -->
<section style="padding:72px 32px 56px;">
    <div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:1fr 420px;gap:64px;align-items:center;">
        
        <!-- Left: Headline + CTAs -->
        <div>
            <div style="display:inline-flex;align-items:center;gap:8px;background:var(--accent-subtle);border:1px solid rgba(59,130,246,0.25);border-radius:20px;padding:4px 12px;margin-bottom:20px;">
                <span style="width:6px;height:6px;border-radius:50%;background:var(--success);display:inline-block;"></span>
                <span style="font-size:0.75rem;color:var(--accent-hover);">South Africa's auction intelligence platform</span>
            </div>
            <h1 style="font-family:'Syne',sans-serif;font-size:3rem;font-weight:800;line-height:1.08;letter-spacing:-0.03em;color:var(--text-primary);margin-bottom:20px;">
                Find auction houses<br>you can <span style="color:var(--accent)">trust</span>
            </h1>
            <p style="font-size:1rem;color:var(--text-secondary);line-height:1.65;max-width:440px;margin-bottom:32px;">
                Compare <?php echo $totalAuctions; ?> auction houses across SA. Trust scores, risk analysis, fee calculators — everything you need before you bid.
            </p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <a href="/directory" class="btn btn-primary" style="padding:13px 28px;font-size:0.95rem;">
                    Explore Directory <span style="margin-left:4px;">→</span>
                </a>
                <a href="/match" class="btn btn-ghost" style="padding:13px 28px;font-size:0.95rem;">
                    Find My Match
                </a>
            </div>
        </div>
        
        <!-- Right: 2×2 Stat Grid -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="stat-card">
                <div class="stat-value" style="color:var(--accent-hover)"><?php echo $totalAuctions; ?></div>
                <div class="stat-label">Auction houses</div>
                <div class="stat-delta up">↑ 3 added this year</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--success)"><?php echo round($avgTrust); ?></div>
                <div class="stat-label">Avg trust score</div>
                <div class="stat-delta">National average</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--warning)"><?php echo round($avgRisk); ?></div>
                <div class="stat-label">Avg risk level</div>
                <div class="stat-delta">Lower = safer</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $categoryCount; ?></div>
                <div class="stat-label">Categories covered</div>
                <div class="stat-delta">Property to livestock</div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     Section 2: Trust Band
     ============================================================ -->
<div style="background:var(--bg-surface);border-top:1px solid var(--bg-border);border-bottom:1px solid var(--bg-border);padding:20px 32px;">
    <div style="max-width:1200px;margin:0 auto;display:flex;gap:48px;flex-wrap:wrap;justify-content:center;">
        <div style="display:flex;align-items:center;gap:10px;font-size:0.82rem;color:var(--text-secondary);">
            <div style="width:28px;height:28px;border-radius:6px;background:var(--success-subtle);display:flex;align-items:center;justify-content:center;color:var(--success);">
                <i data-lucide="check" style="width:14px;height:14px;"></i>
            </div>
            CIPC-verified registration data
        </div>
        <div style="display:flex;align-items:center;gap:10px;font-size:0.82rem;color:var(--text-secondary);">
            <div style="width:28px;height:28px;border-radius:6px;background:var(--accent-subtle);display:flex;align-items:center;justify-content:center;color:var(--accent);">
                <i data-lucide="lock" style="width:14px;height:14px;"></i>
            </div>
            POPIA compliance tracking
        </div>
        <div style="display:flex;align-items:center;gap:10px;font-size:0.82rem;color:var(--text-secondary);">
            <div style="width:28px;height:28px;border-radius:6px;background:var(--success-subtle);display:flex;align-items:center;justify-content:center;color:var(--success);">
                <i data-lucide="clock" style="width:14px;height:14px;"></i>
            </div>
            Updated weekly
        </div>
        <div style="display:flex;align-items:center;gap:10px;font-size:0.82rem;color:var(--text-secondary);">
            <div style="width:28px;height:28px;border-radius:6px;background:var(--warning-subtle);display:flex;align-items:center;justify-content:center;color:var(--warning);">
                <i data-lucide="alert-triangle" style="width:14px;height:14px;"></i>
            </div>
            Risk flags &amp; scam alerts
        </div>
        <div style="display:flex;align-items:center;gap:10px;font-size:0.82rem;color:var(--text-secondary);">
            <div style="width:28px;height:28px;border-radius:6px;background:var(--accent-subtle);display:flex;align-items:center;justify-content:center;color:var(--accent);">
                <i data-lucide="trending-up" style="width:14px;height:14px;"></i>
            </div>
            100-point trust scoring
        </div>
    </div>
</div>

<!-- ============================================================
     Section 3: Auction Calendar (Revamped)
     ============================================================ -->
<section style="padding:56px 32px 40px;" id="calendar-section">
    <div style="max-width:1200px;margin:0 auto;">
        
        <!-- Section header -->
        <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:var(--text-primary);letter-spacing:-0.02em;">Upcoming auctions</h2>
                <p style="font-size:0.85rem;color:var(--text-secondary);margin-top:4px;">Live calendar — updated from official auction house sources</p>
            </div>
            <a href="#calendar-section" style="font-size:0.8rem;color:var(--accent-hover);text-decoration:none;">View full calendar →</a>
        </div>

        <!-- Calendar wrapper -->
        <div id="aa-calendar" style="background:var(--bg-surface);border:1px solid var(--bg-border);border-radius:14px;overflow:hidden;">

            <!-- Toolbar -->
            <div style="padding:14px 20px;border-bottom:1px solid var(--bg-border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <div style="display:flex;align-items:center;gap:6px;">
                    <button id="aa-prev" style="width:32px;height:32px;border-radius:7px;border:1px solid var(--bg-border);background:var(--bg-elevated);color:var(--text-secondary);cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">‹</button>
                    <span id="aa-title" style="font-family:'Syne',sans-serif;font-size:0.95rem;font-weight:700;color:var(--text-primary);min-width:148px;text-align:center;"></span>
                    <button id="aa-next" style="width:32px;height:32px;border-radius:7px;border:1px solid var(--bg-border);background:var(--bg-elevated);color:var(--text-secondary);cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">›</button>
                    <button id="aa-today" style="height:32px;padding:0 14px;border-radius:7px;border:1px solid var(--bg-border);background:var(--bg-elevated);color:var(--text-secondary);cursor:pointer;font-size:0.74rem;font-weight:600;">Today</button>
                </div>
                <div style="display:flex;gap:3px;" id="aa-views">
                    <button data-view="month" style="height:30px;padding:0 12px;border-radius:6px;border:none;background:var(--accent);color:#fff;cursor:pointer;font-size:0.74rem;font-weight:600;">Month</button>
                    <button data-view="week"  style="height:30px;padding:0 12px;border-radius:6px;border:none;background:transparent;color:var(--text-muted);cursor:pointer;font-size:0.74rem;font-weight:600;">Week</button>
                    <button data-view="list"  style="height:30px;padding:0 12px;border-radius:6px;border:none;background:transparent;color:var(--text-muted);cursor:pointer;font-size:0.74rem;font-weight:600;">List</button>
                </div>
            </div>

            <!-- Date filter tabs -->
            <div id="aa-date-filters" style="padding:12px 20px;border-bottom:1px solid var(--bg-border);display:flex;gap:5px;overflow-x:auto;scrollbar-width:none;">
                <button data-filter="all"        style="padding:5px 13px;border-radius:20px;border:none;font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:var(--accent);color:#fff;">All Upcoming <span id="cnt-all" style="background:rgba(255,255,255,0.2);border-radius:10px;font-size:0.65rem;padding:0 5px;margin-left:3px;">—</span></button>
                <button data-filter="today"      style="padding:5px 13px;border-radius:20px;border:1px solid var(--bg-border);font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:transparent;color:var(--text-muted);">Today <span id="cnt-today" style="background:var(--bg-elevated);border-radius:10px;font-size:0.65rem;padding:0 5px;margin-left:3px;color:var(--text-muted);">—</span></button>
                <button data-filter="this-week"  style="padding:5px 13px;border-radius:20px;border:1px solid var(--bg-border);font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:transparent;color:var(--text-muted);">This Week <span id="cnt-this-week" style="background:var(--bg-elevated);border-radius:10px;font-size:0.65rem;padding:0 5px;margin-left:3px;color:var(--text-muted);">—</span></button>
                <button data-filter="next-week"  style="padding:5px 13px;border-radius:20px;border:1px solid var(--bg-border);font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:transparent;color:var(--text-muted);">Next Week <span id="cnt-next-week" style="background:var(--bg-elevated);border-radius:10px;font-size:0.65rem;padding:0 5px;margin-left:3px;color:var(--text-muted);">—</span></button>
                <button data-filter="this-month" style="padding:5px 13px;border-radius:20px;border:1px solid var(--bg-border);font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:transparent;color:var(--text-muted);">This Month <span id="cnt-this-month" style="background:var(--bg-elevated);border-radius:10px;font-size:0.65rem;padding:0 5px;margin-left:3px;color:var(--text-muted);">—</span></button>
                <button data-filter="next-month" style="padding:5px 13px;border-radius:20px;border:1px solid var(--bg-border);font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:transparent;color:var(--text-muted);">Next Month <span id="cnt-next-month" style="background:var(--bg-elevated);border-radius:10px;font-size:0.65rem;padding:0 5px;margin-left:3px;color:var(--text-muted);">—</span></button>
                <button data-filter="past"       style="padding:5px 13px;border-radius:20px;border:1px solid var(--bg-border);font-size:0.74rem;font-weight:600;cursor:pointer;white-space:nowrap;background:transparent;color:var(--text-muted);">Past</button>
            </div>

            <!-- Category filter row -->
            <div id="aa-cat-filters" style="padding:9px 20px;border-bottom:1px solid var(--bg-border);display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
                <span style="font-size:0.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;margin-right:4px;flex-shrink:0;">Category:</span>
                <!-- All toggle -->
                <button data-cat="all" style="display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:16px;border:1px solid var(--bg-border);font-size:0.7rem;font-weight:600;cursor:pointer;background:var(--bg-elevated);color:var(--text-primary);">All</button>
                <!-- Individual categories — JS renders these -->
            </div>

            <!-- Summary strip -->
            <div id="aa-summary" style="padding:8px 20px;border-bottom:1px solid var(--bg-border);font-size:0.75rem;color:var(--text-muted);">Loading auction data…</div>

            <!-- Calendar body (grid or list) -->
            <div id="aa-body">
                <!-- DOW headers for grid view -->
                <div id="aa-dow" style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--bg-border);">
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Mon</div>
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Tue</div>
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Wed</div>
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Thu</div>
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Fri</div>
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Sat</div>
                    <div style="padding:9px 0;text-align:center;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;">Sun</div>
                </div>
                <div id="aa-grid"></div>
            </div>

            <!-- Legend (replaces old one) -->
            <div id="aa-legend" style="padding:12px 20px;border-top:1px solid var(--bg-border);display:flex;gap:14px;flex-wrap:wrap;align-items:center;">
                <!-- Rendered by JS -->
            </div>
        </div>

        <!-- Event detail modal -->
        <div id="aa-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:300;align-items:center;justify-content:center;">
            <div style="background:var(--bg-surface);border:1px solid var(--bg-border);border-radius:14px;padding:28px;max-width:420px;width:90%;position:relative;">
                <button id="aa-modal-close" style="position:absolute;top:14px;right:16px;background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.3rem;line-height:1;">✕</button>
                <div id="aa-modal-cat" style="margin-bottom:12px;"></div>
                <h3 id="aa-modal-title" style="font-family:'Syne',sans-serif;font-size:1.1rem;font-weight:700;color:var(--text-primary);margin-bottom:8px;padding-right:24px;"></h3>
                <div id="aa-modal-date" style="font-size:0.82rem;color:var(--text-muted);margin-bottom:4px;"></div>
                <div id="aa-modal-location" style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:4px;"></div>
                <div id="aa-modal-source" style="font-size:0.82rem;color:var(--text-muted);margin-bottom:4px;"></div>
                <div id="aa-modal-bid" style="margin-bottom:10px;display:none;"></div>
                <a id="aa-modal-link" href="#" class="btn btn-primary" style="font-size:0.82rem;display:inline-flex;align-items:center;gap:6px;">View Auction House →</a>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     Calendar Init
     ============================================================ -->
<!-- DEBUG: <?php echo count($auctionEvents ?? []); ?> events loaded -->
<script>
var AA_EVENTS = <?php echo json_encode($auctionEvents ?? []); ?>;
</script>
<script src="/assets/js/auction-calendar.js"></script>

<!-- ============================================================
     Section 4: Browse by Category
     ============================================================ -->
<section style="padding:48px 32px;">
    <div style="max-width:1200px;margin:0 auto;">
        
        <!-- Section header -->
        <div style="margin-bottom:28px;">
            <h2 style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:var(--text-primary);letter-spacing:-0.02em;">Browse by category</h2>
            <p style="font-size:0.85rem;color:var(--text-secondary);margin-top:4px;">Find auction houses specialising in what you need</p>
        </div>
        
        <!-- Category grid -->
        <?php
        $catIconMap = [
            'Property'              => ['icon' => 'home',           'bg' => 'var(--accent-subtle)',    'color' => 'var(--accent)'],
            'Vehicles'              => ['icon' => 'car',            'bg' => 'var(--success-subtle)',   'color' => 'var(--success)'],
            'Industrial & Machinery'=> ['icon' => 'factory',        'bg' => 'var(--warning-subtle)',   'color' => 'var(--warning)'],
            'Salvage & Liquidation' => ['icon' => 'package-open',   'bg' => 'var(--danger-subtle)',    'color' => 'var(--danger)'],
            'Livestock'             => ['icon' => 'tractor',        'bg' => 'rgba(167,139,250,0.1)',   'color' => '#a78bfa'],
            'Art, Antiques & Collectibles' => ['icon' => 'palette','bg' => 'rgba(52,211,153,0.1)',    'color' => '#34d399'],
            'Books'                 => ['icon' => 'book-open',      'bg' => 'var(--accent-subtle)',    'color' => 'var(--accent)'],
            'General Assets'        => ['icon' => 'package',        'bg' => 'var(--warning-subtle)',   'color' => 'var(--warning)'],
            'Household & Furniture' => ['icon' => 'armchair',       'bg' => 'rgba(52,211,153,0.1)',    'color' => '#34d399'],
        ];
        $topCategories = array_slice($allCategories, 0, 6);
        
        // Ensure Vehicles is in the display (move it to front if it exists)
        if (in_array('Vehicles', $topCategories)) {
            $topCategories = array_diff($topCategories, ['Vehicles']);
            array_unshift($topCategories, 'Vehicles');
        } elseif (in_array('Vehicles', $allCategories)) {
            array_pop($topCategories);
            array_unshift($topCategories, 'Vehicles');
        }
        ?>
        <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:12px;">
            <?php foreach ($topCategories as $cat):
                $iconInfo = $catIconMap[$cat] ?? ['icon' => 'tag', 'bg' => 'var(--accent-subtle)', 'color' => 'var(--accent)'];
                $count = $catCounts[$cat] ?? 0;
                // Generate URL slug that matches CATEGORY_MAP keys
                $slugMap = [
                    'Property' => 'property',
                    'Land & Farms' => 'farms',
                    'Vehicles' => 'vehicles',
                    'Agricultural & Livestock' => 'agricultural',
                    'Industrial & Mining' => 'industrial',
                    'Art, Antiques & Collectibles' => 'art',
                    'Household & Furniture' => 'household',
                    'Salvage & Liquidation' => 'salvage',
                    'Government & Corporate Surplus' => 'government',
                    'General & Movable Assets' => 'general'
                ];
                $slug = $slugMap[$cat] ?? strtolower(str_replace([' ', '&', ','], ['', '', ''], $cat));
            ?>
            <a href="/category/<?php echo $slug; ?>" class="cat-card" style="background:var(--bg-surface);border:1px solid var(--bg-border);border-radius:12px;padding:20px 16px;text-align:center;text-decoration:none;transition:border-color 0.2s,transform 0.2s;display:block;cursor:pointer;" onmouseover="this.style.borderColor='var(--accent-subtle)';this.style.transform='translateY(-2px)'" onmouseout="this.style.borderColor='var(--bg-border)';this.style.transform='none'">
                <div style="width:44px;height:44px;border-radius:10px;background:<?php echo $iconInfo['bg']; ?>;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;color:<?php echo $iconInfo['color']; ?>;">
                    <i data-lucide="<?php echo $iconInfo['icon']; ?>" style="width:22px;height:22px;"></i>
                </div>
                <div style="font-size:0.82rem;font-weight:600;color:var(--text-primary);margin-bottom:4px"><?php echo e($cat); ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted)"><?php echo $count; ?> houses</div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     Sell Section Snippet
     Placement: Between Section 4 (Categories) and Section 5 (Map)
     ============================================================ -->
<section style="padding:0 32px 48px;">
    <div style="max-width:1200px;margin:0 auto;">
        
        <div style="
            background:linear-gradient(135deg, #120c00 0%, #1a1200 50%, #0f0800 100%);
            border:1px solid rgba(245,158,11,0.2);
            border-radius:16px;
            padding:40px 48px;
            display:grid;
            grid-template-columns:1fr auto;
            gap:40px;
            align-items:center;
            position:relative;
            overflow:hidden;
        ">
            <!-- Top amber line accent -->
            <div style="position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,#f59e0b,transparent);"></div>
            <!-- Background glow orb -->
            <div style="position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;background:rgba(245,158,11,0.04);pointer-events:none;"></div>

            <!-- Left: Headline + stats + CTA -->
            <div>
                <!-- Eyebrow pill -->
                <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.25);border-radius:20px;padding:3px 11px;margin-bottom:14px;">
                    <span style="width:5px;height:5px;border-radius:50%;background:#f59e0b;display:inline-block;flex-shrink:0;"></span>
                    <span style="font-size:0.7rem;color:#f59e0b;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;">For sellers &amp; consignors</span>
                </div>

                <!-- Headline -->
                <h2 style="font-family:'Syne',sans-serif;font-size:1.7rem;font-weight:800;line-height:1.15;letter-spacing:-0.02em;color:var(--text-primary);margin-bottom:10px;">
                    Want to sell your assets<br>through an <span style="color:#f59e0b;">auction house?</span>
                </h2>

                <!-- Subtext -->
                <p style="font-size:0.875rem;color:var(--text-secondary);line-height:1.65;max-width:520px;margin-bottom:22px;">
                    Compare commission rates, payout speeds and clearance rates across South Africa's leading auction houses — then connect directly with the right one for your assets. Free, independent, no obligation.
                </p>

                <!-- Inline stats -->
                <div style="display:flex;gap:20px;flex-wrap:wrap;margin-bottom:24px;align-items:center;">
                    <div style="display:flex;align-items:center;gap:6px;font-size:0.78rem;color:var(--text-secondary);">
                        <span style="font-weight:800;font-size:0.95rem;color:#f59e0b;"><?php echo $sellerHousesCount; ?></span>
                        houses accept consignments
                    </div>
                    <div style="width:1px;height:14px;background:var(--bg-border);"></div>
                    <div style="display:flex;align-items:center;gap:6px;font-size:0.78rem;color:var(--text-secondary);">
                        <span style="font-weight:800;font-size:0.95rem;color:#f59e0b;">5–20%</span>
                        commission range
                    </div>
                    <div style="width:1px;height:14px;background:var(--bg-border);"></div>
                    <div style="display:flex;align-items:center;gap:6px;font-size:0.78rem;color:var(--text-secondary);">
                        <span style="font-weight:800;font-size:0.95rem;color:#f59e0b;"><?php echo $minPayoutDays; ?> days</span>
                        fastest payout
                    </div>
                </div>

                <!-- CTAs -->
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <a href="/sell" style="display:inline-flex;align-items:center;gap:8px;background:#f59e0b;color:#1f1500;font-size:0.9rem;font-weight:700;padding:13px 26px;border-radius:9px;text-decoration:none;white-space:nowrap;">
                        <i data-lucide="tag" style="width:15px;height:15px;"></i>
                        Find Auction Houses for Sellers →
                    </a>
                    <a href="/sell#seller-guides" style="display:inline-flex;align-items:center;gap:6px;background:transparent;color:var(--text-secondary);font-size:0.875rem;font-weight:500;padding:13px 18px;border-radius:9px;text-decoration:none;white-space:nowrap;border:1px solid var(--bg-border);">
                        View Seller Guides
                    </a>
                </div>
            </div>

            <!-- Right: Three feature highlights -->
            <div style="display:flex;flex-direction:column;gap:10px;flex-shrink:0;min-width:210px;">
                
                <div style="display:flex;align-items:flex-start;gap:10px;background:rgba(245,158,11,0.06);border:1px solid rgba(245,158,11,0.12);border-radius:10px;padding:12px 14px;">
                    <div style="width:28px;height:28px;border-radius:7px;background:rgba(245,158,11,0.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#f59e0b;">
                        <i data-lucide="clock" style="width:13px;height:13px;"></i>
                    </div>
                    <div style="font-size:0.78rem;color:var(--text-secondary);line-height:1.45;">
                        <strong style="color:var(--text-primary);font-weight:600;display:block;margin-bottom:1px;">Verified payout timelines</strong>
                        Know exactly when you'll be paid
                    </div>
                </div>

                <div style="display:flex;align-items:flex-start;gap:10px;background:rgba(245,158,11,0.06);border:1px solid rgba(245,158,11,0.12);border-radius:10px;padding:12px 14px;">
                    <div style="width:28px;height:28px;border-radius:7px;background:rgba(245,158,11,0.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#f59e0b;">
                        <i data-lucide="trending-down" style="width:13px;height:13px;"></i>
                    </div>
                    <div style="font-size:0.78rem;color:var(--text-secondary);line-height:1.45;">
                        <strong style="color:var(--text-primary);font-weight:600;display:block;margin-bottom:1px;">Independent commission data</strong>
                        Compare rates without the sales pitch
                    </div>
                </div>

                <div style="display:flex;align-items:flex-start;gap:10px;background:rgba(245,158,11,0.06);border:1px solid rgba(245,158,11,0.12);border-radius:10px;padding:12px 14px;">
                    <div style="width:28px;height:28px;border-radius:7px;background:rgba(245,158,11,0.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#f59e0b;">
                        <i data-lucide="phone" style="width:13px;height:13px;"></i>
                    </div>
                    <div style="font-size:0.78rem;color:var(--text-secondary);line-height:1.45;">
                        <strong style="color:var(--text-primary);font-weight:600;display:block;margin-bottom:1px;">Direct seller introductions</strong>
                        Connect with auction houses for free
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
<!-- ============================================================
     END: Sell Section Snippet
     ============================================================ -->

<!-- ============================================================
<section style="padding:48px 32px;">
    <div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start;">
        
        <!-- Left: Map -->
        <div>
            <div style="margin-bottom:16px;">
                <h2 style="font-family:'Syne',sans-serif;font-size:1.4rem;font-weight:800;color:var(--text-primary);letter-spacing:-0.02em;">National coverage</h2>
                <p style="font-size:0.82rem;color:var(--text-secondary);margin-top:4px;"><?php echo count($auctions); ?> auction houses across 9 provinces</p>
            </div>
            <div class="map-wrap" style="background:var(--bg-surface);border:1px solid var(--bg-border);border-radius:14px;overflow:hidden;">
                <div id="homepage-map" style="height:340px;background:var(--bg-elevated);"></div>
                <div style="padding:16px 20px;border-top:1px solid var(--bg-border);display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:0.8rem;color:var(--text-muted);">Click any pin to view auction houses in that area</span>
                    <a href="/directory" class="btn btn-primary" style="font-size:0.78rem;padding:8px 16px;">Browse Directory →</a>
                </div>
            </div>
        </div>
        
        <!-- Right: Platform Tools -->
        <div>
            <div style="margin-bottom:16px;">
                <h2 style="font-family:'Syne',sans-serif;font-size:1.4rem;font-weight:800;color:var(--text-primary);letter-spacing:-0.02em;">Platform tools</h2>
                <p style="font-size:0.82rem;color:var(--text-secondary);margin-top:4px;">Built for serious buyers</p>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                
                <!-- Tool 1: Trust & Risk Scanner -->
                <a href="/risk-scanner" class="card card-sm" style="display:flex;align-items:flex-start;gap:14px;text-decoration:none;">
                    <div style="width:40px;height:40px;border-radius:9px;background:var(--accent-subtle);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--accent);">
                        <i data-lucide="shield-check" style="width:18px;height:18px;"></i>
                    </div>
                    <div>
                        <div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);margin-bottom:3px">Trust &amp; Risk Scanner</div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);line-height:1.55">100-point trust scores with compliance, reputation and operational risk breakdown</div>
                        <div style="font-size:0.75rem;color:var(--accent-hover);margin-top:10px">View all scores →</div>
                    </div>
                </a>
                
                <!-- Tool 2: Buyer Matching Engine -->
                <a href="/match" class="card card-sm" style="display:flex;align-items:flex-start;gap:14px;text-decoration:none;">
                    <div style="width:40px;height:40px;border-radius:9px;background:var(--success-subtle);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--success);">
                        <i data-lucide="users" style="width:18px;height:18px;"></i>
                    </div>
                    <div>
                        <div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);margin-bottom:3px">Buyer Matching Engine</div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);line-height:1.55">6 buyer profiles matched to the right auction houses — first-timer to property investor</div>
                        <div style="font-size:0.75rem;color:var(--accent-hover);margin-top:10px">Find my match →</div>
                    </div>
                </a>
                
                <!-- Tool 3: Fee Calculator -->
                <a href="/fee-calculator" class="card card-sm" style="display:flex;align-items:flex-start;gap:14px;text-decoration:none;">
                    <div style="width:40px;height:40px;border-radius:9px;background:var(--warning-subtle);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--warning);">
                        <i data-lucide="calculator" style="width:18px;height:18px;"></i>
                    </div>
                    <div>
                        <div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);margin-bottom:3px">Fee Calculator</div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);line-height:1.55">Calculate total cost including buyer's premium, VAT, deposit and transfer costs</div>
                        <div style="font-size:0.75rem;color:var(--accent-hover);margin-top:10px">Calculate fees →</div>
                    </div>
                </a>
                
                <!-- Tool 4: Strategy Simulator -->
                <a href="/strategy-simulator" class="card card-sm" style="display:flex;align-items:flex-start;gap:14px;text-decoration:none;">
                    <div style="width:40px;height:40px;border-radius:9px;background:rgba(167,139,250,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#a78bfa;">
                        <i data-lucide="activity" style="width:18px;height:18px;"></i>
                    </div>
                    <div>
                        <div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);margin-bottom:3px">Strategy Simulator</div>
                        <div style="font-size:0.75rem;color:var(--text-secondary);line-height:1.55">Simulate bidding strategies and model outcomes before the auction</div>
                        <div style="font-size:0.75rem;color:var(--accent-hover);margin-top:10px">Simulate →</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     Section 6: CTA Band
     ============================================================ -->
<div style="background:var(--accent-subtle);border-top:1px solid rgba(59,130,246,0.2);border-bottom:1px solid rgba(59,130,246,0.2);padding:56px 32px;text-align:center;">
    <h2 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--text-primary);margin-bottom:12px;letter-spacing:-0.02em;">Ready to bid smarter?</h2>
    <p style="color:var(--text-secondary);font-size:0.95rem;max-width:480px;margin:0 auto 28px;line-height:1.65;">Browse South Africa's most complete auction house directory — free, independent, no sign-up required.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="/directory" class="btn btn-primary" style="padding:13px 28px;font-size:0.95rem;">Explore the Directory →</a>
        <a href="/match" class="btn btn-ghost" style="padding:13px 28px;font-size:0.95rem;background:rgba(255,255,255,0.05);">Find My Auction Type</a>
    </div>
</div>

<!-- Map initialization -->
<script src="/assets/js/maps.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var mapInterval = setInterval(function() {
        if (typeof L !== 'undefined' && typeof initAuctionMap === 'function') {
            clearInterval(mapInterval);
            initAuctionMap('homepage-map', <?php echo json_encode($mapData); ?>);
        }
    }, 100);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
