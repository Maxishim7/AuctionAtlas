<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$csvFile = __DIR__ . '/../data/Upcoming-Auctions-In-SA.csv';

function parseAuctionDateTime(string $raw): ?array {
    if (empty(trim($raw))) return null;
    if (!preg_match(
        '/\b(MON|TUE|WED|THU|FRI|SAT|SUN)\s+(\d{1,2})\s+(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC)\s+AT\s+(\d{1,2}:\d{2})/i',
        $raw, $m
    )) return null;

    $day  = (int)$m[2];
    $mon  = strtoupper($m[3]);
    $time = $m[4];
    $year = (int)date('Y');
    $mm   = ['JAN'=>1,'FEB'=>2,'MAR'=>3,'APR'=>4,'MAY'=>5,'JUN'=>6,
             'JUL'=>7,'AUG'=>8,'SEP'=>9,'OCT'=>10,'NOV'=>11,'DEC'=>12];
    if (!isset($mm[$mon])) return null;
    $mth = $mm[$mon];

    $today     = (int)date('Ymd');
    $candidate = (int)sprintf('%04d%02d%02d', $year, $mth, $day);
    if ($candidate < $today - 1) $year++;

    $dateStr = date('Y-m-d', mktime(0, 0, 0, $mth, $day, $year));
    return $dateStr ? ['date' => $dateStr, 'time' => $time] : null;
}

function mapAuctionCategory(string $csvCat): string {
    $c = strtolower($csvCat);
    if (str_contains($c,'fine art')||str_contains($c,'antique')||str_contains($c,'jewel')||str_contains($c,'collectable')||str_contains($c,'numismatic')) return 'art';
    if (str_contains($c,'livestock')||str_contains($c,'agricultural products')||str_contains($c,'agricultural vehicle')||str_contains($c,'agricultural machine')||str_contains($c,'agricultural property')) return 'agri';
    if (str_contains($c,'mining')||str_contains($c,'industrial machinery')||str_contains($c,'plant, machinery')||str_contains($c,'construction')||str_contains($c,'petrochemical')||str_contains($c,'industrial property')) return 'industrial';
    if (str_contains($c,'salvage')||str_contains($c,'liquidat')||str_contains($c,'repossessed')||str_contains($c,'business rescue')) return 'salvage';
    if (str_contains($c,'government')||str_contains($c,'municipal')||str_contains($c,'corporate surplus')) return 'gov';
    if (str_contains($c,'retail vehicle')||str_contains($c,'commercial vehicle')) return 'vehicles';
    if (str_contains($c,'household')||str_contains($c,'furniture')||str_contains($c,'appliance')||str_contains($c,'catering')||str_contains($c,'general auction room')) return 'household';
    if (str_contains($c,'residential property')||str_contains($c,'commercial property')||str_contains($c,'development property')||str_contains($c,'investment property')||str_contains($c,'retail property')) return 'property';
    if (str_contains($c,'agricultural property')||str_contains($c,'vacant')) return 'land';
    return 'general';
}

$events = [];

if (file_exists($csvFile) && ($handle = fopen($csvFile, 'r')) !== false) {
    $rawHeaders = fgetcsv($handle);
    if ($rawHeaders) {
        $headers = array_map('trim', $rawHeaders);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) continue;
            $padded = array_pad($row, count($headers), '');
            $data   = array_combine($headers, $padded);

            $rawDateTime = trim($data['Date and Time']            ?? '');
            $rawTitle    = trim($data['Description']              ?? '');
            $rawLocation = trim($data['Location']                 ?? '');
            $rawCategory = trim($data['Category']                 ?? '');
            $rawSource   = trim($data['Location - Auction House'] ?? '');
            $bidOnline   = strtolower(trim($data['Bid online']    ?? '')) === 'yes';

            $parsed = parseAuctionDateTime($rawDateTime);
            if (!$parsed) continue;

            $events[] = [
                'title'        => $rawTitle ?: 'Auction',
                'start'        => $parsed['date'],
                'time'         => $parsed['time'],
                'location'     => $rawLocation,
                'category'     => mapAuctionCategory($rawCategory),
                'source'       => $rawSource,
                'bid_online'   => $bidOnline,
                'raw_category' => $rawCategory,
            ];
        }
    }
    fclose($handle);
}

echo json_encode($events);
?>