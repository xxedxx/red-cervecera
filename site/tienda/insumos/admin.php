<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

shopSession();
$db = store();
$message = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);

function adminRedirect(string $message = ''): never
{
    $_SESSION['admin_notice'] = $message;
    header('Location: admin.php', true, 303);
    exit;
}

function staffRecord(PDO $db, int $id): array|false
{
    $query = $db->prepare('SELECT id,email,role FROM staff WHERE id=?');
    $query->execute([$id]);
    return $query->fetch(PDO::FETCH_ASSOC);
}

$staff = isset($_SESSION['staff_id']) ? staffRecord($db, (int) $_SESSION['staff_id']) : false;
$role = $staff['role'] ?? '';
$ordersAllowed = in_array($role, ['master', 'ventas'], true);
$stockAllowed = in_array($role, ['master', 'inventario'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'login' && !$staff) {
        $email = strtolower(trim(postText('email')));
        $password = postText('password');
        $lookup = $db->prepare('SELECT id,password_hash FROM staff WHERE email=?');
        $lookup->execute([$email]);
        $account = $lookup->fetch(PDO::FETCH_ASSOC);
        $now = time();
        $bucket = hash('sha256', 'login:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        $db->exec('BEGIN IMMEDIATE');
        try {
            $cleanup = $db->prepare('DELETE FROM attempts WHERE window_started < ?');
            $cleanup->execute([$now - 900]);
            $track = $db->prepare('INSERT OR IGNORE INTO attempts(bucket,window_started,count) VALUES(?,?,0)');
            $track->execute([$bucket, $now]);
            $increment = $db->prepare('UPDATE attempts SET count=count+1 WHERE bucket=?');
            $increment->execute([$bucket]);
            $db->exec('COMMIT');
        } catch (Throwable $exception) {
            $db->exec('ROLLBACK');
            throw $exception;
        }
        $counter = $db->prepare('SELECT count FROM attempts WHERE bucket=?');
        $counter->execute([$bucket]);
        if ((int) $counter->fetchColumn() > 30) {
            adminRedirect('Demasiados intentos. Intenta de nuevo en unos minutos.');
        }
        if (!$account || strlen($password) > 72 || !password_verify($password, $account['password_hash'])) {
            adminRedirect('Correo o contraseña incorrectos.');
        }
        $clear = $db->prepare('DELETE FROM attempts WHERE bucket=?');
        $clear->execute([$bucket]);
        session_regenerate_id(true);
        $_SESSION['staff_id'] = $account['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        adminRedirect();
    }

    if ($action === 'logout' && $staff) {
        unset($_SESSION['staff_id']);
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        adminRedirect();
    }

    if ($action === 'stock' && $stockAllowed) {
        $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        if ($stock === false || !is_string($_POST['product'] ?? null)) {
            adminRedirect('Ingresa una cantidad de stock válida.');
        }
        $query = $db->prepare('UPDATE products SET stock=? WHERE id=?');
        $query->execute([$stock, $_POST['product']]);
        adminRedirect($query->rowCount() ? 'Stock actualizado.' : 'Producto no encontrado.');
    }

    if ($action === 'beer' && $stockAllowed) {
        $price = trim(postText('price'));
        $stockText = trim(postText('stock'));
        $stock = $stockText === '' ? null : filter_var($stockText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        $available = (int) (postText('available') === '1');
        if (!preg_match('/^\d{1,6}(?:[.,]\d{1,2})?$/D', $price) || $stock === false) {
            adminRedirect('Ingresa un precio y una cantidad válidos.');
        }
        $cents = (int) round(100 * (float) str_replace(',', '.', $price));
        if ($available && $cents < 1) {
            adminRedirect('Registra un precio mayor a cero para habilitar la cerveza.');
        }
        $query = $db->prepare("UPDATE products SET stock=?,price=?,available=? WHERE id=? AND category='cervezas'");
        $query->execute([$stock, $cents, $available, postText('product')]);
        adminRedirect($query->rowCount() ? 'Cerveza actualizada.' : 'Cerveza no encontrada.');
    }

    if ($action === 'staff' && $role === 'master') {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = postText('password');
        $newRole = $_POST['role'] ?? '';
        if (!$email || strlen($password) < 12 || strlen($password) > 72 || !in_array($newRole, ['ventas', 'inventario'], true)) {
            adminRedirect('Completa el correo, el rol y una contraseña de 12 a 72 caracteres.');
        }
        $query = $db->prepare('INSERT OR IGNORE INTO staff(email,password_hash,role) VALUES(?,?,?)');
        $query->execute([$email, password_hash($password, PASSWORD_DEFAULT), $newRole]);
        adminRedirect($query->rowCount() ? 'Usuario creado.' : 'Ese correo ya tiene una cuenta.');
    }

    if ($action === 'order' && $ordersAllowed) {
        $id = postText('order');
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['confirmado', 'cancelado'], true)) {
            adminRedirect('Estado no válido.');
        }
        $db->exec('BEGIN IMMEDIATE');
        try {
            $change = $db->prepare("UPDATE orders SET status=? WHERE id=? AND status='pendiente'");
            $change->execute([$status, $id]);
            $updated = (bool) $change->rowCount();
            if ($updated && $status === 'confirmado') {
                $lines = $db->prepare('SELECT l.product_id,CASE WHEN p.split_weight=1 AND l.by_weight=0 THEN l.quantity*1000 ELSE l.quantity END AS quantity,p.stock FROM order_lines l JOIN products p ON p.id=l.product_id WHERE l.order_id=?');
                $lines->execute([$id]);
                $deduct = $db->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
                foreach ($lines->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    if ($line['stock'] === null) {
                        continue;
                    }
                    $deduct->execute([$line['quantity'], $line['product_id'], $line['quantity']]);
                    if (!$deduct->rowCount()) {
                        $db->exec('ROLLBACK');
                        adminRedirect('El stock registrado no alcanza. Revisa las cantidades antes de confirmar el pedido.');
                    }
                }
            }
            $db->exec('COMMIT');
        } catch (Throwable $exception) {
            $db->exec('ROLLBACK');
            throw $exception;
        }
        adminRedirect($updated ? 'Pedido actualizado.' : 'El pedido ya fue gestionado o no existe.');
    }

    http_response_code(403);
    exit('Tu rol no tiene acceso a esta acción.');
}

$orders = $ordersAllowed ? $db->query('SELECT o.*,SUM(CASE WHEN l.by_weight=1 THEN (l.price*l.quantity+500)/1000 ELSE l.price*l.quantity END) AS total FROM orders o JOIN order_lines l ON l.order_id=o.id GROUP BY o.id ORDER BY o.created DESC')->fetchAll(PDO::FETCH_ASSOC) : [];
$products = $stockAllowed ? $db->query('SELECT id,name,stock,sale_unit,available,split_weight,category,price FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) : [];
$team = $role === 'master' ? $db->query('SELECT email,role FROM staff ORDER BY role,email')->fetchAll(PDO::FETCH_ASSOC) : [];
$readLines = $db->prepare('SELECT name,quantity,by_weight FROM order_lines WHERE order_id=? ORDER BY name');
?>
<!doctype html>
<html lang="es-PE">
<meta charset="utf-8">
<meta name="theme-color" content="#070707">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Administración de insumos | Red Cervecera</title>
<link rel="icon" href="/favicon.ico?v=red-1" type="image/x-icon" sizes="16x16 32x32 48x48">
<link rel="icon" href="/assets/favicon-48.png" type="image/png" sizes="48x48">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png" sizes="180x180">
<link rel="stylesheet" href="shop.css?v=20261202-paleta">
<header class="header"><a href="index.php">Volver a la tienda</a>
<?php if ($staff): ?><form method="post"><?= csrfField() ?><button name="action" value="logout">Salir</button></form><?php endif ?></header>
<main class="admin">
  <h1>Administración de insumos</h1>
  <?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif ?>
  <?php if (!$staff): ?>
  <section><form method="post">
    <?= csrfField() ?>
    <label>Correo<input name="email" type="email" autocomplete="username" required></label>
    <label>Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
    <button name="action" value="login">Ingresar</button>
  </form></section>
  <?php else: ?>
  <p><?= e($staff['email']) ?> · <?= e(ucfirst($role)) ?></p>
  <?php if ($ordersAllowed): ?>
  <section><h2>Pedidos</h2><p>Confirma solo después de verificar la disponibilidad y recibir la solicitud por WhatsApp.</p>
    <?php if (!$orders): ?><p>Los pedidos nuevos aparecerán aquí.</p><?php endif ?>
    <?php foreach ($orders as $order): ?>
    <article>
      <strong><?= e($order['id']) ?> · <?= e(ucfirst($order['status'])) ?> · <?= e(soles($order['total'])) ?></strong>
      <p><?= e($order['customer']) ?> · <?= e($order['phone']) ?></p>
      <?php $readLines->execute([$order['id']]); ?>
      <ul><?php foreach ($readLines->fetchAll(PDO::FETCH_ASSOC) as $line): ?><li><?= e(lineQuantity($line['quantity'], (bool) $line['by_weight'])) ?> × <?= e($line['name']) ?></li><?php endforeach ?></ul>
      <?php if ($order['status'] === 'pendiente'): ?><form class="inline" method="post"><?= csrfField() ?>
        <input type="hidden" name="action" value="order"><input type="hidden" name="order" value="<?= e($order['id']) ?>">
        <button name="status" value="confirmado">Confirmar pedido</button><button name="status" value="cancelado">Cancelar pedido</button>
      </form><?php endif ?>
    </article>
    <?php endforeach ?>
  </section>
  <?php endif ?>
  <?php if ($stockAllowed): ?>
  <section><h2>Stock</h2><p>Registra en gramos los insumos fraccionables y en unidades los demás. Las cantidades vacías están pendientes de validar.</p>
  <div class="table-wrap"><table><thead><tr><th>Insumo</th><th>Presentación</th><th>Cantidad disponible</th></tr></thead><tbody>
  <?php foreach ($products as $product): if ($product['category'] === 'cervezas') continue; ?>
    <tr><td><?= e($product['name']) ?><?php if (!$product['available']): ?> <small>Inactivo en el catálogo</small><?php endif ?></td><td><?= e($product['split_weight'] ? 'g' : $product['sale_unit']) ?></td><td><form class="inline" method="post">
      <?= csrfField() ?><input type="hidden" name="product" value="<?= e($product['id']) ?>">
      <input type="number" name="stock" min="0" max="1000000" value="<?= e($product['stock']) ?>" aria-label="Stock de <?= e($product['name']) ?>" required>
      <button name="action" value="stock">Guardar</button>
    </form></td></tr>
  <?php endforeach ?>
  </tbody></table></div></section>
  <section><h2>Cervezas para llevar</h2><p>Registra el precio por unidad y habilita la venta cuando la cerveza pueda pedirse. Puedes dejar el stock vacío para confirmarlo por WhatsApp.</p>
    <?php foreach ($products as $product): if ($product['category'] !== 'cervezas') continue; ?>
    <article><h3><?= e($product['name']) ?></h3>
      <form class="inline" method="post">
        <?= csrfField() ?><input type="hidden" name="product" value="<?= e($product['id']) ?>">
        <label>Precio (S/)<input type="number" name="price" min="0" max="999999.99" step="0.01" value="<?= e(number_format($product['price'] / 100, 2, '.', '')) ?>" required></label>
        <label>Stock en unidades<input type="number" name="stock" min="0" max="1000000" value="<?= e($product['stock']) ?>"></label>
        <label>Venta<select name="available"><option value="0">Oculta</option><option value="1" <?= $product['available'] ? 'selected' : '' ?>>Habilitada</option></select></label>
        <button name="action" value="beer">Guardar</button>
      </form>
    </article>
    <?php endforeach ?>
  </section>
  <?php endif ?>
  <?php if ($role === 'master'): ?>
  <section><h2>Usuarios y roles</h2><ul><?php foreach ($team as $member): ?><li><?= e($member['email']) ?> · <?= e(ucfirst($member['role'])) ?></li><?php endforeach ?></ul>
    <form method="post"><?= csrfField() ?>
      <label>Correo<input name="email" type="email" required></label>
      <label>Contraseña<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
      <label>Rol<select name="role"><option value="ventas">Ventas</option><option value="inventario">Inventario</option></select></label>
      <button name="action" value="staff">Crear usuario</button>
    </form>
  </section>
  <?php endif ?>
  <?php endif ?>
</main>
</html>
