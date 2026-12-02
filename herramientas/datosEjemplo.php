<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../comun/funciones.php';
$config=configuracion();
function llamar(string $servicio,string $operacion,array $datos=[],string $metodo='POST'): array {
    global $config;
    $c=curl_init($config['urls'][$servicio].$operacion.'.php');
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>45,CURLOPT_PROXY=>'',CURLOPT_CUSTOMREQUEST=>$metodo,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-API-Key: '.$config['claveAdmin']]]);
    if($metodo==='POST') curl_setopt($c,CURLOPT_POSTFIELDS,json_encode($datos));
    $texto=curl_exec($c); $codigo=curl_getinfo($c,CURLINFO_HTTP_CODE); curl_close($c);
    $respuesta=json_decode($texto?:'',true);
    if(!in_array($codigo,[200,201],true)||($respuesta['estado']??'')!=='ok') {
        fwrite(STDERR,"No se completó $servicio/$operacion. Inicia los servicios y revisa los datos.\n"); exit(1);
    }
    return $respuesta;
}
foreach(['jugadores','equipos','torneos','inscripciones'] as $s) {
    if(llamar($s,'listar'.ucfirst($s),[],'GET')['total']>0) {
        echo "Ya existen registros. No se modificó nada; los ejemplos requieren las cuatro listas vacías.\n"; exit;
    }
}
$ids=[];
foreach(['Nova','Pixel','Echo','Luna'] as $nickname) {
    $ids[]=llamar('jugadores','crearJugador',['nombre'=>'Jugador de ejemplo '.$nickname,'nickname'=>$nickname,'correo'=>strtolower($nickname).'@example.com'])['idJugador'];
}
$equipo=llamar('equipos','crearEquipo',['nombreEquipo'=>'Neon Wolves','etiqueta'=>'NEON','idCapitan'=>$ids[0],'integrantes'=>[$ids[0],$ids[1]]])['idEquipo'];
$otro=llamar('equipos','crearEquipo',['nombreEquipo'=>'Pixel Force','etiqueta'=>'PIXEL','idCapitan'=>$ids[2],'integrantes'=>[$ids[2],$ids[3]]])['idEquipo'];
$t=llamar('torneos','crearTorneo',['nombreTorneo'=>'Copa GameHub','videojuego'=>'Rocket League','modalidad'=>'Por equipos','fechaInicio'=>date('Y-m-d',strtotime('+7 days')),'cupoMaximo'=>4,'tamanoEquipo'=>2])['idTorneo'];
llamar('torneos','cambiarEstadoTorneo',['id'=>$t,'estado'=>'Abierto']);
$solo=llamar('torneos','crearTorneo',['nombreTorneo'=>'Duelo individual','videojuego'=>'Super Smash Bros.','modalidad'=>'Individual','fechaInicio'=>date('Y-m-d',strtotime('+10 days')),'cupoMaximo'=>8,'tamanoEquipo'=>1])['idTorneo'];
llamar('torneos','cambiarEstadoTorneo',['id'=>$solo,'estado'=>'Abierto']);
llamar('inscripciones','crearInscripcion',['idTorneo'=>$t,'idEquipo'=>$equipo,'notas'=>'Ejemplo del flujo integrado']);
echo "Listo: 4 jugadores, 2 equipos, 2 torneos futuros y 1 inscripción. Todo fue creado mediante las APIs.\n";
