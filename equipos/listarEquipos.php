<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
require __DIR__ . '/funcionesEquipo.php';
$ids = ejecutar($conexion, 'SELECT idEquipo FROM equipos WHERE activo=1 ORDER BY idEquipo DESC')->fetchAll(PDO::FETCH_COLUMN);
$equipos = [];
foreach ($ids as $id) $equipos[] = obtenerEquipo($conexion, $id);
responder(['estado'=>'ok','total'=>count($equipos),'datos'=>$equipos]);
