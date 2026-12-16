<?php
header('Content-Type: text/plain; charset=utf-8');
echo "Respuesta atendida por el contenedor: " . gethostname() . "\n";
echo "IP interna: " . ($_SERVER['SERVER_ADDR'] ?? 'desconocida') . "\n";
