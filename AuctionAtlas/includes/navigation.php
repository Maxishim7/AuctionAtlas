<?php
/**
 * Auction Atlas - Navigation Component
 * 
 * Generates the navigation menu items used by header.php
 * Supports active page highlighting and dropdown menus.
 */

/**
 * Get navigation menu items
 * 
 * @return array Navigation items with label, url, icon, and dropdown items
 */
function getNavItems() {
    return [
        ['label' => 'Directory', 'url' => '/directory', 'icon' => 'layout-grid'],
        ['label' => 'Compare', 'url' => '/compare', 'icon' => 'git-compare'],
        ['label' => 'Match', 'url' => '/match', 'icon' => 'target'],
        ['label' => 'For Sellers', 'url' => '/sell', 'cta' => true],
        [
            'label' => 'Tools',
            'url' => '#',
            'icon' => 'wrench',
            'dropdown' => [
                ['label' => 'Check (Scam Detector)', 'url' => '/check', 'icon' => 'search-check'],
                ['label' => 'Risk Scanner', 'url' => '/risk-scanner', 'icon' => 'shield-alert'],
                ['label' => 'Fee Calculator', 'url' => '/fee-calculator', 'icon' => 'calculator'],
                ['label' => 'Strategy Simulator', 'url' => '/strategy-simulator', 'icon' => 'brain']
            ]
        ],
        [
            'label' => 'Learn',
            'url' => '#',
            'icon' => 'graduation-cap',
            'dropdown' => [
                ['label' => 'Education', 'url' => '/education', 'icon' => 'book-open'],
                ['label' => 'Prep Checklist', 'url' => '/prep-check', 'icon' => 'clipboard-check'],
                ['label' => 'Scam Awareness', 'url' => '/scam-awareness', 'icon' => 'shield'],
                ['label' => 'Insights', 'url' => '/blog', 'icon' => 'newspaper']
            ]
        ]
    ];
}

/**
 * Check if a nav item is the current active page
 * 
 * @param string $url Nav item URL
 * @return bool True if this is the current page
 */
function isActivePage($url) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $url;
}
