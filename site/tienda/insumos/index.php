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
        'cervezas' => 'M5 8h11v12H5zm11 2h3a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-3M5 8a2.5 2.5 0 0 1 4-3 3 3 0 0 1 5-1 2.5 2.5 0 0 1 2 4M9 12v4m3-4v4',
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
$products = $db->query("SELECT id,name,category,price,image,stock,sale_unit,split_weight
    FROM products WHERE available=1 AND (stock IS NULL OR stock>0)
    AND (category<>'cervezas' OR price>0) ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$metadata = array_column($catalog['products'], null, 'key');
$catalogGroups = [];
foreach ($products as $product) {
    $catalogGroups[$product['category']][] = $product;
}
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
if (!empty($_SESSION['order_prepared'])) {
    unset($_SESSION['order_prepared'], $_SESSION['order_key']);
}
$_SESSION['order_key'] ??= bin2hex(random_bytes(24));
$whatsappConfigured = preg_match('/^[1-9]\d{7,14}$/D', shopWhatsApp()) === 1;
?>
<!doctype html>
<html lang="es-PE">
<meta charset="utf-8">
<meta name="theme-color" content="#070707">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="<?= shopLive() ? 'index,follow' : 'noindex,nofollow' ?>">
<title>Tienda cervecera | Red Cervecera</title>
<link rel="icon" href="/favicon.ico?v=red-1" type="image/x-icon" sizes="16x16 32x32 48x48">
<link rel="icon" href="/assets/favicon-48.png" type="image/png" sizes="48x48">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png" sizes="180x180">
<link rel="stylesheet" href="shop.css?v=20261202-paleta">
<header class="header shop-header">
  <div class="shop-brand">
    <a class="brand" href="/" aria-label="Inicio de Red Cervecera"><img src="/assets/logo.png" alt="" width="48" height="48"></a>
    <h1 id="shop-title">Tienda cervecera</h1>
  </div>
  <div class="shop-search" role="search">
    <label class="sr-only" for="search">Buscar en la tienda</label>
    <?= filterIcon('search') ?><input id="search" type="search" autocomplete="off" aria-controls="products" placeholder="Busca maltas, lúpulos, cervezas…">
  </div>
  <a class="landing-link" href="/">← Volver al landing</a>
</header>
<main class="shop">
  <aside class="filters" aria-label="Filtros del catálogo">
    <details id="filter-panel" open>
      <summary><?= filterIcon('filters') ?> Filtros del catálogo</summary>
      <form id="catalog-filters" class="filter-body">
        <h2><?= filterIcon('filters') ?> Filtros del catálogo</h2>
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
            <option value="verified">Stock registrado</option>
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
    <?php if ($notice): ?><p class="notice" role="alert"><?= e($notice) ?></p><?php endif ?>
    <div class="catalog-summary" id="catalog-summary">
      <h2 id="catalog-context">Todos los productos</h2>
      <p id="result-count" role="status"><?= count($products) ?> <?= count($products) === 1 ? 'producto' : 'productos' ?></p>
    </div>
    <p id="no-results" hidden>No hay productos que coincidan con tu búsqueda.</p>
    <div class="products" id="products">
      <?php $index = 0; ?>
      <?php foreach ($catalog['categories'] as $group => $category):
          if (empty($catalogGroups[$group])) continue;
      ?>
      <h2 class="category-heading" data-category-heading="<?= e($group) ?>"><?= e($category) ?></h2>
      <?php foreach ($catalogGroups[$group] as $product):
          $byWeight = $product['split_weight'] === 1;
          $name = displayProductName($product['name'], $byWeight);
          $details = $metadata[$product['id']] ?? [];
          $style = $details['style'] ?? '';
          $abv = $details['abv'] ?? '';
          $images = $details['optimizedImages'] ?? [];
          $thumb = $images[0]['path'] ?? $product['image'];
          $largeImage = $images[array_key_last($images)]['path'] ?? $thumb;
          $imageSizes = ($index < 2 ? '' : 'auto, ') . '(max-width: 760px) 45vw, 320px';
          $imageSet = implode(', ', array_map(static fn (array $image): string => $image['path'] . ' ' . $image['width'] . 'w', $images));
          $presentation = $byWeight ? 'Venta por peso' : ($product['sale_unit'] === 'Gr' ? 'Venta por gramo' : 'Venta por unidad');
      ?>
      <article class="product" data-id="<?= e($product['id']) ?>" data-name="<?= e($name) ?>" data-category="<?= e($product['category']) ?>" data-price="<?= e($product['price']) ?>" data-stock="<?= e($product['stock']) ?>" data-weight="<?= (int) $byWeight ?>" data-unit="<?= e($product['sale_unit']) ?>" data-collection="<?= e($category) ?>" data-description="<?= e($details['description'] ?? '') ?>" data-style="<?= e($style) ?>" data-abv="<?= e($abv) ?>" data-presentation="<?= e($presentation) ?>" data-detail-image="<?= e($largeImage) ?>">
        <button class="product-link" type="button" aria-haspopup="dialog" aria-label="Ver ficha de <?= e($name) ?>">
          <span class="product-photo"><img src="<?= e($thumb) ?>" <?php if (count($images) > 1): ?>srcset="<?= e($imageSet) ?>" sizes="<?= e($imageSizes) ?>"<?php endif ?> alt="" width="320" height="240" <?= $index < 2 ? 'loading="eager"' : 'loading="lazy"' ?> decoding="async"><span class="product-detail-symbol" aria-hidden="true">+</span></span>
          <span class="product-title"><span class="product-category"><?= e($style ?: $category) ?></span><span class="product-name"><?= e($name) ?></span></span>
        </button>
        <div class="product-footer">
          <div class="product-price"><strong><?= e(soles($product['price'])) ?></strong><?php if ($byWeight || $product['sale_unit'] === 'Gr'): ?><small> / <?= $byWeight ? 'kg' : 'g' ?></small><?php endif ?></div>
          <?php if ($byWeight || $product['sale_unit'] === 'Gr'): ?>
          <label class="weight"><span class="sr-only">Peso para <?= e($name) ?></span><input class="weight-input" type="number" min="1" max="<?= e(min($byWeight ? 99000 : 99, $product['stock'] ?? PHP_INT_MAX)) ?>" step="1" value="<?= e(min($byWeight ? 1000 : 1, $product['stock'] ?? PHP_INT_MAX)) ?>" inputmode="numeric" required><span aria-hidden="true">g</span></label>
          <?php endif ?>
          <button class="add" type="button" aria-label="Agregar <?= e($name) ?>">Agregar</button>
        </div>
      </article>
      <?php $index++; endforeach; endforeach ?>
    </div>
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
<dialog id="product-dialog" aria-labelledby="product-dialog-title">
  <button class="product-dialog-close" type="button" aria-label="Cerrar ficha">✕</button>
  <div class="product-dialog-grid">
    <img id="product-dialog-image" alt="" width="420" height="420">
    <div class="product-dialog-copy">
      <p id="product-dialog-category" class="product-category"></p>
      <h2 id="product-dialog-title"></h2>
      <p id="product-dialog-info"></p>
      <p id="product-dialog-description"></p>
      <p class="product-dialog-price"><strong id="product-dialog-price"></strong><small id="product-dialog-unit"></small></p>
      <form id="product-dialog-form">
        <label><span id="product-dialog-quantity-label">Cantidad</span><input id="product-dialog-quantity" type="number" step="1" min="1" inputmode="numeric" required></label>
        <button class="add" type="submit">Agregar al carrito</button>
      </form>
      <p id="product-dialog-status" role="status"></p>
    </div>
  </div>
</dialog>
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
<script src="shop.js?v=20261201-foto-carrito" defer></script>
</html>
