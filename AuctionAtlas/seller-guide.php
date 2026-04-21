<?php
/**
 * Auction Atlas - Complete Seller Guide
 * 
 * Comprehensive guide for selling assets at auction in South Africa.
 * Targets long-tail seller SEO keywords.
 */

$pageTitle = 'How to Sell at Auction in South Africa';
$pageDescription = 'Complete guide to selling at auction in South Africa. Learn about commission rates, consignment process, settlement timelines, and how to choose the best auction house for your needs.';
require_once __DIR__ . '/includes/header.php';

// Load seller data from JSON
$sellersFile = __DIR__ . '/data/sellers.json';
$sellers = file_exists($sellersFile) 
    ? json_decode(file_get_contents($sellersFile), true) 
    : [];

// Calculate averages
$avgCommission = !empty($sellers) 
    ? array_reduce($sellers, function($carry, $item) {
        return $carry + ($item['commission_percent'] ?? 0);
    }, 0) / count($sellers)
    : 0;

$avgSettlement = !empty($sellers)
    ? array_reduce($sellers, function($carry, $item) {
        return $carry + ($item['settlement_days'] ?? 30);
    }, 0) / count($sellers)
    : 30;
?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-primary to-accent py-12 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-heading font-extrabold text-3xl sm:text-4xl text-white mb-3">
            How to Sell at Auction in South Africa
        </h1>
        <p class="text-slate-200 text-lg">
            Complete guide to consigning property, vehicles, and assets
        </p>
        
        <!-- Quick Stats -->
        <div class="mt-8 flex flex-wrap justify-center gap-8">
            <div class="text-white">
                <div class="text-2xl font-bold"><?php echo round($avgCommission, 1); ?>%</div>
                <div class="text-sm opacity-80">Avg Commission Rate</div>
            </div>
            <div class="text-white">
                <div class="text-2xl font-bold"><?php echo round($avgSettlement); ?> days</div>
                <div class="text-sm opacity-80">Avg Settlement Time</div>
            </div>
            <div class="text-white">
                <div class="text-2xl font-bold">31</div>
                <div class="text-sm opacity-80">Sellers Listed</div>
            </div>
        </div>
    </div>
</section>

<section class="py-8 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Table of Contents -->
        <div class="mb-12">
            <h2 class="font-heading font-bold text-2xl text-slate-100 mb-6">Table of Contents</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <a href="#what-is-auction" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <span class="text-primary font-semibold">01.</span> What is Auction Consignment?
                </a>
                <a href="#process" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <span class="text-primary font-semibold">02.</span> The Consignment Process Step-by-Step
                </a>
                <a href="#commission" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <span class="text-primary font-semibold">03.</span> Commission & Fees Explained
                </a>
                <a href="#choose" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <span class="text-primary font-semibold">04.</span> How to Choose an Auction House
                </a>
                <a href="#timeline" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <span class="text-primary font-semibold">05.</span> Settlement Timeline
                </a>
                <a href="#risks" class="block p-4 bg-slate-800/50 rounded-xl hover:bg-slate-800 transition-colors">
                    <span class="text-primary font-semibold">06.</span> Risks & What Can Go Wrong
                </a>
            </div>
        </div>
        
        <!-- Content Sections -->
        <div class="prose prose-slate prose-lg max-w-none">
            
            <!-- Section 1 -->
            <div id="what-is-auction" class="mb-12">
                <h2 class="font-heading font-bold text-2xl text-slate-100 mb-4">
                    <span class="text-primary font-bold">01.</span> What is Auction Consignment?
                </h2>
                <div class="bg-slate-800/50 rounded-2xl p-6 border border-slate-700">
                    <p class="text-slate-400 leading-relaxed mb-4">
                        Auction consignment is when you (the seller) entrust your assets to a professional auction house 
                        to sell on your behalf. The auction house handles marketing, buyer attraction, bidding, and settlement, 
                        earning a commission on the final sale price.
                    </p>
                    <p class="text-slate-400 leading-relaxed">
                        In South Africa, auctioneers are regulated by the <strong>Auctioneers Act</strong> and must adhere to 
                        strict legal requirements. All transactions are governed by the Consumer Protection Act (CPA), 
                        providing both buyers and sellers with legal protections.
                    </p>
                </div>
            </div>
            
            <!-- Section 2 -->
            <div id="process" class="mb-12">
                <h2 class="font-heading font-bold text-2xl text-slate-100 mb-4">
                    <span class="text-primary font-bold">02.</span> The Consignment Process Step-by-Step
                </h2>
                <div class="grid gap-6 md:grid-cols-2">
                    <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold">1</div>
                            <h3 class="font-heading font-bold text-lg text-slate-100">Initial Contact</h3>
                        </div>
                        <p class="text-slate-400 text-sm">
                            You contact the auction house with details of your assets. They'll ask for photos, documents, 
                            and description. Most offer free initial consultation.
                        </p>
                    </div>
                    <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold">2</div>
                            <h3 class="font-heading font-bold text-lg text-slate-100">Valuation</h3>
                        </div>
                        <p class="text-slate-400 text-sm">
                            The auction house provides a realistic market valuation based on current demand, recent sales, 
                            and condition. They'll recommend a reserve price (minimum acceptable).
                        </p>
                    </div>
                    <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold">3</div>
                            <h3 class="font-heading font-bold text-lg text-slate-100">Consignment Agreement</h3>
                        </div>
                        <p class="text-slate-400 text-sm">
                            You sign a contract outlining commission, marketing costs, auction date, and settlement terms. 
                            Read carefully - this is legally binding.
                        </p>
                    </div>
                    <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold">4</div>
                            <h3 class="font-heading font-bold text-lg text-slate-100">Marketing & Auction</h3>
                        </div>
                        <p class="text-slate-400 text-sm">
                            The auction house markets your assets to qualified buyers. On auction day, they run the bidding 
                            and handle all buyer interactions.
                        </p>
                    </div>
                    <div class="bg-slate-800/50 rounded-xl p-6 border border-slate-700">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 bg-primary/20 rounded-full flex items-center justify-center text-primary font-bold">5</div>
                            <h3 class="font-heading font-bold text-lg text-slate-100">Settlement</h3>
                        </div>
                        <p class="text-slate-400 text-sm">
                            After the auction, funds are collected, commission deducted, and remaining balance transferred 
                            to you within the agreed timeframe (typically 14-30 days).
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Section 3 -->
            <div id="commission" class="mb-12">
                <h2 class="font-heading font-bold text-2xl text-slate-100 mb-4">
                    <span class="text-primary font-bold">03.</span> Commission & Fees Explained
                </h2>
                <div class="bg-slate-800/50 rounded-2xl p-6 border border-slate-700">
                    <h3 class="font-heading font-bold text-xl text-slate-100 mb-4">Typical Fee Structure</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-700">
                            <thead>
                                <tr class="bg-slate-900">
                                    <th class="px-4 py-3 text-left text-xs text-slate-400 uppercase">Fee Type</th>
                                    <th class="px-4 py-3 text-left text-xs text-slate-400 uppercase">Typical Amount</th>
                                    <th class="px-4 py-3 text-left text-xs text-slate-400 uppercase">Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700">
                                <tr>
                                    <td class="px-4 py-3 text-slate-200">Seller Commission</td>
                                    <td class="px-4 py-3 text-slate-300">5-15% of sale price</td>
                                    <td class="px-4 py-3 text-slate-400 text-sm">Negotiable based on asset value and volume</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 text-slate-200">Buyer Premium</td>
                                    <td class="px-4 py-3 text-slate-300">10-20% of sale price</td>
                                    <td class="px-4 py-3 text-slate-400 text-sm">Paid by buyer, not deducted from your proceeds</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 text-slate-200">Marketing Fee</td>
                                    <td class="px-4 py-3 text-slate-300">Fixed fee or %</td>
                                    <td class="px-4 py-3 text-slate-400 text-sm">Covers advertising and listing costs</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 text-slate-200">Storage</td>
                                    <td class="px-4 py-3 text-slate-300">R100-500/day</td>
                                    <td class="px-4 py-3 text-slate-400 text-sm">If items not collected post-auction</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Section 4 -->
            <div id="choose" class="mb-12">
                <h2 class="font-heading font-bold text-2xl text-slate-100 mb-4">
                    <span class="text-primary font-bold">04.</span> How to Choose an Auction House
                </h2>
                <div class="grid gap-4 md:grid-cols-3">
                    <div class="p-6 bg-slate-800/50 rounded-xl border border-slate-700">
                        <div class="w-12 h-12 bg-accent/20 rounded-full flex items-center justify-center mb-4">
                            <i data-lucide="shield-check" class="w-6 h-6 text-accent"></i>
                        </div>
                        <h3 class="font-heading font-bold text-lg text-slate-100 mb-2">Verify Credentials</h3>
                        <p class="text-slate-400 text-sm">
                            Confirm SAIA registration, check company registration with CIPC, and verify physical address exists.
                        </p>
                    </div>
                    <div class="p-6 bg-slate-800/50 rounded-xl border border-slate-700">
                        <div class="w-12 h-12 bg-accent/20 rounded-full flex items-center justify-center mb-4">
                            <i data-lucide="star" class="w-6 h-6 text-accent"></i>
                        </div>
                        <h3 class="font-heading font-bold text-lg text-slate-100 mb-2">Review Track Record</h3>
                        <p class="text-slate-400 text-sm">
                            Check Google reviews, ask for references, and confirm they have experience with your asset type.
                        </p>
                    </div>
                    <div class="p-6 bg-slate-800/50 rounded-xl border border-slate-700">
                        <div class="w-12 h-12 bg-accent/20 rounded-full flex items-center justify-center mb-4">
                            <i data-lucide="file-text" class="w-6 h-6 text-accent"></i>
                        </div>
                        <h3 class="font-heading font-bold text-lg text-slate-100 mb-2">Read the Contract</h3>
                        <p class="text-slate-400 text-sm">
                            Fully understand commission structure, marketing fees, and settlement terms before signing.
                        </p>
                    </div>
                </div>
                <div class="mt-6 text-center">
                    <a href="directory.php" class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-white font-bold rounded-xl">
                        <i data-lucide="search" class="w-5 h-5"></i>
                        Compare Auction Houses
                    </a>
                </div>
            </div>
            
            <!-- Section 5 -->
            <div id="timeline" class="mb-12">
                <h2 class="font-heading font-bold text-2xl text-slate-100 mb-4">
                    <span class="text-primary font-bold">05.</span> Settlement Timeline
                </h2>
                <div class="bg-slate-800/50 rounded-2xl p-6 border border-slate-700">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-highlight/20 rounded-full flex items-center justify-center flex-shrink-0">
                            <i data-lucide="clock" class="w-6 h-6 text-highlight"></i>
                        </div>
                        <div>
                            <h3 class="font-heading font-bold text-xl text-slate-100 mb-2">From Auction to Payment</h3>
                            <p class="text-slate-400 mb-4">
                                After the auction closes, here's the typical timeline:
                            </p>
                            <ul class="space-y-3">
                                <li class="flex items-start gap-3">
                                    <span class="text-primary font-bold">•</span>
                                    <span class="text-slate-300"><strong class="text-slate-200">Day 0:</strong> Auction ends, winning bid confirmed</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="text-primary font-bold">•</span>
                                    <span class="text-slate-300"><strong class="text-slate-200">Day 1-3:</strong> Buyer pays deposit (usually 10-20%)</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="text-primary font-bold">•</span>
                                    <span class="text-slate-300"><strong class="text-slate-200">Day 7-14:</strong> Full payment received, transfer process begins</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="text-primary font-bold">•</span>
                                    <span class="text-slate-300"><strong class="text-slate-200">Day 14-30:</strong> Commission deducted, net proceeds paid to seller</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section 6 -->
            <div id="risks" class="mb-12">
                <h2 class="font-heading font-bold text-2xl text-slate-100 mb-4">
                    <span class="text-primary font-bold">06.</span> Risks & What Can Go Wrong
                </h2>
                <div class="grid gap-6 md:grid-cols-2">
                    <div class="p-6 bg-red-900/20 border border-red-900/50 rounded-xl">
                        <h3 class="font-heading font-bold text-xl text-red-400 mb-3">⚠️ Risk Factors</h3>
                        <ul class="space-y-2 text-slate-300">
                            <li>• Buyer fails to pay deposit</li>
                            <li>• Auction house goes insolvent before settlement</li>
                            <li>• Disputes over item condition ("voetstoots")</li>
                            <li>• Extended delays in transfer process</li>
                            <li>• Hidden marketing fees</li>
                        </ul>
                    </div>
                    <div class="p-6 bg-emerald-900/20 border border-emerald-900/50 rounded-xl">
                        <h3 class="font-heading font-bold text-xl text-emerald-400 mb-3">✓ How We Reduce Risk</h3>
                        <ul class="space-y-2 text-slate-300">
                            <li>• Use only SAIA-registered auctioneers</li>
                            <li>• Verify escrow accounts for deposits</li>
                            <li>• Full written agreement before consigning</li>
                            <li>• Check auction house financial stability</li>
                            <li>• Review past performance with similar assets</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <div class="mt-16 bg-slate-800/50 rounded-2xl shadow-sm border border-slate-700 p-8">
            <h2 class="font-heading font-bold text-2xl text-slate-100 mb-6">
                Frequently Asked Questions
            </h2>
            <div class="space-y-6">
                <div>
                    <h3 class="font-semibold text-slate-200 mb-2">
                        What types of assets can I sell at auction?
                    </h3>
                    <p class="text-slate-400">
                        Nearly anything: property, vehicles, industrial equipment, antiques, art, furniture, 
                        business assets, livestock, and intellectual property. Match your asset to an auction 
                        house that specializes in that category.
                    </p>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-200 mb-2">
                        How much does it cost to sell at auction?
                    </h3>
                    <p class="text-slate-400">
                        Auction houses typically charge 5-15% commission on the final sale price. Additional 
                        costs may include marketing fees, storage, and insurance. Always get a full fee breakdown 
                        before signing.
                    </p>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-200 mb-2">
                        What if my item doesn't sell?
                    </h3>
                    <p class="text-slate-400">
                        Unsold items are usually returned to you, though you may still owe marketing fees. 
                        Some auction houses offer "subject to sale" agreements where you only pay if it sells. 
                        Clarify this before consigning.
                    </p>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-200 mb-2">
                        Do I need to attend the auction?
                    </h3>
                    <p class="text-slate-400">
                        No. Most sellers rely entirely on the auction house. They'll handle bidding and notify 
                        you of results. For high-value items, you may choose to attend.
                    </p>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-200 mb-2">
                        How do I know the auction house is legitimate?
                    </h3>
                    <p class="text-slate-400">
                        Verify SAIA registration, check their company registration with CIPC, read reviews, 
                        and confirm they have a physical office. Use our <a href="check.php" class="text-primary hover:underline">Auction House Checker</a> to verify.
                    </p>
                </div>
            </div>
        </div>
        
        <!-- CTA -->
        <div class="mt-12 bg-gradient-to-r from-highlight to-accent rounded-2xl p-8 text-center">
            <h3 class="font-heading font-bold text-2xl text-slate-900 mb-4">Ready to Sell?</h3>
            <p class="text-slate-800 mb-6 max-w-2xl mx-auto">
                Compare trusted auction houses to find the best match for your assets. Get fee quotes, 
                check settlement terms, and read verified seller reviews.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="sell.php" class="px-6 py-3 bg-slate-900 text-white font-semibold rounded-xl hover:bg-slate-900/90 transition-colors">
                    View Seller Directory
                </a>
                <a href="compare.php" class="px-6 py-3 bg-slate-800/10 text-slate-900 font-semibold rounded-xl hover:bg-slate-800/20 transition-colors">
                    Compare Auction Houses
                </a>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Smooth scroll to section
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
