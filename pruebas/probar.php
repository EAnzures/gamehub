<?php
// Prueba autónoma: cuatro servidores reales, bases temporales y sin librerías externas.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
date_default_timezone_set('America/Mexico_City');
$raiz = dirname(__DIR__);
$carpeta = $raiz . '/.pruebas/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
mkdir($carpeta, 0770, true);
$config = require $raiz . '/configuracion.ejemplo.php';
$config['claveAdmin'] = bin2hex(random_bytes(24));
$config['claveServicios'] = bin2hex(random_bytes(24));
$nombres = ['jugadores','equipos','torneos','inscripciones'];
$puertos=[]; $reservas=[]; $procesos=[]; $resultados=[];
foreach (array_merge($nombres,['extra']) as $nombre) {
    $socket=stream_socket_server('tcp://127.0.0.1:0',$numero,$mensaje);
    if(!$socket) throw new RuntimeException($mensaje);
    $puertos[$nombre]=(int)substr(strrchr(stream_socket_get_name($socket,false),':'),1);
    $reservas[]=$socket;
    if($nombre!=='extra') $config['urls'][$nombre]='http://127.0.0.1:'.$puertos[$nombre].'/'.$nombre.'/';
}
file_put_contents($carpeta.'/config.php',"<?php return ".var_export($config,true).";\n");
$anteriorConfig=getenv('GAMEHUB_CONFIG'); $anteriorDatos=getenv('GAMEHUB_DATOS');
putenv('GAMEHUB_CONFIG='.$carpeta.'/config.php'); putenv('GAMEHUB_DATOS='.$carpeta.'/datos');

function comprobar($condicion, string $mensaje='La comprobación falló'): void {
    if(!$condicion) throw new RuntimeException($mensaje);
}
function peticion($servicio,$operacion,$metodo='GET',$datos=[], $credencial='admin'): array {
    global $config;
    $url=$config['urls'][$servicio].$operacion.'.php';
    if($metodo==='GET' && $datos) $url.='?'.http_build_query($datos);
    $headers=['Content-Type: application/json'];
    if($credencial==='admin') $headers[]='X-API-Key: '.$config['claveAdmin'];
    if($credencial==='servicio') $headers[]='X-Service-Key: '.$config['claveServicios'];
    $c=curl_init($url);
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>45,CURLOPT_PROXY=>'',CURLOPT_CUSTOMREQUEST=>$metodo,CURLOPT_HTTPHEADER=>$headers]);
    if($metodo==='POST') curl_setopt($c,CURLOPT_POSTFIELDS,json_encode((object)$datos));
    $texto=curl_exec($c); $codigo=curl_getinfo($c,CURLINFO_HTTP_CODE); curl_close($c);
    return [$codigo,json_decode($texto?:'null',true)];
}
function arrancar($nombre): void {
    global $raiz,$carpeta,$puertos,$procesos;
    $servicio=$nombre==='extra'?'inscripciones':$nombre;
    putenv('GAMEHUB_SERVICIO='.$servicio);
    $procesos[$nombre]=proc_open([PHP_BINARY,'-S','127.0.0.1:'.$puertos[$nombre],'-t',$raiz,$raiz.'/herramientas/router.php'],
        [0=>['pipe','r'],1=>['file',$carpeta.'/'.$nombre.'.log','a'],2=>['file',$carpeta.'/'.$nombre.'.log','a']],$pipes,$raiz,null,['bypass_shell'=>true,'create_no_window'=>true]);
    if(isset($pipes[0])) fclose($pipes[0]);
    for($i=0;$i<60;$i++) {
        $c=curl_init('http://127.0.0.1:'.$puertos[$nombre].'/'.$servicio.'/salud.php');
        curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT_MS=>200,CURLOPT_PROXY=>'']);
        curl_exec($c); $codigo=curl_getinfo($c,CURLINFO_HTTP_CODE); curl_close($c);
        if($codigo===200) return;
        usleep(100000);
    }
    throw new RuntimeException('No inició '.$nombre.'. Revisa '.$carpeta);
}
function detener($nombre): void {
    global $procesos;
    if(isset($procesos[$nombre])) { proc_terminate($procesos[$nombre]); proc_close($procesos[$nombre]); unset($procesos[$nombre]); }
}
function caso(string $nombre, callable $funcion): void {
    global $resultados;
    try { $funcion(); $resultados[]=['caso'=>$nombre,'resultado'=>'APROBADO']; echo 'OK: '.$nombre."\n"; }
    catch(Throwable $e) { $resultados[]=['caso'=>$nombre,'resultado'=>'FALLO','detalle'=>$e->getMessage()]; echo 'FALLO: '.$nombre.' - '.$e->getMessage()."\n"; }
}
function jugador(): int {
    $alias='p'.bin2hex(random_bytes(5));
    [$c,$r]=peticion('jugadores','crearJugador','POST',['nombre'=>'Jugador Prueba','nickname'=>$alias,'correo'=>$alias.'@example.com']);
    comprobar($c===201,json_encode($r)); return $r['idJugador'];
}
function equipo(array $ids): int {
    [$c,$r]=peticion('equipos','crearEquipo','POST',['nombreEquipo'=>'Equipo '.bin2hex(random_bytes(5)),'etiqueta'=>bin2hex(random_bytes(3)),'idCapitan'=>$ids[0],'integrantes'=>$ids]);
    comprobar($c===201,json_encode($r)); return $r['idEquipo'];
}
function torneo(string $modalidad='Individual',int $cupo=2,int $tamano=1,bool $abrir=true): int {
    [$c,$r]=peticion('torneos','crearTorneo','POST',['nombreTorneo'=>'Copa Prueba','videojuego'=>'Juego de prueba','modalidad'=>$modalidad,'fechaInicio'=>date('Y-m-d',strtotime('+7 days')),'cupoMaximo'=>$cupo,'tamanoEquipo'=>$tamano]);
    comprobar($c===201,json_encode($r)); $id=$r['idTorneo'];
    if($abrir) comprobar(peticion('torneos','cambiarEstadoTorneo','POST',['id'=>$id,'estado'=>'Abierto'])[0]===200);
    return $id;
}

try {
    require $raiz.'/herramientas/instalar.php';
    foreach($reservas as $socket) fclose($socket);
    foreach($nombres as $nombre) arrancar($nombre);
    foreach($nombres as $nombre) caso('Seguridad, lectura interna y método HTTP: '.$nombre,function()use($nombre){
        $listar='listar'.ucfirst($nombre);
        comprobar(peticion($nombre,$listar,'GET',[],'ninguna')[0]===401);
        comprobar(peticion($nombre,$listar,'GET',[],'servicio')[0]===200);
        $entidad=['jugadores'=>'Jugador','equipos'=>'Equipo','torneos'=>'Torneo','inscripciones'=>'Inscripcion'][$nombre];
        comprobar(peticion($nombre,'crear'.$entidad,'GET')[0]===405);
        comprobar(peticion($nombre,'eliminar'.$entidad,'POST',['id'=>999999],'servicio')[0]===401);
    });
    caso('CRUD de jugadores, unicidad y persistencia',function(){
        $id=jugador(); $r=peticion('jugadores','consultarJugador','GET',['id'=>$id])[1]['datos'];
        $r['id']=$id; $r['nombre']='Nombre actualizado';
        comprobar(peticion('jugadores','actualizarJugador','POST',$r)[0]===200);
        comprobar(peticion('jugadores','crearJugador','POST',$r)[0]===409);
        detener('jugadores'); arrancar('jugadores');
        comprobar(peticion('jugadores','consultarJugador','GET',['id'=>$id])[1]['datos']['nombre']==='Nombre actualizado');
        comprobar(peticion('jugadores','eliminarJugador','POST',['id'=>$id])[0]===200);
        comprobar(peticion('jugadores','consultarJugador','GET',['id'=>$id])[0]===404);
    });
    caso('Validación de campos y SQL parametrizado',function(){
        comprobar(peticion('jugadores','crearJugador','POST',['nombre'=>'Prueba','nickname'=>'x','correo'=>'incorrecto'])[0]===422);
        comprobar(peticion('jugadores','consultarJugador','GET',['id'=>'1 OR 1=1'])[0]===422);
        comprobar(peticion('jugadores','consultarJugador','GET',['id'=>'1.5'])[0]===422);
        comprobar(peticion('jugadores','eliminarJugador','POST',['id'=>true])[0]===422);
    });
    caso('CRUD de equipos y validación HTTP de miembros',function(){
        $p=jugador(); $q=jugador(); $id=equipo([$p,$q]);
        $r=peticion('equipos','consultarEquipo','GET',['id'=>$id])[1]['datos'];
        comprobar(count($r['integrantes'])===2);
        $r['id']=$id; $r['nombreEquipo'].=' Editado';
        comprobar(peticion('equipos','actualizarEquipo','POST',$r)[0]===200);
        $r['integrantes']=[$p,$p]; comprobar(peticion('equipos','crearEquipo','POST',$r)[0]===422);
        $r['integrantes']=[999999]; $r['idCapitan']=999999; comprobar(peticion('equipos','crearEquipo','POST',$r)[0]===404);
        comprobar(peticion('equipos','eliminarEquipo','POST',['id'=>$id])[0]===200);
        comprobar(peticion('equipos','consultarEquipo','GET',['id'=>$id])[0]===404);
    });
    caso('CRUD de torneos y ciclo de vida',function(){
        $id=torneo(); $r=peticion('torneos','consultarTorneo','GET',['id'=>$id])[1]['datos'];
        $r['id']=$id; $r['cupoMaximo']=3;
        comprobar(peticion('torneos','actualizarTorneo','POST',$r)[0]===200);
        $r['cupoMaximo']=1; comprobar(peticion('torneos','actualizarTorneo','POST',$r)[0]===409);
        $r['fechaInicio']='2026-02-30'; comprobar(peticion('torneos','crearTorneo','POST',$r)[0]===422);
        comprobar(peticion('torneos','cambiarEstadoTorneo','POST',['id'=>$id,'estado'=>'Finalizado'])[0]===409);
        foreach(['En curso','Finalizado'] as $estado) comprobar(peticion('torneos','cambiarEstadoTorneo','POST',['id'=>$id,'estado'=>$estado])[0]===200);
        comprobar(peticion('torneos','cambiarEstadoTorneo','POST',['id'=>$id,'estado'=>'Abierto'])[0]===409);
        comprobar(peticion('torneos','eliminarTorneo','POST',['id'=>$id])[0]===200);
        comprobar(peticion('torneos','consultarTorneo','GET',['id'=>$id])[0]===404);
    });
    caso('Inscripción individual, cupo, duplicado, cancelación y CRUD',function(){
        $t=torneo('Individual',1); $p=jugador(); $q=jugador(); $datos=['idTorneo'=>$t,'idJugador'=>$p];
        [$c,$r]=peticion('inscripciones','crearInscripcion','POST',$datos); comprobar($c===201,json_encode($r)); $id=$r['idInscripcion'];
        comprobar(peticion('inscripciones','crearInscripcion','POST',$datos)[0]===409);
        comprobar(peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idJugador'=>$q])[0]===409);
        comprobar(peticion('inscripciones','actualizarInscripcion','POST',['id'=>$id,'notas'=>'Cambio probado'])[0]===200);
        comprobar(peticion('inscripciones','consultarInscripcion','GET',['id'=>$id])[1]['datos']['notas']==='Cambio probado');
        comprobar(peticion('inscripciones','cancelarInscripcion','POST',['id'=>$id])[0]===200);
        comprobar(peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idJugador'=>$q])[0]===201);
        comprobar(peticion('inscripciones','eliminarInscripcion','POST',['id'=>$id])[0]===200);
        comprobar(peticion('inscripciones','consultarInscripcion','GET',['id'=>$id])[0]===404);
    });
    caso('Flujo de cuatro servicios, plantilla histórica y jugadores repetidos',function(){
        $p=jugador(); $q=jugador(); $z=jugador(); $e=equipo([$p,$q]); $otro=equipo([$q,$z]); $t=torneo('Por equipos',4,2);
        [$c,$r]=peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idEquipo'=>$e]); comprobar($c===201,json_encode($r));
        $id=$r['idInscripcion']; $plantilla=$r['datos']['plantilla'];
        comprobar(peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idEquipo'=>$otro])[0]===409);
        $equipo=peticion('equipos','consultarEquipo','GET',['id'=>$e])[1]['datos']; $equipo['id']=$e; $equipo['integrantes']=[$p,$z];
        comprobar(peticion('equipos','actualizarEquipo','POST',$equipo)[0]===200);
        comprobar(peticion('inscripciones','consultarInscripcion','GET',['id'=>$id])[1]['datos']['plantilla']===$plantilla);
        comprobar(peticion('inscripciones','cancelarInscripcion','POST',['id'=>$id])[0]===200);
        comprobar(peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idEquipo'=>$otro])[0]===201);
    });
    caso('Modalidad, tamaño, recursos inexistentes y torneo no abierto',function(){
        $p=jugador(); $e=equipo([$p]); $t=torneo(); $te=torneo('Por equipos',2,2); $cerrado=torneo('Individual',2,1,false);
        foreach([
            [['idTorneo'=>$t,'idEquipo'=>$e],422], [['idTorneo'=>$te,'idJugador'=>$p],422],
            [['idTorneo'=>$te,'idEquipo'=>$e],409], [['idTorneo'=>$cerrado,'idJugador'=>$p],409],
            [['idTorneo'=>999999,'idJugador'=>$p],404], [['idTorneo'=>$t],422],
            [['idTorneo'=>$t,'idJugador'=>$p,'idEquipo'=>$e],422]
        ] as [$datos,$codigo]) comprobar(peticion('inscripciones','crearInscripcion','POST',$datos)[0]===$codigo);
    });
    caso('Dependencia caída: 503 sin inscripción parcial y recuperación',function(){
        $e=equipo([jugador(),jugador()]); $t=torneo('Por equipos',2,2);
        detener('equipos');
        try {
            comprobar(peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idEquipo'=>$e])[0]===503);
            comprobar(peticion('inscripciones','listarInscripciones','GET',['idTorneo'=>$t])[1]['total']===0);
        } finally { arrancar('equipos'); }
        comprobar(peticion('inscripciones','crearInscripcion','POST',['idTorneo'=>$t,'idEquipo'=>$e])[0]===201);
    });
    caso('Concurrencia real: dos procesos de Inscripciones y solo dos cupos',function()use($config,$puertos){
        arrancar('extra');
        $t=torneo('Individual',2); $ids=[]; for($i=0;$i<6;$i++) $ids[]=jugador();
        $multi=curl_multi_init(); $handles=[];
        foreach($ids as $i=>$id) {
            $url=$i%2?$config['urls']['inscripciones']:'http://127.0.0.1:'.$puertos['extra'].'/inscripciones/';
            $c=curl_init($url.'crearInscripcion.php');
            curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_PROXY=>'',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['idTorneo'=>$t,'idJugador'=>$id]),CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-API-Key: '.$config['claveAdmin']]]);
            curl_multi_add_handle($multi,$c); $handles[]=$c;
        }
        do { curl_multi_exec($multi,$activos); if($activos) curl_multi_select($multi,.2); } while($activos);
        $codigos=[]; foreach($handles as $c) { $codigos[]=curl_getinfo($c,CURLINFO_HTTP_CODE); curl_multi_remove_handle($multi,$c); curl_close($c); }
        curl_multi_close($multi); detener('extra');
        comprobar(count(array_filter($codigos,fn($c)=>$c===201))===2,json_encode($codigos));
        comprobar(count(array_filter($codigos,fn($c)=>$c===409))===4,json_encode($codigos));
    });
    caso('Contratos OpenAPI y bloqueo de archivos privados',function()use($raiz,$config){
        foreach(['jugadores','equipos','torneos','inscripciones'] as $s) {
            $api=json_decode(file_get_contents($raiz.'/docs/contratos/'.$s.'.openapi.json'),true);
            comprobar($api['openapi']==='3.0.3' && count($api['paths'])>=5);
        }
        $base=preg_replace('#/torneos/$#','/',$config['urls']['torneos']);
        foreach(['configuracion.php','datos/torneos.sqlite','herramientas/instalar.php','torneos/conexion.php','torneos/bd_torneos.sql','torneos/../configuracion.php'] as $ruta) {
            $c=curl_init($base.$ruta); curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_PROXY=>'']); curl_exec($c);
            comprobar(curl_getinfo($c,CURLINFO_HTTP_CODE)===404,$ruta); curl_close($c);
        }
    });
} finally {
    foreach(array_keys($procesos) as $nombre) detener($nombre);
    putenv($anteriorConfig===false?'GAMEHUB_CONFIG':'GAMEHUB_CONFIG='.$anteriorConfig);
    putenv($anteriorDatos===false?'GAMEHUB_DATOS':'GAMEHUB_DATOS='.$anteriorDatos);
    putenv('GAMEHUB_SERVICIO');
}
$fallos=count(array_filter($resultados,fn($r)=>$r['resultado']==='FALLO'));
$informe=['fecha'=>date(DATE_ATOM),'casos'=>count($resultados),'fallos'=>$fallos,'resultados'=>$resultados];
file_put_contents($raiz.'/docs/resultado-pruebas.json',json_encode($informe,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo count($resultados).' casos; '.$fallos." fallos. Evidencia: docs/resultado-pruebas.json\n";
exit($fallos?1:0);
