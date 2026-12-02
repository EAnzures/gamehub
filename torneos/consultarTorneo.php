<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
$id = entero(datosEntrada(), 'id');
$registro = buscar($conexion, 'SELECT * FROM torneos WHERE idTorneo=? AND activo=1', [$id]);
responder(['estado'=>'ok','datos'=>$registro]);
