<?php
/**
 * Auction Atlas - Best Auction Houses Ranking Page
 * 
 * Ranks auction houses by trust score for commercial intent SEO.
 */

$pageTitle = 'Best Auction Houses in South Africa 2026';
$pageDescription = 'Discover the most trusted auction houses in South Africa. Compare trust scores, fees, and services to find the best auctioneer for your needs.';
require_once __DIR__ . '/includes/header.php';

// Load all scored auctions
$allAuctions = getAllScoredAuctions();

// Sort by trust score (descending)
usort($allAuctions, function($a, $b) {
    return $b['scores']['trust'] - $a['scores']['trust'];
});

// Get top 10 for featured section
$top10 = array_slice($allAuctions, 0, 10);

// Calculate averages
$avgTrust = array_reduce($allAuctions, function($carry, $item) {
    return $carry + $item['scores']['trust'];
}, 0) / count($allAuctions);

$avgPremium = array_reduce($allAuctions, function($carry, $item) {
    return $carry + $item['buyerPremium'];
}, 0) / count($allAuctions);

$saiaRegistered = array_filter($allAuctions, function($item) {
    return in_array('SAIA Registration', $item['badges']);
});
$saiaPercentage = round(count($saiaRegistered) / count($allAuctions) * 100);
?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-slate-900 to-primary py-12 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading font-extrabold text-3xl sm:text-4xl text-white mb-3">
            Best Auction Houses in South Africa 2026
        </h1>
        <p class="text-slate-300 text-lg">
            Ranked by trust score - Find the most reliable auctioneers for buying and selling
        </p>
        
        <!-- Stats Badges -->
        <div class="mt-8 flex flex-wrap justify-center gap-4">
            <div class="text-center">
                <div class="text-2xl font-bold text-highlight"><?php echo round($avgTrust); ?></div>
                <div class="text-slate-400">Avg Trust Score</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-highlight"><?php echo count($allAuctions); ?></div>
                <div class="text-slate-400">Auction Houses</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-highlight"><?php echo $saiaPercentage; ?>%</div>
                <div class="text-slate-400">SAIA Registered</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-highlight"><?php echo round($avgPremium, 1); ?>%</div>
                <div class="text-slate-400">Avg Buyer Premium</div>
            </div>
        </div>
    </div>
</section>

<section class="py-8 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Introduction -->
        <div class="mb-12 text-center">
            <p class="text-slate-400 text-lg max-w-2xl mx-auto leading-relaxed">
                Finding a trustworthy auction house is crucial whether you're buying or selling at auction. 
                Our ranking analyzes 46 auction houses across South Africa based on trust scores, transparency, 
                customer feedback, and compliance metrics. Use this guide to compare auction houses and make 
                informed decisions.
            </p>
        </div>
        
        <!-- Top 3 Featured -->
        <div class="mb-16">
            <h2 class="font-heading font-bold text-2xl text-slate-100 mb-6">
                Top 3 Most Trusted Auction Houses
            </h2>
            <div class="grid gap-6 md:grid-cols-3">
                <?php foreach (array_slice($top10, 0, 3) as $index => $auction): ?>
                <?php
                $medals = ['🥇', '🥈', '🥉'];
                $medal = $medals[$index] ?? '';
                $trustScore = $auction['scores']['trust'];
                $trustGrade = '';
                if ($trustScore >= 80) $trustGrade = 'Exceptional';
                elseif ($trustScore >= 60) $trustGrade = 'Good';
                elseif ($trustScore >= 40) $trustGrade = 'Moderate';
                else $trustGrade = 'Needs Improvement';
                ?>
                <div class="bg-slate-800/50 rounded-2xl shadow-sm border border-slate-700 p-6 hover:bg-slate-800 transition-colors">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-4xl"><?php echo $medal; ?></span>
                        <span class="px-3 py-1 bg-primary/20 text-primary rounded text-xs font-bold">
                            #<?php echo ($index + 1); ?>
                        </span>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-slate-100 mb-2">
                        <?php echo htmlspecialchars($auction['auction_house_name']); ?>
                    </h3>
                    <div class="flex items-center gap-4 mb-4">
                        <!-- Trust Score Badge -->
                        <div class="flex items-center gap-2 px-3 py-1 bg-slate-900 rounded-full text-xs">
                            <span class="text-highlight"><?php echo $trustScore; ?></span>
                            <span class="text-slate-400">/100</span>
                        </div>
                        <!-- Trust Grade -->
                        <span class="px-3 py-1 bg-slate-900/50 text-slate-300 rounded text-xs font-semibold">
                            <?php echo $trustGrade; ?>
                        </span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4 text-slate-400"></i>
                            <span class="text-slate-400"><?php echo htmlspecialchars($auction['city']); ?>, <?php echo htmlspecialchars($auction['province']); ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
                            <span class="text-slate-400"><?php echo $auction['google_review_count'] ?? '0'; ?>+ Reviews</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="percent" class="w-4 h-4 text-slate-400"></i>
                            <span class="text-slate-400"><?php echo $auction['buyerPremium']; ?>% Buyer Premium</span>
                        </div>
                    </div>
                    <?php if (!empty($auction['badges'])): ?>
                    <div class="flex flex-wrap gap-2 mt-4">
                        <?php foreach ($auction['badges'] as $badge): ?>
                        <span class="px-2 py-0.5 bg-slate-900/50 text-slate-300 text-xs rounded-full">
                            <?php echo htmlspecialchars($badge); ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="mt-6">
                        <a href="profile.php?id=<?php echo $auction['id']; ?>" 
                           class="w-full btn btn-primary text-sm">
                            View Full Profile
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Complete Ranking Table -->
        <div class="mb-12">
            <h2 class="font-heading font-bold text-2xl text-slate-100 mb-6">
                Complete Ranking: All 46 Auction Houses
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-slate-800/50 rounded-xl shadow-sm border border-slate-700 divide-y divide-slate-700">
                    <thead class="bg-slate-900">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Rank</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Auction House</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Location</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Trust Score</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Buyer Premium</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Google Rating</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Reviews</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Badges</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-700">
                        <?php foreach ($allAuctions as $index => $auction): ?>
                        <?php
                        $trustScore = $auction['scores']['trust'];
                        $trustGrade = '';
                        if ($trustScore >= 80) $trustGrade = 'Exceptional';
                        elseif ($trustScore >= 60) $trustGrade = 'Good';
                        elseif ($trustScore >= 40) $trustGrade = 'Moderate';
                        else $trustGrade = 'Needs Improvement';
                        
                        $trustColor = 'text-slate-400';
                        if ($trustScore >= 80) $trustColor = 'text-highlight';
                        elseif ($trustScore >= 60) $trustColor = 'text-accent';
                        elseif ($trustScore >= 40) $trustColor = 'text-warning';
                        ?>
                        <tr class="hover:bg-slate-800 transition-colors">
                            <td class="px-6 py-4 text-slate-300 font-medium"><?php echo ($index + 1); ?></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <?php
                                    $logoSlug = getAuctionLogoSlug($auction['auction_house_name']);
                                    if ($logoSlug && file_exists(__DIR__ . "/assets/logos/{$logoSlug}.png")):
                                    ?>
                                    <img src="/assets/logos/<?php echo $logoSlug; ?>.png" 
                                         alt="<?php echo htmlspecialchars($auction['auction_house_name']); ?> logo" 
                                         class="h-8 w-8 object-contain">
                                    <?php endif; ?>
                                    <div>
                                        <div class="text-slate-100 font-semibold"><?php echo htmlspecialchars($auction['auction_house_name']); ?></div>
                                        <div class="text-slate-400 text-xs"><?php echo htmlspecialchars($auction['legal_name'] ?? ''); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-slate-400 whitespace-nowrap">
                                <?php echo htmlspecialchars($auction['city']); ?>, <?php echo htmlspecialchars($auction['province']); ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full bg-slate-900/50 text-xs font-medium <?php echo $trustColor; ?>">
                                    <?php echo $trustScore; ?>
                                </span>
                                <span class="ml-2 text-slate-400 text-xs"><?php echo $trustGrade; ?></span>
                            </td>
                            <td class="px-6 py-4 text-slate-400 whitespace-nowrap">
                                <?php echo $auction['buyerPremium']; ?>%
                            </td>
                            <td class="px-6 py-4 text-slate-400 whitespace-nowrap">
                                <?php echo htmlspecialchars($auction['google_rating'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 text-slate-400 whitespace-nowrap">
                                <?php echo number_format($auction['google_review_count'] ?? 0); ?>+
                            </td>
                            <td class="px-6 py-4">
                                <?php if (!empty($auction['badges'])): ?>
                                    <div class="flex flex-wrap gap-1">
                                    <?php foreach ($auction['badges'] as $badge): ?>
                                    <span class="px-2 py-0.5 bg-slate-900/50 text-slate-300 text-xs rounded-full">
                                        <?php echo htmlspecialchars($badge); ?>
                                    </span>
                                    <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-slate-500 italic text-xs">None</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- How We Rank -->
        <div class="bg-slate-800/50 rounded-2xl shadow-sm border border-slate-700 p-8">
            <h2 class="font-heading font-bold text-2xl text-slate-100 mb-6">
                How We Rank Auction Houses
            </h2>
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <h3 class="font-heading font-bold text-xl text-slate-100 mb-4">Trust Score Factors</h3>
                    <ul class="list-disc list-inside space-y-2 text-slate-400">
                        <li>Google Reviews & Rating (30%)</li>
                        <li>Years in Operation (20%)</li>
                        <li>SAIA Registration & Compliance (20%)</li>
                        <li>Fee Transparency (15%)</li>
                        <li>Customer Dispute Resolution (15%)</li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-heading font-bold text-xl text-slate-100 mb-4">Score Interpretation</h3>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-3 h-3 bg-highlight rounded-full"></div>
                            <span class="text-slate-100">80-100: Exceptional Trust</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-3 h-3 bg-accent rounded-full"></div>
                            <span class="text-slate-100">60-79: Good Trust</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-3 h-3 bg-warning rounded-full"></div>
                            <span class="text-slate-100">40-59: Moderate Trust</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-3 h-3 bg-slate-400/50 rounded-full"></div>
                            <span class="text-slate-100">0-39: Needs Improvement</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- CTA -->
        <div class="mt-12 text-center">
            <a href="sell.php" class="inline-flex items-center gap-2 px-6 py-3 bg-highlight text-slate-100 font-ui font-bold rounded-xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all min-h-[44px]">
                <i data-lucide="upload" class="w-5 h-5"></i>
                Sell Your Assets at Auction
            </a>
            <a href="directory.php" class="ml-4 inline-flex items-center gap-2 px-6 py-3 bg-slate-800/50 text-slate-100 font-ui font-semibold rounded-xl hover:bg-slate-800 transition-all min-h-[44px]">
                <i data-lucide="map-pin" class="w-5 h-5"></i>
                Browse All Auction Houses
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
