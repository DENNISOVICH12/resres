<?php
// test_pdo_pgsql.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function println($s){ echo "<p>".htmlspecialchars($s)."</p>"; }

echo "<h2>Prueba directa PDO/pgsql</h2>";
println("extension_loaded('pdo_pgsql'): ".(extension_loaded('pdo_pgsql')?'YES':'NO'));

$host = "localhost";
$db   = "restaurante1";
$user = "postgres"; // cambia si es otro
$pass = "CAMBIA_ESTA_CONTRASENA"; // cambia
$port = 5432;

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    println("Conexión PDO OK.");
    $row = $pdo->query("SELECT current_database() db, version() v")->fetch();
    println("DB: ".$row['db']);
    println("Version: ".substr($row['v'],0,60)."...");
} catch (Throwable $e) {
    println("❌ Error conectando PDO: ".$e->getMessage());
}

echo "<hr><p>Fin.</p>";
?>