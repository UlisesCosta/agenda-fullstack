# Requisitos del proyecto — Agenda de contactos Full Stack

Documento de referencia con las especificaciones del profesor, reordenadas por tema. Cada sección tiene un ID `REQ-xx` para citarla desde `reparto-de-tareas.md`, commits y PRs.

> **Regla de oro:** el contrato de comunicación (REQ-09 y REQ-10) es **estrictamente obligatorio**. Ninguna ruta, parámetro, nombre de campo ni estructura JSON puede cambiarse.

## Índice

| ID | Sección |
|---|---|
| REQ-01 | Objetivo general e interoperabilidad |
| REQ-02 | Arquitectura general (monorepo) |
| REQ-03 | Front-End: tecnologías y requisitos funcionales |
| REQ-04 | Front-End: configuración de la URL del API |
| REQ-05 | Back-End: tecnologías y estructura de carpetas |
| REQ-06 | Back-End: configuración de CORS |
| REQ-07 | Sistema de autenticación |
| REQ-08 | Seguridad y aislamiento de datos |
| REQ-09 | Formatos de respuesta JSON del API |
| REQ-10 | Endpoints obligatorios |
| REQ-11 | Campos mínimos del contacto |
| REQ-12 | Subida de imágenes |
| REQ-13 | Base de datos |
| REQ-14 | Diseño |
| REQ-15 | Publicación y repositorio único |

---

## REQ-01 — Objetivo general e interoperabilidad

Desarrollar una aplicación web Full Stack compuesta por:

- Un **Front-End desacoplado** desarrollado con **Vue 3**.
- Un **Back-End (API)** desarrollado en **PHP nativo** con base de datos **MySQL/MariaDB**.

El sistema deberá implementar:

- Autenticación de usuarios mediante token.
- Gestión completa de contactos (CRUD).
- Carga de imágenes.
- Comunicación mediante peticiones HTTP.

**Regla de interoperabilidad:** el Front-End desarrollado por cualquier equipo deberá conectarse y funcionar correctamente con el Back-End desarrollado por cualquier otro equipo **sin modificar código fuente**. Todos los equipos deberán respetar estrictamente las rutas, parámetros y estructuras JSON definidas en este documento.

---

## REQ-02 — Arquitectura general (monorepo)

El proyecto se gestionará bajo un **único repositorio (monorepo) en GitHub**, dividido en dos carpetas independientes en su raíz, para permitir el trabajo colaborativo y registrar las aportaciones individuales de cada integrante mediante sus commits:

```
/nombre-del-repositorio
├── /frontend    --> Proyecto Vue 3 (Composition API, Vue Router, Pinia)
├── /backend     --> API REST en PHP 7.4+/8+ con PDO y MySQL
└── README.md    --> Documentación general del equipo
```

| Carpeta / Componente | Tecnología | Publicación |
|---|---|---|
| `/frontend` | Vue 3 (Composition API) | GitHub Pages |
| `/backend` | PHP 7.4+ / 8+ con PDO y MySQL | Hosting PHP o VPS real en internet |

---

## REQ-03 — Front-End: tecnologías y requisitos funcionales

### Tecnologías obligatorias

- Vue 3 (usando **Composition API** y sintaxis **`<script setup>`**).
- Vue Router.
- Pinia.

### Requisitos funcionales

El Front-End deberá:

- Consumir el Back-End mediante peticiones HTTP (`fetch` o `axios`).
- Manejar autenticación mediante **token propietario almacenado en Pinia**.
- Enviar el header `Authorization: Bearer TOKEN` en **todas** las peticiones protegidas.
- Manejar y mostrar mensajes de éxito y error devueltos por el API.
- Validar formularios antes de enviarlos.
- Renderizar las imágenes de perfil y de contactos mediante las **URLs completas** recibidas del API.

---

## REQ-04 — Front-End: configuración de la URL del API

La URL base del API **no deberá escribirse dentro de componentes ni recompilarse**. Deberá leerse dinámicamente desde un archivo externo usando **ruta relativa** (`./config.json`) para asegurar compatibilidad con el subdirectorio de GitHub Pages.

- **Ruta obligatoria:** `/frontend/public/config.json`
- **Contenido del archivo:**

```json
{
    "API_URL": "https://api-equipo1.alwaysdata.net/api"
}
```

**Ejemplo de lectura y consumo:**

```javascript
// src/config/api.js
export async function getApiUrl() {
    const response = await fetch('./config.json');
    const config = await response.json();
    return config.API_URL;
}
```

```javascript
// Uso en un servicio o componente
import { getApiUrl } from '@/config/api';

const API_URL = await getApiUrl();
const response = await fetch(`${API_URL}/auth/login.php`, { ... });
```

**Nota para Vite en GitHub Pages:** configurar `base: './'` o `base: '/nombre-del-repositorio/'` en `vite.config.js` para que los activos y `./config.json` carguen correctamente.

---

## REQ-05 — Back-End: tecnologías y estructura de carpetas

### Tecnologías obligatorias

- PHP 7.4+ o PHP 8+.
- PDO con **sentencias preparadas** (`prepare`, `execute`).
- MySQL / MariaDB.

### Estructura de carpetas obligatoria

```
/backend
└── /api
    ├── /auth
    │   ├── login.php
    │   ├── registrar.php
    │   ├── perfil.php
    │   ├── editar.php
    │   └── logout.php
    ├── /contactos
    │   ├── listar.php
    │   ├── detalle.php
    │   ├── crear.php
    │   ├── actualizar.php
    │   └── eliminar.php
    ├── /config
    │   ├── database.php
    │   ├── cors.php
    │   └── auth.php
    └── /uploads
        ├── /usuarios
        └── /contactos
```

---

## REQ-06 — Back-End: configuración de CORS

Debido a que el Front-End estará alojado en GitHub Pages y el Back-End en otro dominio, **todos los endpoints deberán incluir `cors.php` al inicio** para permitir peticiones cruzadas y responder correctamente a las peticiones preflight `OPTIONS` del navegador.

Archivo: `/api/config/cors.php`

```php
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
```

---

## REQ-07 — Sistema de autenticación (OBLIGATORIO)

### Tipo de autenticación

- **Token propietario almacenado en base de datos.**
- **No** se utilizará JWT ni sesiones nativas de PHP (`$_SESSION`).

### Flujo obligatorio

**A. Inicio de sesión** (`POST /api/auth/login.php`): el cliente envía un JSON:

```json
{
    "nombre_de_usuario": "admin",
    "password": "123456"
}
```

**B. Validación y generación en servidor:** el servidor verifica usuario y contraseña (`password_verify`). Si son correctos:

1. Genera un token aleatorio con `bin2hex(random_bytes(32))`.
2. Guarda el token y su fecha de expiración en la tabla `usuarios`.
3. Responde con la **URL completa en `foto`** (formato en REQ-09.3).

En caso de credenciales incorrectas, responde con el formato de REQ-09.4.

**C. Almacenamiento en el cliente:** el Front-End almacena en **Pinia (y localStorage)** el token y los datos básicos del usuario.

**D. Peticiones protegidas:** el Front-End envía en el encabezado:

```http
Authorization: Bearer TOKEN_GENERADO
```

**E. Validación del token en el servidor** (`/api/config/auth.php`): en cada endpoint protegido, el Back-End:

1. Extrae el header `Authorization`.
2. Verifica que el token exista en la base de datos.
3. Comprueba que `token_expiracion` sea mayor a la fecha/hora actual.
4. Identifica el `usuario_id`.

---

## REQ-08 — Seguridad y aislamiento de datos

Mediante la llave foránea `usuario_id`, cada usuario autenticado únicamente podrá **listar, ver, crear, editar y eliminar sus propios contactos**.

Intentar consultar, editar o eliminar un contacto perteneciente a otro usuario deberá devolver error (`"success": false`).

---

## REQ-09 — Formatos de respuesta JSON del API (contrato obligatorio)

Todos los endpoints responden JSON con estos formatos exactos.

### REQ-09.1 — Operación general exitosa

```json
{
    "success": true,
    "message": "Operación realizada correctamente"
}
```

### REQ-09.2 — Operación con error

```json
{
    "success": false,
    "message": "Descripción clara del error"
}
```

### REQ-09.3 — Login exitoso (`POST /api/auth/login.php`)

La `foto` va como **URL completa**.

```json
{
    "success": true,
    "message": "Inicio de sesión exitoso",
    "token": "TOKEN_GENERADO",
    "usuario": {
        "id": 1,
        "nombre_de_usuario": "admin",
        "foto": ""
    }
}
```

### REQ-09.4 — Login con credenciales incorrectas

```json
{
    "success": false,
    "message": "Usuario o clave incorrectos."
}
```

### REQ-09.5 — Listado de contactos (`GET /api/contactos/listar.php`)

```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "nombre": "Ana",
            "apellido": "López",
            "telefono": "9611234567",
            "email": "ana@correo.com",
            "direccion": "Av. Central #123",
            "notas": "Compañera de clase",
            "foto": ""
        }
    ]
}
```

### REQ-09.6 — Detalle de contacto y perfil

Aplica a `GET /api/contactos/detalle.php?id=1` y a `GET /api/auth/perfil.php`.

```json
{
    "success": true,
    "data": {
        "id": 1,
        "nombre": "Ana",
        "apellido": "López",
        "telefono": "9611234567",
        "email": "ana@correo.com",
        "direccion": "Av. Central #123",
        "notas": "Compañera de clase",
        "foto": ""
    }
}
```

### Qué formato usa cada endpoint

El documento del profesor define los formatos anteriores; esta tabla indica a cuál corresponde cada endpoint (los que no tienen formato propio usan el general).

| Endpoint | Éxito | Error |
|---|---|---|
| `POST /api/auth/login.php` | REQ-09.3 | REQ-09.4 |
| `POST /api/auth/registrar.php` | REQ-09.1 | REQ-09.2 |
| `GET /api/auth/perfil.php` | REQ-09.6 | REQ-09.2 |
| `POST /api/auth/editar.php` | REQ-09.1 | REQ-09.2 |
| `POST /api/auth/logout.php` | REQ-09.1 | REQ-09.2 |
| `GET /api/contactos/listar.php` | REQ-09.5 | REQ-09.2 |
| `GET /api/contactos/detalle.php?id=1` | REQ-09.6 | REQ-09.2 |
| `POST /api/contactos/crear.php` | REQ-09.1 | REQ-09.2 |
| `POST /api/contactos/actualizar.php` | REQ-09.1 | REQ-09.2 |
| `POST /api/contactos/eliminar.php` | REQ-09.1 | REQ-09.2 |

### Notas del contrato

- La clave `success` es booleana (`true` / `false`) y está en **todas** las respuestas.
- `message` es siempre una cadena clara; el Front-End lo muestra al usuario.
- `foto` siempre es la **URL pública completa** (cadena vacía `""` si no hay imagen).
- Un contacto ajeno o inexistente, o un token inválido/expirado, devuelve `"success": false` (REQ-08).

---

## REQ-10 — Endpoints obligatorios

**Nota técnica:** en este proyecto únicamente se utilizarán los métodos **GET y POST** para mayor facilidad de implementación, ya que PHP puebla automáticamente las variables superglobales `$_GET[]`, `$_POST[]` y `$_FILES[]` de forma nativa (evitando el procesamiento manual de flujos binarios o restricciones de métodos PUT/DELETE en hostings compartidos al enviar archivos `multipart/form-data`).

**Recordatorio:** en envíos `FormData`, **no fijar manualmente el header `Content-Type`** en JavaScript, para que el navegador genere automáticamente el `boundary`.

| Método | Endpoint | Tipo de envío | Parámetros de entrada | Descripción |
|---|---|---|---|---|
| POST | `/api/auth/login.php` | `application/json` | `nombre_de_usuario`, `password` | Inicia sesión y devuelve token |
| POST | `/api/auth/registrar.php` | `multipart/form-data` | `nombre_de_usuario`, `password`, `foto` (opcional) | Registra nuevo usuario |
| GET | `/api/auth/perfil.php` | Header Token | (Ninguno) | Devuelve datos del usuario autenticado |
| POST | `/api/auth/editar.php` | `multipart/form-data` | `nombre_de_usuario`, `password` (opc), `foto` (opc) | Actualiza datos del usuario |
| POST | `/api/auth/logout.php` | `application/json` | (Token en Header) | Invalida/borra el token en BD |
| GET | `/api/contactos/listar.php` | Header Token | (Ninguno) | Lista los contactos del usuario |
| GET | `/api/contactos/detalle.php?id=1` | Query + Token | `id` por URL (`$_GET['id']`) | Obtiene un contacto específico |
| POST | `/api/contactos/crear.php` | `multipart/form-data` | `nombre`, `telefono`, `foto` (obligatorios); `apellido`, `email`, `direccion`, `notas` (opc) | Crea un nuevo contacto |
| POST | `/api/contactos/actualizar.php` | `multipart/form-data` | `id`, `nombre`, `telefono` (obligatorios); `foto`, `apellido`, `email`, `direccion`, `notas` (opc) | Actualiza un contacto existente |
| POST | `/api/contactos/eliminar.php` | `application/json` | `id` en el cuerpo JSON | Elimina un contacto |

---

## REQ-11 — Campos mínimos del contacto

| Campo | Obligatorio al crear | Obligatorio al editar |
|---|---|---|
| `nombre` | ✔️ | ✔️ |
| `apellido` | ❌ | ❌ |
| `telefono` | ✔️ | ✔️ |
| `email` | ❌ | ❌ |
| `direccion` | ❌ | ❌ |
| `notas` | ❌ | ❌ |
| `foto` | ✔️ | ❌ (conserva la anterior si no se envía) |

---

## REQ-12 — Subida de imágenes

- Se realizará mediante `multipart/form-data` en los endpoints correspondientes.
- Formatos permitidos: **JPG, PNG, WEBP** (validados tanto en Front-End como en Back-End).
- Las imágenes deberán guardarse físicamente en `/api/uploads/usuarios/` y `/api/uploads/contactos/`, **almacenando en la base de datos y devolviendo en el JSON su URL pública completa**.

---

## REQ-13 — Base de datos

### Tabla `usuarios`

| Campo | Tipo | Características |
|---|---|---|
| `id` | INT | PRIMARY KEY AUTO_INCREMENT |
| `nombre_de_usuario` | VARCHAR(50) | UNIQUE NOT NULL |
| `password` | VARCHAR(255) | NOT NULL (hash con `password_hash`) |
| `foto` | VARCHAR(255) | NULL |
| `token` | VARCHAR(255) | NULL |
| `token_expiracion` | DATETIME | NULL |
| `fecha_registro` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

### Tabla `contactos`

| Campo | Tipo | Características |
|---|---|---|
| `id` | INT | PRIMARY KEY AUTO_INCREMENT |
| `usuario_id` | INT | NOT NULL, FOREIGN KEY hacia `usuarios(id)` |
| `nombre` | VARCHAR(100) | NOT NULL |
| `apellido` | VARCHAR(100) | NULL |
| `telefono` | VARCHAR(20) | NOT NULL |
| `email` | VARCHAR(120) | NULL |
| `direccion` | VARCHAR(255) | NULL |
| `notas` | TEXT | NULL |
| `foto` | VARCHAR(255) | NOT NULL |
| `fecha_creacion` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

---

## REQ-14 — Diseño

- Se permite el uso de **CSS propio, Bootstrap o Tailwind CSS**.
- La interfaz debe ser **clara, responsiva** y contar con **navegación consistente** entre vistas:
  - Login
  - Registro
  - Listado de Contactos
  - Crear/Editar Contacto
  - Detalle de Contacto
  - Perfil de Usuario

---

## REQ-15 — Publicación y repositorio único

| Componente | Requisito obligatorio |
|---|---|
| Repositorio único (monorepo) | Público en GitHub conteniendo las carpetas `/frontend` y `/backend` en la raíz, con `README.md` (integrantes, roles, descripción). Todos los integrantes deberán reflejar participación real mediante commits desde su cuenta de GitHub (es responsabilidad de cada integrante que su cuenta refleje su nombre). |
| Front-End publicado | GitHub Pages (`https://usuario.github.io/repositorio/`) |
| Back-End publicado | Hosting PHP o VPS real en internet con soporte de peticiones API externas (ej. AlwaysData, AwardSpace, Railway, Render o VPS propio). No se aceptan entornos en localhost ni con túneles (ngrok, etc.), ni hostings con bloqueo anti-bot JS como InfinityFree. |