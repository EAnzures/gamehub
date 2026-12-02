<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
require __DIR__ . '/funcionesEquipo.php';
responder(['estado'=>'ok','datos'=>obtenerEquipo($conexion, entero(datosEntrada(),'id'))]);
