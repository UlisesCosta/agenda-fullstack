# Reparto de tareas — Agenda de contactos Full Stack

Proyecto: Front-End Vue 3 + Back-End PHP nativo (PDO) + MySQL/MariaDB, en un monorepo con `/frontend` y `/backend`.

**Fuera del reparto (los hace Ulises aparte):** creación de la BD y las tablas, despliegue, README e integración final.

## Documento de requisitos

Todas las especificaciones del profesor (formatos de respuesta del API, endpoints, autenticación, CORS, BD, etc.) están en **`requisitos-api.md`**, con secciones `REQ-xx`. Cada tarea de este archivo cita al final las secciones que debe cumplir (`Ref: REQ-xx`). **Antes de implementar una tarea, lee las secciones que cita.**

## Convención de IDs (para agentes de código)

Cada tarea tiene un ID único y estable. Úsalo en ramas, commits y PRs (ejemplo: `feat(E-05): crear.php`).

| Prefijo | Significado |
|---|---|
| `G-xx` | Regla general (aplica a todos) |
| `U-xx` | Tareas de Ulises |
| `F-xx` | Tareas de Fredy |
| `E-xx` | Tareas de Ernesto |
| `O-xx` | Orden de trabajo |
| `REQ-xx` | Sección de `requisitos-api.md` (ej. `REQ-09.5` = formato de respuesta del listado) |

Las tareas con **Depende de** no deben empezar hasta que esas tareas estén en `main`.

## Resumen del reparto

| Responsable | Back-End | Front-End | Carga aprox. |
|---|---|---|---|
| **Ulises** | Esqueleto + `auth.php`, `login`, `logout`, `registrar`, `perfil` | Esqueleto + vistas Login y Registro | ~45% |
| **Fredy** | — | Listado, Detalle, Crear/Editar contacto y Perfil | ~27% |
| **Ernesto** | `listar`, `detalle`, `crear`, `actualizar`, `eliminar` y `editar` (auth) | — | ~28% |

## Reglas generales (todos)

- [ ] **G-01** Respetar **estrictamente** rutas, parámetros y estructuras JSON del documento del profesor (el front de cualquier equipo debe funcionar con el back de cualquier otro). *Ref: REQ-01, REQ-09, REQ-10.*
- [ ] **G-02** Solo métodos **GET** y **POST**. *Ref: REQ-10.*
- [ ] **G-03** Respuestas siempre con `success` y `message`; los datos van en `data`. *Ref: REQ-09.*
- [ ] **G-04** `foto` siempre se devuelve como **URL pública completa** (cadena vacía si no hay). *Ref: REQ-09, REQ-12.*
- [ ] **G-05** Imágenes permitidas: **JPG, PNG, WEBP**, validadas en front y en back. *Ref: REQ-12.*
- [ ] **G-06** Trabajar en **ramas propias** (`feature/<ID>-nombre`) y hacer commits **desde tu cuenta de GitHub** (el profesor revisa la participación individual). *Ref: REQ-15.*
- [ ] **G-07** No tocar los archivos del esqueleto de Ulises sin avisar; si hace falta un cambio, pedirlo.
- [ ] **G-08** En envíos `FormData` **no** fijar manualmente el header `Content-Type`. *Ref: REQ-10.*
- [ ] **G-09** Antes de implementar cada tarea, leer en `requisitos-api.md` las secciones `REQ-xx` que cita; en especial **REQ-09** (formatos de respuesta) y **REQ-10** (endpoints). Ante cualquier duda, manda el documento, no la interpretación propia. *Ref: REQ-09, REQ-10.*

---

## 👤 Ulises — Esqueleto + autenticación

> Prioridad: subir el esqueleto a `main` **antes** de que Fredy y Ernesto empiecen.

### Back-End (esqueleto)
- [ ] **U-01** Crear la estructura de carpetas: `/backend/api/{auth,contactos,config,uploads/usuarios,uploads/contactos}`. *Ref: REQ-05.*
- [ ] **U-02** `config/database.php`: conexión PDO (excepciones activadas, UTF-8). *Ref: REQ-05, REQ-13.*
- [ ] **U-03** `config/cors.php`: headers CORS y respuesta al preflight `OPTIONS`. *Ref: REQ-06.*
- [ ] **U-04** `config/auth.php`: función `requireAuth()` que lea `Authorization: Bearer TOKEN` (con respaldo `getallheaders()` / `HTTP_AUTHORIZATION`), verifique que el token exista, que `token_expiracion` sea mayor a la fecha actual y devuelva el `usuario_id`; si no, responde `success: false`. *Depende de: U-02.* *Ref: REQ-07, REQ-08.*
- [ ] **U-05** Helper `responder($success, $message, $extra = [])` para el JSON estándar (en `config/helpers.php`). *Ref: REQ-09.*
- [ ] **U-06** Helper `subirImagen($file, $carpeta)` que valide formato JPG/PNG/WEBP, la guarde y devuelva la URL pública completa. *Ref: REQ-12.*
- [ ] **U-07** Helper para construir la URL completa de una foto a partir del nombre guardado. *Ref: REQ-09, REQ-12.*
- [ ] **U-08** Documentar en comentarios cómo usar `requireAuth()` y los helpers, para que Ernesto los consuma. *Depende de: U-04 a U-07.*

### Back-End (endpoints de auth)
- [ ] **U-09** `auth/login.php` (JSON): valida con `password_verify`, genera token con `bin2hex(random_bytes(32))`, guarda token y expiración, responde con `token` y `usuario` (`id`, `nombre_de_usuario`, `foto` con URL completa). *Depende de: U-02, U-03, U-05.* *Ref: REQ-07, REQ-09.3, REQ-09.4, REQ-10.*
- [ ] **U-10** `auth/registrar.php` (multipart): valida usuario único, `password_hash`, foto opcional. *Depende de: U-06.* *Ref: REQ-10, REQ-12, REQ-13, REQ-09.1.*
- [ ] **U-11** `auth/perfil.php` (GET con token): devuelve los datos del usuario autenticado. *Depende de: U-04.* *Ref: REQ-10, REQ-09.6.*
- [ ] **U-12** `auth/logout.php`: invalida/borra el token en BD. *Depende de: U-04.* *Ref: REQ-07, REQ-10, REQ-09.1.*

### Front-End (esqueleto)
- [ ] **U-13** Proyecto Vite con Vue 3, Vue Router y Pinia; `base: './'` (o el nombre del repo) en `vite.config.js`. *Ref: REQ-03, REQ-04.*
- [ ] **U-14** `public/config.json` con `API_URL` y `src/config/api.js` con `getApiUrl()`. *Depende de: U-13.* *Ref: REQ-04.*
- [ ] **U-15** Store de auth en Pinia (token y usuario, sincronizado con localStorage). *Depende de: U-13.* *Ref: REQ-03, REQ-07.*
- [ ] **U-16** `apiFetch()` (wrapper): obtiene la URL del API, agrega `Authorization: Bearer`, no fija `Content-Type` con `FormData`, maneja errores y expiración del token. *Depende de: U-14, U-15.* *Ref: REQ-03, REQ-04, REQ-07, REQ-10.*
- [ ] **U-17** Router con **todas** las rutas y vistas (aunque estén vacías) y guardas: rutas protegidas requieren token; login/registro redirigen si ya hay sesión. *Depende de: U-15.* *Ref: REQ-03, REQ-14.*
- [ ] **U-18** Layout general, navbar con navegación consistente y **CSS global**. *Ref: REQ-14.*
- [ ] **U-19** Componente de alertas de éxito/error. *Ref: REQ-03, REQ-09.1, REQ-09.2.*
- [ ] **U-20** Validadores de formulario y validador de tipo de imagen (JPG/PNG/WEBP). *Ref: REQ-03, REQ-12.*

### Front-End (vistas)
- [ ] **U-21** Vista **Login** (validación y manejo de mensajes del API). *Depende de: U-16, U-19, U-20.* *Ref: REQ-07, REQ-09.3, REQ-09.4, REQ-10.*
- [ ] **U-22** Vista **Registro** (con foto opcional y vista previa). *Depende de: U-16, U-19, U-20.* *Ref: REQ-10, REQ-12, REQ-09.1.*

### Cierre
- [ ] **U-23** Revisar PRs de Fredy y Ernesto y hacer la integración final. *Ref: REQ-01.*
- [ ] **U-24** Pruebas cruzadas del front contra el back. *Ref: REQ-01.*

---

## 👤 Fredy — Front-End de contactos y perfil

> Trabajar sobre el esqueleto de Ulises. Puedes probar contra los ejemplos de JSON del documento mientras Ernesto termina el back. *Depende de: U-13 a U-20.*

### Vista Listado de contactos
- [ ] **F-01** Consumir `GET /api/contactos/listar.php` con token. *Ref: REQ-10, REQ-09.5.*
- [ ] **F-02** Mostrar la lista con foto (URL completa), nombre, apellido y teléfono. *Ref: REQ-09.5, REQ-12.*
- [ ] **F-03** Enlaces a Detalle, Editar y Crear contacto. *Ref: REQ-14.*
- [ ] **F-04** Estado vacío (sin contactos) y manejo de errores del API. *Ref: REQ-09.2.*

### Vista Detalle de contacto
- [ ] **F-05** Consumir `GET /api/contactos/detalle.php?id=X`. *Ref: REQ-10, REQ-09.6.*
- [ ] **F-06** Mostrar todos los campos (nombre, apellido, teléfono, email, dirección, notas, foto). *Ref: REQ-09.6, REQ-11.*
- [ ] **F-07** Manejar el error cuando el contacto no existe o pertenece a otro usuario. *Ref: REQ-08, REQ-09.2.*

### Vista Crear / Editar contacto (formulario compartido)
- [ ] **F-08** Crear: `POST /api/contactos/crear.php` (multipart). Obligatorios: `nombre`, `telefono`, `foto`; opcionales: `apellido`, `email`, `direccion`, `notas`. *Ref: REQ-10, REQ-11, REQ-12.*
- [ ] **F-09** Editar: `POST /api/contactos/actualizar.php` (multipart) con `id`; obligatorios `nombre` y `telefono`; la foto es opcional (si no se envía, se conserva la anterior). *Ref: REQ-10, REQ-11, REQ-12.*
- [ ] **F-10** Precargar los datos al editar (usando detalle). *Depende de: F-05.* *Ref: REQ-09.6.*
- [ ] **F-11** Validaciones antes de enviar (campos obligatorios, formato de email, formato de imagen). *Ref: REQ-03, REQ-11, REQ-12.*
- [ ] **F-12** Vista previa de la foto y mensajes de éxito/error del API. *Ref: REQ-12, REQ-09.1, REQ-09.2.*

### Eliminar contacto
- [ ] **F-13** `POST /api/contactos/eliminar.php` con `{ "id": X }` en JSON y confirmación previa. *Depende de: F-01.* *Ref: REQ-10, REQ-09.1.*
- [ ] **F-14** Actualizar el listado tras eliminar. *Depende de: F-13.* *Ref: REQ-10.*

### Vista Perfil de usuario
- [ ] **F-15** Consumir `GET /api/auth/perfil.php` y mostrar nombre de usuario y foto. *Ref: REQ-10, REQ-09.6.*
- [ ] **F-16** Formulario de edición: `POST /api/auth/editar.php` (multipart) con `nombre_de_usuario`, `password` (opcional) y `foto` (opcional). *Ref: REQ-10, REQ-12.*
- [ ] **F-17** Actualizar los datos del usuario en el store de Pinia tras editar. *Depende de: F-16.* *Ref: REQ-07.*
- [ ] **F-18** Botón de cerrar sesión (usa `logout` y limpia el store). *Ref: REQ-07, REQ-10.*

### Extras
- [ ] **F-19** Servicios o composables para contactos y perfil (usando `apiFetch`). *Ref: REQ-03.*
- [ ] **F-20** Diseño responsivo coherente con el CSS global de Ulises. *Ref: REQ-14.*

---

## 👤 Ernesto — Back-End de contactos y edición de usuario

> Usar `requireAuth()` y los helpers del esqueleto de Ulises. Todas las consultas con **PDO y sentencias preparadas**. *Depende de: U-01 a U-08.*

### Reglas de seguridad (aplican a todos tus endpoints)
- [ ] **E-01** Cada endpoint incluye `cors.php` al inicio y llama a `requireAuth()`. *Ref: REQ-06, REQ-07.*
- [ ] **E-02** Filtrar **siempre** por `usuario_id`: un usuario solo ve, edita o elimina **sus** contactos. Si el contacto es de otro usuario o no existe, responder `success: false`. *Ref: REQ-08.*

### Endpoints de contactos
- [ ] **E-03** `contactos/listar.php` (GET): devuelve `data` como arreglo de contactos del usuario, con `foto` en URL completa. *Ref: REQ-10, REQ-09.5.*
- [ ] **E-04** `contactos/detalle.php?id=X` (GET): devuelve un contacto (`data` como objeto); valida que `id` exista y pertenezca al usuario. *Ref: REQ-10, REQ-09.6.*
- [ ] **E-05** `contactos/crear.php` (multipart): `nombre`, `telefono` y `foto` obligatorios; `apellido`, `email`, `direccion`, `notas` opcionales; guarda la imagen en `/uploads/contactos/` y la URL en BD. *Ref: REQ-10, REQ-11, REQ-12, REQ-13.*
- [ ] **E-06** `contactos/actualizar.php` (multipart): `id`, `nombre` y `telefono` obligatorios; si llega `foto` la reemplaza (y borra la anterior), si no, conserva la existente. *Ref: REQ-10, REQ-11, REQ-12.*
- [ ] **E-07** `contactos/eliminar.php` (JSON con `id`): elimina el contacto y su imagen física. *Ref: REQ-10, REQ-09.1.*

### Endpoint de usuario
- [ ] **E-08** `auth/editar.php` (multipart): actualiza `nombre_de_usuario`, `password` (opcional, con `password_hash`) y `foto` (opcional, en `/uploads/usuarios/`); valida que el nombre de usuario no esté repetido. *Ref: REQ-10, REQ-12, REQ-13.*

### Validaciones y respuestas
- [ ] **E-09** Validar campos obligatorios y formato de imagen (JPG/PNG/WEBP) en el servidor. *Ref: REQ-11, REQ-12.*
- [ ] **E-10** Mensajes de error claros y respuestas con el formato estándar (`success`, `message`, `data`). *Ref: REQ-09.1, REQ-09.2.*
- [ ] **E-11** Probar cada endpoint con Postman/Thunder Client antes de avisar a los demás. *Ref: REQ-10.*

---

## Orden de trabajo sugerido

- [ ] **O-01** **Ulises:** sube a `main` el esqueleto del back (U-01 a U-08) y luego el del front (U-13 a U-20).
- [ ] **O-02** **Fredy y Ernesto:** trabajan en paralelo en ramas propias, apoyados en el contrato JSON.
- [ ] **O-03** **Todos:** abren Pull Request a `main` al terminar cada módulo, citando los IDs de las tareas.
- [ ] **O-04** **Ulises:** integra (U-23) y el equipo hace pruebas cruzadas (U-24) para cumplir la regla de interoperabilidad.