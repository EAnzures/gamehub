<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
$registros = ejecutar($conexion, 'SELECT * FROM torneos WHERE activo=1 ORDER BY idTorneo DESC')->fetchAll();
responder(['estado'=>'ok','total'=>count($registros),'datos'=>$registros]);
