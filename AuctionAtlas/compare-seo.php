<?php
/**
 * Auction Atlas - SEO VS Comparison Pages
 * 
 * Dynamic comparison pages: /compare/house-a-vs-house-b
 */

$pageTitle = 'Auction House Comparison';
$pageDescription = 'Compare auction houses side-by-side. Trust scores, fees, settlement terms, and service ratings.';
require_once __DIR__ . '/includes/scoring.php';

// Get the comparison pair from URL
$pair = $_GET['pair'] ?? '';
if (empty($pair) || !preg_match('/^([a-z-]+)-vs-([a-z-]+)$/', $pair, $matches)) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$houseA = str_replace('-', ' ', $matches[1]);
$houseB = str_replace('-', ' ', $matches[2]);

// Load all auctions and find matches
$allAuctions = getAllScoredAuctions();
$auctionA = null;
$auctionB = null;

foreach ($allAuctions as $auction) {
    $name = strtolower($auction['auction_house_name']);
    if ($name === $houseA || strpos($name, $houseA) !== false) {
        $auctionA = $auction;
    }
    if ($name === $houseB || strpos($name, $houseB) !== false) {
        $auctionB = $auction;
    }
}

if (!$auctionA || !$auctionB) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$pageTitle = "{$auctionA['auction_house_name']} vs {$auctionB['auction_house_name']} — Trust Score Comparison";
$pageDescription = "Compare {$auctionA['auction_house_name']} and {$auctionB['auction_house_name']}. Trust scores, buyer premiums, settlement times, and customer ratings.";

require_once __DIR__ . '/includes/header.php';

// Helper function to compare values
function getComparisonBadge($valueA, $valueB, $higherIsBetter = false) {
    if ($higherIsBetter) {
        if ($valueA > $valueB) return ['badge' => 'Better', 'color' => 'text-emerald-400'];
        if ($valueB > $valueA) return ['badge' => 'Worse', 'color' => 'text-red-400'];
        return ['badge' => 'Equal', 'color' => 'text-slate-400'];
    } else {
        if ($valueA < $valueB) return ['badge' => 'Better', 'color' => 'text-emerald-400'];
        if ($valueB < $valueA) return ['badge' => 'Worse', 'color' => 'text-red-400'];
        return ['badge' => 'Equal', 'color' => 'text-slate-400'];
    }
}
?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-slate-900 to-primary py-12 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading font-extrabold text-3xl sm:text-4xl text-white mb-3">
            <?php echo htmlspecialchars($auctionA['auction_house_name']); ?> vs <?php echo htmlspecialchars($auctionB['auction_house_name']); ?>
        </h1>
        <p class="text-slate-300 text-lg">
            Side-by-side comparison of trust scores, fees, and service quality
        </p>
    </div>
</section>

<section class="py-8 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Overview Cards -->
        <div class="grid gap-6 md:grid-cols-3 mb-12">
            <div class="text-center p-6 bg-slate-800/50 rounded-xl border border-slate-700">
                <div class="text-4xl mb-2">
                    <?php if ($auctionA['scores']['trust'] > $auctionB['scores']['trust']): ?>🥇<?php elseif ($auctionB['scores']['trust'] > $auctionA['scores']['trust']): ?>🥈<?php else: ?>🤝<?php endif; ?>
                </div>
                <h3 class="font-heading font-bold text-lg text-slate-100 mb-2">Winner</h3>
                <p class="text-slate-400 text-sm">
                    <?php if ($auctionA['scores']['trust'] > $auctionB['scores']['trust']): ?>
                        <?php echo htmlspecialchars($auctionA['auction_house_name']); ?> leads by <?php echo $auctionA['scores']['trust'] - $auctionB['scores']['trust']; ?> points
                    <?php elseif ($auctionB['scores']['trust'] > $auctionA['scores']['trust']): ?>
                        <?php echo htmlspecialchars($auctionB['auction_house_name']); ?> leads by <?php echo $auctionB['scores']['trust'] - $auctionA['scores']['trust']; ?> points
                    <?php else: ?>
                        Both houses have equal trust scores
                    <?php endif; ?>
                </p>
            </div>
            
            <div class="text-center p-6 bg-slate-800/50 rounded-xl border border-slate-700">
                <div class="text-3xl font-bold text-highlight mb-2"><?php echo $auctionA['scores']['trust']; ?>%</div>
                <div class="text-slate-400"><?php echo htmlspecialchars($auctionA['auction_house_name']); ?> Trust Score</div>
            </div>
            
            <div class="text-center p-6 bg-slate-800/50 rounded-xl border border-slate-700">
                <div class="text-3xl font-bold text-accent mb-2"><?php echo $auctionB['scores']['trust']; ?>%</div>
                <div class="text-slate-400"><?php echo htmlspecialchars($auctionB['auction_house_name']); ?> Trust Score</div>
            </div>
        </div>
        
        <!-- Detailed Comparison Table -->
        <div class="overflow-x-auto mb-12">
            <table class="min-w-full bg-slate-800/50 rounded-xl shadow-sm border border-slate-700 divide-y divide-slate-700">
                <thead class="bg-slate-900">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Metric</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider"><?php echo htmlspecialchars($auctionA['auction_house_name']); ?></th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider"><?php echo htmlspecialchars($auctionB['auction_house_name']); ?></th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Comparison</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-700">
                    <!-- Trust Score -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">Trust Score</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo $auctionA['scores']['trust']; ?>%</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo $auctionB['scores']['trust']; ?>%</td>
                        <td class="px-6 py-4">
                            <?php $comp = getComparisonBadge($auctionA['scores']['trust'], $auctionB['scores']['trust'], true); ?>
                            <span class="<?php echo $comp['color']; ?> font-semibold"><?php echo $comp['badge']; ?></span>
                        </td>
                    </tr>
                    
                    <!-- Buyer Premium -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">Buyer Premium</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo $auctionA['buyerPremium']; ?>%</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo $auctionB['buyerPremium']; ?>%</td>
                        <td class="px-6 py-4">
                            <?php $comp = getComparisonBadge($auctionA['buyerPremium'], $auctionB['buyerPremium'], false); ?>
                            <span class="<?php echo $comp['color']; ?> font-semibold"><?php echo $comp['badge']; ?></span>
                        </td>
                    </tr>
                    
                    <!-- Google Rating -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">Google Rating</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo htmlspecialchars($auctionA['google_rating'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4 text-slate-300"><?php echo htmlspecialchars($auctionB['google_rating'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4">
                            <?php $comp = getComparisonBadge($auctionA['google_rating'] ?? 0, $auctionB['google_rating'] ?? 0, true); ?>
                            <span class="<?php echo $comp['color']; ?> font-semibold"><?php echo $comp['badge']; ?></span>
                        </td>
                    </tr>
                    
                    <!-- Review Count -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">Review Count</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo number_format($auctionA['google_review_count'] ?? 0); ?></td>
                        <td class="px-6 py-4 text-slate-300"><?php echo number_format($auctionB['google_review_count'] ?? 0); ?></td>
                        <td class="px-6 py-4">
                            <?php $comp = getComparisonBadge($auctionA['google_review_count'] ?? 0, $auctionB['google_review_count'] ?? 0, true); ?>
                            <span class="<?php echo $comp['color']; ?> font-semibold"><?php echo $comp['badge']; ?></span>
                        </td>
                    </tr>
                    
                    <!-- Years Operating -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">Years Operating</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo htmlspecialchars($auctionA['years_operating'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4 text-slate-300"><?php echo htmlspecialchars($auctionB['years_operating'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4">
                            <?php $comp = getComparisonBadge($auctionA['years_operating'] ?? 0, $auctionB['years_operating'] ?? 0, true); ?>
                            <span class="<?php echo $comp['color']; ?> font-semibold"><?php echo $comp['badge']; ?></span>
                        </td>
                    </tr>
                    
                    <!-- Location -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">Location</td>
                        <td class="px-6 py-4 text-slate-300"><?php echo htmlspecialchars($auctionA['city']); ?>, <?php echo htmlspecialchars($auctionA['province']); ?></td>
                        <td class="px-6 py-4 text-slate-300"><?php echo htmlspecialchars($auctionB['city']); ?>, <?php echo htmlspecialchars($auctionB['province']); ?></td>
                        <td class="px-6 py-4 text-slate-400">Different locations</td>
                    </tr>
                    
                    <!-- SAIA Registration -->
                    <tr class="hover:bg-slate-800 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-200">SAIA Registered</td>
                        <td class="px-6 py-4">
                            <?php if (in_array('SAIA Registration', $auctionA['badges'] ?? [])): ?>
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-xs rounded-full">Yes</span>
                            <?php else: ?>
                                <span class="px-2 py-1 bg-red-100 text-red-700 text-xs rounded-full">No</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php if (in_array('SAIA Registration', $auctionB['badges'] ?? [])): ?>
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-xs rounded-full">Yes</span>
                            <?php else: ?>
                                <span class="px-2 py-1 bg-red-100 text-red-700 text-xs rounded-full">No</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $aSaia = in_array('SAIA Registration', $auctionA['badges'] ?? []);
                            $bSaia = in_array('SAIA Registration', $auctionB['badges'] ?? []);
                            if ($aSaia && !$bSaia) echo '<span class="text-emerald-400 font-semibold">Better</span>';
                            elseif (!$aSaia && $bSaia) echo '<span class="text-red-400 font-semibold">Worse</span>';
                            elseif ($aSaia && $bSaia) echo '<span class="text-slate-400 font-semibold">Equal</span>';
                            else echo '<span class="text-red-400 font-semibold">Both unregistered</span>';
                            ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Side-by-side Profiles -->
        <div class="grid gap-8 md:grid-cols-2 mb-12">
            <!-- House A -->
            <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                <div class="flex items-start gap-4 mb-4">
                    <?php
                    $logoSlug = getAuctionLogoSlug($auctionA['auction_house_name']);
                    if ($logoSlug && file_exists(__DIR__ . "/assets/logos/{$logoSlug}.png")):
                    ?>
                    <img src="/assets/logos/<?php echo $logoSlug; ?>.png" 
                         alt="<?php echo htmlspecialchars($auctionA['auction_house_name']); ?> logo" 
                         class="h-12 w-12 object-contain flex-shrink-0">
                    <?php endif; ?>
                    <div class="flex-1">
                        <h3 class="font-heading font-bold text-xl text-slate-100 mb-1">
                            <?php echo htmlspecialchars($auctionA['auction_house_name']); ?>
                        </h3>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="px-3 py-1 bg-slate-900/50 text-slate-300 rounded-full text-sm">
                                <?php echo $auctionA['scores']['trust']; ?>/100 Trust Score
                            </span>
                        </div>
                        <div class="flex items-center gap-4 text-sm text-slate-400">
                            <span><?php echo htmlspecialchars($auctionA['city']); ?>, <?php echo htmlspecialchars($auctionA['province']); ?></span>
                            <span>•</span>
                            <span><?php echo htmlspecialchars($auctionA['years_operating'] ?? ''); ?> years operating</span>
                        </div>
                    </div>
                </div>
                
                <!-- Key Stats -->
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div class="text-center p-3 bg-slate-900/50 rounded-lg">
                        <div class="text-lg font-bold text-accent"><?php echo $auctionA['buyerPremium']; ?>%</div>
                        <div class="text-xs text-slate-400">Buyer Premium</div>
                    </div>
                    <div class="text-center p-3 bg-slate-900/50 rounded-lg">
                        <div class="text-lg font-bold text-accent"><?php echo htmlspecialchars($auctionA['google_rating'] ?? 'N/A'); ?>★</div>
                        <div class="text-xs text-slate-400">Google Rating</div>
                    </div>
                </div>
                
                <!-- Badges -->
                <?php if (!empty($auctionA['badges'])): ?>
                <div class="flex flex-wrap gap-2 mb-4">
                    <?php foreach ($auctionA['badges'] as $badge): ?>
                    <span class="px-2 py-1 bg-slate-900/50 text-slate-300 text-xs rounded-full">
                        <?php echo htmlspecialchars($badge); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <a href="profile.php?id=<?php echo $auctionA['id']; ?>" 
                   class="w-full btn btn-primary text-sm text-center">
                    View Full Profile
                </a>
            </div>
            
            <!-- House B -->
            <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                <div class="flex items-start gap-4 mb-4">
                    <?php
                    $logoSlug = getAuctionLogoSlug($auctionB['auction_house_name']);
                    if ($logoSlug && file_exists(__DIR__ . "/assets/logos/{$logoSlug}.png")):
                    ?>
                    <img src="/assets/logos/<?php echo $logoSlug; ?>.png" 
                         alt="<?php echo htmlspecialchars($auctionB['auction_house_name']); ?> logo" 
                         class="h-12 w-12 object-contain flex-shrink-0">
                    <?php endif; ?>
                    <div class="flex-1">
                        <h3 class="font-heading font-bold text-xl text-slate-100 mb-1">
                            <?php echo htmlspecialchars($auctionB['auction_house_name']); ?>
                        </h3>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="px-3 py-1 bg-slate-900/50 text-slate-300 rounded-full text-sm">
                                <?php echo $auctionB['scores']['trust']; ?>/100 Trust Score
                            </span>
                        </div>
                        <div class="flex items-center gap-4 text-sm text-slate-400">
                            <span><?php echo htmlspecialchars($auctionB['city']); ?>, <?php echo htmlspecialchars($auctionB['province']); ?></span>
                            <span>•</span>
                            <span><?php echo htmlspecialchars($auctionB['years_operating'] ?? ''); ?> years operating</span>
                        </div>
                    </div>
                </div>
                
                <!-- Key Stats -->
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div class="text-center p-3 bg-slate-900/50 rounded-lg">
                        <div class="text-lg font-bold text-accent"><?php echo $auctionB['buyerPremium']; ?>%</div>
                        <div class="text-xs text-slate-400">Buyer Premium</div>
                    </div>
                    <div class="text-center p-3 bg-slate-900/50 rounded-lg">
                        <div class="text-lg font-bold text-accent"><?php echo htmlspecialchars($auctionB['google_rating'] ?? 'N/A'); ?>★</div>
                        <div class="text-xs text-slate-400">Google Rating</div>
                    </div>
                </div>
                
                <!-- Badges -->
                <?php if (!empty($auctionB['badges'])): ?>
                <div class="flex flex-wrap gap-2 mb-4">
                    <?php foreach ($auctionB['badges'] as $badge): ?>
                    <span class="px-2 py-1 bg-slate-900/50 text-slate-300 text-xs rounded-full">
                        <?php echo htmlspecialchars($badge); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <a href="profile.php?id=<?php echo $auctionB['id']; ?>" 
                   class="w-full btn btn-primary text-sm text-center">
                    View Full Profile
                </a>
            </div>
        </div>
        
        <!-- Related Comparisons -->
        <div class="mb-12">
            <h2 class="font-heading font-bold text-2xl text-slate-100 mb-6">
                Popular Comparisons
            </h2>
            <div class="grid gap-4 md:grid-cols-3">
                <a href="/compare/aucor-vs-high-street-auctions" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <div class="font-semibold text-slate-200">Aucor vs High Street Auctions</div>
                    <div class="text-sm text-slate-400">Compare Gauteng's largest auction houses</div>
                </a>
                <a href="/compare/claremart-vs-broll" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <div class="font-semibold text-slate-200">Claremart vs Broll</div>
                    <div class="text-sm text-slate-400">Western Cape property specialists</div>
                </a>
                <a href="/compare/gobid-vs-bidx1" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <div class="font-semibold text-slate-200">Gobid vs Bidx1</div>
                    <div class="text-sm text-slate-400">Online auction platforms comparison</div>
                </a>
            </div>
        </div>
        
        <!-- CTA -->
        <div class="text-center">
            <a href="directory.php" class="inline-flex items-center gap-2 px-6 py-3 bg-highlight text-slate-100 font-ui font-bold rounded-xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all min-h-[44px]">
                <i data-lucide="search" class="w-5 h-5"></i>
                Compare More Auction Houses
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
