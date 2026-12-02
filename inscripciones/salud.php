<?php
require_once __DIR__ . '/../comun/funciones.php';
permitirOrigen();
require __DIR__ . '/conexion.php';
$conexion->query('SELECT 1');
responder(['estado'=>'ok','servicio'=>'inscripciones']);
