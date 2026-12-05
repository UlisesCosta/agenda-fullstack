<?php


/**
 * Validación del token propietario 
 *

 * Uso recomendado en todo endpoint protegido (Ernesto):
 *
 *   require_once __DIR__ . '/../config/auth.php';
 *   $usuarioId = requireAuth(getPDO());
 *
 * `requireAuth()` corta la ejecución con `success: false` cuando el token no
 * llega, no existe en la BD o está expirado. Si necesitas más datos del usuario,
 * usa `usuarioAutenticado()`, que devuelve la fila completa.
 */


require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/database.php';

function tokenDesdeCabecera(): ?string
{
    $cabecera = null;

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $nombre => $valor) {
            if (strcasecmp((string) $nombre, 'Authorization') === 0) {
                $cabecera = (string) $valor;
                break;
            }
        }
    }

    if ($cabecera === null && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $nombre => $valor) {
            if (strcasecmp((string) $nombre, 'Authorization') === 0) {
                $cabecera = (string) $valor;
                break;
            }
        }
    }

    if ($cabecera === null) {
        $cabecera = (string) ($_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '');
    }

    if (!preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $cabecera, $coincidencias)) {
        return null;
    }

    return $coincidencias[1];
}

/**
 * Devuelve la fila del usuario autenticado o responde `success: false` y termina.
 *
 * @return array{id:int, nombre_de_usuario:string, foto:?string, token_expiracion:?string}
 */
function usuarioAutenticado(PDO $pdo): array
{
    $token = tokenDesdeCabecera();

    if ($token === null) {
        http_response_code(401);
        $cuerpo = ['success' => false, 
            'message' => 'Token de autenticación no proporcionado.' 
            ];
        echo json_encode($cuerpo);
        exit;
    }

    $consulta = $pdo->prepare(
        'SELECT id, nombre_de_usuario, foto, token_expiracion
            FROM usuarios
            WHERE token = :token
            LIMIT 1'
    );
    $consulta->execute([':token' => $token]);
    $usuario = $consulta->fetch();

    if (!$usuario) {
        http_response_code(401);
        $cuerpo = ['success' => false, 
            'message' => 'Token inválido o sesión finalizada.' 
            ];
        echo json_encode($cuerpo);
        exit;
    }

    $expiracion = (string) ($usuario['token_expiracion'] ?? '');

    if ($expiracion === '' || strtotime($expiracion) <= time()) {
        http_response_code(401);
        $cuerpo = ['success' => false, 
            'message' => 'La sesión expiró. Inicie sesión nuevamente' 
            ];
        echo json_encode($cuerpo);
        exit;
    }

    return $usuario;
}


function requireAuth(PDO $pdo): int
{
    $usuario = usuarioAutenticado($pdo);

    return (int) $usuario['id'];
}
