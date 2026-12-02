<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/funcionesEquipo.php';
[$nombre,$etiqueta,$capitan,$integrantes] = validarEquipo(datosEntrada());
$conexion->exec('BEGIN IMMEDIATE');
try {
    ejecutar($conexion, 'INSERT INTO equipos (nombreEquipo,etiqueta,idCapitan) VALUES (?,?,?)', [$nombre,$etiqueta,$capitan]);
    $id = (int)$conexion->lastInsertId();
    foreach ($integrantes as $jugador) ejecutar($conexion, 'INSERT INTO integrantes VALUES (?,?)', [$id,$jugador]);
    $conexion->exec('COMMIT');
} catch (Throwable $error) {
    $conexion->exec('ROLLBACK');
    throw $error;
}
responder(['estado'=>'ok','mensaje'=>'Equipo creado correctamente.','idEquipo'=>$id], 201);
