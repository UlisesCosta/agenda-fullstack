
<?php


function cargarEnv(): void
{
    static $cargado = false;

    if ($cargado) {
        return;
    }

    $cargado = true;
    $ruta = dirname(__DIR__,2) . '/.env';

    if (!is_readable($ruta)) {
        return;
    }

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);

        if ($linea === '' || str_starts_with($linea, '#')) {
            continue;
        }

        [$clave, $valor] = array_pad(explode('=', $linea, 2), 2, null);

        if ($valor === null || trim($clave) === '') {
            continue;
        }

        $clave = trim($clave);
        $valor = trim($valor, " \t\n\r\0\x0B\"'");

        if (getenv($clave) !== false) {
            continue;
        }

        putenv("$clave=$valor");
        $_ENV[$clave] = $valor;
    }
}
