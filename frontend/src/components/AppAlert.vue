<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
  mensaje: { type: String, default: '' },
  tipo: { type: String, default: 'info' },
  cerrable: { type: Boolean, default: true },
  autoOcultar: { type: Number, default: 0 },
})

const emit = defineEmits(['cerrar'])

const temporizador = ref(null)

function limpiarTemporizador() {
  if (temporizador.value !== null) {
    clearTimeout(temporizador.value)
    temporizador.value = null
  }
}

watch(
  () => [props.mensaje, props.autoOcultar],
  () => {
    limpiarTemporizador()

    if (props.mensaje && props.autoOcultar > 0) {
      temporizador.value = setTimeout(() => {
        temporizador.value = null
        emit('cerrar')
      }, props.autoOcultar)
    }
  },
  { immediate: true },
)

onBeforeUnmount(limpiarTemporizador)
</script>

<template>
  <div v-if="mensaje" class="alerta" :class="`alerta--${tipo}`" role="alert">
    <span class="alerta__icono" aria-hidden="true">
      {{ tipo === 'exito' ? '✓' : tipo === 'error' ? '!' : 'i' }}
    </span>
    <p class="alerta__texto">{{ mensaje }}</p>
    <button v-if="cerrable" type="button" class="alerta__cerrar" aria-label="Cerrar mensaje" @click="emit('cerrar')">
      &times;
    </button>
  </div>
</template>
