<?php
function validarTorneo(array $datos): array {
    $nombre = texto($datos, 'nombreTorneo');
    $videojuego = texto($datos, 'videojuego', 100);
    $modalidad = texto($datos, 'modalidad', 20);
    if (!in_array($modalidad, ['Individual','Por equipos'], true)) throw new FalloApi('La modalidad debe ser Individual o Por equipos.', 422);
    $fecha = texto($datos, 'fechaInicio', 10);
    $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);
    if (!$objeto || $objeto->format('Y-m-d') !== $fecha) throw new FalloApi('Fecha inválida. Usa AAAA-MM-DD.', 422);
    if ($fecha < date('Y-m-d')) throw new FalloApi('La fecha debe ser hoy o una fecha futura.', 422);
    $cupo = entero($datos, 'cupoMaximo', 1, 256);
    $tamano = entero($datos, 'tamanoEquipo', 1, 10);
    if (($modalidad === 'Individual' && $tamano !== 1) || ($modalidad === 'Por equipos' && $tamano < 2)) throw new FalloApi('Usa tamaño 1 para individual o entre 2 y 10 para equipos.', 422);
    return [$nombre,$videojuego,$modalidad,$fecha,$cupo,$tamano];
}
