<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$id = entero(datosEntrada(), 'id');
buscar($conexion, 'SELECT idInscripcion FROM inscripciones WHERE idInscripcion=?', [$id]);
// ON DELETE CASCADE libera también los jugadores ocupados por esta inscripción.
ejecutar($conexion, 'DELETE FROM inscripciones WHERE idInscripcion=?', [$id]);
responder(['estado'=>'ok','mensaje'=>'Inscripción eliminada y lugar liberado.']);
