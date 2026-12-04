<?php
declare(strict_types=1);

/**
 * POST /api/contactos/actualizar.php — Actualiza un contacto (T5, multipart/form-data).
 *
 * Entrada (multipart):
 *   obligatorios: id, nombre, telefono
 *   opcionales:   foto (si no llega se conserva la actual), apellido, email,
 *                 direccion, notas
 * Éxito:   REQ-09.1  { success: true, message }
 * Error:   REQ-09.2  { success: false, message } (id inválido, campos faltantes,
 *                      contacto inexistente o ajeno, foto inválida, token inválido)
 *
 * Ref: REQ-08, REQ-09.1, REQ-09.2, REQ-10, REQ-11, REQ-12, REQ-13.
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
    $usuarioId = requireAuth($pdo);

    $idCrudo = trim((string) ($_POST['id'] ?? ''));
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $apellido = trim((string) ($_POST['apellido'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $direccion = trim((string) ($_POST['direccion'] ?? ''));
    $notas = trim((string) ($_POST['notas'] ?? ''));

    if ($idCrudo === '' || !preg_match('/^\d+$/', $idCrudo) || (int) $idCrudo <= 0) {
        responder(false, 'Debe indicar un identificador de contacto numérico válido.');
    }

    // REQ-11: nombre y telefono siguen siendo obligatorios al editar.
    if ($nombre === '' || $telefono === '') {
        responder(false, 'Debe indicar el nombre y el teléfono del contacto.');
    }

    // Límites tomados del esquema (REQ-13) para no romper el UPDATE.
    if (mb_strlen($nombre) > 100) {
        responder(false, 'El nombre no puede superar los 100 caracteres.');
    }

    if (mb_strlen($apellido) > 100) {
        responder(false, 'El apellido no puede superar los 100 caracteres.');
    }

    if (mb_strlen($telefono) > 20) {
        responder(false, 'El teléfono no puede superar los 20 caracteres.');
    }

    if (mb_strlen($email) > 120) {
        responder(false, 'El email no puede superar los 120 caracteres.');
    }

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        responder(false, 'El email indicado no es válido.');
    }

    if (mb_strlen($direccion) > 255) {
        responder(false, 'La dirección no puede superar los 255 caracteres.');
    }

    if (strlen($notas) > 65535) {
        responder(false, 'Las notas son demasiado largas.');
    }

    // REQ-08: solo se puede editar un contacto propio; uno ajeno responde igual
    // que uno inexistente.
    $consulta = $pdo->prepare(
        'SELECT foto
           FROM contactos
          WHERE id = :id AND usuario_id = :usuario_id
          LIMIT 1'
    );
    $consulta->execute([
        ':id' => (int) $idCrudo,
        ':usuario_id' => $usuarioId,
    ]);
    $actual = $consulta->fetch();

    if (!$actual) {
        responder(false, 'El contacto no existe o no pertenece al usuario autenticado.');
    }

    $fotoAnterior = $actual['foto'] ?? null;

    // REQ-11: la foto es opcional al editar; si no llega se conserva la actual.
    $fotoGuardada = $fotoAnterior;

    if (archivoRecibido('foto')) {
        // REQ-12: valida formato y tamaño, guarda y devuelve la URL pública.
        $fotoSubida = subirImagen((array) $_FILES['foto'], 'contactos');
        $fotoGuardada = $fotoSubida;
    }

    $actualizar = $pdo->prepare(
        'UPDATE contactos
            SET nombre = :nombre,
                apellido = :apellido,
                telefono = :telefono,
                email = :email,
                direccion = :direccion,
                notas = :notas,
                foto = :foto
          WHERE id = :id AND usuario_id = :usuario_id'
    );
    $actualizar->execute([
        ':nombre' => $nombre,
        ':apellido' => $apellido === '' ? null : $apellido,
        ':telefono' => $telefono,
        ':email' => $email === '' ? null : $email,
        ':direccion' => $direccion === '' ? null : $direccion,
        ':notas' => $notas === '' ? null : $notas,
        ':foto' => $fotoGuardada,
        ':id' => (int) $idCrudo,
        ':usuario_id' => $usuarioId,
    ]);

    // La imagen sustituida se borra del disco una vez confirmado el UPDATE.
    if ($fotoSubida !== null) {
        eliminarImagenGuardada($fotoAnterior, 'contactos');
    }

    responder(true, 'Contacto actualizado correctamente.');
} catch (PDOException $error) {
    // No se deja la imagen nueva huérfana en el disco si la BD rechazó el cambio.
    if ($fotoSubida !== null) {
        eliminarImagenGuardada($fotoSubida, 'contactos');
    }

    responder(false, 'No se pudo actualizar el contacto. Intente más tarde.', [], 500);
}
