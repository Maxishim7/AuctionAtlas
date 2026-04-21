<?php
/**
 * AuctionAtlas — Auction House Scam Checker
 * All analysis is heuristic. Results are indicative, not legal fact.
 */

function runAuctionCheck(string $url): array {
    $url = trim($url);
    if (!preg_match('/^https?:\/\//i', $url)) $url = 'https://' . $url;
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return ['error' => 'Please enter a valid URL.'];
    }

    $parsed   = parse_url($url);
    $domain   = strtolower($parsed['host'] ?? '');
    $domain   = preg_replace('/^www\./', '', $domain);
    $score    = 50;
    $checks   = [];
    $flags    = [];

    // --- Fetch page content ---
    $html = '';
    $finalUrl = $url;
    $httpCode = 0;
    $sslValid = false;
    $responseTime = 0;

    $ctx = stream_context_create([
        'http' => [
            'timeout'          => 10,
            'follow_location'  => true,
            'max_redirects'    => 5,
            'user_agent'       => 'Mozilla/5.0 (compatible; AuctionAtlas-Checker/1.0)',
            'ignore_errors'    => true,
        ],
        'ssl' => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);

    $start = microtime(true);
    try {
        $html = @file_get_contents($url, false, $ctx);
        $responseTime = round((microtime(true) - $start) * 1000);
        $headers = $http_response_header ?? [];
        foreach ($headers as $h) {
            if (preg_match('/^HTTP\//i', $h)) {
                preg_match('/\d{3}/', $h, $m);
                $httpCode = intval($m[0] ?? 0);
            }
        }
    } catch (\Throwable $e) {
        $html = '';
        $httpCode = 0;
    }

    $htmlLower = strtolower($html ?: '');
    $textContent = preg_replace('/<[^>]+>/', ' ', $html ?: '');
    $textLower = strtolower($textContent);

    // --- CHECK 1: HTTPS ---
    $hasHttps = str_starts_with($url, 'https://');
    if ($hasHttps) {
        $score += 8;
        $checks[] = ['id'=>'https','label'=>'HTTPS / SSL certificate','status'=>'pass','detail'=>'Site uses HTTPS encryption.'];
    } else {
        $score -= 15;
        $checks[] = ['id'=>'https','label'=>'HTTPS / SSL certificate','status'=>'fail','detail'=>'Site does not use HTTPS. Any data you submit is unencrypted.'];
        $flags[] = 'No SSL certificate';
    }

    // --- CHECK 2: Site reachable ---
    if ($httpCode >= 200 && $httpCode < 400) {
        $score += 5;
        $checks[] = ['id'=>'reachable','label'=>'Site is reachable','status'=>'pass','detail'=>'Server responded with HTTP ' . $httpCode . '.'];
    } elseif ($httpCode === 0) {
        $score -= 20;
        $checks[] = ['id'=>'reachable','label'=>'Site is reachable','status'=>'fail','detail'=>'Could not connect to the site. It may be offline or blocking automated requests.'];
        $flags[] = 'Site unreachable';
    } else {
        $score -= 10;
        $checks[] = ['id'=>'reachable','label'=>'Site is reachable','status'=>'warn','detail'=>'Server returned HTTP ' . $httpCode . '.'];
    }

    // --- CHECK 3: South African TLD or .com ---
    $tld = substr(strrchr($domain, '.'), 1);
    $safeTlds = ['co.za', 'com', 'net', 'org', 'africa'];
    $suspiciousTlds = ['xyz','top','click','loan','win','bid','site','online','info','biz','tk','ml','ga','cf'];
    $domainTld = '';
    if (substr_count($domain, '.') >= 2) {
        $parts = explode('.', $domain);
        $domainTld = $parts[count($parts)-2] . '.' . $parts[count($parts)-1];
    } else {
        $domainTld = $tld;
    }
    if (in_array($domainTld, ['co.za']) || $domainTld === 'co.za') {
        $score += 8;
        $checks[] = ['id'=>'tld','label'=>'Domain extension','status'=>'pass','detail'=>'.co.za domain — registered in South Africa through a local registrar.'];
    } elseif (in_array($tld, $suspiciousTlds)) {
        $score -= 18;
        $checks[] = ['id'=>'tld','label'=>'Domain extension','status'=>'fail','detail'=>'.' . $tld . ' is commonly used by scam sites. Legitimate SA auction houses use .co.za or .com.'];
        $flags[] = 'Suspicious domain extension (.' . $tld . ')';
    } else {
        $score += 2;
        $checks[] = ['id'=>'tld','label'=>'Domain extension','status'=>'warn','detail'=>'.' . $tld . ' — not a South African domain. Could be legitimate but worth noting.'];
    }

    // --- CHECK 4: Physical address ---
    $addressPatterns = [
        '/\d+\s+\w+\s+(street|road|avenue|drive|lane|crescent|place|close|way|str|rd|ave)\b/i',
        '/\b(johannesburg|cape town|durban|pretoria|sandton|midrand|centurion|bloemfontein|port elizabeth|gqeberha)\b/i',
        '/\bP\.?O\.?\s+Box\b/i',
    ];
    $hasAddress = false;
    foreach ($addressPatterns as $p) {
        if (preg_match($p, $textContent)) { $hasAddress = true; break; }
    }
    if ($hasAddress) {
        $score += 10;
        $checks[] = ['id'=>'address','label'=>'Physical address','status'=>'pass','detail'=>'A physical address or location reference was found on the page.'];
    } else {
        $score -= 12;
        $checks[] = ['id'=>'address','label'=>'Physical address','status'=>'fail','detail'=>'No physical address found. Legitimate auction houses publish their premises address.'];
        $flags[] = 'No physical address found';
    }

    // --- CHECK 5: Contact phone number ---
    $hasPhone = preg_match('/(\+27|0)[0-9\s\-]{8,14}/', $textContent);
    if ($hasPhone) {
        $score += 8;
        $checks[] = ['id'=>'phone','label'=>'Contact phone number','status'=>'pass','detail'=>'A phone number was detected on the page.'];
    } else {
        $score -= 10;
        $checks[] = ['id'=>'phone','label'=>'Contact phone number','status'=>'fail','detail'=>'No South African phone number found. Legitimate auctioneers are contactable by phone.'];
        $flags[] = 'No phone number found';
    }

    // --- CHECK 6: Industry body membership ---
    $industryBodies = ['PPASA', 'Property Practitioners', 'Institute of Auctioneers', 'SAIA', 'NAMA', 'National Auctioneers'];
    $foundBody = '';
    foreach ($industryBodies as $body) {
        if (stripos($html, $body) !== false) { $foundBody = $body; break; }
    }
    if ($foundBody) {
        $score += 12;
        $checks[] = ['id'=>'industry','label'=>'Industry body membership','status'=>'pass','detail'=>'Reference to "' . htmlspecialchars($foundBody) . '" found — indicates professional accreditation.'];
    } else {
        $score -= 5;
        $checks[] = ['id'=>'industry','label'=>'Industry body membership','status'=>'warn','detail'=>'No mention of PPASA, Institute of Auctioneers, or other industry bodies. Not conclusive but worth checking.'];
    }

    // --- CHECK 7: Company registration ---
    $regPatterns = [
        '/\b\d{4}\/\d{6}\/\d{2}\b/',
        '/\bregistration\s*number\b/i',
        '/\bCIPC\b/',
        '/\bPty\s*Ltd\b/i',
        '/\b(CC|NPC|RF)\b/',
        '/\bVAT\s*(number|no|reg)?\s*:?\s*\d{10}/i',
    ];
    $hasReg = false;
    foreach ($regPatterns as $p) {
        if (preg_match($p, $textContent)) { $hasReg = true; break; }
    }
    if ($hasReg) {
        $score += 10;
        $checks[] = ['id'=>'registration','label'=>'Company registration','status'=>'pass','detail'=>'Company registration number or legal entity reference found.'];
    } else {
        $score -= 8;
        $checks[] = ['id'=>'registration','label'=>'Company registration','status'=>'warn','detail'=>'No CIPC registration number or VAT number detected. Registered businesses typically display these.'];
        $flags[] = 'No company registration number found';
    }

    // --- CHECK 8: Terms and conditions ---
    $hasTerms = stripos($html, 'terms') !== false
             && (stripos($html, 'conditions') !== false || stripos($html, 'buyer') !== false || stripos($html, 'commission') !== false);
    if ($hasTerms) {
        $score += 8;
        $checks[] = ['id'=>'terms','label'=>'Terms & conditions / buyer\'s commission','status'=>'pass','detail'=>'Terms and conditions or buyer\'s commission disclosure found.'];
    } else {
        $score -= 10;
        $checks[] = ['id'=>'terms','label'=>'Terms & conditions / buyer\'s commission','status'=>'fail','detail'=>'No terms and conditions page or buyer\'s commission disclosure detected. All registered auctioneers are required to disclose this.'];
        $flags[] = 'No T&Cs or commission disclosure';
    }

    // --- CHECK 9: Social media presence ---
    $socialPatterns = ['facebook.com', 'instagram.com', 'linkedin.com', 'twitter.com', 'x.com', 'youtube.com'];
    $hasSocial = false;
    foreach ($socialPatterns as $s) {
        if (stripos($html, $s) !== false) { $hasSocial = true; break; }
    }
    if ($hasSocial) {
        $score += 5;
        $checks[] = ['id'=>'social','label'=>'Social media presence','status'=>'pass','detail'=>'Links to social media profiles found.'];
    } else {
        $score -= 3;
        $checks[] = ['id'=>'social','label'=>'Social media presence','status'=>'warn','detail'=>'No social media links found. Minor concern on its own but adds to a pattern.'];
    }

    // --- CHECK 10: Urgency / pressure language ---
    $urgencyPhrases = [
        'act now', 'limited time', 'urgent', 'hurry', 'last chance',
        'only today', 'expires soon', 'do not miss', 'guaranteed profit',
        'risk free', 'risk-free', '100% guaranteed', 'no risk',
    ];
    $urgencyFound = [];
    foreach ($urgencyPhrases as $phrase) {
        if (stripos($textLower, $phrase) !== false) $urgencyFound[] = $phrase;
    }
    if (count($urgencyFound) >= 3) {
        $score -= 15;
        $checks[] = ['id'=>'urgency','label'=>'Pressure / urgency language','status'=>'fail','detail'=>'Multiple urgency phrases detected: "' . implode('", "', array_slice($urgencyFound, 0, 3)) . '". This is a common manipulation tactic.'];
        $flags[] = 'Aggressive urgency language';
    } elseif (count($urgencyFound) > 0) {
        $score -= 5;
        $checks[] = ['id'=>'urgency','label'=>'Pressure / urgency language','status'=>'warn','detail'=>'Some urgency language detected. Treat with normal caution.'];
    } else {
        $score += 5;
        $checks[] = ['id'=>'urgency','label'=>'Pressure / urgency language','status'=>'pass','detail'=>'No aggressive pressure or urgency language detected.'];
    }

    // --- CHECK 11: Payment red flags ---
    $paymentFlags = ['bitcoin', 'cryptocurrency', 'crypto payment', 'western union', 'moneygram', 'gift card', 'wire transfer only', 'personal account'];
    $payFound = [];
    foreach ($paymentFlags as $pf) {
        if (stripos($textLower, $pf) !== false) $payFound[] = $pf;
    }
    if (count($payFound) > 0) {
        $score -= 20;
        $checks[] = ['id'=>'payment','label'=>'Payment method red flags','status'=>'fail','detail'=>'Suspicious payment terms detected: "' . implode('", "', $payFound) . '". Legitimate auctioneers accept EFT to business accounts, not crypto or gift cards.'];
        $flags[] = 'Suspicious payment methods (' . implode(', ', $payFound) . ')';
    } else {
        $score += 5;
        $checks[] = ['id'=>'payment','label'=>'Payment method red flags','status'=>'pass','detail'=>'No cryptocurrency or unusual payment method requests found.'];
    }

    // --- CHECK 12: Spelling / grammar quality ---
    $spellRedFlags = ['guaranted', 'guarentee', 'wiiner', 'aution', 'aucton', 'proprty', 'vehicl ', 'contcat', 'recieve'];
    $spellFound = [];
    foreach ($spellRedFlags as $sf) {
        if (stripos($textLower, $sf) !== false) $spellFound[] = $sf;
    }
    if (count($spellFound) >= 2) {
        $score -= 10;
        $checks[] = ['id'=>'spelling','label'=>'Content quality / spelling','status'=>'fail','detail'=>'Multiple likely spelling errors detected. Professionally run businesses proof their content.'];
        $flags[] = 'Poor spelling / content quality';
    } else {
        $score += 3;
        $checks[] = ['id'=>'spelling','label'=>'Content quality / spelling','status'=>'pass','detail'=>'No obvious spelling errors detected.'];
    }

    // --- Clamp score ---
    $score = max(0, min(100, $score));

    // --- Verdict ---
    if ($score >= 75) {
        $verdict = 'Likely Legitimate';
        $verdictClass = 'pass';
        $verdictSummary = 'This auction house passed most of our checks. While no automated tool can guarantee legitimacy, we found no major red flags. Still verify their registration independently before transacting.';
    } elseif ($score >= 45) {
        $verdict = 'Proceed with Caution';
        $verdictClass = 'warn';
        $verdictSummary = 'Some concerns were identified. This does not mean the site is a scam, but we recommend verifying their CIPC registration, calling their listed number, and meeting in person if possible before committing funds.';
    } else {
        $verdict = 'High Risk — Likely Scam';
        $verdictClass = 'fail';
        $verdictSummary = 'Multiple red flags were detected. We strongly advise against transacting with this auction house until you have independently verified their legal registration, physical premises, and credentials.';
    }

    return [
        'url'           => $url,
        'domain'        => $domain,
        'score'         => $score,
        'verdict'       => $verdict,
        'verdictClass'  => $verdictClass,
        'verdictSummary'=> $verdictSummary,
        'checks'        => $checks,
        'flags'         => $flags,
        'httpCode'      => $httpCode,
        'responseTime'  => $responseTime,
        'checkedAt'     => date('d M Y, H:i'),
        'error'         => null,
    ];
}