import { apiFetch } from '@/services/api'


/**
 * POST /api/auth/login.php
 * @param {{nombreDeUsuario: string, password: string}} credenciales
 * @returns {Promise<{token: string, usuario: {id: number, nombre_de_usuario: string, foto: string}}>}
 */
export function iniciarSesion({ nombreDeUsuario, password }) {
  return apiFetch('/auth/login.php', {
        metodo: 'POST',
        protegida: false,
        cuerpo: {
            nombre_de_usuario: nombreDeUsuario,
            password,
        },
    })
}

/**
 * POST /api/auth/registrar.php (multipart/form-data)
 * @param {{nombreDeUsuario: string, password: string, foto?: File|null}} datos
 */
export function registrarUsuario({ nombreDeUsuario, password, foto = null }) {
  const formulario = new FormData()
    formulario.append('nombre_de_usuario', nombreDeUsuario)
    formulario.append('password', password)

    if (foto) {
        formulario.append('foto', foto)
    }

    return apiFetch('/auth/registrar.php', {
        metodo: 'POST',
        protegida: false,
        cuerpo: formulario,
    })
}

/**
 * GET /api/auth/perfil.php — requiere token.
 */
export function obtenerPerfil() {
  return apiFetch('/auth/perfil.php')
}

/**
 * POST /api/auth/logout.php — invalida el token en la base de datos.
 */
export function cerrarSesion() {
  return apiFetch('/auth/logout.php', { metodo: 'POST' })
}
