<?php
header('Content-Type: text/html; charset=utf-8');
echo "<h1>Página generada con PHP " . phpversion() . "</h1>";
echo "<p>Servidor: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'PHP-FPM') . "</p>";
echo "<p>IP cliente (REMOTE_ADDR): " . ($_SERVER['REMOTE_ADDR'] ?? '') . "</p>";
echo "<p>X-Forwarded-For: " . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'no recibida') . "</p>";
