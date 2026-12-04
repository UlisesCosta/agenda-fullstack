<?php
declare(strict_types=1);

/**
 * POST /api/contactos/crear.php — Crea un contacto (T4, multipart/form-data).
 *
 * Entrada (multipart):
 *   obligatorios: nombre, telefono, foto
 *   opcionales:   apellido, email, direccion, notas
 * Éxito:   REQ-09.1  { success: true, message }
 * Error:   REQ-09.2  { success: false, message } (campos faltantes, foto inválida,
 *                      token inválido)
 *
 * Ref: REQ-08, REQ-09.1, REQ-09.2, REQ-10, REQ-11, REQ-12, REQ-13.
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requerirMetodo('POST');

/** La imagen subida se borra del disco si la inserción falla. */
$fotoSubida = null;

try {
    $pdo = getPDO();
    // Corta con success:false si el token no llega, no existe o expiró (REQ-07).
    $usuarioId = requireAuth($pdo);

    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $apellido = trim((string) ($_POST['apellido'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $direccion = trim((string) ($_POST['direccion'] ?? ''));
    $notas = trim((string) ($_POST['notas'] ?? ''));

    // REQ-11: nombre, telefono y foto son obligatorios al crear.
    if ($nombre === '' || $telefono === '') {
        responder(false, 'Debe indicar el nombre y el teléfono del contacto.');
    }

    if (!archivoRecibido('foto')) {
        responder(false, 'Debe seleccionar una foto para el contacto.');
    }

    // REQ-12: subirImagen() valida formato (JPG, PNG, WEBP) y tamaño, guarda el
    // archivo en /api/uploads/contactos/ y devuelve su URL pública completa.
    $fotoSubida = subirImagen((array) $_FILES['foto'], 'contactos');

    $insertar = $pdo->prepare(
        'INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (:usuario_id, :nombre, :apellido, :telefono, :email, :direccion, :notas, :foto)'
    );
    $insertar->execute([
        ':usuario_id' => $usuarioId,
        ':nombre' => $nombre,
        ':apellido' => $apellido === '' ? null : $apellido,
        ':telefono' => $telefono,
        ':email' => $email === '' ? null : $email,
        ':direccion' => $direccion === '' ? null : $direccion,
        ':notas' => $notas === '' ? null : $notas,
        ':foto' => $fotoSubida,
    ]);

    responder(true, 'Contacto creado correctamente.');
} catch (PDOException $error) {
    // No se deja la imagen huérfana en el disco si la BD rechazó el registro.
    if ($fotoSubida !== null) {
        eliminarImagenGuardada($fotoSubida, 'contactos');
    }

    responder(false, 'No se pudo crear el contacto. Intente más tarde.', [], 500);
}
