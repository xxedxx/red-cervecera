<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

shopSession();
$db = store();
$catalog = json_decode(file_get_contents(shopCatalogFile()), true, flags: JSON_THROW_ON_ERROR);
$products = $db->query('SELECT id,name,category,price,image,url,stock,available FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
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
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="<?= shopLive() ? 'index,follow' : 'noindex,nofollow' ?>">
<title>Insumos cerveceros | Red Cervecera</title>
<link rel="stylesheet" href="shop.css?v=20261201-filtros">
<header class="header">
  <div><a class="brand" href="/"><img src="https://www.redcervecera.com/assets/logo.png" alt="" width="48" height="48"> Red Cervecera</a></div>
  <nav><a href="#cart-title">Ver carrito</a><a href="admin.php">Administración</a></nav>
</header>
<main class="shop">
  <aside class="filters" aria-label="Filtros del catálogo">
    <details id="filter-panel" open>
      <summary>Filtros del catálogo</summary>
      <form id="catalog-filters" class="filter-body">
        <h2>Filtros del catálogo</h2>
        <label for="search">Buscar insumo<input id="search" type="search" placeholder="Malta, lúpulo, levadura…"></label>
        <fieldset class="filter-categories">
          <legend>Categorías</legend>
          <label><input type="radio" name="category" value="" checked> Todas las categorías</label>
          <?php foreach ($catalog['categories'] as $key => $label): ?>
          <label><input type="radio" name="category" value="<?= e($key) ?>"> <?= e($label) ?></label>
          <?php endforeach ?>
        </fieldset>
        <label for="availability">Disponibilidad
          <select id="availability">
            <option value="">Todas</option>
            <option value="consultable">Se puede solicitar</option>
            <option value="verified">Stock registrado</option>
            <option value="unavailable">No disponible</option>
          </select>
        </label>
        <fieldset class="filter-price">
          <legend>Precio (S/)</legend>
          <label>Desde<input id="price-min" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"></label>
          <label>Hasta<input id="price-max" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Sin límite"></label>
        </fieldset>
        <label for="sort">Ordenar
          <select id="sort">
            <option value="name">Nombre (A–Z)</option>
            <option value="price-asc">Menor precio</option>
            <option value="price-desc">Mayor precio</option>
          </select>
        </label>
        <button class="clear-filters" type="reset">Limpiar filtros</button>
      </form>
    </details>
  </aside>
  <section class="catalog" aria-labelledby="shop-title">
    <h1 id="shop-title">Tienda de insumos</h1>
    <p>Maltas, lúpulos, levaduras y equipos para elaborar tu cerveza.</p>
    <?php if ($notice): ?><p class="notice" role="alert"><?= e($notice) ?></p><?php endif ?>
    <p id="result-count" role="status"><?= count($products) ?> productos</p>
    <p id="no-results" hidden>No encontramos insumos con estos filtros.</p>
    <div class="products" id="products">
      <?php foreach ($products as $product): $sellable = $product['available'] === 1 && $product['stock'] !== 0; ?>
      <article class="product" data-id="<?= e($product['id']) ?>" data-name="<?= e($product['name']) ?>" data-category="<?= e($product['category']) ?>" data-price="<?= e($product['price']) ?>" data-stock="<?= e($sellable ? $product['stock'] : 0) ?>">
        <a href="<?= e($product['url']) ?>" target="_blank" rel="noopener"><img src="<?= e($product['image']) ?>" alt="" width="240" height="168" loading="lazy"><h2><?= e($product['name']) ?></h2></a>
        <div class="product-footer"><strong><?= e(soles($product['price'])) ?></strong><button class="add" type="button" <?= $sellable ? '' : 'disabled' ?>><?= $sellable ? 'Agregar' : 'No disponible' ?></button></div>
      </article>
      <?php endforeach ?>
    </div>
  </section>
  <aside class="cart" aria-labelledby="cart-title">
    <h2 id="cart-title">Tu carrito</h2>
    <div id="cart-lines" aria-live="polite"></div>
    <p class="total"><span>Subtotal</span><strong id="cart-total">S/ 0.00</strong></p>
    <form method="post" action="checkout.php">
      <div hidden><label>Deja este campo vacío<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <?= csrfField() ?>
      <input type="hidden" name="key" value="<?= e($_SESSION['order_key']) ?>">
      <input type="hidden" name="items" id="cart-items">
      <label>Tu nombre<input name="customer" maxlength="100" autocomplete="name" required></label>
      <label>Tu teléfono<input name="phone" type="tel" maxlength="30" autocomplete="tel" required></label>
      <button class="checkout" type="submit" data-channel-ready="<?= $whatsappConfigured ? 'yes' : 'no' ?>" disabled>Continuar por WhatsApp</button>
      <p class="fine"><?= $whatsappConfigured ? 'El pedido queda pendiente. Confirmaremos disponibilidad y entrega por WhatsApp.' : 'El número de WhatsApp de la tienda está pendiente de configurar.' ?></p>
    </form>
  </aside>
</main>
<script src="shop.js?v=20261201-filtros" defer></script>
</html>
