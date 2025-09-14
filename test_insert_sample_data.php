<?php
// test_insert_sample_data.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'database.php'; // Usa tu database.php (el de PostgreSQL)

function out($msg) { echo "<p>" . htmlspecialchars($msg) . "</p>"; }

// Asegurar que hay al menos 1 ítem en el menú
$check = $conexion->query("SELECT id FROM menu_items LIMIT 1");
if (!($check instanceof PGResult) || $check->num_rows === 0) {
    out("No hay ítems en menu_items. Insertando uno de prueba...");
    $stmt = $conexion->prepare("INSERT INTO menu_items (nombre, descripcion, precio, imagen, categoria, disponible) VALUES (?, ?, ?, ?, ?, ?)");
    $nombre = "Hamburguesa Prueba";
    $desc = "Hamburguesa de prueba";
    $precio = 25000;
    $img = "prueba.png";
    $cat = "plato";
    $disp = true;
    $stmt->bind_param("ssissb", $nombre, $desc, $precio, $img, $cat, $disp);
    if (!$stmt->execute()) {
        out("❌ Error insertando menú prueba: " . $stmt->error);
        exit;
    }
    out("✔️ Menú de prueba insertado, id=" . $stmt->insert_id);
}

// Tomar un item del menú
$mi = $conexion->query("SELECT id, nombre, precio FROM menu_items ORDER BY id ASC LIMIT 1")->fetch_assoc();
$item_id = (int)$mi['id'];
$item_nombre = $mi['nombre'];
$item_precio = (float)$mi['precio'];
out("Usando ítem de menú: {$item_nombre} (id={$item_id}, precio={$item_precio})");

// Crear cliente de prueba (si no existe)
$tel = "3000000000";
$cli = $conexion->prepare("SELECT id FROM clientes WHERE telefono = ?");
$cli->bind_param("s", $tel);
$cli->execute();
$res = $cli->get_result();
if ($res->num_rows === 0) {
    $insc = $conexion->prepare("INSERT INTO clientes (nombre_cliente, telefono, direccion) VALUES (?, ?, ?)");
    $nombre = "Cliente Prueba";
    $dir = "Calle Falsa 123";
    $insc->bind_param("sss", $nombre, $tel, $dir);
    if (!$insc->execute()) { out("❌ Error creando cliente: ".$insc->error); exit; }
    $cliente_id = $insc->insert_id;
    out("✔️ Cliente creado id={$cliente_id}");
} else {
    $rowc = $res->fetch_assoc();
    $cliente_id = (int)$rowc['id'];
    out("Cliente existente id={$cliente_id}");
}

// Crear pedido
$insP = $conexion->prepare("INSERT INTO pedidos (id_cliente, nombre_cliente, telefono, direccion, estado) VALUES (?, ?, ?, ?, ?)");
$estado = "pendiente";
$insP->bind_param("issss", $cliente_id, $nombre, $tel, $dir, $estado);
if (!$insP->execute()) { out("❌ Error creando pedido: ".$insP->error); exit; }
$pedido_id = $insP->insert_id;
out("✔️ Pedido creado id={$pedido_id}");

// Detalle del pedido
$cant = 2;
$insD = $conexion->prepare("INSERT INTO detalle_pedido (id_pedido, nombre_producto, categoria, precio, cantidad, descripcion) VALUES (?, ?, ?, ?, ?, ?)");
$cat = "plato";
$detalle_desc = "Pedido de prueba";
$insD->bind_param("issdis", $pedido_id, $item_nombre, $cat, $item_precio, $cant, $detalle_desc);
if (!$insD->execute()) { out("❌ Error creando detalle: ".$insD->error); exit; }
out("✔️ Detalle agregado (x{$cant})");

// Consulta de verificación estilo dashboard (últimos 30 días)
$q = "SELECT
        COUNT(DISTINCT p.id) AS pedidos,
        COALESCE(SUM(d.precio * d.cantidad), 0) AS total_vendido
      FROM pedidos p
      LEFT JOIN detalle_pedido d ON d.id_pedido = p.id
      WHERE p.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$r = $conexion->query($q);
$sum = $r->fetch_assoc();
out("Resumen últimos 30 días → Pedidos: " . (int)$sum['pedidos'] . ", Total vendido: " . (float)$sum['total_vendido']);

out("✅ Prueba completa.");
?>