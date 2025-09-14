<?php
// test_healthcheck.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'database.php'; // Usa tu database.php (el de PostgreSQL)

echo "<h2>Healthcheck PostgreSQL</h2>";

// 1) Versión de PostgreSQL
$res = $conexion->query("SELECT version() AS v");
$row = $res instanceof PGResult ? $res->fetch_assoc() : null;
echo "<p><b>PostgreSQL:</b> " . htmlspecialchars(($row ? $row['v'] : 'N/D')) . "</p>";

// 2) Probar transacción (INSERT y ROLLBACK)
try {
    $conexion->begin_transaction();
    $ok = $conexion->query("CREATE TABLE IF NOT EXISTS _tmp_health (id BIGSERIAL PRIMARY KEY, creado TIMESTAMP DEFAULT NOW())");
    if (!$ok) { throw new Exception("No se pudo crear tabla temporal: " . $conexion->error); }

    $stmt = $conexion->prepare("INSERT INTO _tmp_health DEFAULT VALUES");
    if (!$stmt->execute()) { throw new Exception("Fallo INSERT temporal: " . $stmt->error); }
    $conexion->rollback(); // no dejamos rastros
    echo "<p>✔️ Transacciones OK (INSERT + ROLLBACK).</p>";
} catch (Exception $e) {
    echo "<p>❌ Error en transacciones: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 3) Comprobar existencia de menu_items
$check = $conexion->query("SELECT tablename FROM pg_catalog.pg_tables WHERE tablename='menu_items'");
echo "<p><b>Tabla menu_items:</b> " . (($check instanceof PGResult && $check->num_rows > 0) ? "ENCONTRADA" : "NO EXISTE") . "</p>";

// 4) Conteo de menu_items si existe
if ($check instanceof PGResult && $check->num_rows > 0) {
    $res2 = $conexion->query("SELECT COUNT(*) AS c FROM menu_items");
    $r2 = $res2 instanceof PGResult ? $res2->fetch_assoc() : null;
    echo "<p><b>Items en menú:</b> " . ($r2 ? (int)$r2['c'] : 0) . "</p>";
} else {
    echo "<p>Ejecuta primero importar_menu_pg.php para crear y poblar la tabla.</p>";
}

echo "<hr><p>Fin del healthcheck.</p>";
?>