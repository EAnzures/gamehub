<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/funcionesEquipo.php';
$datos = datosEntrada();
$id = entero($datos, 'id');
[$nombre,$etiqueta,$capitan,$integrantes] = validarEquipo($datos);
$conexion->exec('BEGIN IMMEDIATE');
try {
    obtenerEquipo($conexion, $id);
    ejecutar($conexion, 'UPDATE equipos SET nombreEquipo=?,etiqueta=?,idCapitan=? WHERE idEquipo=?', [$nombre,$etiqueta,$capitan,$id]);
    ejecutar($conexion, 'DELETE FROM integrantes WHERE idEquipo=?', [$id]);
    foreach ($integrantes as $jugador) ejecutar($conexion, 'INSERT INTO integrantes VALUES (?,?)', [$id,$jugador]);
    $conexion->exec('COMMIT');
} catch (Throwable $error) {
    $conexion->exec('ROLLBACK');
    throw $error;
}
responder(['estado'=>'ok','mensaje'=>'Equipo actualizado. Las plantillas ya inscritas no cambian.']);
