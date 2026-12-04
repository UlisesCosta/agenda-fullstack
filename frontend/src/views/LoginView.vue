<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppAlert from '@/components/AppAlert.vue'
import { iniciarSesion } from '@/services/auth'
import { useAuthStore } from '@/stores/auth'
import { validarNombreUsuario, validarPassword } from '@/utils/validators'

/**
 * Vista de inicio de sesión — REQ-07, REQ-09.3, REQ-09.4, REQ-10 (U-21).
 *
 * Valida el formulario antes de enviar, guarda el token en Pinia/localStorage
 * y muestra el mensaje de error que devuelve el API.
 */

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const formulario = reactive({
  nombre_de_usuario: '',
  password: '',
})

const errores = reactive({
  nombre_de_usuario: '',
  password: '',
})

const alerta = reactive({ tipo: 'info', mensaje: '' })
const enviando = ref(false)

// Viene desde la vista de Registro tras crear la cuenta.
if (route.query.registrado === '1') {
  alerta.tipo = 'exito'
  alerta.mensaje = 'Tu cuenta se creó correctamente. Ya puedes iniciar sesión.'
}

function validarFormulario() {
  errores.nombre_de_usuario = validarNombreUsuario(formulario.nombre_de_usuario) ?? ''
  errores.password = validarPassword(formulario.password) ?? ''

  return errores.nombre_de_usuario === '' && errores.password === ''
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
    const respuesta = await iniciarSesion({
      nombreDeUsuario: formulario.nombre_de_usuario.trim(),
      password: formulario.password,
    })

    auth.guardarSesion(respuesta.token, respuesta.usuario)

    const redirigir = typeof route.query.redirigir === 'string' ? route.query.redirigir : null
    await router.replace(redirigir ?? { name: 'contactos' })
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
      <h1 class="auth__titulo">Iniciar sesión</h1>
      <p class="auth__subtitulo">Entra para administrar tus contactos.</p>

      <AppAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" @cerrar="alerta.mensaje = ''" />

      <form class="formulario" novalidate @submit.prevent="enviar">
        <div class="campo">
          <label class="campo__etiqueta" for="login-usuario">Nombre de usuario</label>
          <input
            id="login-usuario"
            v-model="formulario.nombre_de_usuario"
            class="campo__control"
            :class="{ 'campo__control--error': errores.nombre_de_usuario }"
            type="text"
            name="nombre_de_usuario"
            autocomplete="username"
            placeholder="admin"
            :disabled="enviando"
            @blur="errores.nombre_de_usuario = validarNombreUsuario(formulario.nombre_de_usuario) ?? ''"
          />
          <p v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="login-password">Contraseña</label>
          <input
            id="login-password"
            v-model="formulario.password"
            class="campo__control"
            :class="{ 'campo__control--error': errores.password }"
            type="password"
            name="password"
            autocomplete="current-password"
            placeholder="••••••"
            :disabled="enviando"
            @blur="errores.password = validarPassword(formulario.password) ?? ''"
          />
          <p v-if="errores.password" class="campo__error">{{ errores.password }}</p>
        </div>

        <button type="submit" class="boton boton--bloque" :disabled="enviando">
          {{ enviando ? 'Entrando…' : 'Entrar' }}
        </button>
      </form>

      <p class="auth__pie">
        ¿No tienes cuenta?
        <RouterLink :to="{ name: 'registro' }">Regístrate</RouterLink>
      </p>
    </div>
  </div>
</template>
