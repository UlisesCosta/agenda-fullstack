<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppAlert from '@/components/AppAlert.vue'
import FotoAvatar from '@/components/FotoAvatar.vue'
import { eliminarContacto, obtenerContacto } from '@/services/contactos'

/**
 * Vista Detalle de contacto — T10 (REQ-08, REQ-09.6, REQ-12, REQ-14).
 *
 * Consume GET /api/contactos/detalle.php?id=X. Un contacto inexistente o de
 * otro usuario responde `success: false` (REQ-08), y ese mensaje del API se
 * muestra tal cual con `AppAlert`.
 */

const route = useRoute()
const router = useRouter()

const contacto = ref(null)
const cargando = ref(true)
const fallo = ref(false)
const confirmandoEliminar = ref(false)
const eliminando = ref(false)
const alerta = reactive({ tipo: 'info', mensaje: '' })

const nombreCompleto = computed(() => {
  if (!contacto.value) {
    return ''
  }

  return [contacto.value.nombre, contacto.value.apellido].filter(Boolean).join(' ').trim()
})

async function cargar(id) {
  cargando.value = true
  fallo.value = false
  confirmandoEliminar.value = false
  contacto.value = null

  try {
    const respuesta = await obtenerContacto(id)
    contacto.value = respuesta.data ?? null

    if (!contacto.value) {
      fallo.value = true
      alerta.tipo = 'error'
      alerta.mensaje = 'No se encontró el contacto solicitado.'
    }
  } catch (error) {
    fallo.value = true
    alerta.tipo = 'error'
    alerta.mensaje = error.message
  } finally {
    cargando.value = false
  }
}

// Al cambiar el id de la ruta se recarga el contacto (misma vista reutilizada).
watch(
  () => route.params.id,
  (id) => {
    alerta.mensaje = ''

    if (id) {
      cargar(id)
    }
  },
  { immediate: true },
)

async function eliminar() {
  if (eliminando.value || !contacto.value) {
    return
  }

  eliminando.value = true
  alerta.mensaje = ''

  try {
    const respuesta = await eliminarContacto(contacto.value.id)
    const mensaje = respuesta.message || 'Contacto eliminado correctamente.'
    await router.push({ name: 'contactos', query: { mensaje } })
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error.message
    confirmandoEliminar.value = false
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <section>
    <header class="encabezado-pagina">
      <div>
        <h1>Detalle del contacto</h1>
        <p class="encabezado-pagina__subtitulo">
          {{ nombreCompleto || `Contacto #${route.params.id}` }}
        </p>
      </div>

      <div class="encabezado-pagina__acciones">
        <RouterLink :to="{ name: 'contactos' }" class="boton boton--secundario">Volver al listado</RouterLink>
        <RouterLink
          v-if="contacto"
          :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
          class="boton"
        >
          Editar
        </RouterLink>
      </div>
    </header>

    <AppAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" @cerrar="alerta.mensaje = ''" />

    <p v-if="cargando" class="estado-carga" role="status">Cargando el contacto…</p>

    <div v-else-if="fallo || !contacto" class="vacio">
      <h2 class="vacio__titulo">No se pudo mostrar el contacto</h2>
      <p class="vacio__texto">
        Puede que ya no exista o que pertenezca a otro usuario.
      </p>
      <RouterLink :to="{ name: 'contactos' }" class="boton">Volver al listado</RouterLink>
    </div>

    <div v-else class="tarjeta detalle">
      <div class="detalle__cabecera">
        <FotoAvatar :foto="contacto.foto ?? ''" :nombre="nombreCompleto" tamano="lg" />

        <div class="detalle__identidad">
          <h2 class="detalle__nombre">{{ nombreCompleto || 'Contacto sin nombre' }}</h2>
          <p class="detalle__telefono">{{ contacto.telefono || 'Sin teléfono' }}</p>
        </div>

        <div class="detalle__acciones">
          <RouterLink
            :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
            class="boton boton--secundario boton--pequeno"
          >
            Editar
          </RouterLink>
          <button
            type="button"
            class="boton boton--peligro boton--pequeno"
            :disabled="eliminando"
            @click="confirmandoEliminar = true"
          >
            Eliminar
          </button>
        </div>
      </div>

      <dl class="datos">
        <div class="dato">
          <dt class="dato__etiqueta">Nombre</dt>
          <dd class="dato__valor" :class="{ 'dato__valor--vacio': !contacto.nombre }">
            {{ contacto.nombre || 'Sin datos' }}
          </dd>
        </div>

        <div class="dato">
          <dt class="dato__etiqueta">Apellido</dt>
          <dd class="dato__valor" :class="{ 'dato__valor--vacio': !contacto.apellido }">
            {{ contacto.apellido || 'Sin datos' }}
          </dd>
        </div>

        <div class="dato">
          <dt class="dato__etiqueta">Teléfono</dt>
          <dd class="dato__valor" :class="{ 'dato__valor--vacio': !contacto.telefono }">
            {{ contacto.telefono || 'Sin datos' }}
          </dd>
        </div>

        <div class="dato">
          <dt class="dato__etiqueta">Correo</dt>
          <dd class="dato__valor" :class="{ 'dato__valor--vacio': !contacto.email }">
            <a v-if="contacto.email" :href="`mailto:${contacto.email}`">{{ contacto.email }}</a>
            <template v-else>Sin datos</template>
          </dd>
        </div>

        <div class="dato dato--ancho">
          <dt class="dato__etiqueta">Dirección</dt>
          <dd class="dato__valor" :class="{ 'dato__valor--vacio': !contacto.direccion }">
            {{ contacto.direccion || 'Sin datos' }}
          </dd>
        </div>

        <div class="dato dato--ancho">
          <dt class="dato__etiqueta">Notas</dt>
          <dd
            class="dato__valor dato__valor--notas"
            :class="{ 'dato__valor--vacio': !contacto.notas }"
          >
            {{ contacto.notas || 'Sin datos' }}
          </dd>
        </div>
      </dl>

      <div v-if="confirmandoEliminar" class="confirmacion" role="alertdialog" aria-label="Confirmar eliminación">
        <p>
          ¿Seguro que quieres eliminar a
          <strong>{{ nombreCompleto || 'este contacto' }}</strong>? Esta acción no se puede deshacer.
        </p>
        <div class="confirmacion__acciones">
          <button type="button" class="boton boton--peligro boton--pequeno" :disabled="eliminando" @click="eliminar">
            {{ eliminando ? 'Eliminando…' : 'Sí, eliminar' }}
          </button>
          <button
            type="button"
            class="boton boton--secundario boton--pequeno"
            :disabled="eliminando"
            @click="confirmandoEliminar = false"
          >
            Cancelar
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
