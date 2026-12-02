<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$id = entero(datosEntrada(), 'id');
buscar($conexion, 'SELECT idJugador FROM jugadores WHERE idJugador=? AND activo=1', [$id]);
ejecutar($conexion, 'UPDATE jugadores SET activo=0 WHERE idJugador=?', [$id]);
responder(['estado'=>'ok','mensaje'=>'Registro dado de baja. Las inscripciones anteriores se conservan.']);
