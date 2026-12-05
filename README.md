# Agenda de Contactos

Aplicación web full stack para gestionar contactos personales. Cada usuario se registra,
inicia sesión y administra únicamente sus propios contactos: crear, consultar, editar y
eliminar, con foto de perfil y foto por contacto.

El sistema está dividido en un **front-end desacoplado** (Vue 3) y un **back-end tipo API
REST** (PHP nativo + MySQL/MariaDB). Ambos se comunican por HTTP y se autentican con un
token propio enviado en el header `Authorization`.

## Enlaces

| Recurso | URL |
| --- | --- |
| Aplicación publicada (GitHub Pages) | https://ulisescosta.github.io/agenda-fullstack/ |
| API publicada | https://agenda-normi.alwaysdata.net/api |
| Repositorio | https://github.com/UlisesCosta/agenda-fullstack |
| Configuración del API en el front-end | [`frontend/public/config.json`](./frontend/public/config.json) |

La URL del API vive en un solo lugar, `frontend/public/config.json`, y el front-end la lee
en tiempo de ejecución. Cambiarla no requiere modificar ni recompilar componentes.

## Equipo

| Integrante | Rol | Responsabilidades |
| --- | --- | --- |
| Ulises Estanislao Hernandez Costa | Líder técnico, base del proyecto y autenticación | Esqueleto del front-end y del back-end, autenticación (login, registro, perfil, logout), vistas de Login y Registro, base de datos, despliegue e integración final |
| Fredy Alexander de la Cruz Gomez | Front-end de contactos y perfil | Vistas de Listado, Detalle, Crear/Editar contacto y Perfil de usuario; consumo del API y validación de formularios |
| Ernesto Jaciel Gonzalez Perez | Back-end de contactos | Endpoints CRUD de contactos, edición de usuario, subida de imágenes y validaciones del servidor |

## Tecnologías

**Front-end**

- Vue 3 con Composition API y `<script setup>`
- Vue Router
- Pinia
- Vite
- CSS propio, sin frameworks

**Back-end**

- PHP 7.4+ / 8+ (nativo)
- PDO con sentencias preparadas
- MySQL / MariaDB

**Publicación**

- Front-end: GitHub Pages
- Back-end: hosting PHP con acceso SSH

## Funcionalidades

- Registro e inicio de sesión de usuarios.
- Autenticación con token propio guardado en la base de datos, sin JWT ni sesiones PHP, enviado en el header `Authorization: Bearer TOKEN`.
- CRUD completo de contactos, aislado por usuario.
- Subida de imágenes JPG, PNG y WEBP para perfil y contactos, validada en el front-end y en el back-end.
- Perfil de usuario editable.
- Mensajes de éxito y error devueltos por el API y mostrados en la interfaz.
- Interfaz responsiva con navegación consistente entre vistas.

## Estructura del repositorio

```
/agenda-fullstack
├── README.md
├── requisitos.md                 # Especificación funcional del sistema
├── tareas.md                     # Reparto y avance de tareas
├── .gitignore
├── /frontend                     # Proyecto Vue 3
│   ├── /public
│   │   └── config.json           # URL base del API (se lee en tiempo de ejecución)
│   ├── /src
│   │   ├── /config               # api.js (getApiUrl, apiFetch, ApiError)
│   │   ├── /router               # Rutas y guardas de sesión
│   │   ├── /stores               # Pinia (auth) con persistencia en localStorage
│   │   ├── /services             # auth.js y contactos.js (llamadas al API)
│   │   ├── /components           # AppAlert.vue, FotoAvatar.vue
│   │   ├── /layout               # AppLayout.vue (navegación común)
│   │   ├── /utils                # validators.js
│   │   ├── /views                # Login, Registro, Contactos, Detalle, Formulario, Perfil
│   │   ├── /assets               # main.css
│   │   └── main.js
│   ├── index.html
│   ├── package.json
│   └── vite.config.js
└── /backend                      # API REST en PHP
    ├── .env.example              # Plantilla de credenciales (el .env real no se versiona)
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
        │   ├── database.php      # Conexión PDO (lee DB_* del entorno)
        │   ├── env.php           # Cargador de backend/.env
        │   ├── cors.php          # CORS y preflight OPTIONS
        │   ├── auth.php          # Validación del token propio
        │   ├── helpers.php       # Respuestas JSON, validaciones y subida de imágenes
        │   └── schema.sql        # CREATE TABLE de usuarios y contactos
        └── /uploads
            ├── /usuarios
            └── /contactos
```

## API

Solo se utilizan los métodos **GET** y **POST**. Los endpoints protegidos requieren el
header `Authorization: Bearer TOKEN`.

| Método | Endpoint | Envío | Descripción |
| --- | --- | --- | --- |
| POST | `/api/auth/login.php` | JSON | Inicia sesión y devuelve el token |
| POST | `/api/auth/registrar.php` | multipart/form-data | Registra un nuevo usuario |
| GET | `/api/auth/perfil.php` | Token | Datos del usuario autenticado |
| POST | `/api/auth/editar.php` | multipart/form-data | Actualiza los datos del usuario |
| POST | `/api/auth/logout.php` | Token | Invalida el token |
| GET | `/api/contactos/listar.php` | Token | Lista los contactos del usuario |
| GET | `/api/contactos/detalle.php?id=1` | Token | Detalle de un contacto |
| POST | `/api/contactos/crear.php` | multipart/form-data | Crea un contacto |
| POST | `/api/contactos/actualizar.php` | multipart/form-data | Actualiza un contacto |
| POST | `/api/contactos/eliminar.php` | JSON | Elimina un contacto |

### Formato de respuesta

Todas las respuestas son JSON con `success` y `message`; los datos van en `data`.

```json
{ "success": true, "message": "Operación realizada correctamente" }
```

```json
{ "success": false, "message": "Descripción clara del error" }
```

El detalle completo de cada respuesta (login, listado, detalle y perfil) está en
[`requisitos.md`](./requisitos.md).

### Configuración de la URL del API

El front-end no contiene direcciones escritas en los componentes: `getApiUrl()` lee
`./config.json` en tiempo de ejecución y memoriza el valor durante la vida de la página.

```json
{
    "API_URL": "https://agenda-normi.alwaysdata.net/api"
}
```

- Ese archivo es el único lugar donde se define la URL base del API.
- Para trabajar contra un back-end local se cambia el valor a `http://127.0.0.1:8000/api`; para publicar, al hosting real.
- Al cambiar el archivo en desarrollo alcanza con recargar la página; en el sitio publicado hay que volver a desplegar, porque `dist/config.json` es una copia del archivo versionado.

## Instalación y ejecución local

### Requisitos previos

- Node.js 20.19+ o 22.12+ y npm (lo requiere Vite 8)
- PHP 7.4+ / 8+ con la extensión `pdo_mysql`
- MySQL o MariaDB

### 1. Clonar el repositorio

```bash
git clone https://github.com/UlisesCosta/agenda-fullstack.git
cd agenda-fullstack
```

### 2. Back-end

1. Crear la base de datos y las tablas:

```bash
mysql -u root -e "CREATE DATABASE agenda_contactos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root agenda_contactos < backend/api/config/schema.sql
```

2. Crear `backend/.env` a partir de la plantilla y completar las credenciales. El archivo real está en `.gitignore` y no se versiona. Es obligatorio: el API no deduce ninguna base de datos.

```bash
cp backend/.env.example backend/.env
```

| Variable | Ejemplo | Descripción |
| --- | --- | --- |
| `DB_HOST` | `127.0.0.1` | Host de MySQL / MariaDB |
| `DB_PORT` | `3306` | Puerto |
| `DB_NAME` | `agenda_contactos` | Nombre de la base del proyecto |
| `DB_USER` | `root` | Usuario |
| `DB_PASSWORD` | *(vacío)* | Contraseña |
| `API_PUBLIC_URL` | `https://cuenta.alwaysdata.net/api` | URL pública del API; se usa para armar la URL completa de las fotos. Si falta, se deduce del `Host` de la petición. |

Si falta el archivo o alguna de las cuatro primeras variables, el API responde
`{"success":false,"message":"Falta la configuración de la base de datos: ..."}` en lugar de
conectarse a una base equivocada. Las variables de entorno del proceso tienen prioridad
sobre el archivo.

3. Verificar que las carpetas `backend/api/uploads/usuarios` y `backend/api/uploads/contactos` tengan permisos de escritura. Se conservan en el repositorio mediante `.gitkeep`.
4. Servir la carpeta `backend` con PHP o con Apache/XAMPP:

```bash
php -S 127.0.0.1:8000 -t backend
```

El API queda disponible en `http://127.0.0.1:8000/api`.

### 3. Front-end

```bash
cd frontend
npm install
```

Revisar `frontend/public/config.json` y apuntar `API_URL` al API que se va a consumir.

Iniciar en modo desarrollo:

```bash
npm run dev
```

Generar la versión de producción:

```bash
npm run build
```

## Publicación

El despliegue está automatizado con GitHub Actions:

| Workflow | Se dispara con | Qué hace |
| --- | --- | --- |
| `.github/workflows/deploy-frontend.yml` | cambios en `frontend/` sobre `main` | Instala dependencias, valida `config.json`, compila y publica `dist` en GitHub Pages |
| `.github/workflows/deploy-backend.yml` | cambios en `backend/` sobre `main` | Valida la sintaxis PHP y publica `backend/api` por SSH |

### Configuración inicial

1. **GitHub Pages:** *Settings → Pages → Build and deployment → Source: GitHub Actions*.
2. **URL del API:** editar `frontend/public/config.json` con la URL publicada. El workflow no modifica ese archivo.
3. **Back-end:** crear el sitio (tipo PHP) apuntando a `~/www`, la base de datos y el usuario MySQL, y cargar la clave pública SSH en el panel. El PHP del hosting necesita las extensiones `pdo_mysql` y `mbstring` habilitadas.

### Secretos y variables del despliegue

| Nombre | Tipo | Valor |
| --- | --- | --- |
| `API_PUBLIC_URL` | Variable | Igual que la URL del API: `https://cuenta.alwaysdata.net/api` |
| `DB_PORT` | Variable | `3306` |
| `ALWAYSDATA_TARGET_DIR` | Variable | `/home/CUENTA/www` (o `~/www`) |
| `ALWAYSDATA_SSH_HOST` | Secreto | `ssh-cuenta.alwaysdata.net` |
| `ALWAYSDATA_SSH_USER` | Secreto | `cuenta` |
| `ALWAYSDATA_SSH_KEY` | Secreto | Clave privada SSH del despliegue |
| `DB_HOST` | Secreto | `mysql-cuenta.alwaysdata.net` |
| `DB_NAME` | Secreto | Base de datos del hosting |
| `DB_USER` | Secreto | Usuario MySQL del hosting |
| `DB_PASSWORD` | Secreto | Contraseña de ese usuario |

Notas del despliegue:

- El `.env` de producción no vive en el repositorio: el workflow lo genera en el runner a partir de los secretos y lo escribe un nivel por encima de la raíz del sitio, fuera del docroot y con permisos `600`. `env.php` lo busca ahí primero y, si no está, en `backend/.env` para desarrollo local.
- El despliegue no usa `--delete`, para no borrar las fotos ya subidas en `api/uploads/`.
- En `vite.config.js` está configurado `base: './'`, para que los recursos y `./config.json` carguen bajo el subdirectorio de GitHub Pages.

## Interoperabilidad

El front-end funciona con cualquier back-end que respete las rutas, los parámetros y las
estructuras JSON descritas en este documento, y viceversa, sin modificar código fuente: la
dirección del API se cambia en `frontend/public/config.json`.
