# 📇 Agenda de Contactos — Full Stack

Aplicación web **Full Stack** para gestionar contactos personales. Cada usuario se registra, inicia sesión y administra **solo sus propios contactos** (crear, ver, editar y eliminar), con foto de perfil y foto por contacto.

El proyecto está dividido en un **Front-End desacoplado** (Vue 3) y un **Back-End tipo API REST** (PHP nativo + MySQL/MariaDB) que se comunican mediante peticiones HTTP y autenticación por token.

> Proyecto académico — Ingeniería en Sistemas Computacionales, TecNM campus Tuxtla Gutiérrez.

## 🔗 Enlaces

| Componente | URL |
|---|---|
| Front-End (GitHub Pages) | `https://USUARIO.github.io/NOMBRE-DEL-REPOSITORIO/` |
| Back-End (API) | `https://TU-API.alwaysdata.net/api` |

> Reemplazar con las URLs reales al publicar.

## 👥 Integrantes y roles

| Integrante | Rol | Responsabilidades |
|---|---|---|
| **Ulises Estanislao Hernandez Costa** | Líder técnico, base del proyecto y autenticación | Esqueleto del Front-End y del Back-End, autenticación (login, registro, perfil, logout), vistas de Login y Registro, base de datos, despliegue e integración final |
| **Fredy Alexander de la Cruz Gomez** | Front-End de contactos y perfil | Vistas de Listado, Detalle, Crear/Editar contacto y Perfil de usuario; consumo del API y validación de formularios |
| **Ernesto Jaciel Gonzalez Perez** | Back-End de contactos | Endpoints CRUD de contactos, edición de usuario, subida de imágenes y validaciones del servidor |

## 🧰 Tecnologías

**Front-End**
- Vue 3 (Composition API con `<script setup>`)
- Vue Router
- Pinia
- Vite
- CSS propio

**Back-End**
- PHP 7.4+ / 8+ (nativo)
- PDO con sentencias preparadas
- MySQL / MariaDB

**Publicación**
- Front-End: GitHub Pages
- Back-End: hosting PHP en internet

## ✨ Funcionalidades

- Registro e inicio de sesión de usuarios.
- Autenticación con **token propio** guardado en base de datos (sin JWT ni sesiones PHP), enviado en el header `Authorization: Bearer TOKEN`.
- CRUD completo de contactos, aislado por usuario.
- Subida de imágenes (JPG, PNG y WEBP) para perfil y contactos, validadas en Front-End y Back-End.
- Perfil de usuario editable.
- Mensajes de éxito y error devueltos por el API y mostrados en la interfaz.
- Interfaz responsiva con navegación consistente entre vistas.

## 📁 Estructura del repositorio

```
/nombre-del-repositorio
├── README.md
├── requisitos.md                 # Requisitos obligatorios del docente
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
        │   ├── cors.php          # CORS + preflight OPTIONS
        │   ├── auth.php          # Validación del token propio
        │   ├── helpers.php       # Respuestas JSON, validaciones y subida de imágenes
        │   └── schema.sql        # CREATE TABLE usuarios y contactos
        └── /uploads
            ├── /usuarios
            └── /contactos
```

## 🌐 Endpoints del API

Solo se utilizan los métodos **GET** y **POST**. Los endpoints protegidos requieren el header `Authorization: Bearer TOKEN`.

| Método | Endpoint | Envío | Descripción |
|---|---|---|---|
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

El detalle completo de cada respuesta (login, listado, detalle y perfil) está en [`requisitos.md`](./requisitos.md).

## ⚙️ Instalación y ejecución local

### Requisitos previos
- Node.js 20.19+ o 22.12+ y npm (requisito de Vite 8)
- PHP 7.4+ / 8+ con extensiones `pdo_mysql`
- MySQL o MariaDB

### 1. Clonar el repositorio

```bash
git clone https://github.com/USUARIO/NOMBRE-DEL-REPOSITORIO.git
cd NOMBRE-DEL-REPOSITORIO
```

### 2. Back-End

1. Crear la base de datos y las tablas:

```bash
mysql -u root -e "CREATE DATABASE agenda_contactos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root agenda_contactos < backend/api/config/schema.sql
```

2. Crear `backend/.env` a partir de la plantilla y completar las credenciales. El archivo real está en `.gitignore` y **no se versiona**. **Es obligatorio**: el API no adivina ninguna base de datos.

```bash
cp backend/.env.example backend/.env
```

| Variable | Ejemplo | Descripción |
|---|---|---|
| `DB_HOST` | `127.0.0.1` | Host de MySQL / MariaDB |
| `DB_PORT` | `3306` | Puerto |
| `DB_NAME` | `agenda_contactos` | Nombre de la base del proyecto |
| `DB_USER` | `root` | Usuario |
| `DB_PASSWORD` | *(vacío)* | Contraseña |
| `API_PUBLIC_URL` | `https://cuenta.alwaysdata.net/api` | URL pública del API; se usa para armar la URL completa de las fotos. Si falta, se deduce del `Host` de la petición. |

> Si falta el archivo o alguna de las cuatro primeras variables, el API responde `{"success":false,"message":"Falta la configuración de la base de datos: ..."}` en lugar de conectarse a una base equivocada. Las variables de entorno del proceso tienen prioridad sobre el archivo.

3. Verificar que las carpetas `backend/api/uploads/usuarios` y `backend/api/uploads/contactos` tengan permisos de escritura (se conservan en el repositorio mediante `.gitkeep`).
4. Servir la carpeta `backend` con PHP o con Apache/XAMPP:

```bash
php -S 127.0.0.1:8000 -t backend
```

El API queda disponible en `http://127.0.0.1:8000/api`.

### 3. Front-End

```bash
cd frontend
npm install
```

Editar `frontend/public/config.json` con la URL base del API:

```json
{
    "API_URL": "https://TU-API.alwaysdata.net/api"
}
```

> **Para publicar:** esta URL debe apuntar al hosting PHP real. El valor `http://localhost:8000/api` sirve solo para desarrollo local; `requisitos.md` (REQ-15) no acepta `localhost` ni túneles en la entrega.

> La URL del API **no se escribe en los componentes**: se lee en tiempo de ejecución desde `./config.json`, por lo que cambiarla no requiere recompilar.

Iniciar en modo desarrollo:

```bash
npm run dev
```

Generar la versión de producción:

```bash
npm run build
```

## 🚀 Publicación

El despliegue está automatizado con GitHub Actions:

| Workflow | Se dispara con | Qué hace |
|---|---|---|
| `.github/workflows/deploy-frontend.yml` | cambios en `frontend/` sobre `main` | Instala, valida `config.json`, compila y publica `dist` en GitHub Pages |
| `.github/workflows/deploy-backend.yml` | cambios en `backend/` sobre `main` | Valida la sintaxis PHP y publica `backend/api` en AlwaysData por SSH |

### Configuración única (una sola vez)

1. **GitHub Pages:** *Settings → Pages → Build and deployment → Source: **GitHub Actions***.
2. **URL del API:** editar `frontend/public/config.json` con la URL publicada. Es el único lugar donde vive (REQ-04). El repositorio guarda `http://localhost:8000/api` para desarrollo local y ese archivo se cambia antes de publicar. El workflow no lo modifica.
3. **Backend en AlwaysData:** crear el sitio (tipo PHP) apuntando a `~/www`, la base de datos y el usuario MySQL, y cargar la clave pública SSH en el panel. El PHP del hosting necesita las extensiones **`pdo_mysql`** y **`mbstring`** habilitadas.

### Secretos y variables del despliegue

| Nombre | Tipo | Valor |
|---|---|---|
| `API_PUBLIC_URL` | Variable | Igual que la URL del API: `https://cuenta.alwaysdata.net/api` |
| `DB_PORT` | Variable | `3306` |
| `ALWAYSDATA_TARGET_DIR` | Variable | `/home/CUENTA/www` (o `~/www`) |
| `ALWAYSDATA_SSH_HOST` | Secreto | `ssh-cuenta.alwaysdata.net` |
| `ALWAYSDATA_SSH_USER` | Secreto | `cuenta` |
| `ALWAYSDATA_SSH_KEY` | Secreto | Clave privada SSH del despliegue |
| `DB_HOST` | Secreto | `mysql-cuenta.alwaysdata.net` |
| `DB_NAME` | Secreto | Base de datos de AlwaysData |
| `DB_USER` | Secreto | Usuario MySQL de AlwaysData |
| `DB_PASSWORD` | Secreto | Contraseña de ese usuario |

El archivo `.env` de producción **no vive en el repositorio**: el workflow lo genera en el runner a partir de los secretos y lo escribe **un nivel por encima de la raíz del sitio**, fuera del docroot y con permisos `600`, así que no se puede descargar por HTTP. `env.php` lo busca ahí primero y, si no está, en `backend/.env` (desarrollo local). El despliegue no usa `--delete`, para no borrar las fotos ya subidas en `api/uploads/`.

- **Front-End:** en `vite.config.js` está configurado `base: './'` para que los recursos y `./config.json` carguen bajo el subdirectorio de GitHub Pages.
- **Back-End:** se publica en un hosting PHP real con soporte de peticiones externas, como exige REQ-15 (no se aceptan `localhost` ni túneles).

### Apuntar el frontend al API de otro equipo (REQ-01)

El docente puede usar este frontend contra el back-end de otro equipo **sin modificar código fuente**. Se cambia una sola línea:

```json
{ "API_URL": "https://api-equipo2.alwaysdata.net/api" }
```

Ningún componente conoce la URL: `apiFetch()` la lee de `./config.json` en tiempo de ejecución. En desarrollo alcanza con recargar la página; en el sitio publicado, `dist/config.json` es una copia del archivo versionado, así que el cambio se publica en el siguiente despliegue. Por eso el workflow **no** sobrescribe ese archivo.

## 🤝 Interoperabilidad

El Front-End de este proyecto funciona con el Back-End de cualquier otro equipo, y viceversa, **sin modificar código fuente**, ya que se respetan estrictamente las rutas, parámetros y estructuras JSON definidos en la especificación del proyecto.

## 📝 Control de versiones

- Repositorio único (monorepo) con las carpetas `/frontend` y `/backend` en la raíz.
- Cada integrante trabaja en ramas propias y realiza commits desde su cuenta de GitHub, reflejando su participación real.