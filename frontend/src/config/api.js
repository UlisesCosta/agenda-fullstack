import { getApiUrl } from '@/config/api'
import { useAuthStore } from '@/stores/auth'

/**
 * Envoltorio único de las peticiones HTTP al API .
 *
 * @param {string} ruta Ruta del endpoint empezando con "/", por ejemplo '/auth/login.php'.
 * @param {object} [opciones]
 * @param {'GET'|'POST'} [opciones.metodo='GET']  Solo GET y POST (REQ-10).
 * @param {FormData|object|null} [opciones.cuerpo=null] Objeto JSON o FormData.
 * @param {boolean} [opciones.protegida=true] Si es false no envía el token (login, registro).
 * @param {object} [opciones.cabeceras={}] Cabeceras adicionales.
 * @returns {Promise<object>} El JSON del API (siempre con `success: true`).
 * @throws {ApiError}
 */
export async function apiFetch(ruta, opciones = {}) {
    const {
        metodo = 'GET',
        cuerpo = null,
        protegida = true,
        cabeceras = {},
        ...resto
    } = opciones

    let baseUrl

    try {
        baseUrl = await getApiUrl()
    } catch (error) {
        throw new ApiError(error.message)
    }

    const auth = useAuthStore()
    const headers = { Accept: 'application/json', ...cabeceras }

    if (protegida) {
        if (!auth.token) {
        throw new ApiError('Tu sesión no está iniciada. Inicia sesión nuevamente.', { codigo: 401 })
        }

        headers.Authorization = `Bearer ${auth.token}`
    }

    const configuracion = { method: metodo, headers, ...resto }

    if (cuerpo instanceof FormData) {
        // NUNCA fijar Content-Type con FormData (G-08).
        configuracion.body = cuerpo
    } else if (cuerpo !== null && cuerpo !== undefined) {
        headers['Content-Type'] = 'application/json'
        configuracion.body = JSON.stringify(cuerpo)
    }

    let respuesta

    try {
        respuesta = await fetch(`${baseUrl}${ruta}`, configuracion)
    } catch {
        throw new ApiError('No se pudo conectar con el servidor. Revisa tu conexión e intenta de nuevo.')
    }

    let datos = null

    try {
        datos = await respuesta.json()
    } catch {
        datos = null
    }

    // Token inválido o expirado: se cierra la sesión local (REQ-07).
    if (respuesta.status === 401) {
        auth.limpiarSesion()
        throw new ApiError(datos?.message || 'La sesión expiró. Inicia sesión nuevamente.', {
        codigo: 401,
        datos,
        })
    }

    if (datos === null || typeof datos.success !== 'boolean') {
        throw new ApiError(datos?.message || `Respuesta no válida del servidor (HTTP ${respuesta.status}).`, {
            codigo: respuesta.status,
            datos,
        })
    }

    if (!datos.success) {
        throw new ApiError(datos.message || 'La operación no se pudo completar.', {
        codigo: respuesta.status,
        datos,
        })
    }

    return datos
}

/**
 * Error de una petición al API, con el mensaje que el back-end devolvió.
 */
export class ApiError extends Error {
    constructor(mensaje, { codigo = 0, datos = null } = {}) {
        super(mensaje)
        this.name = 'ApiError'
        this.codigo = codigo
        this.datos = datos
    }
}
