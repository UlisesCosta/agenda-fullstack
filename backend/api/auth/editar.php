<?php
declare(strict_types=1);

/**
 * POST /api/auth/editar.php — Actualiza el usuario autenticado (T7, multipart/form-data).
 *
 * Entrada (multipart):
 *   obligatorio: nombre_de_usuario
 *   opcionales:  password (si no llega se conserva el hash actual), foto
 *                (si no llega se conserva la actual; se guarda en
 *                /api/uploads/usuarios/)
 * Éxito:   REQ-09.1 + REQ-09.6  { success: true, message,
 *                                  data: { id, nombre_de_usuario, foto } }
 * Error:   REQ-09.2  { success: false, message } (nombre repetido, datos
 *                      inválidos, foto inválida, token inválido)
 *
 * Ref: REQ-07, REQ-09.1, REQ-09.2, REQ-09.6, REQ-10, REQ-12, REQ-13.
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requerirMetodo('POST');

/** Imagen nueva subida en esta petición, para poder limpiarla si algo falla. */
$fotoSubida = null;

try {
    $pdo = getPDO();
    // Corta con success:false si el token no llega, no existe o expiró (REQ-07).
    $usuario = usuarioAutenticado($pdo);
    $usuarioId = (int) $usuario['id'];

    $nombreUsuario = trim((string) ($_POST['nombre_de_usuario'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($nombreUsuario === '') {
        responder(false, 'Debe indicar el nombre de usuario.');
    }

    // Mismas reglas que registrar.php para que el dato sea coherente.
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $nombreUsuario)) {
        responder(false, 'El nombre de usuario debe tener entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.');
    }

    // La contraseña es opcional: vacía significa "no cambiarla" (REQ-10).
    if ($password !== '') {
        if (strlen($password) < 6) {
            responder(false, 'La contraseña debe tener al menos 6 caracteres.');
        }

        if (strlen($password) > 255) {
            responder(false, 'La contraseña es demasiado larga.');
        }
    }

    // REQ-07 / REQ-13: el nombre de usuario es único; solo molesta si lo usa
    // OTRO usuario distinto del autenticado.
    $repetido = $pdo->prepare(
        'SELECT id
           FROM usuarios
          WHERE nombre_de_usuario = :nombre_de_usuario AND id <> :id
          LIMIT 1'
    );
    $repetido->execute([
        ':nombre_de_usuario' => $nombreUsuario,
        ':id' => $usuarioId,
    ]);

    if ($repetido->fetch()) {
        responder(false, 'El nombre de usuario ya está registrado.');
    }

    // REQ-12: la foto es opcional; subirImagen() valida formato y tamaño.
    $fotoAnterior = $usuario['foto'] ?? null;
    $fotoGuardada = $fotoAnterior;

    if (archivoRecibido('foto')) {
        $fotoSubida = subirImagen((array) $_FILES['foto'], 'usuarios');
        $fotoGuardada = $fotoSubida;
    }

    // Solo se actualizan las columnas que cambian.
    $campos = ['nombre_de_usuario = :nombre_de_usuario'];
    $parametros = [
        ':nombre_de_usuario' => $nombreUsuario,
        ':id' => $usuarioId,
    ];

    if ($password !== '') {
        $campos[] = 'password = :password';
        $parametros[':password'] = password_hash($password, PASSWORD_DEFAULT);
    }

    if ($fotoSubida !== null) {
        $campos[] = 'foto = :foto';
        $parametros[':foto'] = $fotoSubida;
    }

    $actualizar = $pdo->prepare(
        'UPDATE usuarios SET ' . implode(', ', $campos) . ' WHERE id = :id'
    );
    $actualizar->execute($parametros);

    // La imagen sustituida se borra del disco una vez confirmado el UPDATE.
    if ($fotoSubida !== null) {
        eliminarImagenGuardada($fotoAnterior, 'usuarios');
    }

    responder(true, 'Datos de usuario actualizados correctamente.', [
        'data' => [
            'id' => $usuarioId,
            'nombre_de_usuario' => $nombreUsuario,
            'foto' => urlFoto($fotoGuardada, 'usuarios'),
        ],
    ]);
} catch (PDOException $error) {
    // No se deja la imagen nueva huérfana en el disco si la BD rechazó el cambio.
    if ($fotoSubida !== null) {
        eliminarImagenGuardada($fotoSubida, 'usuarios');
    }

    // 23000 = violación de restricción (nombre de usuario duplicado).
    if ((string) $error->getCode() === '23000') {
        responder(false, 'El nombre de usuario ya está registrado.');
    }

    responder(false, 'No se pudieron actualizar los datos. Intente más tarde.', [], 500);
}
