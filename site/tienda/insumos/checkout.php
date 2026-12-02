<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

shopSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
requireCsrf();

function returnToStore(string $notice): never
{
    $_SESSION['notice'] = $notice;
    header('Location: index.php', true, 303);
    exit;
}

$target = shopWhatsApp();
if (!preg_match('/^[1-9]\d{7,14}$/D', $target)) {
    returnToStore('El canal de WhatsApp de la tienda está pendiente de configurar.');
}
$key = $_POST['key'] ?? '';
$customer = trim(postText('customer'));
$phone = preg_replace('/\D+/', '', postText('phone'));
$raw = $_POST['items'] ?? '';
$items = is_string($raw) && strlen($raw) <= 32000 ? json_decode($raw, true) : null;
if (postText('website') !== '' || !is_string($key) || !hash_equals($_SESSION['order_key'] ?? '', $key) || $customer === '' || strlen($customer) > 200
    || strlen($phone) < 7 || strlen($phone) > 15 || !is_array($items) || !array_is_list($items) || !$items || count($items) > 80) {
    returnToStore('Revisa tus datos y los productos del carrito.');
}

$db = store();
$existing = $db->prepare('SELECT id, customer, phone FROM orders WHERE request_key=?');
$existing->execute([$key]);
$order = $existing->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $lookup = $db->prepare('SELECT name,price,stock,available,split_weight,category FROM products WHERE id=?');
    $lines = [];
    foreach ($items as $item) {
        if (!is_array($item) || !in_array(count($item), [2, 3], true) || (count($item) === 3 && ($item[2] ?? null) !== 'g') || !is_string($item[0] ?? null) || !is_int($item[1] ?? null)) {
            returnToStore('El carrito contiene un artículo no válido.');
        }
        [$product, $quantity] = $item;
        $lookup->execute([$product]);
        $entry = $lookup->fetch(PDO::FETCH_ASSOC);
        $byWeight = ($entry['split_weight'] ?? 0) === 1;
        $inGrams = ($item[2] ?? '') === 'g';
        if ($byWeight && !$inGrams && $quantity > 0 && $quantity <= 99) {
            $quantity *= 1000;
            $inGrams = true;
        }
        if (!$entry || $inGrams !== $byWeight || $entry['available'] !== 1 || ($entry['category'] === 'cervezas' && $entry['price'] < 1) || isset($lines[$product]) || $quantity < 1 || $quantity > ($byWeight ? 99000 : 99)
            || ($entry['stock'] !== null && $quantity > $entry['stock'])) {
            returnToStore('Revisa el stock y las cantidades del carrito.');
        }
        $lines[$product] = [displayProductName($entry['name'], $byWeight), $quantity, $entry['price'], (int) $byWeight];
    }

    $id = strtoupper(bin2hex(random_bytes(5)));
    $db->beginTransaction();
    try {
        $save = $db->prepare('INSERT INTO orders(id,request_key,customer,phone) VALUES(?,?,?,?)');
        $save->execute([$id, $key, $customer, $phone]);
        $saveLine = $db->prepare('INSERT INTO order_lines(order_id,product_id,name,quantity,price,by_weight) VALUES(?,?,?,?,?,?)');
        foreach ($lines as $product => $line) {
            $saveLine->execute([$id, $product, ...$line]);
        }
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
    $order = ['id' => $id, 'customer' => $customer, 'phone' => $phone];
}

$read = $db->prepare('SELECT name,quantity,price,by_weight FROM order_lines WHERE order_id=? ORDER BY name');
$read->execute([$order['id']]);
$text = "Hola, La Red. Quisiera consultar el pedido de la tienda " . $order['id'] . ".\n";
$text .= "Soy " . $order['customer'] . " (" . $order['phone'] . ").\n";
$total = 0;
foreach ($read->fetchAll(PDO::FETCH_ASSOC) as $line) {
    $amount = lineAmount($line['price'], $line['quantity'], (bool) $line['by_weight']);
    $total += $amount;
    $text .= lineQuantity($line['quantity'], (bool) $line['by_weight']) . " × " . $line['name'] . " · " . soles($amount) . "\n";
}
$text .= "Subtotal: " . soles($total) . "\n¿Me pueden confirmar stock y entrega? Gracias.";
$url = 'https://wa.me/' . $target . '?text=' . rawurlencode($text);
// A refresh of the handoff keeps the same order; returning to the storefront starts a new one.
$_SESSION['order_prepared'] = true;
?>
<!doctype html>
<html lang="es-PE">
<meta charset="utf-8">
<meta name="theme-color" content="#070707">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Pedido de insumos | Red Cervecera</title>
<link rel="icon" href="/favicon.ico?v=red-1" type="image/x-icon" sizes="16x16 32x32 48x48">
<link rel="icon" href="/assets/favicon-48.png" type="image/png" sizes="48x48">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png" sizes="180x180">
<link rel="stylesheet" href="shop.css?v=20261202-paleta">
<main class="admin">
  <h1>Pedido <?= e($order['id']) ?></h1>
  <p>Abre WhatsApp y envía tu solicitud para que el equipo confirme disponibilidad y entrega.</p>
  <section><pre class="order-message"><?= e($text) ?></pre>
  <p><a class="checkout-link" href="<?= e($url) ?>" target="_blank" rel="noopener">Abrir pedido en WhatsApp</a></p>
  <p><a href="index.php">Volver a la tienda</a></p></section>
</main>
</html>
