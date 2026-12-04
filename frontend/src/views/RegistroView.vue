<script setup>
import { onBeforeUnmount, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'

import AppAlert from '@/components/AppAlert.vue'
import { registrarUsuario } from '@/services/auth'
import {
  validarConfirmacion,
  validarImagen,
  validarNombreUsuario,
  validarPassword,
} from '@/utils/validators'

/**
 * Vista de registro de usuario — REQ-10, REQ-12, REQ-09.1 (U-22).
 *
 * La foto es opcional: se valida el formato (JPG/PNG/WEBP) y el tamaño antes
 * de enviar, se muestra una vista previa y se envía como multipart/form-data.
 */

const router = useRouter()

const formulario = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmacion: '',
})

const foto = ref(null)
const vistaPrevia = ref('')
const errores = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmacion: '',
  foto: '',
})

const alerta = reactive({ tipo: 'info', mensaje: '' })
const enviando = ref(false)

const campoArchivo = ref(null)

function liberarVistaPrevia() {
  if (vistaPrevia.value !== '') {
    URL.revokeObjectURL(vistaPrevia.value)
    vistaPrevia.value = ''
  }
}

function alSeleccionarFoto(evento) {
  const archivo = evento.target.files?.[0] ?? null
  liberarVistaPrevia()
  errores.foto = validarImagen(archivo) ?? ''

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

onBeforeUnmount(liberarVistaPrevia)

function validarFormulario() {
  errores.nombre_de_usuario = validarNombreUsuario(formulario.nombre_de_usuario) ?? ''
  errores.password = validarPassword(formulario.password) ?? ''
  errores.confirmacion = validarConfirmacion(formulario.confirmacion, formulario.password) ?? ''
  errores.foto = validarImagen(foto.value) ?? ''

  return Object.values(errores).every((mensaje) => mensaje === '')
}

async function enviar() {
  if (enviando.value) {
    return
  }

  alerta.mensaje = ''

  if (!validarFormulario()) {
    return
  }

  enviando.value = true

  try {
    await registrarUsuario({
      nombreDeUsuario: formulario.nombre_de_usuario.trim(),
      password: formulario.password,
      foto: foto.value,
    })

    await router.push({ name: 'login', query: { registrado: '1' } })
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error.message
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <div class="auth">
    <div class="auth__caja">
      <div class="auth__marca" aria-hidden="true">A</div>
      <h1 class="auth__titulo">Crear cuenta</h1>
      <p class="auth__subtitulo">Solo necesitas un nombre de usuario y una contraseña.</p>

      <AppAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" @cerrar="alerta.mensaje = ''" />

      <form class="formulario" novalidate @submit.prevent="enviar">
        <div class="campo">
          <label class="campo__etiqueta" for="registro-usuario">Nombre de usuario</label>
          <input
            id="registro-usuario"
            v-model="formulario.nombre_de_usuario"
            class="campo__control"
            :class="{ 'campo__control--error': errores.nombre_de_usuario }"
            type="text"
            name="nombre_de_usuario"
            autocomplete="username"
            placeholder="ana.lopez"
            :disabled="enviando"
            @blur="errores.nombre_de_usuario = validarNombreUsuario(formulario.nombre_de_usuario) ?? ''"
          />
          <p class="campo__ayuda">Entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.</p>
          <p v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="registro-password">Contraseña</label>
          <input
            id="registro-password"
            v-model="formulario.password"
            class="campo__control"
            :class="{ 'campo__control--error': errores.password }"
            type="password"
            name="password"
            autocomplete="new-password"
            placeholder="Mínimo 6 caracteres"
            :disabled="enviando"
            @blur="errores.password = validarPassword(formulario.password) ?? ''"
          />
          <p v-if="errores.password" class="campo__error">{{ errores.password }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="registro-confirmacion">Confirmar contraseña</label>
          <input
            id="registro-confirmacion"
            v-model="formulario.confirmacion"
            class="campo__control"
            :class="{ 'campo__control--error': errores.confirmacion }"
            type="password"
            name="confirmacion"
            autocomplete="new-password"
            placeholder="Repite la contraseña"
            :disabled="enviando"
            @blur="errores.confirmacion = validarConfirmacion(formulario.confirmacion, formulario.password) ?? ''"
          />
          <p v-if="errores.confirmacion" class="campo__error">{{ errores.confirmacion }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="registro-foto">
            Foto de perfil <span class="campo__opcional">(opcional)</span>
          </label>
          <input
            id="registro-foto"
            ref="campoArchivo"
            class="campo__archivo"
            type="file"
            name="foto"
            accept="image/jpeg,image/png,image/webp"
            :disabled="enviando"
            @change="alSeleccionarFoto"
          />
          <p class="campo__ayuda">JPG, PNG o WEBP. Máximo 5 MB.</p>
          <p v-if="errores.foto" class="campo__error">{{ errores.foto }}</p>

          <div v-if="vistaPrevia" class="vista-previa">
            <img :src="vistaPrevia" alt="Vista previa de la foto" class="vista-previa__imagen" />
            <button type="button" class="boton boton--secundario boton--pequeno" @click="quitarFoto">
              Quitar foto
            </button>
          </div>
        </div>

        <button type="submit" class="boton boton--bloque" :disabled="enviando">
          {{ enviando ? 'Creando cuenta…' : 'Crear cuenta' }}
        </button>
      </form>

      <p class="auth__pie">
        ¿Ya tienes cuenta?
        <RouterLink :to="{ name: 'login' }">Inicia sesión</RouterLink>
      </p>
    </div>
  </div>
</template>
