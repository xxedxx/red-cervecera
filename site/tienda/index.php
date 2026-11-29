<?php
// The catalog shares Laravel's header. Filter its two brewery links only in the shop entry point.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    ob_start(static function (string $html): string {
        $shopHeader = '~(<header\b[^>]*\bid="header"[^>]*>\s*<nav\b[^>]*>)(.*?)(</nav>)~is';

        return preg_replace_callback($shopHeader, static function (array $header): string {
            $breweryItem = '~<li\b[^>]*>\s*<a\b[^>]*\bhref="(?:https?://(?:www\.)?redcervecera\.com)?(?:/tienda)?/(?:bares|cervezas)/?"[^>]*>(?:(?!</a>).)*</a>\s*</li>~is';
            $navigation = preg_replace($breweryItem, '', $header[2]) ?? $header[2];

            return $header[1] . $navigation . $header[3];
        }, $html, 1) ?? $html;
    });
}

require dirname(__DIR__) . '/index.php';
