import { useAuthStore } from '@/stores/auth'

/**
 * Caché de la URL del API durante la vida de la página.
 *
 * @type {string|null}
 */
let urlApiCache = null

/**
 * URL base del API, leída en tiempo de ejecución desde `./config.json` (REQ-04).
 *
 * Se usa ruta relativa —no absoluta— para que funcione tanto en local como bajo
 * el subdirectorio de GitHub Pages, y se memoriza para no pedir el archivo en
 * cada petición.
 *
 * @returns {Promise<string>} URL base del API, sin barra final.
 */
export async function getApiUrl() {
    if (urlApiCache !== null) {
        return urlApiCache
    }

    let respuesta

    try {
        respuesta = await fetch('./config.json', { cache: 'no-store' })
    } catch {
        throw new Error('No se pudo leer ./config.json.')
    }

    if (!respuesta.ok) {
        throw new Error(`No se pudo leer ./config.json (HTTP ${respuesta.status}).`)
    }

    let configuracion

    try {
        configuracion = await respuesta.json()
    } catch {
        throw new Error('./config.json no contiene un JSON válido.')
    }

    const url = typeof configuracion?.API_URL === 'string' ? configuracion.API_URL.trim() : ''

    if (url === '') {
        throw new Error('./config.json no define API_URL.')
    }

    urlApiCache = url.replace(/\/+$/, '')

    return urlApiCache
}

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
