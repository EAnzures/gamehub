<?php
function validarJugador(array $datos): array {
    $nombre = texto($datos, 'nombre', 100);
    $nickname = texto($datos, 'nickname', 40);
    $correo = strtolower(texto($datos, 'correo', 150));
    if (!preg_match('/^[\p{L}\p{N}_.-]{2,40}$/u', $nickname)) throw new FalloApi('El nickname requiere 2 a 40 letras, números, puntos o guiones.', 422);
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) throw new FalloApi('El correo no es válido.', 422);
    return [$nombre, $nickname, $correo];
}
