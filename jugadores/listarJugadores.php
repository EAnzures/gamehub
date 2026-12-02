<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
$registros = ejecutar($conexion, 'SELECT * FROM jugadores WHERE activo=1 ORDER BY idJugador DESC')->fetchAll();
responder(['estado'=>'ok','total'=>count($registros),'datos'=>$registros]);
