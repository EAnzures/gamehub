<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/validarJugador.php';
$valores = validarJugador(datosEntrada());
ejecutar($conexion, 'INSERT INTO jugadores (nombre,nickname,correo) VALUES (?,?,?)', $valores);
responder(['estado'=>'ok','mensaje'=>'Jugador creado correctamente.','idJugador'=>(int)$conexion->lastInsertId()], 201);
