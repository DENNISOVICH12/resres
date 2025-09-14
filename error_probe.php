<?php
// error_probe.php
// Muestra errores de PHP y comprueba carga de extensiones y rutas.

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 0);
error_reporting(E_ALL);

function println($s){ echo "<p>".htmlspecialchars($s)."</p>"; }

echo "<h2>Error Probe</h2>";
println("PHP version: ".PHP_VERSION);
println("SAPI: ".php_sapi_name());
println("Document root: ".(isset($_SERVER['DOCUMENT_ROOT'])?$_SERVER['DOCUMENT_ROOT']:"(cli?)"));
println("__DIR__: ".__DIR__);

println("extension_loaded('pdo'): ".(extension_loaded('pdo')?'YES':'NO'));
println("extension_loaded('pdo_pgsql'): ".(extension_loaded('pdo_pgsql')?'YES':'NO'));
println("extension_loaded('pgsql'): ".(extension_loaded('pgsql')?'YES':'NO'));

// Comprobar existencia de database.php y requerirlo
$path = __DIR__ . DIRECTORY_SEPARATOR . "database.php";
println("database.php path: ".$path);
println("database.php exists? ".(file_exists($path)?'YES':'NO'));

if (file_exists($path)) {
    require_once $path;
    println("database.php cargado.");
    if (isset($conexion) && $conexion) {
        println("Objeto $conexion creado (PGConnection).");
        $res = $conexion->query("SELECT 1 AS ok");
        if ($res) {
            println("Consulta simple OK.");
        } else {
            println("Consulta simple ERROR: ".$conexion->error);
        }
    } else {
        println("Variable $conexion NO está disponible tras include.");
    }
} else {
    println("No se encontró database.php en el mismo directorio. Copia aquí tu database.php.");
}

echo "<hr><p>Fin.</p>";
?>