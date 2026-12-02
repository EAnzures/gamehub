<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
$fila = buscar($conexion, 'SELECT * FROM inscripciones WHERE idInscripcion=?', [entero(datosEntrada(),'id')]);
$fila['plantilla'] = json_decode($fila['plantilla'], true);
responder(['estado'=>'ok','datos'=>$fila]);
