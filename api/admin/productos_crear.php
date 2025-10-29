<?php
// api/admin/productos_crear.php
session_start();
require __DIR__ . '/../../src/cors.php';
require __DIR__ . '/../../src/db.php';

// Para demo: sin auth estricta
$in = json_decode(file_get_contents('php://input'), true);
$st = db()->prepare('INSERT INTO productos (categoria_id,nombre,descripcion,precio,imagen,activo)
                     VALUES (:c,:n,:d,:p,:i,1)');
$st->execute([
  ':c'=>(int)($in['categoria_id'] ?? 1),
  ':n'=>trim($in['nombre'] ?? ''),
  ':d'=>trim($in['descripcion'] ?? ''),
  ':p'=>(float)($in['precio'] ?? 0),
  ':i'=>trim($in['imagen'] ?? '')
]);
echo json_encode(['ok'=>true,'id'=>db()->lastInsertId()]);
