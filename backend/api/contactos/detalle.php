<?php
declare(strict_types=1);

/**
 * GET /api/contactos/detalle.php?id=X — Detalle de un contacto del usuario (T3).
 *
 * Entrada: query `id` + header Authorization: Bearer TOKEN
 * Éxito:   REQ-09.6  { success: true, message, data: { id, nombre, apellido,
 *                      telefono, email, direccion, notas, foto } }
 * Error:   REQ-09.2  { success: false, message } (id inválido, contacto
 *                      inexistente o de otro usuario, token inválido)
 *
 * Ref: REQ-08, REQ-09, REQ-09.6, REQ-10, REQ-12.
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requerirMetodo('GET');

try {
    $pdo = getPDO();
    // Corta con success:false si el token no llega, no existe o expiró (REQ-07).
    $usuarioId = requireAuth($pdo);

    $idCrudo = trim((string) ($_GET['id'] ?? ''));

    if ($idCrudo === '' || !preg_match('/^\d+$/', $idCrudo) || (int) $idCrudo <= 0) {
        responder(false, 'Debe indicar un identificador de contacto numérico válido.');
    }

    // REQ-08: el filtro por usuario_id forma parte propia de la consulta.
    $consulta = $pdo->prepare(
        'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
           FROM contactos
          WHERE id = :id AND usuario_id = :usuario_id
          LIMIT 1'
    );
    $consulta->execute([
        ':id' => (int) $idCrudo,
        ':usuario_id' => $usuarioId,
    ]);
    $fila = $consulta->fetch();

    if (!$fila) {
        // Mismo mensaje para contacto inexistente y para contacto ajeno: no se
        // revela si el registro existe (REQ-08).
        responder(false, 'El contacto no existe o no pertenece al usuario autenticado.');
    }

    responder(true, 'Contacto obtenido correctamente.', [
        'data' => [
            'id' => (int) $fila['id'],
            'nombre' => (string) ($fila['nombre'] ?? ''),
            'apellido' => (string) ($fila['apellido'] ?? ''),
            'telefono' => (string) ($fila['telefono'] ?? ''),
            'email' => (string) ($fila['email'] ?? ''),
            'direccion' => (string) ($fila['direccion'] ?? ''),
            'notas' => (string) ($fila['notas'] ?? ''),
            // REQ-09 / REQ-12: URL pública completa, o "" si no hay imagen.
            'foto' => urlFoto($fila['foto'] ?? null, 'contactos'),
        ],
    ]);
} catch (PDOException $error) {
    responder(false, 'No se pudo obtener el contacto. Intente más tarde.', [], 500);
}
