<?php
$host = getenv('DB_HOST') ?: 'db';
$db   = getenv('DB_NAME') ?: 'tienda_daw';
$user = getenv('DB_USER') ?: 'daw_user';
$pass = getenv('DB_PASS') ?: 'daw_pass';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $productos = $pdo->query("SELECT id, nombre, precio FROM productos")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexión con MariaDB: " . htmlspecialchars($e->getMessage()));
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Proyecto Integrador UD3</title>
</head>
<body>
    <h1>Catálogo desde MariaDB + PHP-FPM + Nginx</h1>
    <ul>
        <?php foreach ($productos as $p): ?>
            <li><?= htmlspecialchars($p['nombre']) ?> — <?= number_format((float)$p['precio'], 2) ?> €</li>
        <?php endforeach; ?>
    </ul>
    <p><a href="/docs/">Consultar documentación estática (/docs/)</a></p>
</body>
</html>
