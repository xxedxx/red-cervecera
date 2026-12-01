<?php
declare(strict_types=1);

function store(): PDO
{
    static $db;
    if ($db instanceof PDO) {
        return $db;
    }
    $path = getenv('RED_SHOP_DB') ?: __DIR__ . '/var/shop.sqlite';
    if (!is_file($path)) {
        throw new RuntimeException('La tienda requiere la configuración inicial.');
    }
    $db = new PDO('sqlite:' . $path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
    return $db;
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function soles(int $cents): string
{
    return 'S/ ' . number_format($cents / 100, 2);
}

function displayProductName(string $name, bool $byWeight): string
{
    return $byWeight ? preg_replace('/\s*(?:–\s*)?\(\s*1\s*kg\.?\s*\)$/iD', '', $name) : $name;
}

function lineAmount(int $price, int $quantity, bool $byWeight): int
{
    return $byWeight ? intdiv($price * $quantity + 500, 1000) : $price * $quantity;
}

function lineQuantity(int $quantity, bool $byWeight): string
{
    return $byWeight ? $quantity . ' g' : (string) $quantity;
}

function shopSession(): void
{
    session_name('RedInsumos');
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') === 'on',
    ]);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https://www.redcervecera.com https://redcervecera.com; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

}

function requireCsrf(): void
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('La sesión del formulario venció. Recarga la página.');
    }
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function shopWhatsApp(): string
{
    return getenv('RED_SHOP_WHATSAPP') ?: (shopLive() ? '51946221482' : '');
}

function postText(string $field): string
{
    $value = $_POST[$field] ?? '';
    return is_string($value) ? $value : '';
}

function shopLive(): bool
{
    return is_file(__DIR__ . '/live');
}

function shopCatalogFile(): string
{
    return __DIR__ . '/catalog.json';
}
