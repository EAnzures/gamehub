<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/validarTorneo.php';
$datos = datosEntrada();
$id = entero($datos, 'id');
$valores = validarTorneo($datos);
$conexion->exec('BEGIN IMMEDIATE');
try {
    $actual = buscar($conexion, 'SELECT * FROM torneos WHERE idTorneo=? AND activo=1', [$id]);
    if (in_array($actual['estado'], ['Finalizado','Cancelado'], true)) throw new FalloApi('No se modifica un torneo finalizado o cancelado.', 409);
    if ($valores[2] !== $actual['modalidad'] || $valores[5] !== $actual['tamanoEquipo']) throw new FalloApi('La modalidad y el tamaño de equipo no cambian. Crea otro torneo.', 409);
    if ($valores[4] < $actual['cupoMaximo']) throw new FalloApi('El cupo solo puede aumentar para proteger las inscripciones.', 409);
    $valores[] = $id;
    ejecutar($conexion, 'UPDATE torneos SET nombreTorneo=?,videojuego=?,modalidad=?,fechaInicio=?,cupoMaximo=?,tamanoEquipo=? WHERE idTorneo=?', $valores);
    $conexion->exec('COMMIT');
} catch (Throwable $error) {
    $conexion->exec('ROLLBACK');
    throw $error;
}
responder(['estado'=>'ok','mensaje'=>'Torneo actualizado correctamente.']);
