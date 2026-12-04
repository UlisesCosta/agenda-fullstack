<?php


// duracion del token
const TOKEN_DURACION_HORAS = 24;

require_once __DIR__ . '/env.php';




/**
 * Responde JSON y termina la ejecución.
 *
 * @param bool   $success    Valor de la clave `success` (REQ-09).
 * @param string $message    Mensaje claro para el usuario (REQ-09).
 * @param array  $extra      Claves adicionales, por ejemplo ['data' => ...] o ['token' => ...].
 * @param int    $codigoHttp Código HTTP; 0 deja el 200 por defecto (errores de negocio = 200).
 */
function responder(bool $success, string $message, array $extra = [], int $codigoHttp = 0): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        if ($codigoHttp > 0) {
            http_response_code($codigoHttp);
        }
    }

    $cuerpo = array_merge(
        ['success' => $success, 'message' => $message],
        $extra
    );

    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Corta la ejecución si el endpoint se llamó con un método HTTP distinto (REQ-10).
 */
function requerirMetodo(string $metodo): void
{
    $metodo = strtoupper($metodo);
    $actual = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));

    if ($actual !== $metodo) {
        responder(false, "Método no permitido. Use {$metodo}.", [], 405);
    }
}

/**
 * Lee el cuerpo de la petición como JSON y lo devuelve como arreglo asociativo.
 * Devuelve [] si el cuerpo viene vacío o mal formado.
 */
function leerCuerpoJson(): array
{
    $cuerpo = file_get_contents('php://input');

    if (!is_string($cuerpo) || trim($cuerpo) === '') {
        return [];
    }

    $datos = json_decode($cuerpo, true);

    return is_array($datos) ? $datos : [];
}

/**
 * URL base pública de la API, 

 */
function baseUrlApi(): string
{
    if ($url = getenv('API_PUBLIC_URL')) {
        return rtrim($url, '/');
    }

    $protocolo = (
        $_SERVER['HTTPS'] ?? ''
    ) === 'on' ? 'https' : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return "$protocolo://$host/api";
}

