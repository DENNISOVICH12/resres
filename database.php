<?php
/**
 * database.php (versión PostgreSQL)
 * Adaptador mínimo que emula el subset de mysqli usado en el proyecto
 * mediante PDO + pgsql. Permite reusar el resto del código casi sin cambios.
 *
 * Requisitos:
 * - Habilitar en php.ini: extension=pdo_pgsql y extension=pgsql
 * - Configurar credenciales abajo.
 */

// ================== CONFIGURACIÓN ==================
$host        = "localhost";
$usuario     = "app_user";        // o tu rol, por ej. 'resto_user'
$contrasena  = "123456";
$base_datos  = "restaurante1";
$port        = 5432;
// ===================================================

// ----- Clases de compatibilidad -----
class PGResult {
    private $rows = [];
    private $cursor = 0;
    public $num_rows = 0;

    public function __construct($rows) {
        $this->rows = is_array($rows) ? $rows : [];
        $this->num_rows = count($this->rows);
    }
    public function fetch_assoc() {
        if ($this->cursor >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->cursor++];
    }
}

class PGStatement {
    private $pdo;
    private $sql;
    private $convertedSql;
    private $stmt;
    private $params = [];
    public  $error = '';
    public  $insert_id = null;
    private $lastResult;

    public function __construct($pdo, $sql) {
        $this->pdo = $pdo;
        $this->sql = $sql;
        $this->convertedSql = PGConnection::convert_sql($sql);
    }

    public function bind_param($types /* , ...$vars */) {
        $args = func_get_args();
        array_shift($args); // quitamos $types
        $this->params = [];
        foreach ($args as $v) {
            $this->params[] = $v;
        }
        return true;
    }

    public function execute() {
        $this->error = '';
        try {
            $sql = $this->convertedSql;

            if (preg_match('/^\s*INSERT\s+INTO\s+[a-zA-Z_][\\w]*/i', $sql) && stripos($sql, ' returning ') === false) {
                $sql .= ' RETURNING id';
            }

            $this->stmt = $this->pdo->prepare($sql);
            $ok = $this->stmt->execute($this->params);
            if (!$ok) { return false; }

            if ($this->stmt->columnCount() > 0) {
                $rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
                if (count($rows) === 1 && array_key_exists('id', $rows[0]) && preg_match('/^\s*INSERT/i', $sql)) {
                    $this->insert_id = (int)$rows[0]['id'];
                }
                $this->lastResult = new PGResult($rows);
            } else {
                $this->lastResult = new PGResult([]);
            }
            return true;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function get_result() {
        if (isset($this->lastResult)) {
            return $this->lastResult;
        }
        return new PGResult([]);
    }

    public function close() {
        $this->stmt = null;
    }
}

class PGConnection {
    public $pdo;
    public $error = '';

    public function __construct($host, $user, $pass, $dbname, $port = 5432) {
        try {
            $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
        }
    }

    public static function convert_sql($sql) {
        $s = $sql;

        // SHOW TABLES LIKE '...'
        if (preg_match("/^\\s*SHOW\\s+TABLES\\s+LIKE\\s+'([^']+)'/i", $s, $m)) {
            $name = $m[1];
            return "SELECT tablename FROM pg_catalog.pg_tables
                    WHERE schemaname NOT IN ('pg_catalog','information_schema')
                    AND tablename LIKE '{$name}'";
        }

        // DATE_SUB(CURDATE(), INTERVAL N DAY) -> CURRENT_DATE - INTERVAL 'N day'
        $s = preg_replace("/DATE_SUB\\s*\\(\\s*CURDATE\\(\\)\\s*,\\s*INTERVAL\\s+(\\d+)\\s+DAY\\s*\\)/i",
                          "CURRENT_DATE - INTERVAL '$1 day'", $s);

        // IFNULL(x,y) -> COALESCE(x,y)
        $s = preg_replace("/\\bIFNULL\\s*\\(/i", "COALESCE(", $s);

        // Normalizar booleanos 0/1 usados en 'disponible'
        $s = preg_replace("/\\bdisponible\\s*=\\s*1\\b/i", "disponible = TRUE", $s);
        $s = preg_replace("/\\bdisponible\\s*=\\s*0\\b/i", "disponible = FALSE", $s);
        $s = preg_replace("/\\bdisponible\\s*=\\s*\\?/i", "disponible = CAST(? AS BOOLEAN)", $s);

        // Backticks -> comillas dobles
        $s = str_replace('`', '\"', $s);

        return $s;
    }

    public function set_charset($charset) {
        try { $this->pdo->exec("SET client_encoding TO 'UTF8'"); } catch (PDOException $e) {}
    }

    public function begin_transaction() {
        return $this->pdo->beginTransaction();
    }
    public function commit() {
        return $this->pdo->commit();
    }
    public function rollback() {
        return $this->pdo->rollBack();
    }

    public function query($sql) {
        $this->error = '';
        try {
            $sqlConv = self::convert_sql($sql);
            if (preg_match('/^\\s*(SELECT|SHOW|WITH)\\b/i', $sqlConv)) {
                $stmt = $this->pdo->query($sqlConv);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                return new PGResult($rows);
            } else {
                $this->pdo->exec($sqlConv);
                return true;
            }
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function prepare($sql) {
        return new PGStatement($this->pdo, $sql);
    }

    public function close() {
        $this->pdo = null;
    }

    public function __get($name) {
        if ($name === 'connect_error') { return $this->error; }
        return null;
    }
}

$conexion = new PGConnection($host, $usuario, $contrasena, $base_datos, $port);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8");

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
