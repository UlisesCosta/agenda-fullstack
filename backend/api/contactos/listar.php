<?php
declare(strict_types=1);

/**
 * GET /api/contactos/listar.php — Lista los contactos del usuario autenticado (T2).
 *
 * Entrada: header Authorization: Bearer TOKEN (sin parámetros).
 * Éxito:   REQ-09.5  { success: true, message, data: [ { id, nombre, apellido,
 *                      telefono, email, direccion, notas, foto } ] }
 * Error:   REQ-09.2  { success: false, message } (token ausente, inválido o expirado)
 *
 * Ref: REQ-08 (aislamiento por usuario), REQ-09, REQ-09.5, REQ-10, REQ-12.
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

    // REQ-08: la consulta se filtra SIEMPRE por el usuario del token.
    $consulta = $pdo->prepare(
        'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
           FROM contactos
          WHERE usuario_id = :usuario_id
          ORDER BY nombre ASC, apellido ASC, id ASC'
    );
    $consulta->execute([':usuario_id' => $usuarioId]);

    $contactos = [];

    foreach ($consulta->fetchAll() as $fila) {
        $contactos[] = [
            'id' => (int) $fila['id'],
            'nombre' => (string) ($fila['nombre'] ?? ''),
            'apellido' => (string) ($fila['apellido'] ?? ''),
            'telefono' => (string) ($fila['telefono'] ?? ''),
            'email' => (string) ($fila['email'] ?? ''),
            'direccion' => (string) ($fila['direccion'] ?? ''),
            'notas' => (string) ($fila['notas'] ?? ''),
            // REQ-09 / REQ-12: URL pública completa, o "" si no hay imagen.
            'foto' => urlFoto($fila['foto'] ?? null, 'contactos'),
        ];
    }

    responder(true, 'Contactos obtenidos correctamente.', ['data' => $contactos]);
} catch (PDOException $error) {
    // Nunca se expone el error de la base de datos (REQ-09.2).
    responder(false, 'No se pudieron obtener los contactos. Intente más tarde.', [], 500);
}
