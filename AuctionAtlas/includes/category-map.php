<?php
/**
 * AuctionAtlas — Canonical category definitions and mapping
 */

const CANONICAL_CATEGORIES = [
    'Property',
    'Land & Farms',
    'Vehicles',
    'Agricultural & Livestock',
    'Industrial & Mining',
    'Art, Antiques & Collectibles',
    'Household & Furniture',
    'Salvage & Liquidation',
    'Government & Corporate Surplus',
    'General & Movable Assets',
];

const CATEGORY_MAP = [
    'property'                      => 'Property',
    'industrial property'           => 'Property',
    'retail/commercial property'    => 'Property',
    'commercial property'           => 'Property',
    'retail property'               => 'Property',

    'farms'                         => 'Land & Farms',

    'vehicles'                      => 'Vehicles',
    'scrap & salvage vehicles'      => 'Vehicles',
    'trucks'                        => 'Vehicles',
    'municipal assets'              => 'Vehicles',

    'agricultural assets'           => 'Agricultural & Livestock',
    'livestock'                     => 'Agricultural & Livestock',
    'agricultural'                  => 'Agricultural & Livestock',

    'industrial & machinery'        => 'Industrial & Mining',
    'industrial'                    => 'Industrial & Mining',
    'machinery'                     => 'Industrial & Mining',
    'mining equipment'              => 'Industrial & Mining',
    'corporate surplus'             => 'Industrial & Mining',

    'art, antiques & collectibles'  => 'Art, Antiques & Collectibles',
    'art'                           => 'Art, Antiques & Collectibles',
    'antiques'                      => 'Art, Antiques & Collectibles',
    'fine art'                      => 'Art, Antiques & Collectibles',
    'books'                         => 'Art, Antiques & Collectibles',
    'jewelry'                       => 'Art, Antiques & Collectibles',
    'jewellery'                     => 'Art, Antiques & Collectibles',
    'collectibles'                  => 'Art, Antiques & Collectibles',
    'classic vehicles'              => 'Art, Antiques & Collectibles',
    'home decor'                    => 'Art, Antiques & Collectibles',

    'household & furniture'         => 'Household & Furniture',
    'household goods'               => 'Household & Furniture',
    'furniture'                     => 'Household & Furniture',

    'salvage & liquidation'         => 'Salvage & Liquidation',
    'scrap & salvage'               => 'Salvage & Liquidation',
    'liquidation'                   => 'Salvage & Liquidation',

    'government surplus'            => 'Government & Corporate Surplus',
    'government & corporate surplus'=> 'Government & Corporate Surplus',

    'general assets'                => 'General & Movable Assets',
    'movable assets'                => 'General & Movable Assets',
    'general & movable assets'      => 'General & Movable Assets',
    'estates'                       => 'General & Movable Assets',
    'commercial'                    => 'General & Movable Assets',
    'commercial assets'             => 'General & Movable Assets',
];

/**
 * Normalise any raw category string to a canonical category.
 * Falls back to "General & Movable Assets" for unknown values.
 */
function normaliseCategory(string $raw): string {
    $key = strtolower(trim($raw));
    return CATEGORY_MAP[$key] ?? 'General & Movable Assets';
}

/**
 * Normalise an array of raw category strings.
 * Deduplicates the result.
 */
function normaliseCategories(array $raw): array {
    $result = [];
    foreach ($raw as $r) {
        $norm = normaliseCategory($r);
        if (!in_array($norm, $result)) {
            $result[] = $norm;
        }
    }
    return $result;
}

/**
 * Check if a canonical category matches a filter value.
 * Used in directory and seller filtering.
 */
function categoryMatches(string $canonical, string $filter): bool {
    return strtolower($canonical) === strtolower(trim($filter));
}