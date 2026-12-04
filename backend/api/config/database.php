<?php

function cargarEnv(): void{
    static $cargado = false;

    if ($cargado) {
        return;
    }

    $cargado = true;
    $ruta = dirname(__DIR__) . '/.env';

    if (!is_readable($ruta)) {
        return;
    }

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);

        if ($linea === '' || str_starts_with($linea, '#')) {
            continue;
        }

        [$clave, $valor] = array_pad(explode('=', $linea, 2), 2, null);

        if ($valor === null || trim($clave) === '') {
            continue;
        }

        $clave = trim($clave);
        $valor = trim($valor, " \t\n\r\0\x0B\"'");

        if (getenv($clave) !== false) {
            continue;
        }

        putenv("$clave=$valor");
        $_ENV[$clave] = $valor;
    }
}


//Devuelve una única conexión PDO reutilizable con excepciones activadas 
function getPDO(): PDO{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $local = __DIR__ . '/database.local.php';
    $configuracion = is_file($local) ? require $local : [];
    if (!is_array($configuracion)) {
        $configuracion = [];
    }


    $leer = static function (array $nombres, string $porDefecto): string {
        foreach ($nombres as $nombre) {
            $valor = getenv($nombre);

            if ($valor !== false && $valor !== '') {
                return $valor;
            }
        }

        return $porDefecto;
    };

    // La contraseña puede ser una cadena vacía válida, así que se distingue
    // "definida y vacía" de "sin definir".
    $password = getenv('DB_PASSWORD');
    if ($password === false) {
        $password = getenv('MYSQLPASSWORD');
    }
    if ($password === false) {
        $password = '';
    }

    $config = array_merge([
        // DB_* es lo que definimos nosotros; MYSQL* lo inyecta el plugin
        // MySQL de Railway cuando se despliega ahí.
        'host' => $leer(['DB_HOST', 'MYSQLHOST'], '127.0.0.1'),
        'port' => $leer(['DB_PORT', 'MYSQLPORT'], '3306'),
        'database' => $leer(['DB_NAME', 'MYSQLDATABASE'], 'agenda_contactos'),
        'usuario' => $leer(['DB_USER', 'MYSQLUSER'], 'root'),
        'password' => $password,
        'charset' => 'utf8mb4',
    ], $configuracion);

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        (string) $config['host'],
        (string) $config['port'],
        (string) $config['database'],
        (string) $config['charset']
    );

    $pdo = new PDO($dsn, (string) $config['usuario'], (string) $config['password'], [
        // Lanza PDOException ante cualquier error de SQL.
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        // Los SELECT devuelven arreglos asociativos.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Sentencias preparadas reales en el servidor (sin emulación).
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);

    return $pdo;
}
