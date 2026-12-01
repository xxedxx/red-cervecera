<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

function filterIcon(string $icon): string
{
    $path = match ($icon) {
        'filters' => 'M4 6h16M7 12h10m-7 6h4',
        'search' => 'M21 21l-4.4-4.4M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z',
        'categories' => 'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z',
        'maltas' => 'M12 22V9m0 7c0-4-3-6-7-6 0 4 3 6 7 6Zm0 3c0-4 3-6 7-6 0 4-3 6-7 6Zm0-8c-4-3-4-6 0-9 4 3 4 6 0 9Z',
        'lupulos' => 'M12 3c3 2 8 8 8 12a8 8 0 0 1-16 0c0-4 5-10 8-12Zm0 4v14m-6-8 6 4 6-4m-10-4 4 3 4-3',
        'levaduras' => 'M12 2v7m-3 0v6a3 3 0 1 0 6 0V9Zm-4 3v2m14-2v2M8 4h8M4 21h16',
        'equipos' => 'M6 8h12l-1 11H7L6 8Zm-2 0h16M9 5h6m-5 7v4m4-4v4',
        'homebrew-kits-cerveceros' => 'M3 7l9-4 9 4v10l-9 4-9-4V7Zm0 0 9 4 9-4m-9 4v10m-5-16 9 4',
        'availability' => 'M4 6h16v12H4zM4 10h16m-11 4 2 2 4-4',
        'price' => 'M3 3h8l10 10-8 8L3 11V3Zm5 5h.01',
        'sort' => 'M8 20V4L4 8m4-4 4 4m4-4v16l-4-4m4 4 4-4',
        'reset' => 'M3 11a9 9 0 1 1 3 7m-3-7V5m0 6h6',
        default => 'M4 5h16v14H4z',
    };
    return '<svg class="filter-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></svg>';
}

shopSession();
$db = store();
$catalog = json_decode(file_get_contents(shopCatalogFile()), true, flags: JSON_THROW_ON_ERROR);
$products = $db->query('SELECT id,name,category,price,image,url,stock,available,sale_unit,split_weight FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
if (!empty($_SESSION['order_prepared'])) {
    unset($_SESSION['order_prepared'], $_SESSION['order_key']);
}
$_SESSION['order_key'] ??= bin2hex(random_bytes(24));
$whatsappConfigured = preg_match('/^[1-9]\d{7,14}$/D', shopWhatsApp()) === 1;
$inStock = [];
$unavailable = [];
foreach ($products as $product) {
    if ($product['available'] === 1 && $product['stock'] !== 0) {
        $inStock[] = $product;
    } else {
        $unavailable[] = $product;
    }
}
?>
<!doctype html>
<html lang="es-PE">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="<?= shopLive() ? 'index,follow' : 'noindex,nofollow' ?>">
<title>Insumos cerveceros | Red Cervecera</title>
<link rel="stylesheet" href="shop.css?v=20261201-grams">
<header class="header">
  <div><a class="brand" href="/"><img src="https://www.redcervecera.com/assets/logo.png" alt="" width="48" height="48"> Red Cervecera</a></div>
  <nav><a href="admin.php">Administración</a></nav>
</header>
<main class="shop">
  <aside class="filters" aria-label="Filtros del catálogo">
    <details id="filter-panel" open>
      <summary><?= filterIcon('filters') ?> Filtros del catálogo</summary>
      <form id="catalog-filters" class="filter-body">
        <h2><?= filterIcon('filters') ?> Filtros del catálogo</h2>
        <label for="search"><span><?= filterIcon('search') ?> Buscar insumo</span><input id="search" type="search" placeholder="Malta, lúpulo, levadura…"></label>
        <fieldset class="filter-categories">
          <legend><?= filterIcon('categories') ?> Categorías</legend>
          <label><input type="radio" name="category" value="" checked> <?= filterIcon('categories') ?> Todas las categorías</label>
          <?php foreach ($catalog['categories'] as $key => $label): ?>
          <label><input type="radio" name="category" value="<?= e($key) ?>"> <?= filterIcon($key) ?> <?= e($label) ?></label>
          <?php endforeach ?>
        </fieldset>
        <label for="availability"><span><?= filterIcon('availability') ?> Disponibilidad</span>
          <select id="availability">
            <option value="">Todas</option>
            <option value="consultable">Se puede solicitar</option>
            <option value="verified">Stock registrado</option>
            <option value="unavailable">No disponible</option>
          </select>
        </label>
        <fieldset class="filter-price">
          <legend><?= filterIcon('price') ?> Precio (S/)</legend>
          <label>Desde<input id="price-min" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"></label>
          <label>Hasta<input id="price-max" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Sin límite"></label>
        </fieldset>
        <label for="sort"><span><?= filterIcon('sort') ?> Ordenar</span>
          <select id="sort">
            <option value="name">Nombre (A–Z)</option>
            <option value="price-asc">Menor precio</option>
            <option value="price-desc">Mayor precio</option>
          </select>
        </label>
        <button class="clear-filters" type="reset"><?= filterIcon('reset') ?> Limpiar filtros</button>
      </form>
    </details>
  </aside>
  <section class="catalog" aria-labelledby="shop-title">
    <h1 id="shop-title">Tienda de insumos</h1>
    <p>Maltas, lúpulos, levaduras y equipos para elaborar tu cerveza.</p>
    <?php if ($notice): ?><p class="notice" role="alert"><?= e($notice) ?></p><?php endif ?>
    <div class="catalog-count"><p id="result-count" role="status"><?= count($products) ?> productos</p></div>
    <p id="no-results" hidden>No encontramos insumos con estos filtros.</p>
    <div class="products" id="products">
      <?php foreach ($inStock as $product):
          $byWeight = $product['split_weight'] === 1;
          $name = displayProductName($product['name'], $byWeight);
      ?>
      <article class="product" data-id="<?= e($product['id']) ?>" data-name="<?= e($name) ?>" data-category="<?= e($product['category']) ?>" data-price="<?= e($product['price']) ?>" data-stock="<?= e($product['stock']) ?>" data-weight="<?= (int) $byWeight ?>" data-unit="<?= e($product['sale_unit']) ?>">
        <a class="product-link" href="<?= e($product['url']) ?>" target="_blank" rel="noopener"><img src="<?= e($product['image']) ?>" alt="" width="320" height="240" loading="lazy"><h2><?= e($name) ?></h2></a>
        <div class="product-footer">
          <div class="product-price"><strong><?= e(soles($product['price'])) ?></strong><?php if ($byWeight || $product['sale_unit'] === 'Gr'): ?><small> / <?= $byWeight ? 'kg' : 'g' ?></small><?php endif ?></div>
          <?php if ($byWeight || $product['sale_unit'] === 'Gr'): ?>
          <label class="weight"><span class="sr-only">Peso para <?= e($name) ?></span><input class="weight-input" type="number" min="1" max="<?= e(min($byWeight ? 99000 : 99, $product['stock'] ?? PHP_INT_MAX)) ?>" step="1" value="<?= e(min($byWeight ? 1000 : 1, $product['stock'] ?? PHP_INT_MAX)) ?>" inputmode="numeric" required><span aria-hidden="true">g</span></label>
          <?php endif ?>
          <button class="add" type="button" aria-label="Agregar <?= e($name) ?>">Agregar</button>
        </div>
      </article>
      <?php endforeach ?>
    </div>
    <section id="unavailable" class="unavailable" aria-labelledby="unavailable-title">
      <h2 id="unavailable-title">No disponibles</h2>
      <ul id="unavailable-list">
      <?php foreach ($unavailable as $product): ?>
        <li class="unavailable-product" data-name="<?= e($product['name']) ?>" data-category="<?= e($product['category']) ?>" data-price="<?= e($product['price']) ?>" data-stock="0">
          <a href="<?= e($product['url']) ?>" target="_blank" rel="noopener" title="<?= e($product['name']) ?>"><?= e($product['name']) ?></a><span><?= e(soles($product['price'])) ?></span>
        </li>
      <?php endforeach ?>
      </ul>
    </section>
  </section>
  <aside id="cart-panel" class="cart" aria-labelledby="cart-title">
    <div class="cart-header">
      <div class="cart-heading"><h2 id="cart-title">Tu carrito</h2><span id="cart-badge" class="cart-badge">0</span></div>
      <button class="cart-close" type="button" aria-label="Cerrar carrito">✕</button>
    </div>
    <div id="cart-lines"></div>
    <div class="cart-footer">
      <p class="total"><span>Subtotal</span><strong id="cart-total">S/ 0.00</strong></p>
      <button id="checkout-trigger" class="checkout" type="button" disabled>Pedir por Whatsapp</button>
      <p class="fine"><?= $whatsappConfigured ? 'Confirmaremos disponibilidad y entrega por WhatsApp.' : 'El canal de WhatsApp aún no está habilitado.' ?></p>
    </div>
  </aside>
</main>
<button class="cart-floating" type="button" aria-controls="cart-panel" aria-expanded="false"><span id="mobile-cart-count">Tu carrito</span><strong id="mobile-cart-total">S/ 0.00</strong></button>
<p id="cart-status" class="sr-only" role="status"></p>
<dialog id="checkout-dialog" aria-labelledby="checkout-title">
  <div class="dialog-heading"><h2 id="checkout-title">Tus datos de contacto</h2><button id="checkout-close" type="button" aria-label="Cerrar">✕</button></div>
  <p>Ingresa tu nombre y teléfono para preparar tu pedido.</p>
  <form method="post" action="checkout.php">
    <div hidden><label>Deja este campo vacío<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <?= csrfField() ?>
    <input type="hidden" name="key" value="<?= e($_SESSION['order_key']) ?>">
    <input type="hidden" name="items" id="cart-items">
    <label>Nombre<input name="customer" maxlength="100" autocomplete="name" required></label>
    <label>Teléfono<input name="phone" type="tel" maxlength="30" autocomplete="tel" required></label>
    <button class="checkout" type="submit" <?= $whatsappConfigured ? '' : 'disabled' ?>>Continuar a Whatsapp</button>
  </form>
</dialog>
<script src="shop.js?v=20261201-grams" defer></script>
</html>
