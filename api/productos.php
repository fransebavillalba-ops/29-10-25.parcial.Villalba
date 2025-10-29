<?php
// api/productos.php
require __DIR__ . '/../src/cors.php';
require __DIR__ . '/../src/db.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$cat = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
$orden = $_GET['orden'] ?? 'nombre_asc';
$map = [
  'nombre_asc' => 'p.nombre ASC',
  'precio_asc' => 'p.precio ASC',
  'precio_desc'=> 'p.precio DESC'
];
$orderBy = $map[$orden] ?? $map['nombre_asc'];

$sql = "SELECT p.id,p.nombre,p.precio,p.imagen,c.id AS cat_id,c.nombre AS cat_nombre
        FROM productos p
        JOIN categorias c ON c.id=p.categoria_id
        WHERE p.activo=1";
$params = [];
if ($q !== '') { $sql .= " AND (p.nombre LIKE :q OR p.descripcion LIKE :q)"; $params[':q'] = "%$q%"; }
if ($cat > 0)  { $sql .= " AND p.categoria_id = :c"; $params[':c'] = $cat; }
$sql .= " ORDER BY $orderBy LIMIT 100";

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$res = [
  'items' => array_map(function($r){
    return [
      'id' => (int)$r['id'],
      'nombre' => $r['nombre'],
      'precio' => (float)$r['precio'],
      'imagen' => $r['imagen'],
      'categoria' => ['id'=>(int)$r['cat_id'], 'nombre'=>$r['cat_nombre']]
    ];
  }, $rows)
];

echo json_encode($res);
