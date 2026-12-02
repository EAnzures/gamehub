<?php
require_once __DIR__ . '/../comun/ClienteServicios.php';

function validarEquipo(array $datos): array {
    $nombre = texto($datos, 'nombreEquipo', 100);
    $etiqueta = strtoupper(texto($datos, 'etiqueta', 8));
    if (!preg_match('/^[A-Z0-9]{2,8}$/', $etiqueta)) throw new FalloApi('La etiqueta requiere 2 a 8 letras o números.', 422);
    $capitan = entero($datos, 'idCapitan');
    $integrantes = $datos['integrantes'] ?? '';
    if (is_string($integrantes)) $integrantes = explode(',', $integrantes);
    if (!is_array($integrantes) || count($integrantes) < 1 || count($integrantes) > 10) throw new FalloApi('El equipo debe tener entre 1 y 10 integrantes.', 422);
    $ids = [];
    foreach ($integrantes as $valor) $ids[] = entero(['id' => is_string($valor) ? trim($valor) : $valor], 'id');
    if (count(array_unique($ids)) !== count($ids)) throw new FalloApi('No repitas jugadores en el equipo.', 422);
    if (!in_array($capitan, $ids, true)) throw new FalloApi('El capitán debe estar entre los integrantes.', 422);
    $cliente = new ClienteServicios();
    foreach ($ids as $id) $cliente->consultar('jugadores', 'consultarJugador.php', ['id' => $id]);
    return [$nombre, $etiqueta, $capitan, $ids];
}

function obtenerEquipo(PDO $conexion, int $id): array {
    $equipo = buscar($conexion, 'SELECT * FROM equipos WHERE idEquipo=? AND activo=1', [$id]);
    $equipo['integrantes'] = ejecutar($conexion, 'SELECT idJugador FROM integrantes WHERE idEquipo=? ORDER BY idJugador', [$id])->fetchAll(PDO::FETCH_COLUMN);
    return $equipo;
}
