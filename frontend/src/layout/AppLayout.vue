<script setup>
import { computed, ref } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'

import { cerrarSesion } from '@/services/auth'
import { useAuthStore } from '@/stores/auth'

//Layout de las vistas protegidas, con una barra de navegacion


const auth = useAuthStore()
const router = useRouter()

const cerrandoSesion = ref(false)

const iniciales = computed(() => {
  const nombre = auth.nombreUsuario.trim()

  if (nombre === '') {
    return '?'
  }

  return nombre.slice(0, 2).toUpperCase()
})

async function salir() {
  if (cerrandoSesion.value) {
    return
  }

  cerrandoSesion.value = true

  try {
    // Invalida el token en la base de datos
    await cerrarSesion()
  } catch {
    // Si el token ya no servía, igual se cierra la sesión local.
  } finally {
    auth.limpiarSesion()
    cerrandoSesion.value = false
    router.push({ name: 'login' })
  }
}
</script>

<template>
  <div class="app">
    <header class="navbar">
      <div class="navbar__interior">
        <RouterLink :to="{ name: 'contactos' }" class="navbar__marca">
          <span class="navbar__logo" aria-hidden="true">A</span>
          <span class="navbar__titulo">Agenda de Contactos</span>
        </RouterLink>

        <nav class="navbar__menu" aria-label="Navegación principal">
          <RouterLink :to="{ name: 'contactos' }" class="navbar__enlace">Mis contactos</RouterLink>
          <RouterLink :to="{ name: 'contacto-crear' }" class="navbar__enlace">Nuevo contacto</RouterLink>
          <RouterLink :to="{ name: 'perfil' }" class="navbar__enlace">Mi perfil</RouterLink>
        </nav>

        <div class="navbar__usuario">
          <RouterLink :to="{ name: 'perfil' }" class="navbar__avatar" :title="auth.nombreUsuario">
            <img v-if="auth.fotoUsuario" :src="auth.fotoUsuario" :alt="`Foto de ${auth.nombreUsuario}`" />
            <span v-else>{{ iniciales }}</span>
          </RouterLink>
          <span class="navbar__nombre">{{ auth.nombreUsuario }}</span>
          <button type="button" class="boton boton--fantasma boton--pequeno" :disabled="cerrandoSesion" @click="salir">
            {{ cerrandoSesion ? 'Saliendo…' : 'Salir' }}
          </button>
        </div>
      </div>
    </header>

    <main class="contenido">
      <RouterView />
    </main>

    <footer class="pie">
      <p>Agenda de Contactos · Proyecto Full Stack (Vue 3 + PHP + MySQL)</p>
    </footer>
  </div>
</template>
