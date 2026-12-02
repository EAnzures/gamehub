<?php
require_once __DIR__ . '/../comun/funciones.php';
iniciarApi('POST');
require __DIR__ . '/conexion.php';
require __DIR__ . '/../comun/ClienteServicios.php';
$datos = datosEntrada();
$idTorneo = entero($datos, 'idTorneo');
$idJugador = isset($datos['idJugador']) && $datos['idJugador'] !== '' ? entero($datos, 'idJugador') : null;
$idEquipo = isset($datos['idEquipo']) && $datos['idEquipo'] !== '' ? entero($datos, 'idEquipo') : null;
$notas = texto($datos, 'notas', 300, false);
if (($idJugador === null) === ($idEquipo === null)) throw new FalloApi('Envía un jugador o un equipo, no ambos.', 422);

// 1. Consultar las reglas del torneo mediante HTTP.
$cliente = new ClienteServicios();
$torneo = $cliente->consultar('torneos', 'consultarTorneo.php', ['id' => $idTorneo]);
if ($torneo['estado'] !== 'Abierto' || $torneo['fechaInicio'] < date('Y-m-d')) throw new FalloApi('El torneo no admite inscripciones.', 409);
$plantilla = [];
if ($torneo['modalidad'] === 'Por equipos') {
    if ($idEquipo === null) throw new FalloApi('Este torneo requiere un equipo.', 422);
    // 2. Consultar al servicio Equipos, no a su base de datos.
    $equipo = $cliente->consultar('equipos', 'consultarEquipo.php', ['id' => $idEquipo]);
    if (count($equipo['integrantes']) !== $torneo['tamanoEquipo']) throw new FalloApi('La plantilla no tiene el tamaño solicitado por el torneo.', 409);
    $participante = $equipo['nombreEquipo'];
    // 3. Validar en Jugadores a cada integrante y guardar una copia de la plantilla.
    foreach ($equipo['integrantes'] as $id) {
        $jugador = $cliente->consultar('jugadores', 'consultarJugador.php', ['id' => $id]);
        $plantilla[] = ['idJugador' => $jugador['idJugador'], 'nickname' => $jugador['nickname']];
    }
} else {
    if ($idJugador === null) throw new FalloApi('Este torneo requiere un jugador individual.', 422);
    $jugador = $cliente->consultar('jugadores', 'consultarJugador.php', ['id' => $idJugador]);
    $participante = $jugador['nickname'];
    $plantilla[] = ['idJugador' => $jugador['idJugador'], 'nickname' => $jugador['nickname']];
}

// 4. Bloquear las escrituras mientras comprobamos cupo y guardamos en NUESTRA base.
$conexion->exec('BEGIN IMMEDIATE');
try {
    $duplicado = ejecutar($conexion, "SELECT idInscripcion FROM inscripciones WHERE idTorneo=? AND estado='Confirmada' AND (idJugador=? OR idEquipo=?)", [$idTorneo,$idJugador,$idEquipo])->fetch();
    if ($duplicado) throw new FalloApi('El participante ya está inscrito en este torneo.', 409);
    $conteo = buscar($conexion, "SELECT COUNT(*) AS total FROM inscripciones WHERE idTorneo=? AND estado='Confirmada'", [$idTorneo]);
    if ($conteo['total'] >= $torneo['cupoMaximo']) throw new FalloApi('El torneo ya no tiene cupo disponible.', 409);
    foreach ($plantilla as $miembro) {
        $ocupado = ejecutar($conexion, 'SELECT idJugador FROM ocupaciones WHERE idTorneo=? AND idJugador=?', [$idTorneo,$miembro['idJugador']])->fetch();
        if ($ocupado) throw new FalloApi('Un integrante ya participa en este torneo con otra inscripción.', 409);
    }
    $json = json_encode($plantilla, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    ejecutar($conexion, 'INSERT INTO inscripciones (idTorneo,idJugador,idEquipo,nombreTorneo,participante,plantilla,notas) VALUES (?,?,?,?,?,?,?)', [$idTorneo,$idJugador,$idEquipo,$torneo['nombreTorneo'],$participante,$json,$notas]);
    $id = (int) $conexion->lastInsertId();
    foreach ($plantilla as $miembro) ejecutar($conexion, 'INSERT INTO ocupaciones VALUES (?,?,?)', [$idTorneo,$miembro['idJugador'],$id]);
    $conexion->exec('COMMIT');
} catch (Throwable $error) {
    $conexion->exec('ROLLBACK');
    throw $error;
}
responder(['estado' => 'ok', 'mensaje' => 'Inscripción confirmada.', 'idInscripcion' => $id, 'datos' => ['participante' => $participante, 'plantilla' => $plantilla]], 201);
