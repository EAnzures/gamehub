<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$raiz = dirname(__DIR__);
$catalogo = require $raiz . '/comun/operaciones.php';
$config = require $raiz . '/configuracion.ejemplo.php';
$directorio = $raiz . '/docs/contratos';
if (!is_dir($directorio)) mkdir($directorio, 0770, true);
foreach ($catalogo as $servicio=>$operaciones) {
    $contrato = [
        'openapi'=>'3.0.3',
        'info'=>['title'=>'GameHub - '.ucfirst($servicio),'version'=>'1.0.0','description'=>'Servicio HTTP/JSON con operaciones explícitas en PHP. GET consulta; POST modifica. Las bajas de jugadores, equipos y torneos son lógicas.'],
        'servers'=>[['url'=>rtrim($config['urls'][$servicio],'/')]],
        'paths'=>new stdClass(),
        'components'=>[
            'securitySchemes'=>['Sesion'=>['type'=>'apiKey','in'=>'cookie','name'=>'GAMEHUBSESSID','description'=>'Sesión compartida del panel. Las escrituras requieren Origin permitido.'],'Admin'=>['type'=>'apiKey','in'=>'header','name'=>'X-API-Key'],'Servicio'=>['type'=>'apiKey','in'=>'header','name'=>'X-Service-Key']],
            'schemas'=>[
                'Error'=>['type'=>'object','required'=>['estado','mensaje'],'properties'=>['estado'=>['type'=>'string','enum'=>['error']],'mensaje'=>['type'=>'string']]],
                'Respuesta'=>['type'=>'object','required'=>['estado'],'properties'=>['estado'=>['type'=>'string','enum'=>['ok']],'mensaje'=>['type'=>'string'],'total'=>['type'=>'integer'],'datos'=>['oneOf'=>[['type'=>'object'],['type'=>'array','items'=>['type'=>'object']]]],'idJugador'=>['type'=>'integer'],'idEquipo'=>['type'=>'integer'],'idTorneo'=>['type'=>'integer'],'idInscripcion'=>['type'=>'integer']]],
            ],
        ],
    ];
    $paths=[];
    $propiedadesRegistro = [
        'jugadores'=>['idJugador'=>'integer','nombre'=>'string','nickname'=>'string','correo'=>'string','activo'=>'integer'],
        'equipos'=>['idEquipo'=>'integer','nombreEquipo'=>'string','etiqueta'=>'string','idCapitan'=>'integer','activo'=>'integer'],
        'torneos'=>['idTorneo'=>'integer','nombreTorneo'=>'string','videojuego'=>'string','modalidad'=>'string','fechaInicio'=>'string','cupoMaximo'=>'integer','tamanoEquipo'=>'integer','estado'=>'string','activo'=>'integer'],
        'inscripciones'=>['idInscripcion'=>'integer','idTorneo'=>'integer','idJugador'=>'integer','idEquipo'=>'integer','nombreTorneo'=>'string','participante'=>'string','notas'=>'string','estado'=>'string','fechaRegistro'=>'string'],
    ];
    $registro=[];
    foreach($propiedadesRegistro[$servicio] as $campo=>$tipo) $registro[$campo]=['type'=>$tipo];
    $plantilla=['type'=>'array','items'=>['type'=>'object','required'=>['idJugador','nickname'],'properties'=>['idJugador'=>['type'=>'integer'],'nickname'=>['type'=>'string']]]];
    if($servicio==='equipos') $registro['integrantes']=['type'=>'array','items'=>['type'=>'integer']];
    if($servicio==='inscripciones') {
        $registro['idJugador']['nullable']=true; $registro['idEquipo']['nullable']=true;
        $registro['plantilla']=$plantilla;
    }
    $contrato['components']['schemas']['Registro']=['type'=>'object','required'=>array_keys($registro),'properties'=>$registro];
    foreach ($operaciones as [$nombre,$metodo,$titulo,$descripcion,$campos]) {
        $codigo = str_starts_with($nombre,'crear')?'201':'200';
        $op=['summary'=>$titulo,'description'=>$descripcion,'operationId'=>$nombre,'security'=>$metodo==='GET'?[['Admin'=>[]],['Servicio'=>[]],['Sesion'=>[]]]:[['Admin'=>[]],['Sesion'=>[]]],'responses'=>[$codigo=>['description'=>'Operación completada','content'=>['application/json'=>['schema'=>['$ref'=>'#/components/schemas/Respuesta']]]]]];
        $salida=['estado'=>['type'=>'string','enum'=>['ok']]];
        if(str_starts_with($nombre,'listar')) {
            $salida['total']=['type'=>'integer'];
            $salida['datos']=['type'=>'array','items'=>['$ref'=>'#/components/schemas/Registro']];
        } elseif(str_starts_with($nombre,'consultar')) {
            $salida['datos']=['$ref'=>'#/components/schemas/Registro'];
        } else {
            $salida['mensaje']=['type'=>'string'];
            if(str_starts_with($nombre,'crear')) $salida['id'.substr($nombre,5)]=['type'=>'integer'];
            if($nombre==='crearInscripcion') $salida['datos']=['type'=>'object','required'=>['participante','plantilla'],'properties'=>['participante'=>['type'=>'string'],'plantilla'=>$plantilla]];
        }
        $op['responses'][$codigo]['content']['application/json']['schema']=['type'=>'object','required'=>array_keys($salida),'properties'=>$salida];
        foreach ([401=>'Clave ausente o incorrecta',404=>'Registro inexistente o inactivo',405=>'Método incorrecto',409=>'Duplicado, sin cupo o transición no permitida',422=>'Parámetros inválidos',503=>'Almacenamiento o servicio no disponible'] as $error=>$texto) {
            $op['responses'][(string)$error]=['description'=>$texto,'content'=>['application/json'=>['schema'=>['$ref'=>'#/components/schemas/Error']]]];
        }
        $propiedades=[]; $requeridos=[]; $parametros=[];
        foreach ($campos as $campo) {
            [$clave,$label,$tipo,$obligatorio]=$campo;
            $schema=['type'=>$tipo==='number'?'integer':'string','description'=>$label];
            if($tipo==='number') $schema['minimum']=1;
            if($clave==='cupoMaximo') $schema['maximum']=256;
            if($clave==='tamanoEquipo') $schema['maximum']=10;
            if($tipo==='date') $schema['format']='date';
            if($tipo==='email') $schema['format']='email';
            if($tipo==='select') $schema['enum']=$campo[4];
            if($clave==='integrantes') $schema['example']='1,2';
            if($clave==='notas') $schema['maxLength']=300;
            $propiedades[$clave]=$schema;
            if($obligatorio) $requeridos[]=$clave;
            $parametros[]=['name'=>$clave,'in'=>'query','required'=>$obligatorio,'schema'=>$schema];
        }
        if($metodo==='GET') $op['parameters']=$parametros;
        else {
            $schema=['type'=>'object','properties'=>$propiedades];
            if($requeridos) $schema['required']=$requeridos;
            if($nombre==='crearInscripcion') $schema['oneOf']=[['required'=>['idJugador'],'not'=>['required'=>['idEquipo']]],['required'=>['idEquipo'],'not'=>['required'=>['idJugador']]]];
            $op['requestBody']=['required'=>true,'content'=>['application/json'=>['schema'=>$schema],'application/x-www-form-urlencoded'=>['schema'=>$schema]]];
        }
        $op['responses']['403']=['description'=>'Origen no permitido para una escritura autenticada por sesión.'];
        $paths['/'.$nombre.'.php']=[strtolower($metodo)=>$op];
    }
    $contrato['paths']=$paths;
    file_put_contents($directorio.'/'.$servicio.'.openapi.json',json_encode($contrato,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
}
echo "Cuatro contratos OpenAPI actualizados.\n";
