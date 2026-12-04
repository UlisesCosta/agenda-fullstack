<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . './../config/database.php';

requerirMetodo('POST');

$nombreUsuario = trim((string) ($_POST['nombre_de_usuario'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($nombreUsuario === '' || $password === '') {
    responder(false, 'Debe indicar el nombre de usuario y la contraseña.');
}

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $nombreUsuario)) {
    responder(false, 'El nombre de usuario debe tener entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.');
}

if (strlen($password) < 6) {
    responder(false, 'La contraseña debe tener al menos 6 caracteres.');
}

if (strlen($password) > 255) {
    responder(false, 'La contraseña es demasiado larga.');
}

try {
    $pdo = getPDO();

    $existente = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = :nombre_de_usuario LIMIT 1');
    $existente->execute([':nombre_de_usuario' => $nombreUsuario]);

    if ($existente->fetch()) {
        responder(false, 'El nombre de usuario ya está registrado.');
    }

    // La foto es opcional; subirImagen() valida formato y tamaño 
    $foto = archivoRecibido('foto') ? subirImagen((array) $_FILES['foto'], 'usuarios') : null;

    $insertar = $pdo->prepare(
        'INSERT INTO usuarios (nombre_de_usuario, password, foto)
         VALUES (:nombre_de_usuario, :password, :foto)'
    );
    $insertar->execute([
        ':nombre_de_usuario' => $nombreUsuario,
        ':password' => password_hash($password, PASSWORD_DEFAULT),
        ':foto' => $foto,
    ]);

    responder(true, 'Usuario registrado correctamente.');
} catch (PDOException $error) {
    // 23000 = violación de restricción (por ejemplo nombre_de_usuario duplicado).
    if ((string) $error->getCode() === '23000') {
        responder(false, 'El nombre de usuario ya está registrado.');
    }

    responder(false, 'No se pudo completar el registro. Intente más tarde.', [], 500);
}
