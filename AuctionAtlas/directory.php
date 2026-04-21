<?php
/**
 * Auction Atlas - Directory Page
 * 
 * Filterable directory of all auction houses with client-side pagination.
 * Uses JavaScript to avoid LiteSpeed 403 issues on pagination URLs.
 */

$pageTitle = 'Directory';
require_once __DIR__ . '/includes/scoring.php';

// Load all scored auctions
$allAuctions = getAllScoredAuctions();
$allProvinces = getAllProvinces();
$allCategories = getAllCategories();

// Sanitize GET parameters (filters only - no pagination in URL)
$filterProvince = trim(htmlspecialchars($_GET['province'] ?? '', ENT_QUOTES, 'UTF-8'));
$filterCategory = normalizeCategory(trim(htmlspecialchars($_GET['category'] ?? '', ENT_QUOTES, 'UTF-8')));
$filterPremiumMin = is_numeric($_GET['premium_min'] ?? '') ? floatval($_GET['premium_min']) : 0;
$filterPremiumMax = is_numeric($_GET['premium_max'] ?? '') ? floatval($_GET['premium_max']) : 20;
$filterTrustMin = is_numeric($_GET['trust_min'] ?? '') ? intval($_GET['trust_min']) : 0;
$filterTrustMax = is_numeric($_GET['trust_max'] ?? '') ? intval($_GET['trust_max']) : 100;

// Apply filters
$filtered = array_filter($allAuctions, function($a) use ($filterProvince, $filterCategory, $filterPremiumMin, $filterPremiumMax, $filterTrustMin, $filterTrustMax) {
    // Province filter
    if (!empty($filterProvince)) {
        $match = false;
        foreach ($a['provinces'] as $p) {
            if (strtolower($p) === strtolower($filterProvince)) {
                $match = true;
                break;
            }
        }
        if (!$match) return false;
    }
    
    // Category filter
    if (!empty($filterCategory)) {
        $match = false;
        foreach ($a['categories'] as $c) {
            if (strtolower($c) === strtolower($filterCategory)) {
                $match = true;
                break;
            }
        }
        if (!$match) return false;
    }
    
    // Premium range filter
    if ($a['buyerPremium'] < $filterPremiumMin || $a['buyerPremium'] > $filterPremiumMax) {
        return false;
    }
    
    // Trust score range filter
    if ($a['scores']['trust'] < $filterTrustMin || $a['scores']['trust'] > $filterTrustMax) {
        return false;
    }
    
    return true;
});

$filtered = array_values($filtered);

// Build filter array for form
$filters = [
    'province'    => $filterProvince,
    'category'  => $filterCategory,
    'premium_min' => $filterPremiumMin > 0 ? (string)$filterPremiumMin : '',
    'premium_max' => $filterPremiumMax < 20 ? (string)$filterPremiumMax : '',
    'trust_min'  => $filterTrustMin > 0 ? (string)$filterTrustMin : '',
    'trust_max'  => $filterTrustMax < 100 ? (string)$filterTrustMax : '',
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-slate-900 to-primary py-12 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading font-extrabold text-3xl sm:text-4xl text-white mb-3">Auction Directory</h1>
        <p class="text-slate-300 text-lg">Browse <?php echo count($filtered); ?> auction houses across South Africa</p>
    </div>
</section>

<section class="py-8 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row gap-8">
            
            <!-- Filter Sidebar -->
            <aside class="w-full lg:w-72 flex-shrink-0">
                <form method="GET" action="/directory" class="glass-card-static p-6 space-y-5">
                    <h3 class="font-heading font-bold text-lg text-slate-100 flex items-center gap-2">
                        <i data-lucide="filter" class="w-5 h-5 text-primary"></i>
                        Filters
                    </h3>
                    
                    <!-- Province -->
                    <div>
                        <label class="block text-sm font-ui font-semibold text-slate-300 mb-1">Province</label>
                        <select name="province" class="w-full px-3 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-sm font-ui focus:ring-2 focus:ring-primary/20 focus:border-primary min-h-[44px]">
                            <option value="">All Provinces</option>
                            <?php foreach ($allProvinces as $prov): ?>
                                <option value="<?php echo e($prov); ?>" <?php echo $filterProvince === $prov ? 'selected' : ''; ?>><?php echo e($prov); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Category -->
                    <div>
                        <label class="block text-sm font-ui font-semibold text-slate-300 mb-1">Category</label>
                        <select name="category" class="w-full px-3 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-sm font-ui focus:ring-2 focus:ring-primary/20 focus:border-primary min-h-[44px]">
                            <option value="">All Categories</option>
                            <?php foreach ($allCategories as $cat): ?>
                                <option value="<?php echo e($cat); ?>" <?php echo $filterCategory === $cat ? 'selected' : ''; ?>><?php echo e($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Premium Range -->
                    <div>
                        <label class="block text-sm font-ui font-semibold text-slate-300 mb-1">Premium Range (%)</label>
                        <div class="flex gap-2">
                            <input type="number" name="premium_min" value="<?php echo $filterPremiumMin; ?>" min="0" max="20" step="1" placeholder="Min" class="w-1/2 px-3 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-slate-100 text-sm font-ui min-h-[44px]">
                            <input type="number" name="premium_max" value="<?php echo $filterPremiumMax; ?>" min="0" max="20" step="1" placeholder="Max" class="w-1/2 px-3 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-slate-100 text-sm font-ui min-h-[44px]">
                        </div>
                    </div>
                    
                    <!-- Trust Score Range -->
                    <div>
                        <label class="block text-sm font-ui font-semibold text-slate-300 mb-1">Trust Score Range</label>
                        <div class="flex gap-2">
                            <input type="number" name="trust_min" value="<?php echo $filterTrustMin; ?>" min="0" max="100" step="5" placeholder="Min" class="w-1/2 px-3 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-slate-100 text-sm font-ui min-h-[44px]">
                            <input type="number" name="trust_max" value="<?php echo $filterTrustMax; ?>" min="0" max="100" step="5" placeholder="Max" class="w-1/2 px-3 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-slate-100 text-sm font-ui min-h-[44px]">
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full px-4 py-3 bg-primary text-white font-ui font-semibold rounded-xl hover:bg-primary/90 transition-colors min-h-[44px]">
                        Apply Filters
                    </button>
                    
                    <a href="/directory" class="block text-center text-sm text-slate-500 hover:text-primary transition-colors font-ui">
                        Clear All Filters
                    </a>
                </form>
            </aside>
            
            <!-- Results Grid -->
            <div class="flex-1">
                <!-- Result count -->
                <p id="result-count" class="text-sm text-slate-400 mb-4" style="font-size:0.85rem; color:var(--text-muted); margin-bottom:16px;">
                    <?php echo count($filtered); ?> auction houses found
                </p>
                
                <!-- Auction grid - JS renders here -->
                <div id="auction-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <!-- JavaScript renders cards here -->
                </div>
                
                <!-- Pagination controls - JS renders here -->
                <div id="pagination-controls"></div>
            </div>
        </div>
    </div>
</section>

<!-- Output all filtered auction data for JavaScript -->
<script>
const DIRECTORY_DATA = <?php echo json_encode(array_map(function($a) {
    return [
        'id'          => $a['id'] ?? '',
        'name'        => $a['name'] ?? '',
        'city'        => $a['city'] ?? '',
        'province'    => $a['province'] ?? '',
        'trustScore' => $a['scores']['trust'] ?? 0,
        'riskScore'  => $a['scores']['risk'] ?? 0,
        'grade'       => $a['scores']['grade'] ?? 'C',
        'logo'        => getAuctionLogo($a['name'] ?? ''),
        'branches'    => $a['branches'] ?? [],
        'categories' => array_slice($a['categories'] ?? [], 0, 3),
        'bestForTags' => array_slice($a['bestForTags'] ?? [], 0, 3),
        'premium'     => $a['buyerPremiumRaw'] ?? '',
        'profileUrl' => '/profile?id=' . ($a['id'] ?? ''),
    ];
}, $filtered)); ?>;
const PER_PAGE = 12;
</script>

<!-- Client-side pagination JavaScript -->
<script>
(function() {
    let currentPage = 1;
    const perPage = PER_PAGE;
    let data = DIRECTORY_DATA;

    function totalPages() {
        return Math.max(1, Math.ceil(data.length / perPage));
    }

    function getPageItems(page) {
        const start = (page - 1) * perPage;
        return data.slice(start, start + perPage);
    }

    function getGradeBgColor(grade) {
        const colors = {
            'A+': 'background:rgba(16,185,129,0.15)', 'A': 'background:rgba(16,185,129,0.15)',
            'B+': 'background:rgba(59,130,246,0.15)', 'B': 'background:rgba(59,130,246,0.15)',
            'C': 'background:rgba(245,158,11,0.15)', 'D': 'background:rgba(239,68,68,0.15)'
        };
        return colors[grade] || colors['C'];
    }

    function getGradeColor(grade) {
        const colors = {
            'A+': 'color:#10b981', 'A': 'color:#34d399',
            'B+': 'color:#60a5fa', 'B': 'color:#93c5fd',
            'C': 'color:#fbbf24', 'D': 'color:#f87171'
        };
        return colors[grade] || colors['C'];
    }

    function getTrustColor(score) {
        if (score >= 80) return 'var(--success)';
        if (score >= 60) return 'var(--accent-hover)';
        if (score >= 40) return 'var(--warning)';
        return 'var(--danger)';
    }

    function getRiskColor(score) {
        if (score <= 20) return 'var(--success)';
        if (score <= 40) return 'var(--accent-hover)';
        if (score <= 60) return 'var(--warning)';
        return 'var(--danger)';
    }

    function renderCards(items) {
        const grid = document.getElementById('auction-grid');
        if (!grid) return;

        if (items.length === 0) {
            grid.innerHTML = '<div class="glass-card-static p-12 text-center" style="grid-column:1/-1;"><i data-lucide="search-x" class="w-12 h-12 text-slate-300 mx-auto mb-4"></i><h3 class="font-heading font-bold text-xl text-slate-300 mb-2">No Results Found</h3><p class="text-slate-500">Try adjusting your filters.</p></div>';
            return;
        }

        grid.innerHTML = items.map(function(a) {
            return '<div class="glass-card p-5 flex flex-col">' +
                '<div class="auction-logo">' +
                    '<img src="' + a.logo + '" alt="' + a.name + ' logo" loading="lazy" onerror="this.src=\'/assets/logos/default.png\'">' +
                '</div>' +
                '<div class="flex items-start justify-between mb-3">' +
                    '<div class="flex-1 min-w-0">' +
                        '<h3 class="font-heading font-bold text-base text-slate-100 truncate">' + a.name + '</h3>' +
                        '<span style="display:inline-flex;align-items:center;gap:4px;background:#052e1c;border:1px solid rgba(16,185,129,0.45);border-radius:20px;padding:3px 9px;margin-bottom:6px;">' +
                            '<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="display:block;flex-shrink:0;"><polyline points="20 6 9 17 4 12"/></svg>' +
                            '<span style="font-size:0.62rem;font-weight:700;color:#10b981;letter-spacing:0.05em;text-transform:uppercase;line-height:1;">SAIA Registered</span>' +
                        '</span>' +
                        '<p class="text-xs text-slate-500 font-ui">' + a.city + ', ' + a.province + '</p>' +
                    '</div>' +
                    '<div class="grade-badge ' + getGradeBgColor(a.grade) + ' ' + getGradeColor(a.grade) + ' ml-2 flex-shrink-0">' + a.grade + '</div>' +
                '</div>' +
                '<div class="grid grid-cols-3 gap-2 mb-3">' +
                    '<div class="text-center p-2 bg-slate-800/50 rounded-lg">' +
                        '<div class="text-lg font-heading font-bold" style="color:' + getTrustColor(a.trustScore) + '">' + a.trustScore + '</div>' +
                        '<div class="text-[10px] text-slate-500 font-ui uppercase tracking-wide">Trust</div>' +
                    '</div>' +
                    '<div class="text-center p-2 bg-slate-800/50 rounded-lg">' +
                        '<div class="text-lg font-heading font-bold" style="color:' + getRiskColor(a.riskScore) + '">' + a.riskScore + '</div>' +
                        '<div class="text-[10px] text-slate-500 font-ui uppercase tracking-wide">Risk</div>' +
                    '</div>' +
                    '<div class="text-center p-2 bg-slate-800/50 rounded-lg">' +
                        '<div class="text-lg font-heading font-bold text-primary">' + a.premium + '</div>' +
                        '<div class="text-[10px] text-slate-500 font-ui uppercase tracking-wide">Premium</div>' +
                    '</div>' +
                '</div>' +
                '<div class="mb-3">' +
                    '<div class="flex items-center gap-1 text-xs text-slate-500 mb-1">' +
                        '<i data-lucide="map-pin" class="w-3 h-3"></i>' +
                        '<span class="font-ui">' + a.branches.length + ' branch' + (a.branches.length !== 1 ? 'es' : '') + '</span>' +
                    '</div>' +
                    '<p class="text-xs text-slate-400 font-ui">' + (a.branches.slice(0, 2).join(', ')) + (a.branches.length > 2 ? ' +' + (a.branches.length - 2) + ' more' : '') + '</p>' +
                '</div>' +
                '<div class="flex flex-wrap gap-1 mb-3">' +
                    a.categories.map(function(c) { return '<span class="tag-pill text-[10px]">' + c + '</span>'; }).join('') +
                '</div>' +
                '<div class="flex flex-wrap gap-1 mb-4">' +
                    a.bestForTags.map(function(t) { return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-ui font-semibold bg-primary/5 text-primary border border-primary/10">' + t + '</span>'; }).join('') +
                '</div>' +
                '<div class="mt-auto">' +
                    '<a href="' + a.profileUrl + '" class="block w-full text-center px-4 py-2.5 bg-primary text-white font-ui font-semibold text-sm rounded-xl hover:bg-primary/90 transition-colors min-h-[44px] leading-[44px]">View Profile</a>' +
                '</div>' +
            '</div>';
        }).join('');

        // Reinitialize Lucide icons for new content
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function renderPagination() {
        const container = document.getElementById('pagination-controls');
        if (!container) return;

        const total = totalPages();
        if (total <= 1) { container.innerHTML = ''; return; }

        var html = '<div style="display:flex; align-items:center; justify-content:center; gap:8px; padding:32px 0; flex-wrap:wrap;">';

        // Prev button
        html += '<button onclick="window.directoryGoTo(' + (currentPage - 1) + ')" ' +
            (currentPage === 1 ? 'disabled' : '') + ' ' +
            'style="padding:8px 16px; border-radius:7px; border:1px solid var(--bg-border); background:var(--bg-elevated); color:var(--text-secondary); cursor:' + (currentPage === 1 ? 'not-allowed' : 'pointer') + '; opacity:' + (currentPage === 1 ? '0.4' : '1') + ';">← Prev</button>';

        // Page numbers
        for (var p = 1; p <= total; p++) {
            if (total > 7 && p > 2 && p < total - 1 && Math.abs(p - currentPage) > 2) {
                if (p === 3 || p === total - 2) html += '<span style="color:var(--text-muted)">…</span>';
                continue;
            }
            html += '<button onclick="window.directoryGoTo(' + p + ')" ' +
                'style="padding:8px 14px; border-radius:7px; border:1px solid ' + (p === currentPage ? 'var(--accent)' : 'var(--bg-border)') + '; background:' + (p === currentPage ? 'var(--accent)' : 'var(--bg-elevated)') + '; color:' + (p === currentPage ? '#fff' : 'var(--text-secondary)') + '; cursor:pointer; font-weight:' + (p === currentPage ? '600' : '400') + ';">' + p + '</button>';
        }

        // Next button
        html += '<button onclick="window.directoryGoTo(' + (currentPage + 1) + ')" ' +
            (currentPage === total ? 'disabled' : '') + ' ' +
            'style="padding:8px 16px; border-radius:7px; border:1px solid var(--bg-border); background:var(--bg-elevated); color:var(--text-secondary); cursor:' + (currentPage === total ? 'not-allowed' : 'pointer') + '; opacity:' + (currentPage === total ? '0.4' : '1') + ';">Next →</button>';

        html += '</div><p style="text-align:center; font-size:0.78rem; color:var(--text-muted); margin-top:-16px;">Page ' + currentPage + ' of ' + total + ' · ' + data.length + ' auction houses</p>';

        container.innerHTML = html;
    }

    function renderResultCount() {
        var el = document.getElementById('result-count');
        if (el) el.textContent = data.length + ' auction house' + (data.length !== 1 ? 's' : '') + ' found';
    }

    window.directoryGoTo = function(page) {
        var total = totalPages();
        if (page < 1 || page > total) return;
        currentPage = page;
        renderCards(getPageItems(currentPage));
        renderPagination();
        var grid = document.getElementById('auction-grid');
        if (grid) {
            grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    // Initial render
    document.addEventListener('DOMContentLoaded', function() {
        renderCards(getPageItems(1));
        renderPagination();
        renderResultCount();
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>