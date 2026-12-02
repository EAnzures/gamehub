<?php
require_once __DIR__ . '/funciones.php';
permitirOrigen();
if ($_SERVER['REQUEST_METHOD'] === 'GET') responder(['estado'=>'ok', 'autenticado'=>sesionActiva()]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    throw new FalloApi('Usa GET o POST.', 405);
}
exigirOrigenSesion();
$datos = datosEntrada();
$accion = texto($datos, 'accion', 20);
if ($accion === 'ingresar') {
    $clave = texto($datos, 'clave', 500);
    if (!hash_equals(configuracion()['claveAdmin'], $clave)) throw new FalloApi('Clave incorrecta.', 401);
    abrirSesion();
    session_regenerate_id(true);
    $_SESSION = ['administrador'=>true, 'ultimaActividad'=>time()];
    session_write_close();
    responder(['estado'=>'ok', 'autenticado'=>true]);
}
if ($accion === 'salir') {
    abrirSesion();
    $_SESSION = [];
    session_destroy();
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', ['expires'=>time()-3600, 'path'=>'/', 'secure'=>$cookie['secure'], 'httponly'=>true, 'samesite'=>'Strict']);
    responder(['estado'=>'ok', 'autenticado'=>false]);
}
throw new FalloApi('Acción de sesión desconocida.', 422);
