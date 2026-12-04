<?php


// duracion del token
const TOKEN_DURACION_HORAS = 24;

require_once __DIR__ . '/env.php';

const CARPETAS_SUBIDA = ['usuarios', 'contactos'];

const IMAGEN_TIPOS_PERMITIDOS = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

const IMAGEN_TAMANO_MAXIMO = 5 * 1024 * 1024;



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



/**
 * Devuelve solo el nombre del archivo de una foto guardada o de una URL completa.
 * Vuelve "" si el valor no es un nombre de archivo seguro.
 */
function nombreArchivoFoto(?string $valor): string
{
    if ($valor === null || trim($valor) === '') {
        return '';
    }

    $ruta = parse_url($valor, PHP_URL_PATH);
    $nombre = basename(is_string($ruta) && $ruta !== '' ? $ruta : $valor);

    // Solo nombres simples: evita ../, rutas absolutas e inyecciones.
    if ($nombre === '' || $nombre === '.' || $nombre === '..' || !preg_match('/^[A-Za-z0-9._-]+$/', $nombre)) {
        return '';
    }

    return $nombre;
}

/**
 * Construye la URL pública completa de una foto 
 *
 * @param string|null $valor  Nombre de archivo o URL almacenada en la BD.
 * @param string      $carpeta 'usuarios' o 'contactos'.
 */
function urlFoto(?string $valor, string $carpeta): string
{
    $nombre = nombreArchivoFoto($valor);

    if ($nombre === '' || !in_array($carpeta, CARPETAS_SUBIDA, true)) {
        return '';
    }

    return baseUrlApi() . '/uploads/' . $carpeta . '/' . rawurlencode($nombre);
}

/**
 * Indica si la petición trae un archivo en el campo indicado de $_FILES.
 */
function archivoRecibido(string $campo): bool
{
    return isset($_FILES[$campo])
        && is_array($_FILES[$campo])
        && (int) ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/**
 * Valida (JPG, PNG o WEBP), guarda la imagen y devuelve su URL pública completa.
 *
 * Si la imagen no es válida responde `success: false` con un mensaje claro y
 * termina la ejecución, por eso no hace falta comprobarla en cada endpoint.
 * Acepta $_FILES[$campo] tal cual llega (multipart/form-data, REQ-12).
 *
 * @param array  $archivo Entrada de $_FILES.
 * @param string $carpeta 'usuarios' o 'contactos'.
 */
function subirImagen(array $archivo, string $carpeta): string
{
    if (!in_array($carpeta, CARPETAS_SUBIDA, true)) {
        responder(false, 'Carpeta de destino no válida para la imagen.', [], 500);
    }

    switch ((int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE)) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            responder(false, 'La imagen supera el tamaño máximo permitido (5 MB).');
            break;
        case UPLOAD_ERR_NO_FILE:
            responder(false, 'No se recibió ninguna imagen.');
            break;
        default:
            responder(false, 'No se pudo subir la imagen. Intente nuevamente.', [], 500);
    }

    $rutaTemporal = (string) ($archivo['tmp_name'] ?? '');

    if ($rutaTemporal === '' || !is_uploaded_file($rutaTemporal)) {
        responder(false, 'No se pudo subir la imagen. Intente nuevamente.', [], 500);
    }

    $tamano = (int) ($archivo['size'] ?? 0);

    if ($tamano <= 0) {
        responder(false, 'La imagen está vacía o no es válida.');
    }

    if ($tamano > IMAGEN_TAMANO_MAXIMO) {
        responder(false, 'La imagen supera el tamaño máximo permitido (5 MB).');
    }

    $info = @getimagesize($rutaTemporal);

    if ($info === false) {
        responder(false, 'El archivo no es una imagen válida.');
    }

    $mime = strtolower((string) ($info['mime'] ?? ''));

    if (!isset(IMAGEN_TIPOS_PERMITIDOS[$mime])) {
        responder(false, 'Formato de imagen no permitido. Use JPG, PNG o WEBP.');
    }

    $directorio = dirname(__DIR__) . '/uploads/' . $carpeta;

    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        responder(false, 'No se pudo preparar la carpeta de imágenes.', [], 500);
    }

    if (!is_writable($directorio)) {
        responder(false, 'La carpeta de imágenes no tiene permisos de escritura.', [], 500);
    }

    $nombre = bin2hex(random_bytes(16)) . '.' . IMAGEN_TIPOS_PERMITIDOS[$mime];

    if (!move_uploaded_file($rutaTemporal, $directorio . '/' . $nombre)) {
        responder(false, 'No se pudo guardar la imagen.', [], 500);
    }

    return urlFoto($nombre, $carpeta);
}

/**
 * Borra del disco la imagen asociada a un registro.
 * Útil al reemplazar la foto de un contacto o al eliminarlo (E-06, E-07).
 *
 * @param string|null $valor   Nombre o URL guardada en la BD.
 * @param string      $carpeta 'usuarios' o 'contactos'.
 */
function eliminarImagenGuardada(?string $valor, string $carpeta): void
{
    $nombre = nombreArchivoFoto($valor);

    if ($nombre === '' || !in_array($carpeta, CARPETAS_SUBIDA, true)) {
        return;
    }

    $ruta = dirname(__DIR__) . '/uploads/' . $carpeta . '/' . $nombre;

    if (is_file($ruta)) {
        @unlink($ruta);
    }
}