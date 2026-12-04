import { computed, ref } from 'vue'
import { defineStore } from 'pinia'


const CLAVE_TOKEN = 'agenda_token'
const CLAVE_USUARIO = 'agenda_usuario'

function leerAlmacenamiento(clave) {
    try {
        return window.localStorage.getItem(clave)
    } catch {
        return null
    }
}

function escribirAlmacenamiento(clave, valor) {
    try {
        if (valor === null) {
        window.localStorage.removeItem(clave)
        } else {
        window.localStorage.setItem(clave, valor)
        }
    } catch {

    }
}

function leerUsuarioGuardado() {
    const crudo = leerAlmacenamiento(CLAVE_USUARIO)

    if (!crudo) {
        return null
    }

    try {
        const usuario = JSON.parse(crudo)
        return usuario && typeof usuario === 'object' ? usuario : null
    } catch {
        return null
    }
}

export const useAuthStore = defineStore('auth', () => {
    const token = ref(leerAlmacenamiento(CLAVE_TOKEN) ?? '')
    const usuario = ref(leerUsuarioGuardado())

    const autenticado = computed(() => token.value !== '')
    const nombreUsuario = computed(() => usuario.value?.nombre_de_usuario ?? '')
    const fotoUsuario = computed(() => usuario.value?.foto ?? '')

    /**
     * Guarda token y usuario (login) en memoria y en localStorage.
     */
    function guardarSesion(nuevoToken, nuevoUsuario) {
        token.value = typeof nuevoToken === 'string' ? nuevoToken : ''
        usuario.value = nuevoUsuario && typeof nuevoUsuario === 'object' ? nuevoUsuario : null

        escribirAlmacenamiento(CLAVE_TOKEN, token.value === '' ? null : token.value)
        escribirAlmacenamiento(CLAVE_USUARIO, usuario.value ? JSON.stringify(usuario.value) : null)
    }

    /**
     * Fusiona datos nuevos sobre el usuario actual (por ejemplo tras editar el perfil).
     */
    function actualizarUsuario(datos) {
        usuario.value = { ...(usuario.value ?? {}), ...(datos ?? {}) }
        escribirAlmacenamiento(CLAVE_USUARIO, usuario.value ? JSON.stringify(usuario.value) : null)
    }

    /**
     * Borra la sesion de memoria y de localStorage (logout o token expirado).
     */
    function limpiarSesion() {
        token.value = ''
        usuario.value = null
        escribirAlmacenamiento(CLAVE_TOKEN, null)
        escribirAlmacenamiento(CLAVE_USUARIO, null)
    }

    return {
        token,
        usuario,
        autenticado,
        nombreUsuario,
        fotoUsuario,
        guardarSesion,
        actualizarUsuario,
        limpiarSesion,
    }
})
