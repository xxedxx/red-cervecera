<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$path = getenv('RED_SHOP_DB') ?: dirname(__DIR__) . '/var/shop.sqlite';
umask(0077);
if (!is_dir(dirname($path))) {
    mkdir(dirname($path), 0700, true);
}

$db = new PDO('sqlite:' . $path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(<<<'SQL'
    PRAGMA foreign_keys = ON;
    CREATE TABLE IF NOT EXISTS products (
        id TEXT PRIMARY KEY, name TEXT NOT NULL, category TEXT NOT NULL,
        price INTEGER NOT NULL CHECK (price >= 0), image TEXT NOT NULL, url TEXT NOT NULL,
        stock INTEGER CHECK (stock >= 0)
    );
    CREATE TABLE IF NOT EXISTS staff (
        id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK (role IN ('master', 'ventas', 'inventario'))
    );
    CREATE TABLE IF NOT EXISTS attempts (
        bucket TEXT PRIMARY KEY, window_started INTEGER NOT NULL, count INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS orders (
        id TEXT PRIMARY KEY, request_key TEXT NOT NULL UNIQUE, customer TEXT NOT NULL,
        phone TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'pendiente'
            CHECK (status IN ('pendiente', 'confirmado', 'cancelado')),
        created TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS order_lines (
        order_id TEXT NOT NULL REFERENCES orders(id), product_id TEXT NOT NULL REFERENCES products(id),
        name TEXT NOT NULL, quantity INTEGER NOT NULL CHECK (quantity > 0), price INTEGER NOT NULL,
        PRIMARY KEY (order_id, product_id)
    );
    SQL);
$columns = array_column($db->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_ASSOC), 'name');
foreach ([
    'legacy_id' => 'INTEGER',
    'sale_unit' => "TEXT NOT NULL DEFAULT ''",
    'available' => 'INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0, 1))',
] as $name => $definition) {
    if (!in_array($name, $columns, true)) {
        $db->exec("ALTER TABLE products ADD COLUMN $name $definition");
    }
}
$catalog = json_decode(file_get_contents(dirname(__DIR__) . '/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
$upsert = $db->prepare('INSERT INTO products(id,name,category,price,image,url,legacy_id,sale_unit,available) VALUES(?,?,?,?,?,?,?,?,?)
    ON CONFLICT(id) DO UPDATE SET name=excluded.name,category=excluded.category,price=excluded.price,image=excluded.image,url=excluded.url,legacy_id=excluded.legacy_id,sale_unit=excluded.sale_unit,available=excluded.available');
$db->beginTransaction();
foreach ($catalog['products'] as $product) {
    $upsert->execute([$product['key'], $product['name'], $product['category'], $product['priceCents'], $product['image'], $product['url'], $product['legacyId'] ?? null, $product['saleUnit'] ?? '', (int) ($product['available'] ?? true)]);
}
$db->commit();

if (isset($argv[1])) {
    $email = filter_var($argv[1], FILTER_VALIDATE_EMAIL);
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if (!$email || strlen($password) < 12 || strlen($password) > 72) {
        fwrite(STDERR, "Indica un correo válido y entrega la contraseña por stdin (12 a 72 caracteres).\n");
        exit(1);
    }
    $master = $db->prepare("INSERT INTO staff(email,password_hash,role) VALUES(?,?,'master') ON CONFLICT(email) DO NOTHING");
    $master->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    if (!$master->rowCount()) {
        fwrite(STDERR, "La cuenta ya existe. Sus permisos y contraseña se conservaron.\n");
        exit(1);
    }
}
printf("%d productos importados.\n", count($catalog['products']));
