<?php


require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requerirMetodo('GET');

try {
    $pdo = getPDO();
    // Corta con success:false si el token no llega, no existe o expiró 
    $usuario = usuarioAutenticado($pdo);

    responder(true, 'Perfil obtenido correctamente.', [
        'data' => [
            'id' => (int) $usuario['id'],
            'nombre_de_usuario' => (string) $usuario['nombre_de_usuario'],
            'foto' => urlFoto($usuario['foto'], 'usuarios'),
        ],
    ]);
} catch (PDOException $error) {
    responder(false, 'No se pudo obtener el perfil. Intente más tarde.', [], 500);
}
