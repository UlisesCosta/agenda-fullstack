import { apiFetch } from '@/config/api'

/**
 * Construye el FormData que esperan crear.php y actualizar.php.
 *
 * El API lee los campos `id`, `nombre`, `apellido`, `telefono`, `email`,
 * `direccion`, `notas` y `foto` desde `$_POST`/`$_FILES`, así que se envían con
 * esos nombres exactos. La foto solo se adjunta si hay una nueva (REQ-11).
 *
 * @param {{nombre: string, apellido?: string, telefono: string, email?: string, direccion?: string, notas?: string, foto?: File|null}} datos
 * @param {number|string|null} [id=null] Identificador, solo al actualizar.
 * @returns {FormData}
 */
function construirFormulario(datos, id = null) {
  const formulario = new FormData()

  if (id !== null) {
    formulario.append('id', String(id))
  }

  formulario.append('nombre', String(datos.nombre ?? ''))
  formulario.append('apellido', String(datos.apellido ?? ''))
  formulario.append('telefono', String(datos.telefono ?? ''))
  formulario.append('email', String(datos.email ?? ''))
  formulario.append('direccion', String(datos.direccion ?? ''))
  formulario.append('notas', String(datos.notas ?? ''))

  if (datos.foto) {
    formulario.append('foto', datos.foto)
  }

  return formulario
}

/**
 * GET /api/contactos/listar.php — contactos del usuario autenticado.
 * @returns {Promise<{success: boolean, message: string, data: Array<object>}>}
 */
export function listarContactos() {
  return apiFetch('/contactos/listar.php')
}

/**
 * GET /api/contactos/detalle.php?id=X — detalle de un contacto propio.
 * @param {number|string} id
 * @returns {Promise<{success: boolean, message: string, data: object}>}
 */
export function obtenerContacto(id) {
  return apiFetch(`/contactos/detalle.php?id=${encodeURIComponent(id)}`)
}

/**
 * POST /api/contactos/crear.php (multipart/form-data) — la foto es obligatoria.
 * @param {{nombre: string, apellido?: string, telefono: string, email?: string, direccion?: string, notas?: string, foto: File}} datos
 */
export function crearContacto(datos) {
  return apiFetch('/contactos/crear.php', {
    metodo: 'POST',
    cuerpo: construirFormulario(datos),
  })
}

/**
 * POST /api/contactos/actualizar.php (multipart/form-data) — la foto es
 * opcional; si no se envía se conserva la actual.
 * @param {number|string} id
 * @param {{nombre: string, apellido?: string, telefono: string, email?: string, direccion?: string, notas?: string, foto?: File|null}} datos
 */
export function actualizarContacto(id, datos) {
  return apiFetch('/contactos/actualizar.php', {
    metodo: 'POST',
    cuerpo: construirFormulario(datos, id),
  })
}

/**
 * POST /api/contactos/eliminar.php (JSON con el id).
 * @param {number|string} id
 */
export function eliminarContacto(id) {
  return apiFetch('/contactos/eliminar.php', {
    metodo: 'POST',
    cuerpo: { id },
  })
}
