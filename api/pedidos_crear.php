<?php
// api/pedidos_crear.php
require __DIR__ . '/../src/cors.php';
require __DIR__ . '/../src/db.php';

$in = json_decode(file_get_contents('php://input'), true);
$cli = $in['cliente'] ?? [];
$items = $in['items'] ?? [];

if (!$items || !is_array($items)) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'carrito vacio']); exit; }

try {
  $pdo = db();
  $pdo->beginTransaction();

  $ids = array_map(function($i){ return (int)$i['producto_id']; }, $items);
  $ids = array_values(array_unique(array_filter($ids, fn($x)=>$x>0)));
  if (!$ids) throw new RuntimeException('items invalidos');

  $in_clause = implode(',', array_fill(0, count($ids), '?'));
  $stmtP = $pdo->prepare("SELECT id, precio FROM productos WHERE id IN ($in_clause) AND activo=1");
  $stmtP->execute($ids);
  $precios = [];
  foreach ($stmtP->fetchAll() as $p) { $precios[(int)$p['id']] = (float)$p['precio']; }

  $total = 0;
  foreach ($items as $it) {
    $pid = (int)$it['producto_id'];
    $qty = max(1, (int)$it['cantidad']);
    if (!isset($precios[$pid])) throw new RuntimeException('producto no disponible');
    $total += $precios[$pid] * $qty;
  }

  $pdo->prepare('INSERT INTO pedidos (usuario_id, estado, total) VALUES (NULL, "pending", :t)')
      ->execute([':t'=>$total]);
  $pedidoId = (int)$pdo->lastInsertId();

  $stmtI = $pdo->prepare('INSERT INTO pedido_items (pedido_id, producto_id, precio_unit, cantidad, subtotal)
                          VALUES (:p,:prod,:pu,:c,:s)');
  foreach ($items as $it) {
    $pid = (int)$it['producto_id'];
    $qty = max(1, (int)$it['cantidad']);
    $pu = $precios[$pid];
    $stmtI->execute([
      ':p'=>$pedidoId, ':prod'=>$pid, ':pu'=>$pu, ':c'=>$qty, ':s'=>$pu*$qty
    ]);
  }

  $pdo->commit();
  echo json_encode(['ok'=>true,'pedido_id'=>$pedidoId,'total'=>$total,'estado'=>'pending']);
} catch (Throwable $e) {
  if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'no se pudo crear el pedido']);
}
