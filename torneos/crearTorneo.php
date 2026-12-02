<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/validarTorneo.php';
$valores = validarTorneo(datosEntrada());
ejecutar($conexion, 'INSERT INTO torneos (nombreTorneo,videojuego,modalidad,fechaInicio,cupoMaximo,tamanoEquipo) VALUES (?,?,?,?,?,?)', $valores);
responder(['estado'=>'ok','mensaje'=>'Torneo creado en estado Proximo.','idTorneo'=>(int)$conexion->lastInsertId()], 201);
