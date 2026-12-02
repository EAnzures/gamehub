<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$id = entero(datosEntrada(), 'id');
$conexion->exec('BEGIN IMMEDIATE');
try {
    buscar($conexion, 'SELECT idInscripcion FROM inscripciones WHERE idInscripcion=?', [$id]);
    ejecutar($conexion, "UPDATE inscripciones SET estado='Cancelada' WHERE idInscripcion=?", [$id]);
    ejecutar($conexion, 'DELETE FROM ocupaciones WHERE idInscripcion=?', [$id]);
    $conexion->exec('COMMIT');
} catch (Throwable $error) {
    $conexion->exec('ROLLBACK');
    throw $error;
}
responder(['estado'=>'ok','mensaje'=>'Inscripción cancelada. Se liberó el cupo y los jugadores.']);
