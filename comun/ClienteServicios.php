<?php
require_once __DIR__ . '/funciones.php';

// Consumo HTTP real: esta clase nunca abre la base de otro servicio.
class ClienteServicios {
    public function consultar(string $servicio, string $operacion, array $parametros): array {
        $config = configuracion();
        $url = $config['urls'][$servicio] . $operacion . '?' . http_build_query($parametros);
        $peticion = curl_init($url);
        curl_setopt_array($peticion, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 4, CURLOPT_PROXY => '',
            CURLOPT_HTTPHEADER => ['X-Service-Key: ' . $config['claveServicios']],
        ]);
        $respuesta = curl_exec($peticion);
        $codigo = curl_getinfo($peticion, CURLINFO_HTTP_CODE);
        curl_close($peticion);
        error_log("Integración HTTP: $servicio/$operacion -> $codigo");
        if ($respuesta === false || $codigo === 0) throw new FalloApi("No fue posible comunicarse con el servicio de $servicio.", 503);
        if ($codigo === 404) throw new FalloApi("El registro solicitado en $servicio no existe o está inactivo.", 404);
        if ($codigo !== 200) throw new FalloApi("El servicio de $servicio no pudo completar la consulta.", 503);
        $datos = json_decode($respuesta, true);
        if (!is_array($datos) || ($datos['estado'] ?? '') !== 'ok' || !isset($datos['datos'])) throw new FalloApi("Respuesta no válida del servicio de $servicio.", 503);
        return $datos['datos'];
    }
}
