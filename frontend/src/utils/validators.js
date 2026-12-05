/**
 * Validaciones de formularios e imágenes —
 *
 * Todas las funciones devuelven:
 *   - `null`  cuando el valor es valido
 *   - un mensaje listo para mostrar cuando no lo es
 *
 * Uso:
 *
 *   import { validarObligatorio, validarImagen } from '@/utils/validators'
 *
 *   errores.nombre = validarObligatorio(formulario.nombre, 'El nombre')
 *   errores.foto = validarImagen(archivoSeleccionado)
 */


export const TIPOS_IMAGEN_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp']

export const EXTENSIONES_IMAGEN_PERMITIDAS = ['.jpg', '.jpeg', '.png', '.webp']

export const TAMANO_MAXIMO_IMAGEN = 5 * 1024 * 1024

const PATRON_EMAIL = /^[^\s@]+@[^\s@]+\.[a-zA-Z]{2,}$/

const PATRON_NOMBRE_USUARIO = /^[A-Za-z0-9._-]{3,50}$/

const PATRON_TELEFONO = /^\+?[\d\s\-()]{7,20}$/

/**
 * Campo obligatorio.
 * @param {string} valor
 * @param {string} etiqueta Nombre del campo para el mensaje, por ejemplo "El nombre".
 */
export function validarObligatorio(valor, etiqueta = 'El campo') {
  return String(valor ?? '').trim() === '' ? `${etiqueta} es obligatorio.` : null
}

/**
 * Nombre de usuario: 3 a 50 caracteres, letras, números, punto, guion y guion bajo.
 */
export function validarNombreUsuario(valor) {
  const texto = String(valor ?? '').trim()

  if (texto === '') {
    return 'El nombre de usuario es obligatorio.'
  }

  if (!PATRON_NOMBRE_USUARIO.test(texto)) {
    return 'Usa entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.'
  }

  return null
}

/**
 * Contraseña con una longitud mínima (6 por defecto, igual que el back-end).
 */
export function validarPassword(valor, minimo = 6) {
  const texto = String(valor ?? '')

  if (texto === '') {
    return 'La contraseña es obligatoria.'
  }

  if (texto.length < minimo) {
    return `La contraseña debe tener al menos ${minimo} caracteres.`
  }

  return null
}

/**
 * confirmacion de contraseña.
 */
export function validarConfirmacion(confirmacion, password) {
  if (String(confirmacion ?? '') === '') {
    return 'Confirma la contraseña.'
  }

  return confirmacion === password ? null : 'Las contraseñas no coinciden.'
}

/**
 * Correo electronico opcional
 */
export function validarEmail(valor, obligatorio = false) {
  const texto = String(valor ?? '').trim()

  if (texto === '') {
    return obligatorio ? 'El correo es obligatorio.' : null
  }

  return PATRON_EMAIL.test(texto) ? null : 'Escribe un correo válido, por ejemplo nombre@correo.com.'
}

/**
 * Longitud maximo de un campo de texto opcional: vacio es válido.
 *
 * @param {string} valor
 * @param {number} maximo
 * @param {string} etiqueta Nombre del campo para el mensaje, por ejemplo "El nombre".
 */
export function validarLongitud(valor, maximo, etiqueta = 'El campo') {
  const texto = String(valor ?? '').trim()

  return texto.length <= maximo ? null : `${etiqueta} no puede superar los ${maximo} caracteres.`
}

/**
 * numero de telefono: entre 7 y 20 caracteres de dígitos, espacios, guiones, paréntesis y +.
 */
export function validarTelefono(valor) {
  const texto = String(valor ?? '').trim()

  if (texto === '') {
    return 'El teléfono es obligatorio.'
  }

  if (!PATRON_TELEFONO.test(texto)) {
    return 'Escribe un teléfono válido (solo números, espacios, guiones y +).'
  }

  return null
}

/**
 * Imagen opcional (JPG, PNG o WEBP, máximo 5 MB).
 * Valida el tipo y el tamaño en el navegador, antes de enviarla (REQ-12).
 *
 * @param {File|null|undefined} archivo
 * @param {boolean} obligatoria
 */
export function validarImagen(archivo, obligatoria = false) {
    if (!archivo) {
        return obligatoria ? 'Selecciona una imagen.' : null
    }

    const nombre = String(archivo.name ?? '').toLowerCase()
    const extension = nombre.includes('.') ? nombre.slice(nombre.lastIndexOf('.')) : ''
    const tipoValido = archivo.type
        ? TIPOS_IMAGEN_PERMITIDOS.includes(archivo.type)
        : EXTENSIONES_IMAGEN_PERMITIDAS.includes(extension)

    if (!tipoValido) {
        return 'Formato no permitido. Usa una imagen JPG, PNG o WEBP.'
    }

    if (archivo.size > TAMANO_MAXIMO_IMAGEN) {
        return 'La imagen supera el límite de 5 MB.'
    }

    return null
}

/**
 * Comprueba que un arreglo de mensajes no tenga errores.
 * @param {Array<string|null|undefined>} mensajes
 */
export function sinErrores(mensajes) {
    return mensajes.every((mensaje) => !mensaje)
}
