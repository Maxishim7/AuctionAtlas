<?php
$pageTitle = 'Sell Your Assets — AuctionAtlas';
require_once __DIR__ . '/includes/sellers.php';

$params = [
    'categories'     => $_GET['categories'] ?? [],
    'commission_max' => intval($_GET['commission_max'] ?? 20),
    'payout'         => $_GET['payout'] ?? '',
    'grades'         => $_GET['grades'] ?? ['A', 'B', 'C'],
    'clearance'      => $_GET['clearance'] ?? '',
];
$sort = $_GET['sort'] ?? 'best';

$allHouses   = getAllSellerHouses();
$filtered    = filterSellerHouses($allHouses, $params);
$sorted      = sortSellerHouses($filtered, $sort);

$totalHouses = count($allHouses);
$minPayout   = $allHouses ? min(array_map(fn($h) => $h['seller']['payout_days_min'], $allHouses)) : 7;

require_once __DIR__ . '/includes/category-map.php';
$allCats = CANONICAL_CATEGORIES;

require_once __DIR__ . '/includes/header.php';
?>

<style>
.sell-hero {
  background: linear-gradient(135deg, #0a0e1a 0%, #1a1200 60%, #0a0e1a 100%);
  padding: 52px 32px 44px;
  border-bottom: 1px solid var(--bg-border);
}
.sell-hero-inner {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 48px;
  align-items: center;
}
.sell-eyebrow {
  display: inline-block;
  background: var(--sell-accent-subtle);
  border: 1px solid var(--sell-accent-border);
  color: var(--sell-accent);
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 4px 12px;
  border-radius: 20px;
  margin-bottom: 16px;
}
.sell-hero h1 {
  font-size: 2.1rem;
  font-weight: 700;
  line-height: 1.22;
  margin: 0 0 14px;
  color: var(--text-primary);
}
.sell-hero h1 span { color: var(--sell-accent); }
.sell-hero p {
  color: var(--text-muted);
  font-size: 1.02rem;
  line-height: 1.6;
  margin: 0 0 24px;
}
.sell-hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
.btn-sell-primary {
  background: var(--sell-accent);
  color: var(--sell-text);
  font-weight: 700;
  padding: 11px 22px;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  font-size: 0.95rem;
  text-decoration: none;
  display: inline-block;
}
.btn-sell-primary:hover { background: var(--sell-accent-hover); }
.btn-sell-ghost {
  background: transparent;
  color: var(--text-secondary);
  font-weight: 600;
  padding: 11px 22px;
  border-radius: 8px;
  border: 1px solid var(--bg-border);
  cursor: pointer;
  font-size: 0.95rem;
  text-decoration: none;
  display: inline-block;
}
.btn-sell-ghost:hover { border-color: var(--sell-accent); color: var(--sell-accent); }

/* Trust band */
.sell-trust-band {
  background: var(--bg-surface);
  border-bottom: 1px solid var(--bg-border);
  padding: 14px 32px;
}
.sell-trust-inner {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  gap: 32px;
  flex-wrap: wrap;
  align-items: center;
}
.sell-trust-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.82rem;
  color: var(--text-muted);
  font-weight: 500;
}
.sell-trust-item .dot {
  width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0;
}
.dot-green  { background: #22c55e; }
.dot-blue   { background: #3b82f6; }
.dot-amber  { background: var(--sell-accent); }

/* Layout */
.sell-layout {
  max-width: 1200px;
  margin: 32px auto;
  padding: 0 24px;
  display: grid;
  grid-template-columns: 240px 1fr;
  gap: 24px;
  align-items: start;
}

/* Sidebar */
.sell-sidebar {
  position: sticky;
  top: 68px;
  background: var(--bg-card);
  border: 1px solid var(--bg-border);
  border-radius: 12px;
  overflow: hidden;
}
.sell-sidebar-header {
  padding: 14px 18px;
  border-bottom: 1px solid var(--bg-border);
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.sell-sidebar-header span { font-weight: 600; font-size: 0.88rem; color: var(--text-primary); }
.sell-sidebar-header a { font-size: 0.78rem; color: var(--text-muted); text-decoration: none; }
.sell-sidebar-header a:hover { color: var(--sell-accent); }
.sell-filter-section {
  padding: 14px 18px;
  border-bottom: 1px solid var(--bg-border);
}
.sell-filter-section:last-child { border-bottom: none; }
.sell-filter-label {
  font-size: 0.78rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-muted);
  margin-bottom: 10px;
}
.sell-filter-section label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.84rem;
  color: var(--text-secondary);
  margin-bottom: 6px;
  cursor: pointer;
}
.sell-filter-section label:hover { color: var(--text-primary); }
.sell-filter-section input[type=checkbox],
.sell-filter-section input[type=radio] {
  accent-color: var(--sell-accent);
  width: 14px; height: 14px;
}
.sell-range-value {
  color: var(--sell-accent);
  font-weight: 600;
  font-size: 0.84rem;
  margin-left: 4px;
}
input[type=range] { accent-color: var(--sell-accent); width: 100%; margin: 6px 0; }

/* Results toolbar */
.sell-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.sell-result-count { font-size: 0.88rem; color: var(--text-muted); }
.sell-result-count strong { color: var(--text-primary); }
.sell-sort select {
  background: var(--bg-card);
  border: 1px solid var(--bg-border);
  color: var(--text-secondary);
  padding: 7px 12px;
  border-radius: 7px;
  font-size: 0.84rem;
}

/* Seller card */
.seller-card {
  background: var(--bg-card);
  border: 1px solid var(--bg-border);
  border-radius: 12px;
  margin-bottom: 16px;
  overflow: hidden;
  position: relative;
  transition: border-color 0.2s;
}
.seller-card:hover { border-color: var(--sell-accent-border); }
.seller-card.featured { border-color: var(--sell-accent-border); }

.featured-ribbon {
  position: absolute;
  top: 0; right: 0;
  background: var(--sell-accent);
  color: var(--sell-text);
  font-size: 0.65rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  padding: 4px 10px;
  border-bottom-left-radius: 8px;
}

.seller-card-header {
  padding: 18px 22px;
  border-bottom: 1px solid var(--bg-border);
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
}
.seller-card-left { display: flex; gap: 14px; align-items: flex-start; flex: 1; }
.seller-name { font-weight: 700; font-size: 1rem; color: var(--text-primary); margin-bottom: 3px; }
.seller-location { font-size: 0.78rem; color: var(--text-muted); margin-bottom: 8px; }
.seller-badges { display: flex; gap: 6px; flex-wrap: wrap; }
.badge {
  font-size: 0.68rem;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 10px;
  letter-spacing: 0.03em;
}
.badge-fast     { background: rgba(34,197,94,0.12);  color: #22c55e; }
.badge-low      { background: rgba(20,184,166,0.12); color: #14b8a6; }
.badge-top      { background: rgba(168,85,247,0.12); color: #a855f7; }
.badge-national { background: rgba(59,130,246,0.12); color: #3b82f6; }
.badge-specialist { background: var(--sell-accent-subtle); color: var(--sell-accent); }

.trust-score-block { text-align: right; flex-shrink: 0; }
.trust-score-num { font-size: 1.8rem; font-weight: 800; line-height: 1; }
.trust-score-num.grade-a { color: #22c55e; }
.trust-score-num.grade-b { color: var(--sell-accent); }
.trust-score-num.grade-c { color: #ef4444; }
.trust-score-label { font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; }

/* Metrics row */
.seller-metrics {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  border-bottom: 1px solid var(--bg-border);
}
.metric-cell {
  padding: 12px 18px;
  border-right: 1px solid var(--bg-border);
}
.metric-cell:last-child { border-right: none; }
.metric-label { font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 5px; }
.metric-value { font-size: 0.92rem; font-weight: 700; }
.metric-value.green  { color: #22c55e; }
.metric-value.amber  { color: var(--sell-accent); }
.metric-value.muted  { color: var(--text-muted); }
.clearance-bar { height: 4px; border-radius: 2px; background: var(--bg-border); margin-top: 5px; }
.clearance-bar-fill { height: 100%; border-radius: 2px; }
.clearance-high { background: #22c55e; }
.clearance-mod  { background: var(--sell-accent); }
.metric-sub { font-size: 0.72rem; color: var(--text-muted); margin-top: 3px; }

/* Card footer */
.seller-card-footer {
  padding: 12px 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}
.seller-cats { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 4px; }
.cat-tag {
  font-size: 0.7rem;
  background: var(--bg-surface);
  border: 1px solid var(--bg-border);
  color: var(--text-muted);
  padding: 2px 7px;
  border-radius: 4px;
}
.seller-notes { font-size: 0.78rem; color: var(--text-muted); max-width: 480px; }
.seller-card-actions { display: flex; gap: 8px; flex-shrink: 0; }
.btn-view-profile {
  padding: 8px 14px;
  border-radius: 7px;
  border: 1px solid var(--bg-border);
  background: transparent;
  color: var(--text-secondary);
  font-size: 0.82rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}
.btn-view-profile:hover { border-color: var(--sell-accent); color: var(--sell-accent); }
.btn-sell-with {
  padding: 8px 14px;
  border-radius: 7px;
  border: none;
  background: var(--sell-accent);
  color: var(--sell-text);
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
}
.btn-sell-with:hover { background: var(--sell-accent-hover); }

/* Seller guides */
.seller-guides {
  background: var(--bg-surface);
  border-top: 1px solid var(--bg-border);
  border-bottom: 1px solid var(--bg-border);
  padding: 48px 32px;
}
.seller-guides-inner { max-width: 1200px; margin: 0 auto; }
.seller-guides h2 { font-size: 1.5rem; font-weight: 700; margin-bottom: 6px; color: var(--text-primary); }
.seller-guides .guides-sub { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 28px; }
.guides-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.guide-card {
  background: var(--bg-card);
  border: 1px solid var(--bg-border);
  border-radius: 10px;
  padding: 20px;
  text-decoration: none;
  display: block;
  transition: border-color 0.2s;
}
.guide-card:hover { border-color: var(--sell-accent-border); box-shadow: 0 0 0 1px var(--sell-accent-border); }
.guide-icon {
  width: 36px; height: 36px; border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 12px; font-size: 1rem;
}
.guide-card h3 { font-size: 0.92rem; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; line-height: 1.3; }
.guide-card p  { font-size: 0.8rem; color: var(--text-muted); line-height: 1.5; margin: 0; }

/* Lead form */
.sell-lead-form-wrap {
  max-width: 1200px;
  margin: 40px auto;
  padding: 0 24px;
}
.lead-form-card {
  background: var(--bg-card);
  border: 1px solid var(--sell-accent-border);
  border-radius: 14px;
  padding: 32px;
  max-width: 600px;
  margin: 0 auto;
}
.lead-form-card h2 { font-size: 1.3rem; font-weight: 700; margin-bottom: 6px; color: var(--text-primary); }
.lead-form-card .lead-sub { color: var(--text-muted); font-size: 0.88rem; margin-bottom: 22px; }
.lead-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.lead-form-grid .full { grid-column: 1 / -1; }
.lead-field { display: flex; flex-direction: column; gap: 5px; }
.lead-field label { font-size: 0.8rem; font-weight: 600; color: var(--text-secondary); }
.lead-field select,
.lead-field input,
.lead-field textarea {
  background: var(--bg-surface);
  border: 1px solid var(--bg-border);
  color: var(--text-primary);
  padding: 9px 12px;
  border-radius: 7px;
  font-size: 0.88rem;
  width: 100%;
  box-sizing: border-box;
}
.lead-field select:focus,
.lead-field input:focus,
.lead-field textarea:focus {
  outline: none;
  border-color: var(--sell-accent);
}
.lead-field textarea { resize: vertical; min-height: 80px; }
.popia-notice {
  background: rgba(59,130,246,0.08);
  border: 1px solid rgba(59,130,246,0.2);
  border-radius: 7px;
  padding: 10px 14px;
  font-size: 0.76rem;
  color: var(--text-muted);
  margin-top: 16px;
  line-height: 1.5;
}
.lead-submit-row { margin-top: 18px; display: flex; gap: 12px; align-items: center; }
.btn-lead-submit {
  background: var(--sell-accent);
  color: var(--sell-text);
  font-weight: 700;
  padding: 11px 24px;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  font-size: 0.95rem;
}
.btn-lead-submit:hover { background: var(--sell-accent-hover); }
.lead-success {
  background: rgba(34,197,94,0.1);
  border: 1px solid rgba(34,197,94,0.25);
  border-radius: 8px;
  padding: 18px 20px;
  color: #22c55e;
  font-weight: 600;
  text-align: center;
  display: none;
}
.lead-error-msg { color: #ef4444; font-size: 0.82rem; margin-top: 8px; display: none; }

@media (max-width: 900px) {
  .sell-hero-inner { grid-template-columns: 1fr; }
  .sell-layout { grid-template-columns: 1fr; }
  .sell-sidebar { position: static; }
  .seller-metrics { grid-template-columns: repeat(2, 1fr); }
  .guides-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
  .sell-hero { padding: 32px 16px 28px; }
  .guides-grid { grid-template-columns: 1fr; }
  .lead-form-grid { grid-template-columns: 1fr; }
  .seller-metrics { grid-template-columns: 1fr 1fr; }
}
</style>

<!-- HERO -->
<section class="sell-hero">
  <div class="sell-hero-inner">
    <div class="sell-hero-left">
      <span class="sell-eyebrow">For sellers & consignors</span>
      <h1>Find the right auction house to sell your <span>assets</span></h1>
      <p>Compare commission rates, payout timelines and clearance records across <?= $totalHouses ?> auction houses accepting consignments — independently researched, never paid placement.</p>
      <div class="sell-hero-btns">
        <a href="#sell-lead-form" class="btn-sell-primary" onclick="openLeadForm(''); return false;">Get My Auction Match →</a>
        <a href="#seller-guides" class="btn-sell-ghost">View Seller Guides</a>
      </div>
    </div>
    <div class="sell-hero-right">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="stat-card">
          <div class="stat-value" style="color:var(--sell-accent)"><?= $totalHouses ?></div>
          <div class="stat-label">Houses accepting consignments</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color:#22c55e"><?= $minPayout ?> days</div>
          <div class="stat-label">Fastest payout available</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color:#3b82f6">5–20%</div>
          <div class="stat-label">Commission range</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color:#a855f7"><?= count($allCats) ?>+</div>
          <div class="stat-label">Asset categories covered</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TRUST BAND -->
<div class="sell-trust-band">
  <div class="sell-trust-inner">
    <div class="sell-trust-item"><span class="dot dot-green"></span> Independent commission data</div>
    <div class="sell-trust-item"><span class="dot dot-blue"></span> Trust-scored auction houses</div>
    <div class="sell-trust-item"><span class="dot dot-amber"></span> Verified payout timelines</div>
    <div class="sell-trust-item"><span class="dot dot-green"></span> Direct seller introductions</div>
  </div>
</section>

<!-- MAIN LAYOUT -->
<div class="sell-layout">

  <!-- FILTER SIDEBAR -->
  <aside class="sell-sidebar">
    <div class="sell-sidebar-header">
      <div class="sell-sidebar-header">
        <span>Filters</span>
        <a href="/sell">Clear all</a>
      </div>
    </div>

    <form method="GET" action="/sell" id="sell-filter-form">

      <!-- Asset category -->
      <div class="sell-filter-section">
        <div class="sell-filter-label">Asset category</div>
        <?php foreach ($allCats as $cat): ?>
        <label>
          <input type="checkbox" name="categories[]" value="<?= htmlspecialchars($cat) ?>"
            <?= in_array($cat, $params['categories']) ? 'checked' : '' ?>
            onchange="document.getElementById('sell-filter-form').submit()">
          <?= htmlspecialchars($cat) ?>
        </label>
        <?php endforeach; ?>
      </div>

      <!-- Max commission -->
      <div class="sell-filter-section">
        <div class="sell-filter-label">Max commission <span class="sell-range-value" id="comm-val"><?= $params['commission_max'] ?>%</span></div>
        <input type="range" name="commission_max" min="5" max="25" step="1"
               value="<?= $params['commission_max'] ?>"
               oninput="document.getElementById('comm-val').textContent=this.value+'%'"
               onchange="document.getElementById('sell-filter-form').submit()">
      </div>

      <!-- Payout speed -->
      <div class="sell-filter-section">
        <div class="sell-filter-label">Payout speed</div>
        <?php $payoutOpts = ['' => 'Any', 'under14' => 'Under 14 days', 'under7' => 'Under 7 days']; ?>
        <?php foreach ($payoutOpts as $val => $lbl): ?>
        <label>
          <input type="radio" name="payout" value="<?= $val ?>"
            <?= $params['payout'] === $val ? 'checked' : '' ?>
            onchange="document.getElementById('sell-filter-form').submit()">
          <?= $lbl ?>
        </label>
        <?php endforeach; ?>
      </div>

      <!-- Trust grade -->
      <div class="sell-filter-section">
        <div class="sell-filter-label">Trust grade</div>
        <?php foreach (['A' => 'Grade A', 'B' => 'Grade B', 'C' => 'Grade C'] as $g => $gl): ?>
        <label>
          <input type="checkbox" name="grades[]" value="<?= $g ?>"
            <?= in_array($g, $params['grades']) ? 'checked' : '' ?>
            onchange="document.getElementById('sell-filter-form').submit()">
          <?= $gl ?>
        </label>
        <?php endforeach; ?>
      </div>

      <!-- Clearance rate -->
      <div class="sell-filter-section">
        <div class="sell-filter-label">Clearance rate</div>
        <?php $clOpts = ['' => 'Any', 'high' => 'High only (75%+)']; ?>
        <?php foreach ($clOpts as $val => $lbl): ?>
        <label>
          <input type="radio" name="clearance" value="<?= $val ?>"
            <?= $params['clearance'] === $val ? 'checked' : '' ?>
            onchange="document.getElementById('sell-filter-form').submit()">
          <?= $lbl ?>
        </label>
        <?php endforeach; ?>
      </div>

    </form>
  </aside>

  <!-- RESULTS -->
  <div class="sell-results">
    <div class="sell-toolbar">
      <div class="sell-result-count">Showing <strong><?= count($sorted) ?></strong> of <strong><?= $totalHouses ?></strong> auction houses</div>
      <div class="sell-sort">
        <select onchange="window.location.href=this.value">
          <?php
          $sortBase = '?'.http_build_query(array_merge($_GET, ['sort' => '']));
          $sortOpts = [
            'best'           => 'Best match',
            'commission_low' => 'Lowest commission',
            'payout_fast'    => 'Fastest payout',
            'trust_high'     => 'Highest trust',
            'clearance_high' => 'Best clearance',
          ];
          foreach ($sortOpts as $v => $l):
            $url = '/sell?'.http_build_query(array_merge($_GET, ['sort' => $v]));
          ?>
          <option value="<?= $url ?>" <?= $sort === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <?php if (empty($sorted)): ?>
    <div style="text-align:center;padding:60px 20px;color:var(--text-muted);">
      <div style="font-size:2rem;margin-bottom:12px;">🔍</div>
      <p>No auction houses match your current filters.</p>
      <a href="/sell" style="color:var(--sell-accent);">Clear filters</a>
    </div>
    <?php endif; ?>

    <?php foreach ($sorted as $house): $s = $house['seller']; $scores = $house['scores'] ?? []; $trust = $scores['trust'] ?? 0; $grade = substr($scores['grade'] ?? 'C', 0, 1); $gradeClass = $grade === 'A' ? 'grade-a' : ($grade === 'B' ? 'grade-b' : 'grade-c'); $badges = getSellerBadges($house); $logo = getAuctionLogo($house['auction_house_name'] ?? $s['name']); $slug = $house['slug'] ?? strtolower(preg_replace('/[^a-z0-9]+/i', '-', $house['auction_house_name'] ?? '')); $commDisplay = ($s['commission_min'] === 0 && $s['commission_max'] === 0) ? 'Negotiated' : ($s['commission_min'] === $s['commission_max'] ? $s['commission_max'].'%' : $s['commission_min'].'%–'.$s['commission_max'].'%'); $commClass = ($s['commission_max'] <= 10 && $s['commission_max'] > 0) ? 'green' : ($s['commission_max'] <= 15 ? 'amber' : 'muted'); $payMin = $s['payout_days_min']; $payMax = $s['payout_days_max']; $payDisplay = $payMin === $payMax ? $payMin.' days' : $payMin.'–'.$payMax.' days'; $payClass = $payMin <= 7 ? 'green' : ($payMin <= 14 ? 'amber' : 'muted'); $clRate = $s['clearance_rate']; $clClass = $clRate >= 75 ? 'high' : 'mod'; ?>
    <div class="seller-card <?= $s['featured'] ? 'featured' : '' ?>">
      <?php if ($s['featured']): ?><div class="featured-ribbon">FEATURED</div><?php endif; ?>
      <div class="seller-card-header">
        <div class="seller-card-left">
          <div class="logo-container" style="width:48px;height:48px;flex-shrink:0;">
            <?php if ($logo): ?>
            <img src="<?= htmlspecialchars($logo) ?>" alt="" class="auction-logo" style="width:100%;height:100%;object-fit:contain;">
            <?php else: ?>
            <div style="width:48px;height:48px;background:var(--bg-surface);border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--sell-accent);font-size:1.1rem;">
              <?= strtoupper(substr($house['auction_house_name'] ?? '?', 0, 2)) ?>
            </div>
            <?php endif; ?>
          </div>
          <div>
            <div class="seller-name"><?= htmlspecialchars($house['auction_house_name'] ?? $s['name']) ?></div>
            <div class="seller-location"><?= htmlspecialchars($house['city'] ?? $house['province'] ?? '') ?></div>
            <div class="seller-badges">
              <?php foreach ($badges as $b): ?>
              <span class="badge badge-<?= $b['type'] ?>"><?= htmlspecialchars($b['label']) ?></span>
              <?php endforeach; ?>
              <span class="badge-saia">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                <span>SAIA Registered</span>
              </span>
            </div>
          </div>
        </div>
        <div class="trust-score-block">
          <div class="trust-score-num <?= $gradeClass ?>"><?= $trust ?></div>
          <div class="trust-score-label">Trust score</div>
        </div>
      </div>

      <div class="seller-metrics">
        <div class="metric-cell">
          <div class="metric-label">Commission</div>
          <div class="metric-value <?= $commClass ?>"><?= $commDisplay ?></div>
          <div class="metric-sub"><?= htmlspecialchars($s['commission_note']) ?></div>
        </div>
        <div class="metric-cell">
          <div class="metric-label">Payout speed</div>
          <div class="metric-value <?= $payClass ?>"><?= $payDisplay ?></div>
          <div class="metric-sub"><?= htmlspecialchars($s['payout_note']) ?></div>
        </div>
        <div class="metric-cell">
          <div class="metric-label">Clearance rate</div>
          <div class="metric-value <?= $clClass === 'high' ? 'green' : 'amber' ?>"><?= $clRate ?>%</div>
          <div class="clearance-bar"><div class="clearance-bar-fill clearance-<?= $clClass ?>" style="width:<?= $clRate ?>%"></div></div>
        </div>
        <div class="metric-cell">
          <div class="metric-label">Marketing</div>
          <div class="metric-value" style="font-size:0.8rem;color:var(--text-secondary);">
            <?php $mkt = $s['marketing']; echo htmlspecialchars($mkt[0]); if (isset($mkt[1])) echo ', ' . htmlspecialchars($mkt[1]); if (count($mkt) > 2) echo ' <span style="color:var(--text-muted);">+' . (count($mkt)-2) . ' more</span>'; ?>
          </div>
          <div class="metric-sub"><?= $s['national_reach'] ? 'National reach' : 'Regional' ?></div>
        </div>
      </div>

      <div class="seller-card-footer">
        <div>
          <div class="seller-cats">
            <?php foreach (array_slice($s['categories'], 0, 4) as $cat): ?>
            <span class="cat-tag"><?= htmlspecialchars($cat) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="seller-notes"><?= htmlspecialchars($s['specialist_notes']) ?></div>
        </div>
        <div class="seller-card-actions">
          <a href="/profile?id=<?= intval($house['id'] ?? 0) ?>" class="btn-view-profile">View Profile</a>
          <button class="btn-sell-with" onclick="openLeadForm('<?= htmlspecialchars(addslashes($house['auction_house_name'] ?? $s['name'])) ?>')">Sell With Us →</button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- SELLER GUIDES -->
<section class="seller-guides" id="seller-guides">
  <div class="seller-guides-inner">
    <h2>Seller guides</h2>
    <p class="guides-sub">Expert advice for getting the most from your auction consignment.</p>
    <div class="guides-grid">
      <?php
      $guides = [
        ['icon'=>'⏱','color'=>'rgba(34,197,94,0.12)','title'=>'Fastest payout auction houses in SA','desc'=>'Ranked by verified payout timelines. Which auction houses settle sellers fastest.','url'=>'/blog/fastest-payout-auction-houses'],
        ['icon'=>'📉','color'=>'rgba(20,184,166,0.12)','title'=>'Lowest commission for property sellers','desc'=>'Compare commission structures for residential and commercial property.','url'=>'/blog/lowest-commission-property-auction'],
        ['icon'=>'⭐','color'=>'rgba(168,85,247,0.12)','title'=>'Best auction houses for art & antiques','desc'=>'Specialist houses with catalogue exposure and proven results.','url'=>'/blog/best-art-antiques-auction-houses'],
        ['icon'=>'🚗','color'=>'rgba(245,158,11,0.12)','title'=>'How to consign a vehicle for auction','desc'=>'Step-by-step: what you need, what to expect, how to maximise your price.','url'=>'/blog/how-to-consign-vehicle-auction'],
        ['icon'=>'🏢','color'=>'rgba(59,130,246,0.12)','title'=>'What to expect at a property auction','desc'=>'From mandate to settlement — a complete seller timeline.','url'=>'/blog/property-auction-seller-guide'],
        ['icon'=>'⚠️','color'=>'rgba(239,68,68,0.12)','title'=>'Red flags to avoid as a seller','desc'=>'Signs of problematic auction houses to check before consigning.','url'=>'/blog/auction-house-red-flags-sellers'],
      ];
      foreach ($guides as $g):
      ?>
      <a href="<?= $g['url'] ?>" class="guide-card">
        <div class="guide-icon" style="background:<?= $g['color'] ?>"><?= $g['icon'] ?></div>
        <h3><?= htmlspecialchars($g['title']) ?></h3>
        <p><?= htmlspecialchars($g['desc']) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- LEAD CAPTURE FORM -->
<div class="sell-lead-form-wrap" id="sell-lead-form" style="display:none">
  <div class="lead-form-card">
    <h2 id="lead-form-title">Tell us about your asset</h2>
    <p class="lead-sub">We'll match you with the right auction house. No obligation — free service.</p>
    <form id="lead-form">
      <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
      <input type="hidden" name="auction_name" id="lead-auction-name">
      <div class="lead-form-grid">
        <div class="lead-field">
          <label>Asset type *</label>
          <select name="asset_type" required>
            <option value="">Select type...</option>
            <?php foreach (['Property','Vehicle','Truck / Heavy Equipment','Machinery','Art / Antiques / Jewellery','Furniture / Household','Industrial Equipment','Agricultural Equipment','Liquidation Stock','Other'] as $opt): ?>
            <option><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lead-field">
          <label>Estimated value</label>
          <select name="value_range">
            <option value="">Select range...</option>
            <?php foreach (['Under R50,000','R50,000 – R200,000','R200,000 – R500,000','R500,000 – R1 million','R1 million – R5 million','Over R5 million'] as $opt): ?>
            <option><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lead-field">
          <label>Province *</label>
          <select name="province" required>
            <option value="">Select province...</option>
            <?php foreach (['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','North West','Free State','Northern Cape'] as $opt): ?>
            <option><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lead-field">
          <label>Timeline</label>
          <select name="timeline">
            <option value="">Select timeline...</option>
            <?php foreach (['ASAP','Within 1 month','1–3 months','3–6 months','No rush'] as $opt): ?>
            <option><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lead-field">
          <label>Full name *</label>
          <input type="text" name="seller_name" required placeholder="Your name">
        </div>
        <div class="lead-field">
          <label>Phone number *</label>
          <input type="tel" name="seller_phone" required placeholder="+27 ...">
        </div>
        <div class="lead-field full">
          <label>Email address *</label>
          <input type="email" name="seller_email" required placeholder="you@example.com">
        </div>
        <div class="lead-field full">
          <label>Brief description <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
          <textarea name="description" placeholder="Describe your asset — condition, location, any relevant details..."></textarea>
        </div>
      </div>
      <div class="popia-notice">
        🔒 Your information is protected under POPIA. We only share your details with the auction house you select (or the best match we identify). We do not sell or distribute your data.
      </div>
      <div class="lead-submit-row">
        <button type="submit" class="btn-lead-submit">Submit — Get Matched →</button>
        <a href="#" onclick="document.getElementById('sell-lead-form').style.display='none';return false;" style="font-size:0.82rem;color:var(--text-muted);">Cancel</a>
      </div>
      <div class="lead-error-msg" id="lead-error"></div>
    </form>
    <div class="lead-success" id="lead-success">
      ✅ Thank you! We've received your enquiry and will be in touch shortly.
    </div>
  </div>
</div>

<script>
function openLeadForm(auctionName) {
  document.getElementById('lead-auction-name').value = auctionName || '';
  var title = document.getElementById('lead-form-title');
  title.textContent = auctionName ? 'Sell with ' + auctionName : 'Tell us about your asset';
  var wrap = document.getElementById('sell-lead-form');
  wrap.style.display = 'block';
  wrap.scrollIntoView({ behavior: 'smooth' });
}

document.getElementById('lead-form').addEventListener('submit', function(e) {
  e.preventDefault();
  var btn = this.querySelector('.btn-lead-submit');
  btn.disabled = true;
  btn.textContent = 'Submitting...';
  var err = document.getElementById('lead-error');
  err.style.display = 'none';
  fetch('/submit-lead', { method: 'POST', body: new FormData(this) })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (data.success) {
        document.getElementById('lead-form').style.display = 'none';
        document.getElementById('lead-success').style.display = 'block';
      } else {
        err.textContent = data.error || 'Something went wrong. Please try again.';
        err.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Submit — Get Matched →';
      }
    })
    .catch(function() {
      err.textContent = 'Network error. Please try again.';
      err.style.display = 'block';
      btn.disabled = false;
      btn.textContent = 'Submit — Get Matched →';
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>