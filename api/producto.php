<?php
// api/producto.php
require __DIR__ . '/../src/cors.php';
require __DIR__ . '/../src/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$st = db()->prepare("SELECT p.id,p.nombre,p.descripcion,p.precio,p.imagen,c.id AS cat_id,c.nombre AS cat_nombre
                     FROM productos p JOIN categorias c ON c.id=p.categoria_id
                     WHERE p.id=:id AND p.activo=1 LIMIT 1");
$st->execute([':id'=>$id]);
$row = $st->fetch();

if (!$row) { http_response_code(404); echo json_encode(['error'=>'no encontrado']); exit; }

echo json_encode([
  'id'=>(int)$row['id'],
  'nombre'=>$row['nombre'],
  'descripcion'=>$row['descripcion'],
  'precio'=>(float)$row['precio'],
  'imagen'=>$row['imagen'],
  'categoria'=>['id'=>(int)$row['cat_id'],'nombre'=>$row['cat_nombre']]
]);
