<?php

/**
 * Cargador mínimo de variables de entorno (.env) sin dependencias externas.
 *
 * Busca el archivo en dos ubicaciones, en este orden:
 *
 *   1. Un nivel por encima de la raíz del sitio: en producción queda fuera del
 *      docroot, así que no se puede pedir por HTTP.
 *   2. `backend/.env`, al lado de la carpeta `api/`, que es lo que se usa en
 *      desarrollo local.
 *
 * Ignora los comentarios de línea completa y los comentarios al final del
 * valor, y no sobrescribe variables que ya existan en el entorno real (Docker,
 * hosting, `putenv`, etc.).
 */
function cargarEnv(?string $ruta = null, bool $recargar = false): void
{
    static $cargado = false;

    if ($cargado && !$recargar) {
        return;
    }

    $cargado = true;

    if ($ruta === null) {
        // Primero fuera del docroot (producción: nadie puede pedirlo por HTTP),
        // después al lado de api/ (desarrollo: backend/.env).
        foreach ([
            dirname(__DIR__, 3) . '/.env',
            dirname(__DIR__, 2) . '/.env',
        ] as $candidata) {
            if (is_readable($candidata)) {
                $ruta = $candidata;
                break;
            }
        }
    }

    if ($ruta === null || !is_readable($ruta)) {
        return;
    }

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);

        // Compatible con PHP 7.4: str_starts_with() es de PHP 8.0 (REQ-05).
        if ($linea === '' || strpos($linea, '#') === 0) {
            continue;
        }

        [$clave, $valor] = array_pad(explode('=', $linea, 2), 2, null);

        if ($valor === null || trim($clave) === '') {
            continue;
        }

        $clave = trim($clave);
        $valor = trim($valor);

        // Valor entre comillas: se respeta tal cual y puede contener '#'.
        if ($valor !== '' && ($valor[0] === '"' || $valor[0] === "'")) {
            $comilla = $valor[0];
            $cierre = strrpos($valor, $comilla);

            $valor = $cierre !== false && $cierre > 0
                ? substr($valor, 1, $cierre - 1)
                : substr($valor, 1);
        } else {
            // Comentario en línea: '#' precedido de espacio, como en
            // "DB_HOST=127.0.0.1 # localhost".
            $valor = (string) preg_replace('/\s+#.*$/', '', $valor);
        }

        $valor = trim($valor);

        if (getenv($clave) !== false) {
            continue;
        }

        putenv("$clave=$valor");
        $_ENV[$clave] = $valor;
    }
}
