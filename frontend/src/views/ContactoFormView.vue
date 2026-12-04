<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppAlert from '@/components/AppAlert.vue'
import FotoAvatar from '@/components/FotoAvatar.vue'
import { actualizarContacto, crearContacto, obtenerContacto } from '@/services/contactos'
import {
  validarEmail,
  validarImagen,
  validarLongitud,
  validarObligatorio,
  validarTelefono,
} from '@/utils/validators'

/**
 * Vista Crear / Editar contacto — T11 (REQ-10, REQ-11, REQ-12, REQ-09.6).
 *
 * Formulario compartido: sin `id` en la ruta crea
 * (POST /api/contactos/crear.php, foto obligatoria) y con `id` edita
 * (POST /api/contactos/actualizar.php, foto opcional que conserva la anterior).
 */

const route = useRoute()
const router = useRouter()

const editando = computed(() => route.params.id !== undefined)
const idContacto = computed(() => (editando.value ? String(route.params.id) : null))

const formulario = reactive({
  nombre: '',
  apellido: '',
  telefono: '',
  email: '',
  direccion: '',
  notas: '',
})

const errores = reactive({
  nombre: '',
  apellido: '',
  telefono: '',
  email: '',
  direccion: '',
  foto: '',
})

const foto = ref(null)
const fotoActual = ref('')
const vistaPrevia = ref('')
const campoArchivo = ref(null)

const cargando = ref(false)
const fallo = ref(false)
const enviando = ref(false)
const alerta = reactive({ tipo: 'info', mensaje: '' })

// La vista previa muestra la foto elegida o, al editar, la que ya tiene el contacto.
const fotoVisible = computed(() => vistaPrevia.value || fotoActual.value)

let temporizadorRedireccion = null

function liberarVistaPrevia() {
  if (vistaPrevia.value !== '') {
    URL.revokeObjectURL(vistaPrevia.value)
    vistaPrevia.value = ''
  }
}

function reiniciarFormulario() {
  formulario.nombre = ''
  formulario.apellido = ''
  formulario.telefono = ''
  formulario.email = ''
  formulario.direccion = ''
  formulario.notas = ''
  foto.value = null
  fotoActual.value = ''
  liberarVistaPrevia()

  for (const clave of Object.keys(errores)) {
    errores[clave] = ''
  }

  if (campoArchivo.value) {
    campoArchivo.value.value = ''
  }
}

async function cargar(id) {
  cargando.value = true
  fallo.value = false
  alerta.mensaje = ''

  try {
    const respuesta = await obtenerContacto(id)
    const datos = respuesta.data ?? null

    if (!datos) {
      fallo.value = true
      alerta.tipo = 'error'
      alerta.mensaje = 'No se encontró el contacto que quieres editar.'
      return
    }

    formulario.nombre = datos.nombre ?? ''
    formulario.apellido = datos.apellido ?? ''
    formulario.telefono = datos.telefono ?? ''
    formulario.email = datos.email ?? ''
    formulario.direccion = datos.direccion ?? ''
    formulario.notas = datos.notas ?? ''
    fotoActual.value = datos.foto ?? ''
  } catch (error) {
    fallo.value = true
    alerta.tipo = 'error'
    alerta.mensaje = error.message
  } finally {
    cargando.value = false
  }
}

// Sirve para entrar directo a /contactos/3/editar y para reutilizar la vista.
watch(
  idContacto,
  (id) => {
    liberarVistaPrevia()
    foto.value = null
    fallo.value = false
    alerta.mensaje = ''

    if (campoArchivo.value) {
      campoArchivo.value.value = ''
    }

    if (id) {
      cargar(id)
    } else {
      reiniciarFormulario()
    }
  },
  { immediate: true },
)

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
  errores.nombre =
    validarObligatorio(formulario.nombre, 'El nombre') ??
    validarLongitud(formulario.nombre, 100, 'El nombre') ??
    ''
  errores.apellido = validarLongitud(formulario.apellido, 100, 'El apellido') ?? ''
  errores.telefono = validarTelefono(formulario.telefono) ?? ''
  errores.email = validarEmail(formulario.email) ?? ''
  errores.direccion = validarLongitud(formulario.direccion, 255, 'La dirección') ?? ''
  errores.foto = validarImagen(foto.value, !editando.value && fotoActual.value === '') ?? ''

  return Object.values(errores).every((mensaje) => mensaje === '')
}

async function enviar() {
  if (enviando.value || cargando.value) {
    return
  }

  alerta.mensaje = ''

  if (!validarFormulario()) {
    alerta.tipo = 'error'
    alerta.mensaje = 'Revisa los campos marcados antes de guardar.'
    return
  }

  enviando.value = true

  const datos = {
    nombre: formulario.nombre,
    apellido: formulario.apellido,
    telefono: formulario.telefono,
    email: formulario.email,
    direccion: formulario.direccion,
    notas: formulario.notas,
    foto: foto.value,
  }

  try {
    const respuesta = editando.value
      ? await actualizarContacto(idContacto.value, datos)
      : await crearContacto(datos)

    alerta.tipo = 'exito'
    alerta.mensaje =
      respuesta.message ||
      (editando.value ? 'Contacto actualizado correctamente.' : 'Contacto creado correctamente.')

    // Se muestra la confirmación y luego se vuelve al listado.
    const mensaje = alerta.mensaje
    temporizadorRedireccion = setTimeout(() => {
      router.push({ name: 'contactos', query: { mensaje } })
    }, 900)
  } catch (error) {
    alerta.tipo = 'error'
    alerta.mensaje = error.message
    enviando.value = false
    return
  }
}

onBeforeUnmount(() => {
  if (temporizadorRedireccion !== null) {
    clearTimeout(temporizadorRedireccion)
    temporizadorRedireccion = null
  }

  liberarVistaPrevia()
})
</script>

<template>
  <section>
    <header class="encabezado-pagina">
      <div>
        <h1>{{ editando ? 'Editar contacto' : 'Nuevo contacto' }}</h1>
        <p class="encabezado-pagina__subtitulo">
          {{
            editando
              ? 'Cambia los datos que necesites; si no eliges otra foto se conserva la actual.'
              : 'El nombre, el teléfono y la foto son obligatorios.'
          }}
        </p>
      </div>

      <div class="encabezado-pagina__acciones">
        <RouterLink :to="{ name: 'contactos' }" class="boton boton--secundario">Cancelar</RouterLink>
      </div>
    </header>

    <AppAlert :mensaje="alerta.mensaje" :tipo="alerta.tipo" @cerrar="alerta.mensaje = ''" />

    <p v-if="cargando" class="estado-carga" role="status">Cargando los datos del contacto…</p>

    <div v-else-if="fallo" class="vacio">
      <h2 class="vacio__titulo">No se puede editar este contacto</h2>
      <p class="vacio__texto">Puede que ya no exista o que pertenezca a otro usuario.</p>
      <RouterLink :to="{ name: 'contactos' }" class="boton">Volver al listado</RouterLink>
    </div>

    <div v-else class="tarjeta">
      <form class="formulario" novalidate @submit.prevent="enviar">
        <div class="campo">
          <label class="campo__etiqueta" for="contacto-nombre">Nombre</label>
          <input
            id="contacto-nombre"
            v-model="formulario.nombre"
            class="campo__control"
            :class="{ 'campo__control--error': errores.nombre }"
            type="text"
            name="nombre"
            autocomplete="given-name"
            placeholder="Ana"
            :disabled="enviando"
            @blur="errores.nombre = validarObligatorio(formulario.nombre, 'El nombre') ?? validarLongitud(formulario.nombre, 100, 'El nombre') ?? ''"
          />
          <p v-if="errores.nombre" class="campo__error">{{ errores.nombre }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="contacto-apellido">
            Apellido <span class="campo__opcional">(opcional)</span>
          </label>
          <input
            id="contacto-apellido"
            v-model="formulario.apellido"
            class="campo__control"
            :class="{ 'campo__control--error': errores.apellido }"
            type="text"
            name="apellido"
            autocomplete="family-name"
            placeholder="López"
            :disabled="enviando"
            @blur="errores.apellido = validarLongitud(formulario.apellido, 100, 'El apellido') ?? ''"
          />
          <p v-if="errores.apellido" class="campo__error">{{ errores.apellido }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="contacto-telefono">Teléfono</label>
          <input
            id="contacto-telefono"
            v-model="formulario.telefono"
            class="campo__control"
            :class="{ 'campo__control--error': errores.telefono }"
            type="tel"
            name="telefono"
            autocomplete="tel"
            placeholder="9611234567"
            :disabled="enviando"
            @blur="errores.telefono = validarTelefono(formulario.telefono) ?? ''"
          />
          <p v-if="errores.telefono" class="campo__error">{{ errores.telefono }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="contacto-email">
            Correo <span class="campo__opcional">(opcional)</span>
          </label>
          <input
            id="contacto-email"
            v-model="formulario.email"
            class="campo__control"
            :class="{ 'campo__control--error': errores.email }"
            type="email"
            name="email"
            autocomplete="email"
            placeholder="ana@correo.com"
            :disabled="enviando"
            @blur="errores.email = validarEmail(formulario.email) ?? ''"
          />
          <p v-if="errores.email" class="campo__error">{{ errores.email }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="contacto-direccion">
            Dirección <span class="campo__opcional">(opcional)</span>
          </label>
          <input
            id="contacto-direccion"
            v-model="formulario.direccion"
            class="campo__control"
            :class="{ 'campo__control--error': errores.direccion }"
            type="text"
            name="direccion"
            autocomplete="street-address"
            placeholder="Av. Central #123"
            :disabled="enviando"
            @blur="errores.direccion = validarLongitud(formulario.direccion, 255, 'La dirección') ?? ''"
          />
          <p v-if="errores.direccion" class="campo__error">{{ errores.direccion }}</p>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="contacto-notas">
            Notas <span class="campo__opcional">(opcional)</span>
          </label>
          <textarea
            id="contacto-notas"
            v-model="formulario.notas"
            class="campo__control campo__control--area"
            name="notas"
            rows="3"
            placeholder="Compañera de clase"
            :disabled="enviando"
          ></textarea>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="contacto-foto">
            Foto
            <span v-if="editando" class="campo__opcional">(opcional, se conserva la actual)</span>
            <span v-else class="campo__opcional">(obligatoria)</span>
          </label>
          <input
            id="contacto-foto"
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

          <div v-if="fotoVisible" class="vista-previa">
            <FotoAvatar :foto="fotoVisible" :nombre="formulario.nombre" tamano="lg" />
            <button
              v-if="vistaPrevia"
              type="button"
              class="boton boton--secundario boton--pequeno"
              :disabled="enviando"
              @click="quitarFoto"
            >
              Quitar foto nueva
            </button>
            <span v-else class="campo__ayuda">Foto actual del contacto.</span>
          </div>
        </div>

        <div class="formulario__acciones">
          <button type="submit" class="boton" :disabled="enviando || cargando">
            {{ enviando ? 'Guardando…' : editando ? 'Guardar cambios' : 'Crear contacto' }}
          </button>
          <RouterLink :to="{ name: 'contactos' }" class="boton boton--secundario">Cancelar</RouterLink>
        </div>
      </form>
    </div>
  </section>
</template>
