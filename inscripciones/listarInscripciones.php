<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('GET');
require __DIR__ . '/conexion.php';
if (isset($_GET['idTorneo']) && $_GET['idTorneo'] !== '') {
    $resultado = ejecutar($conexion, 'SELECT * FROM inscripciones WHERE idTorneo=? ORDER BY idInscripcion DESC', [entero($_GET,'idTorneo')]);
} else {
    $resultado = ejecutar($conexion, 'SELECT * FROM inscripciones ORDER BY idInscripcion DESC');
}
$filas = $resultado->fetchAll();
foreach ($filas as &$fila) $fila['plantilla'] = json_decode($fila['plantilla'], true);
unset($fila);
responder(['estado'=>'ok','total'=>count($filas),'datos'=>$filas]);
