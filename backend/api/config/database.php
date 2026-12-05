<?php
require_once __DIR__ . '/env.php';

cargarEnv();

/**
 * Responde un error JSON claro y termina la ejecución cuando falta configuración.
 *
 * No usa helpers.php a propósito: este archivo se carga antes que él en varios
 * endpoints, así que la respuesta se arma aquí mismo.
 */
function errorConfiguracionBD(string $detalle): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode(
        ['success' => false, 'message' => $detalle],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

//Devuelve una única conexión PDO reutilizable con excepciones activadas 
function getPDO(): PDO{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Toda la configuración viene de backend/.env (o del entorno del proceso).
    // No hay valores adivinados: la base de datos nunca se supone.
    $leer = static function (array $nombres): ?string {
        foreach ($nombres as $nombre) {
            $valor = getenv($nombre);

            if ($valor !== false && $valor !== '') {
                return $valor;
            }
        }

        return null;
    };

    $requeridas = [
        'DB_HOST' => $leer(['DB_HOST', 'MYSQLHOST']),
        'DB_PORT' => $leer(['DB_PORT', 'MYSQLPORT']),
        'DB_NAME' => $leer(['DB_NAME', 'MYSQLDATABASE']),
        'DB_USER' => $leer(['DB_USER', 'MYSQLUSER']),
    ];

    $faltantes = [];

    foreach ($requeridas as $nombre => $valor) {
        if ($valor === null) {
            $faltantes[] = $nombre;
        }
    }

    if ($faltantes !== []) {
        errorConfiguracionBD(
            'Falta la configuración de la base de datos: ' . implode(', ', $faltantes)
            . '. Cree el archivo backend/.env a partir de backend/.env.example y complete esas variables.'
        );
    }

    // La contraseña puede ser una cadena vacía válida, así que se distingue
    // "definida y vacía" de "sin definir".
    $password = getenv('DB_PASSWORD');
    if ($password === false) {
        $password = getenv('MYSQLPASSWORD');
    }
    if ($password === false) {
        $password = '';
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        (string) $requeridas['DB_HOST'],
        (string) $requeridas['DB_PORT'],
        (string) $requeridas['DB_NAME']
    );

    $pdo = new PDO($dsn, (string) $requeridas['DB_USER'], (string) $password, [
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
