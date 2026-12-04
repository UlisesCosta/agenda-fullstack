<?php
declare(strict_types=1);


require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requerirMetodo('POST');

try {
    $pdo = getPDO();
    $usuario = usuarioAutenticado($pdo);

    $borrar = $pdo->prepare(
        'UPDATE usuarios
            SET token = NULL, token_expiracion = NULL
          WHERE id = :id'
    );
    $borrar->execute([':id' => (int) $usuario['id']]);

    responder(true, 'Sesión cerrada correctamente.');
} catch (PDOException $error) {
    responder(false, 'No se pudo cerrar la sesión. Intente más tarde.', [], 500);
}
