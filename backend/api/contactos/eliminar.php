<?php
declare(strict_types=1);

/**
 * POST /api/contactos/eliminar.php — Elimina un contacto (T6, JSON con id).
 *
 * Entrada: JSON { "id": 1 } + header Authorization: Bearer TOKEN
 * Éxito:   REQ-09.1  { success: true, message }
 * Error:   REQ-09.2  { success: false, message } (id inválido, contacto
 *                      inexistente o ajeno, token inválido)
 *
 * Ref: REQ-08, REQ-09.1, REQ-09.2, REQ-10, REQ-12.
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requerirMetodo('POST');

try {
    $pdo = getPDO();
    // Corta con success:false si el token no llega, no existe o expiró (REQ-07).
    $usuarioId = requireAuth($pdo);

    $datos = leerCuerpoJson();
    $idCrudo = trim((string) ($datos['id'] ?? ''));

    if ($idCrudo === '' || !preg_match('/^\d+$/', $idCrudo) || (int) $idCrudo <= 0) {
        responder(false, 'Debe indicar un identificador de contacto numérico válido.');
    }

    $contactoId = (int) $idCrudo;

    // REQ-08: se busca el contacto dentro de los del usuario autenticado.
    $consulta = $pdo->prepare(
        'SELECT foto
           FROM contactos
          WHERE id = :id AND usuario_id = :usuario_id
          LIMIT 1'
    );
    $consulta->execute([
        ':id' => $contactoId,
        ':usuario_id' => $usuarioId,
    ]);
    $fila = $consulta->fetch();

    if (!$fila) {
        // Contacto inexistente y contacto ajeno responden igual (REQ-08).
        responder(false, 'El contacto no existe o no pertenece al usuario autenticado.');
    }

    $eliminar = $pdo->prepare('DELETE FROM contactos WHERE id = :id AND usuario_id = :usuario_id');
    $eliminar->execute([
        ':id' => $contactoId,
        ':usuario_id' => $usuarioId,
    ]);

    if ($eliminar->rowCount() === 0) {
        responder(false, 'El contacto no existe o no pertenece al usuario autenticado.');
    }

    // REQ-12: la imagen física se elimina junto con el registro.
    eliminarImagenGuardada($fila['foto'] ?? null, 'contactos');

    responder(true, 'Contacto eliminado correctamente.');
} catch (PDOException $error) {
    responder(false, 'No se pudo eliminar el contacto. Intente más tarde.', [], 500);
}
