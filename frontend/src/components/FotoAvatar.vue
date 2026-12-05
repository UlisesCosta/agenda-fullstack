<script setup>
import { computed, ref, watch } from 'vue'

/**
 * Foto de perfil/contacto con marcador de iniciales.
 *
 * Si no hay foto, o la URL falla, se muestran las dos primeras letras del
 * nombre: nunca queda una imagen rota (REQ-09, REQ-12).
 *
 * @property {string} foto URL de la imagen ("" si no hay).
 * @property {string} nombre Nombre del que se toman las iniciales.
 * @property {'sm'|'md'|'lg'} tamano Tamaño del avatar, según `.avatar--*` de main.css.
 */
const props = defineProps({
  foto: { type: String, default: '' },
  nombre: { type: String, default: '' },
  tamano: { type: String, default: 'md' },
})

// Una URL que no carga se recuerda para no volver a intentarlo.
const falloImagen = ref(false)

// Al cambiar la foto se vuelve a intentar mostrarla.
watch(
  () => props.foto,
  () => {
    falloImagen.value = false
  },
)

const mostrarImagen = computed(() => props.foto !== '' && !falloImagen.value)

const iniciales = computed(() => {
  const nombre = props.nombre.trim()

  if (nombre === '') {
    return '?'
  }

  return nombre.slice(0, 2).toUpperCase()
})

const textoAlternativo = computed(() =>
  props.nombre.trim() === '' ? 'Foto sin nombre' : `Foto de ${props.nombre.trim()}`,
)
</script>

<template>
  <div class="avatar" :class="`avatar--${tamano}`">
    <img
      v-if="mostrarImagen"
      :src="foto"
      :alt="textoAlternativo"
      @error="falloImagen = true"
    />
    <span v-else class="avatar__iniciales" aria-hidden="true">{{ iniciales }}</span>
  </div>
</template>
