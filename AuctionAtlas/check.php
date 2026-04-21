<?php
$pageTitle = 'Auction House Checker — Is it legit? — AuctionAtlas';
require_once __DIR__ . '/includes/checker.php';

$result = null;
$submittedUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['url'])) {
    $submittedUrl = trim($_POST['url']);
    $result = runAuctionCheck($submittedUrl);
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
:root {
  --check-accent: #6366f1;
  --check-subtle: rgba(99,102,241,0.1);
  --check-border: rgba(99,102,241,0.25);
}

.check-hero {
  background: linear-gradient(135deg, #0a0e1a 0%, #0d0a1f 60%, #0a0e1a 100%);
  padding: 52px 32px 44px;
  border-bottom: 1px solid var(--bg-border);
  text-align: center;
}
.check-hero-inner { max-width: 680px; margin: 0 auto; }
.check-eyebrow {
  display: inline-block;
  background: var(--check-subtle);
  border: 1px solid var(--check-border);
  color: var(--check-accent);
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 4px 12px;
  border-radius: 20px;
  margin-bottom: 16px;
}
.check-hero h1 { font-size: 2rem; font-weight: 700; line-height: 1.22; margin: 0 0 12px; color: var(--text-primary); }
.check-hero h1 span { color: var(--check-accent); }
.check-hero p { color: var(--text-muted); font-size: 0.98rem; line-height: 1.6; margin: 0 0 28px; }

.check-form-wrap { max-width: 680px; margin: 0 auto; }
.check-input-row { display: flex; gap: 10px; }
.check-input-row input[type=url] {
  flex: 1;
  background: var(--bg-card);
  border: 1px solid var(--bg-border);
  color: var(--text-primary);
  padding: 13px 16px;
  border-radius: 9px;
  font-size: 0.95rem;
}
.check-input-row input[type=url]:focus { outline: none; border-color: var(--check-accent); }
.check-input-row input::placeholder { color: var(--text-muted); }
.btn-check {
  background: var(--check-accent);
  color: #fff;
  font-weight: 700;
  padding: 13px 24px;
  border-radius: 9px;
  border: none;
  cursor: pointer;
  font-size: 0.95rem;
  white-space: nowrap;
}
.btn-check:hover { background: #818cf8; }
.check-disclaimer { font-size: 0.75rem; color: var(--text-muted); margin-top: 10px; line-height: 1.5; }

/* Results */
.check-results { max-width: 760px; margin: 36px auto; padding: 0 24px; }

.verdict-card {
  border-radius: 14px;
  padding: 28px 32px;
  margin-bottom: 24px;
  border: 2px solid;
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
  align-items: center;
}
.verdict-pass  { background: rgba(34,197,94,0.06);  border-color: rgba(34,197,94,0.3); }
.verdict-warn  { background: rgba(245,158,11,0.06); border-color: rgba(245,158,11,0.3); }
.verdict-fail  { background: rgba(239,68,68,0.06);  border-color: rgba(239,68,68,0.3); }

.verdict-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 6px; }
.verdict-pass  .verdict-label { color: #22c55e; }
.verdict-warn  .verdict-label { color: #f59e0b; }
.verdict-fail  .verdict-label { color: #ef4444; }

.verdict-title { font-size: 1.4rem; font-weight: 800; margin-bottom: 8px; color: var(--text-primary); }
.verdict-summary { font-size: 0.88rem; color: var(--text-secondary); line-height: 1.6; }
.verdict-meta { font-size: 0.75rem; color: var(--text-muted); margin-top: 10px; }

.verdict-score-block { text-align: center; flex-shrink: 0; }
.score-circle {
  width: 80px; height: 80px;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  flex-direction: column;
  font-weight: 800;
  font-size: 1.6rem;
  line-height: 1;
  border: 3px solid;
  margin: 0 auto 6px;
}
.score-circle.pass { color: #22c55e; border-color: rgba(34,197,94,0.4); background: rgba(34,197,94,0.08); }
.score-circle.warn { color: #f59e0b; border-color: rgba(245,158,11,0.4); background: rgba(245,158,11,0.08); }
.score-circle.fail { color: #ef4444; border-color: rgba(239,68,68,0.4); background: rgba(239,68,68,0.08); }
.score-circle span { font-size: 0.55rem; font-weight: 600; color: var(--text-muted); margin-top: 2px; }

/* Flags banner */
.flags-banner {
  background: rgba(239,68,68,0.07);
  border: 1px solid rgba(239,68,68,0.2);
  border-radius: 10px;
  padding: 14px 18px;
  margin-bottom: 20px;
}
.flags-banner h4 { font-size: 0.8rem; font-weight: 700; color: #ef4444; text-transform: uppercase; letter-spacing: 0.05em; margin: 0 0 8px; }
.flags-banner ul { margin: 0; padding: 0 0 0 16px; }
.flags-banner ul li { font-size: 0.84rem; color: var(--text-secondary); margin-bottom: 4px; }

/* Checks list */
.checks-card {
  background: var(--bg-card);
  border: 1px solid var(--bg-border);
  border-radius: 12px;
  overflow: hidden;
  margin-bottom: 24px;
}
.checks-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid var(--bg-border);
  font-weight: 700;
  font-size: 0.88rem;
  color: var(--text-primary);
}
.check-row {
  display: grid;
  grid-template-columns: 24px 1fr auto;
  gap: 12px;
  padding: 13px 20px;
  border-bottom: 1px solid var(--bg-border);
  align-items: start;
}
.check-row:last-child { border-bottom: none; }
.check-icon { font-size: 0.9rem; margin-top: 1px; }
.check-row-label { font-size: 0.86rem; font-weight: 600; color: var(--text-primary); margin-bottom: 3px; }
.check-row-detail { font-size: 0.78rem; color: var(--text-muted); line-height: 1.5; }
.status-pill {
  font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 10px;
  text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; flex-shrink: 0;
}
.pill-pass { background: rgba(34,197,94,0.12); color: #22c55e; }
.pill-warn { background: rgba(245,158,11,0.12); color: #f59e0b; }
.pill-fail { background: rgba(239,68,68,0.12); color: #ef4444; }

/* Advice box */
.advice-box {
  background: var(--bg-surface);
  border: 1px solid var(--bg-border);
  border-radius: 12px;
  padding: 20px 24px;
  margin-bottom: 24px;
}
.advice-box h3 { font-size: 0.9rem; font-weight: 700; color: var(--text-primary); margin-bottom: 12px; }
.advice-box ul { margin: 0; padding: 0 0 0 16px; }
.advice-box ul li { font-size: 0.83rem; color: var(--text-secondary); margin-bottom: 7px; line-height: 1.5; }
.advice-box ul li strong { color: var(--text-primary); }

/* Try another */
.try-another { text-align: center; padding: 12px 0 40px; }
.try-another a { color: var(--check-accent); font-size: 0.88rem; text-decoration: none; font-weight: 600; }

/* Error */
.check-error {
  background: rgba(239,68,68,0.08);
  border: 1px solid rgba(239,68,68,0.2);
  border-radius: 10px;
  padding: 16px 20px;
  color: #ef4444;
  font-size: 0.88rem;
  max-width: 680px;
  margin: 32px auto;
}

@media (max-width: 600px) {
  .check-input-row { flex-direction: column; }
  .verdict-card { grid-template-columns: 1fr; }
  .verdict-score-block { display: flex; align-items: center; gap: 14px; justify-content: flex-start; }
}
</style>

<!-- HERO / FORM -->
<section class="check-hero">
  <div class="check-hero-inner">
    <span class="check-eyebrow">Free tool — no signup required</span>
    <h1>Is this auction house <span>legit?</span></h1>
    <p>Paste the URL of any South African auction house and we'll run it through 12 independent checks — HTTPS, contact details, registration signals, payment red flags, and more.</p>
    <div class="check-form-wrap">
      <form method="POST" action="/check">
        <div class="check-input-row">
          <input type="url" name="url" placeholder="https://www.example-auctioneers.co.za"
                 value="<?= htmlspecialchars($submittedUrl) ?>" required autocomplete="off">
          <button type="submit" class="btn-check">
            <?= $result ? 'Re-check →' : 'Check now →' ?>
          </button>
        </div>
        <p class="check-disclaimer">
          Results are automated and heuristic — not legal advice. Always verify independently before transacting.
        </p>
      </form>
    </div>
  </div>
</section>

<?php if ($result): ?>

<?php if ($result['error']): ?>
<div class="check-error"><?= htmlspecialchars($result['error']) ?></div>
<?php else: ?>

<div class="check-results">

  <!-- VERDICT CARD -->
  <div class="verdict-card verdict-<?= $result['verdictClass'] ?>">
    <div>
      <div class="verdict-label">
        <?= $result['verdictClass'] === 'pass' ? '✓ ' : ($result['verdictClass'] === 'fail' ? '✕ ' : '⚠ ') ?>
        Verdict
      </div>
      <div class="verdict-title"><?= htmlspecialchars($result['verdict']) ?></div>
      <div class="verdict-summary"><?= htmlspecialchars($result['verdictSummary']) ?></div>
      <div class="verdict-meta">
        Checked: <strong><?= htmlspecialchars($result['domain']) ?></strong>
        &nbsp;·&nbsp; <?= $result['checkedAt'] ?>
        &nbsp;·&nbsp; HTTP <?= $result['httpCode'] ?>
        &nbsp;·&nbsp; <?= $result['responseTime'] ?>ms response
      </div>
    </div>
    <div class="verdict-score-block">
      <div class="score-circle <?= $result['verdictClass'] ?>">
        <?= $result['score'] ?>
        <span>/ 100</span>
      </div>
      <div style="font-size:0.72rem;color:var(--text-muted);">Trust score</div>
    </div>
  </div>

  <!-- FLAGS BANNER -->
  <?php if (!empty($result['flags'])): ?>
  <div class="flags-banner">
    <h4>⚑ Red flags identified</h4>
    <ul>
      <?php foreach ($result['flags'] as $flag): ?>
      <li><?= htmlspecialchars($flag) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <!-- CHECKS BREAKDOWN -->
  <div class="checks-card">
    <div class="checks-card-header">Detailed check results</div>
    <?php foreach ($result['checks'] as $check):
      $icon = match($check['status']) { 'pass' => '✓', 'warn' => '⚠', 'fail' => '✕', default => '·' };
      $pillClass = 'pill-' . $check['status'];
      $statusLabel = match($check['status']) { 'pass' => 'Pass', 'warn' => 'Warning', 'fail' => 'Fail', default => '—' };
    ?>
    <div class="check-row">
      <div class="check-icon <?= 'pill-' . $check['status'] ?>" style="<?= $check['status']==='pass' ? 'color:#22c55e' : ($check['status']==='fail' ? 'color:#ef4444' : 'color:#f59e0b') ?>"><?= $icon ?></div>
      <div>
        <div class="check-row-label"><?= htmlspecialchars($check['label']) ?></div>
        <div class="check-row-detail"><?= htmlspecialchars($check['detail']) ?></div>
      </div>
      <span class="status-pill <?= $pillClass ?>"><?= $statusLabel ?></span>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- ADVICE BOX -->
  <div class="advice-box">
    <h3>🔍 How to verify independently</h3>
    <ul>
      <li><strong>CIPC search:</strong> Check if the company is registered at <a href="https://www.cipc.co.za" target="_blank" rel="noopener" style="color:var(--check-accent)">cipc.co.za</a> using the company name.</li>
      <li><strong>PPASA:</strong> Confirm membership with the Property Practitioners Regulatory Authority if they deal in property.</li>
      <li><strong>Google the name:</strong> Search "[auction house name] + scam" or "[name] + reviews" to find complaints.</li>
      <li><strong>Call first:</strong> Speak to a person before sending any funds. A disconnected or unanswered number is a serious warning sign.</li>
      <li><strong>Visit in person:</strong> For high-value transactions, visit their physical premises before committing.</li>
      <li><strong>Never pay upfront fees:</strong> Legitimate auctioneers earn commission from sale proceeds — they do not charge sellers or buyers upfront registration fees to participate.</li>
    </ul>
  </div>

  <!-- TRY ANOTHER -->
  <div class="try-another">
    <a href="/check">← Check another auction house</a>
  </div>

</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>