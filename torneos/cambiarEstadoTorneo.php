<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
$datos = datosEntrada();
$id = entero($datos, 'id');
$estado = texto($datos, 'estado', 20);
// Ciclo de vida del torneo: solo se permiten estas transiciones.
$transiciones = [
    'Proximo'=>['Abierto','Cancelado'], 'Abierto'=>['Proximo','En curso','Cancelado'],
    'En curso'=>['Finalizado','Cancelado'], 'Finalizado'=>[], 'Cancelado'=>[],
];
$conexion->exec('BEGIN IMMEDIATE');
try {
    $torneo = buscar($conexion, 'SELECT * FROM torneos WHERE idTorneo=? AND activo=1', [$id]);
    if (!in_array($estado, $transiciones[$torneo['estado']], true)) throw new FalloApi('Ese cambio de estado no está permitido.', 409);
    if ($estado === 'Abierto' && $torneo['fechaInicio'] < date('Y-m-d')) throw new FalloApi('Actualiza la fecha antes de abrir inscripciones.', 409);
    ejecutar($conexion, 'UPDATE torneos SET estado=? WHERE idTorneo=?', [$estado,$id]);
    $conexion->exec('COMMIT');
} catch (Throwable $error) {
    $conexion->exec('ROLLBACK');
    throw $error;
}
responder(['estado'=>'ok','mensaje'=>'Estado del torneo actualizado.']);
