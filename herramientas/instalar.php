<?php
// Solo consola: no se expone un instalador público en el navegador.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$raiz = dirname(__DIR__);
foreach (['pdo_sqlite','curl','mbstring'] as $extension) {
    if (!extension_loaded($extension)) { fwrite(STDERR, "Activa la extensión $extension en php.ini.\n"); exit(1); }
}
$archivoConfig = getenv('GAMEHUB_CONFIG') ?: $raiz . '/configuracion.php';
if (!is_file($archivoConfig)) {
    $config = require $raiz . '/configuracion.ejemplo.php';
    $config['claveAdmin'] = bin2hex(random_bytes(24));
    $config['claveServicios'] = bin2hex(random_bytes(24));
    file_put_contents($archivoConfig, "<?php\nreturn " . var_export($config, true) . ";\n");
    echo "Configuración creada. Tu clave de acceso está en configuracion.php (claveAdmin).\n";
}
$carpeta = getenv('GAMEHUB_DATOS') ?: $raiz . '/datos';
if (!is_dir($carpeta)) mkdir($carpeta, 0770, true);
foreach (['jugadores','equipos','torneos','inscripciones'] as $servicio) {
    $bd = new PDO('sqlite:' . $carpeta . '/' . $servicio . '.sqlite');
    $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $bd->exec('PRAGMA foreign_keys=ON; PRAGMA journal_mode=WAL;');
    $bd->exec(file_get_contents($raiz . '/' . $servicio . '/bd_' . $servicio . '.sql'));
    echo "Base de $servicio lista (se conservaron los registros existentes).\n";
}
