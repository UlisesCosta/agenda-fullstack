<?php
declare(strict_types=1);



require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

requerirMetodo('POST');

$datos = leerCuerpoJson();
$nombreUsuario = trim((string) ($datos['nombre_de_usuario'] ?? ''));
$password = (string) ($datos['password'] ?? '');

if ($nombreUsuario === '' || $password === '') {
    responder(false, 'Debe indicar el nombre de usuario y la contraseña.');
}

try {
    $pdo = getPDO();

    $consulta = $pdo->prepare(
        'SELECT id, nombre_de_usuario, password, foto
            FROM usuarios
            WHERE nombre_de_usuario = :nombre_de_usuario
            LIMIT 1'
    );
    $consulta->execute([':nombre_de_usuario' => $nombreUsuario]);
    $usuario = $consulta->fetch();

    // Mismo mensaje para usuario inexistente y contraseña incorrecta (REQ-09.4).
    if (!$usuario || !password_verify($password, (string) $usuario['password'])) {
        responder(false, 'Usuario o clave incorrectos.');
    }

    // Token propietario: 32 bytes aleatorios en hexadecimal (REQ-07).
    $token = bin2hex(random_bytes(32));
    $expiracion = date('Y-m-d H:i:s', time() + (TOKEN_DURACION_HORAS * 3600));

    $actualizar = $pdo->prepare(
        'UPDATE usuarios
            SET token = :token, token_expiracion = :token_expiracion
            WHERE id = :id'
    );
    $actualizar->execute([
        ':token' => $token,
        ':token_expiracion' => $expiracion,
        ':id' => (int) $usuario['id'],
    ]);

    responder(true, 'Inicio de sesión exitoso', [
        'token' => $token,
        'usuario' => [
            'id' => (int) $usuario['id'],
            'nombre_de_usuario' => (string) $usuario['nombre_de_usuario'],
            'foto' => urlFoto($usuario['foto'], 'usuarios'),
        ],
    ]);
} catch (PDOException $error) {
    responder(false, 'No se pudo iniciar sesión. Intente más tarde.', [], 500);
}
