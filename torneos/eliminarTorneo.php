<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$id = entero(datosEntrada(), 'id');
buscar($conexion, 'SELECT idTorneo FROM torneos WHERE idTorneo=? AND activo=1', [$id]);
ejecutar($conexion, 'UPDATE torneos SET activo=0 WHERE idTorneo=?', [$id]);
responder(['estado'=>'ok','mensaje'=>'Registro dado de baja. Las inscripciones anteriores se conservan.']);
