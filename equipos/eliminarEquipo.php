<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$id = entero(datosEntrada(), 'id');
buscar($conexion, 'SELECT idEquipo FROM equipos WHERE idEquipo=? AND activo=1', [$id]);
ejecutar($conexion, 'UPDATE equipos SET activo=0 WHERE idEquipo=?', [$id]);
responder(['estado'=>'ok','mensaje'=>'Registro dado de baja. Las inscripciones anteriores se conservan.']);
