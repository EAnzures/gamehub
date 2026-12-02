<?php
// Un proceso por servicio. Solo se publican endpoints y archivos del cliente.
$raiz = dirname(__DIR__);
$servicio = getenv('GAMEHUB_SERVICIO') ?: '';
$ruta = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (str_contains($ruta, '..') || str_contains($ruta, '\\') || str_contains($ruta, "\0")) { http_response_code(404); exit; }
if ($ruta === '/' || $ruta === '/index.php') { require $raiz . '/index.php'; return true; }
if (in_array($ruta, ['/comun/configPublica.php', '/comun/sesion.php'], true)) { require $raiz . $ruta; return true; }
if (preg_match('#^/web/[a-zA-Z0-9_.-]+\.(css|js|svg)$#', $ruta) && is_file($raiz . $ruta)) return false;
if (preg_match('#^/docs/(contratos/[a-z]+\.openapi\.json|api\.html)$#', $ruta) && is_file($raiz . $ruta)) return false;
if ($ruta === '/' . $servicio . '/' || $ruta === '/' . $servicio . '/index.php') { require $raiz . '/' . $servicio . '/index.php'; return true; }
if (preg_match('#^/' . preg_quote($servicio, '#') . '/(crear|listar|consultar|actualizar|eliminar|cancelar|cambiarEstado)[A-Za-z]+\.php$#', $ruta) || $ruta === '/' . $servicio . '/salud.php') {
    if (is_file($raiz . $ruta)) { require $raiz . $ruta; return true; }
}
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['estado'=>'error','mensaje'=>'Ruta no disponible en este servicio.']);
