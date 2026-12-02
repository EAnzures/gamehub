<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/validarJugador.php';
$datos = datosEntrada();
$id = entero($datos, 'id');
$valores = validarJugador($datos);
buscar($conexion, 'SELECT idJugador FROM jugadores WHERE idJugador=? AND activo=1', [$id]);
$valores[] = $id;
ejecutar($conexion, 'UPDATE jugadores SET nombre=?,nickname=?,correo=? WHERE idJugador=? AND activo=1', $valores);
responder(['estado'=>'ok','mensaje'=>'Jugador actualizado correctamente.']);
