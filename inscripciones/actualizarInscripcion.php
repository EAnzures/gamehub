<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$datos = datosEntrada();
$id = entero($datos, 'id');
$notas = texto($datos, 'notas', 300, false);
buscar($conexion, 'SELECT idInscripcion FROM inscripciones WHERE idInscripcion=?', [$id]);
ejecutar($conexion, 'UPDATE inscripciones SET notas=? WHERE idInscripcion=?', [$notas,$id]);
responder(['estado'=>'ok','mensaje'=>'Notas actualizadas. Para cambiar participante o torneo, cancela y crea otra inscripción.']);
