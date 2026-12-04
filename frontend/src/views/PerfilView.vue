<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'

import AppAlert from '@/components/AppAlert.vue'
import FotoAvatar from '@/components/FotoAvatar.vue'
import { apiFetch } from '@/services/api'
import { cerrarSesion, obtenerPerfil } from '@/services/auth'
import { useAuthStore } from '@/stores/auth'
import {
  validarConfirmacion,
  validarImagen,
  validarNombreUsuario,
  validarPassword,
} from '@/utils/validators'

/**
 * Vista Perfil de usuario — T12 (REQ-07, REQ-09.6, REQ-12, REQ-14).
 *
 * Lee GET /api/auth/perfil.php, edita con POST /api/auth/editar.php
 * (multipart: nombre_de_usuario, password opcional y foto opcional), actualiza
 * el store de Pinia y ofrece cerrar sesión.
 */

const auth = useAuthStore()
const router = useRouter()

const perfil = ref(auth.usuario ? { ...auth.usuario } : null)
const cargando = ref(true)
const fallo = ref(false)

const formulario = reactive({
  nombre_de_usuario: auth.usuario?.nombre_de_usuario ?? '',
  password: '',
  confirmacion: '',
})

const errores = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmacion: '',
  foto: '',
})

const foto = ref(null)
const vistaPrevia = ref('')
const campoArchivo = ref(null)

const alerta = reactive({ tipo: 'info', mensaje: '' })
const guardando = ref(false)
const cerrandoSesion = ref(false)

// Vista previa: la foto elegida o la que ya tiene la cuenta.
const fotoVisible = computed(() => vistaPrevia.value || (perfil.value?.foto ?? ''))

function liberarVistaPrevia() {
  if (vistaPrevia.value !== '') {
    URL.revokeObjectURL(vistaPrevia.value)
    vistaPrevia.value = ''
  }
}

async function cargar() {
  cargando.value = true
  fallo.value = false

  try {
    const respuesta = await obtenerPerfil()
    perfil.value = respuesta.data ?? null

    if (perfil.value?.nombre_de_usuario) {
      formulario.nombre_de_usuario = perfil.value.nombre_de_usuario
    }
  } catch (error) {
    fallo.value = true
    alerta.tipo = 'error'
    alerta.mensaje = error.message
  } finally {
    cargando.value = false
  }
}

function alSeleccionarFoto(evento) {
  const archivo = evento.target.files?.[0] ?? null
  liberarVistaPrevia()
  errores.foto = validarImagen(archivo, false) ?? ''

  if (errores.foto !== '' || !archivo) {
    foto.value = null

    if (campoArchivo.value) {
      campoArchivo.value.value = ''
    }

    return
  }

  foto.value = archivo
  vistaPrevia.value = URL.createObjectURL(archivo)
}

function quitarFoto() {
  liberarVistaPrevia()
  foto.value = null
  errores.foto = ''

  if (campoArchivo.value) {
    campoArchivo.value.value = ''
  }
}

function validarFormulario() {
  errores.nombre_de_usuario = validarNombreUsuario(formulario.nombre_de_usuario) ?? ''
  // La contraseña es opcional: solo se valida si se escribió algo.
  errores.password =
    formulario.password === '' ? '' : (validarPassword(formulario.password) ?? '')
  errores.confirmacion =
    formulario.password === ''
      ? ''
      : (validarConfirmacion(formulario.confirmacion, formulario.password) ?? '')
  errores.foto = validarImagen(foto.value, false) ?? ''

  return Object.values(errores).every((mensaje) => mensaje === '')
}

async function guardar() {
  if (guardando.value || cargando.value) {
    return
  }

  alerta.mensaje = ''

  if (!validarFormulario()) {
    alerta.tipo = 'error'
    alerta.mensaje = 'Revisa los campos marcados antes de guardar.'
    return
  }

  guardando.value = true

  const formularioEnvio = new FormData()
  formularioEnvio.append('nombre_de_usuario', formulario.nombre_de_usuario.trim())

  if (formulario.password !== '') {
    formularioEnvio.append('password', formulario.password)
  }

  if (foto.value) {
    formularioEnvio.append('foto', foto.value)
  }

  try {
    // Sin Content-Type manual: apiFetch deja que el navegador ponga el boundary.
    const respuesta = await apiFetch('/auth/editar.php', {
      metodo: 'POST',
      cuerpo: formularioEnvio,
    })

    // Se relee el perfil para tener la foto con su URL completa (REQ-09, REQ-12).
    let datos = null

    try {
      const respuestaPerfil = await obtenerPerfil()
      datos = respuestaPerfil.data ?? null
    } catch {
      datos = null
    }

    if (datos) {
      perfil.value = datos
      formulario.nombre_de_usuario = datos.nombre_de_usuario ?? formulario.nombre_de_usuario
    } else {
      perfil.value = {
        ...(perfil.value ?? {}),
        nombre_de_usuario: formulario.nombre_de_usuario.trim(),
      }
    }

    auth.actualizarUsuario({
      nombre_de_usuario: perfil.value?.nombre_de_usuario ?? formulario.nombre_de_usuario.trim(),
      foto: perfil.value?.foto ?? '',
    })

    formulario.password = ''
    formulario.confirmacion = ''
    foto.value = null
    liberarVistaPrevia()

    if (campoArchivo.value) {
      campoArchivo.value.value = ''
    }

    alerta.tipo = 'exito'
    alerta.mensaje = respuesta.message || 'Perfil actualizado correctamente.'
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error.message
  } finally {
    guardando.value = false
  }
}

async function salir() {
  if (cerrandoSesion.value) {
    return
  }

  cerrandoSesion.value = true

  try {
    // Invalida el token en la base de datos (REQ-07).
    await cerrarSesion()
  } catch {
    // Si el token ya no servía, igual se cierra la sesión local.
  } finally {
    auth.limpiarSesion()
    cerrandoSesion.value = false
    router.push({ name: 'login' })
  }
}

onBeforeUnmount(liberarVistaPrevia)

onMounted(cargar)
</script>

<template>
  <section>
    <header class="encabezado-pagina">
      <div>
        <h1>Mi perfil</h1>
        <p class="encabezado-pagina__subtitulo">Datos de tu cuenta y cierre de sesión.</p>
      </div>

      <div class="encabezado-pagina__acciones">
        <RouterLink :to="{ name: 'contactos' }" class="boton boton--secundario">Mis contactos</RouterLink>
      </div>
    </header>

    <AppAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" @cerrar="alerta.mensaje = ''" />

    <p v-if="cargando" class="estado-carga" role="status">Cargando tu perfil…</p>

    <div v-else-if="fallo" class="vacio">
      <h2 class="vacio__titulo">No se pudo cargar tu perfil</h2>
      <p class="vacio__texto">Revisa tu conexión e inténtalo de nuevo.</p>
      <button type="button" class="boton" @click="cargar">Volver a intentar</button>
    </div>

    <div v-else class="rejilla-perfil">
      <div class="tarjeta perfil-resumen">
        <FotoAvatar :foto="perfil?.foto ?? ''" :nombre="perfil?.nombre_de_usuario ?? ''" tamano="lg" />
        <div>
          <h2 class="perfil-resumen__nombre">{{ perfil?.nombre_de_usuario || 'Sin nombre de usuario' }}</h2>
          <p v-if="perfil?.id" class="perfil-resumen__dato">Usuario #{{ perfil.id }}</p>
        </div>
        <button type="button" class="boton boton--peligro boton--bloque" :disabled="cerrandoSesion" @click="salir">
          {{ cerrandoSesion ? 'Cerrando sesión…' : 'Cerrar sesión' }}
        </button>
      </div>

      <div class="tarjeta">
        <h2 class="tarjeta__titulo">Editar mis datos</h2>
        <p class="tarjeta__texto">La contraseña y la foto son opcionales.</p>

        <form class="formulario" novalidate @submit.prevent="guardar">
          <div class="campo">
            <label class="campo__etiqueta" for="perfil-usuario">Nombre de usuario</label>
            <input
              id="perfil-usuario"
              v-model="formulario.nombre_de_usuario"
              class="campo__control"
              :class="{ 'campo__control--error': errores.nombre_de_usuario }"
              type="text"
              name="nombre_de_usuario"
              autocomplete="username"
              :disabled="guardando"
              @blur="errores.nombre_de_usuario = validarNombreUsuario(formulario.nombre_de_usuario) ?? ''"
            />
            <p class="campo__ayuda">Entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.</p>
            <p v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</p>
          </div>

          <div class="campo">
            <label class="campo__etiqueta" for="perfil-password">
              Nueva contraseña <span class="campo__opcional">(opcional)</span>
            </label>
            <input
              id="perfil-password"
              v-model="formulario.password"
              class="campo__control"
              :class="{ 'campo__control--error': errores.password }"
              type="password"
              name="password"
              autocomplete="new-password"
              placeholder="Déjala vacía para conservarla"
              :disabled="guardando"
            />
            <p v-if="errores.password" class="campo__error">{{ errores.password }}</p>
          </div>

          <div v-if="formulario.password !== ''" class="campo">
            <label class="campo__etiqueta" for="perfil-confirmacion">Confirmar contraseña</label>
            <input
              id="perfil-confirmacion"
              v-model="formulario.confirmacion"
              class="campo__control"
              :class="{ 'campo__control--error': errores.confirmacion }"
              type="password"
              name="confirmacion"
              autocomplete="new-password"
              placeholder="Repite la contraseña"
              :disabled="guardando"
            />
            <p v-if="errores.confirmacion" class="campo__error">{{ errores.confirmacion }}</p>
          </div>

          <div class="campo">
            <label class="campo__etiqueta" for="perfil-foto">
              Foto de perfil <span class="campo__opcional">(opcional)</span>
            </label>
            <input
              id="perfil-foto"
              ref="campoArchivo"
              class="campo__archivo"
              type="file"
              name="foto"
              accept="image/jpeg,image/png,image/webp"
              :disabled="guardando"
              @change="alSeleccionarFoto"
            />
            <p class="campo__ayuda">JPG, PNG o WEBP. Máximo 5 MB.</p>
            <p v-if="errores.foto" class="campo__error">{{ errores.foto }}</p>

            <div v-if="fotoVisible" class="vista-previa">
              <FotoAvatar :foto="fotoVisible" :nombre="formulario.nombre_de_usuario" tamano="md" />
              <button
                v-if="vistaPrevia"
                type="button"
                class="boton boton--secundario boton--pequeno"
                :disabled="guardando"
                @click="quitarFoto"
              >
                Quitar foto nueva
              </button>
              <span v-else class="campo__ayuda">Foto actual de tu cuenta.</span>
            </div>
          </div>

          <div class="formulario__acciones">
            <button type="submit" class="boton" :disabled="guardando || cargando">
              {{ guardando ? 'Guardando…' : 'Guardar cambios' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>
