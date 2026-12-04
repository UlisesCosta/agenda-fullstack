<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppAlert from '@/components/AppAlert.vue'
import FotoAvatar from '@/components/FotoAvatar.vue'
import { listarContactos } from '@/services/contactos'


const route = useRoute()
const router = useRouter()

const contactos = ref([])
const cargando = ref(true)
const fallo = ref(false)
const alerta = reactive({ tipo: 'info', mensaje: '' })

const total = computed(() => contactos.value.length)
const hayContactos = computed(() => contactos.value.length > 0)

// Mensaje de confirmación que deja otra vista al guardar o eliminar.
const mensajeInicial =
  typeof route.query.mensaje === 'string' ? route.query.mensaje.trim() : ''

if (mensajeInicial !== '') {
  alerta.tipo = 'exito'
  alerta.mensaje = mensajeInicial
}

async function cargar() {
  cargando.value = true
  fallo.value = false

  // El error anterior deja de ser válido al reintentar; el mensaje de éxito no.
  if (alerta.tipo === 'error') {
    alerta.mensaje = ''
  }

  try {
    const respuesta = await listarContactos()
    contactos.value = Array.isArray(respuesta.data) ? respuesta.data : []
  } catch (error) {
    contactos.value = []
    fallo.value = true
    alerta.tipo = 'error'
    alerta.mensaje = error.message
  } finally {
    cargando.value = false
  }
}

function nombreCompleto(contacto) {
  return [contacto.nombre, contacto.apellido].filter(Boolean).join(' ').trim()
}

onMounted(() => {
  cargar()

  // El mensaje ya está en la alerta: se quita de la URL para no repetirlo al recargar.
  if (mensajeInicial !== '') {
    router.replace({ name: 'contactos' })
  }
})
</script>

<template>
  <section>
    <header class="encabezado-pagina">
      <div>
        <h1>Mis contactos</h1>
        <p class="encabezado-pagina__subtitulo">
          {{ hayContactos ? `${total} contacto${total === 1 ? '' : 's'} en tu agenda.` : 'Administra tu agenda personal.' }}
        </p>
      </div>

      <div class="encabezado-pagina__acciones">
        <button type="button" class="boton boton--secundario" :disabled="cargando" @click="cargar">
          {{ cargando ? 'Cargando…' : 'Actualizar' }}
        </button>
        <RouterLink :to="{ name: 'contacto-crear' }" class="boton">Nuevo contacto</RouterLink>
      </div>
    </header>

    <AppAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" @cerrar="alerta.mensaje = ''" />

    <p v-if="cargando" class="estado-carga" role="status">Cargando tus contactos…</p>

    <div v-else-if="fallo" class="vacio">
      <h2 class="vacio__titulo">No se pudieron cargar tus contactos</h2>
      <p class="vacio__texto">Revisa tu conexión e inténtalo de nuevo.</p>
      <button type="button" class="boton" @click="cargar">Volver a intentar</button>
    </div>

    <div v-else-if="!hayContactos" class="vacio">
      <h2 class="vacio__titulo">Todavía no tienes contactos</h2>
      <p class="vacio__texto">Crea tu primer contacto para verlo en esta lista.</p>
      <RouterLink :to="{ name: 'contacto-crear' }" class="boton">Crear el primero</RouterLink>
    </div>

    <ul v-else class="rejilla-contactos">
      <li v-for="contacto in contactos" :key="contacto.id" class="contacto">
        <FotoAvatar :foto="contacto.foto ?? ''" :nombre="nombreCompleto(contacto)" tamano="md" />

        <div class="contacto__datos">
          <h2 class="contacto__nombre">
            <RouterLink :to="{ name: 'contacto-detalle', params: { id: contacto.id } }">
              {{ nombreCompleto(contacto) || 'Contacto sin nombre' }}
            </RouterLink>
          </h2>
          <p class="contacto__telefono">{{ contacto.telefono || 'Sin teléfono' }}</p>
        </div>

        <div class="contacto__acciones">
          <RouterLink
            :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
            class="boton boton--secundario boton--pequeno"
          >
            Ver
          </RouterLink>
          <RouterLink
            :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
            class="boton boton--fantasma boton--pequeno"
          >
            Editar
          </RouterLink>
        </div>
      </li>
    </ul>
  </section>
</template>
