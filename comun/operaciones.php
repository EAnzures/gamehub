<?php
// Catálogo de formularios y contratos. No contiene SQL ni reglas de negocio.
$id = ['id','ID del registro','number',true];
$jugador = [['nombre','Nombre completo','text',true],['nickname','Nickname','text',true],['correo','Correo electrónico','email',true]];
$equipo = [['nombreEquipo','Nombre del equipo','text',true],['etiqueta','Etiqueta (2 a 8 letras/números)','text',true],['idCapitan','ID del capitán','number',true],['integrantes','IDs de integrantes separados por comas','text',true]];
$torneo = [['nombreTorneo','Nombre del torneo','text',true],['videojuego','Videojuego','text',true],['modalidad','Modalidad','select',true,['Individual','Por equipos']],['fechaInicio','Fecha de inicio','date',true],['cupoMaximo','Cupo de participantes','number',true],['tamanoEquipo','Jugadores por participante (1 si es individual)','number',true]];
return [
    'jugadores' => [
        ['crearJugador','POST','Crear jugador','Registra un participante. El nickname y el correo deben ser únicos.',$jugador],
        ['listarJugadores','GET','Listar jugadores','Muestra los jugadores activos.',[]],
        ['consultarJugador','GET','Consultar jugador','Esta operación también la consumen Equipos e Inscripciones.',[$id]],
        ['actualizarJugador','POST','Actualizar jugador','Envía el ID y todos los datos del jugador.',array_merge([$id],$jugador)],
        ['eliminarJugador','POST','Eliminar jugador','Da de baja al jugador. Las inscripciones anteriores conservan su historial.',[$id]],
    ],
    'equipos' => [
        ['crearEquipo','POST','Crear equipo','Valida por HTTP que los jugadores existan. El capitán debe pertenecer a la plantilla.',$equipo],
        ['listarEquipos','GET','Listar equipos','Muestra los equipos y sus IDs de integrantes.',[]],
        ['consultarEquipo','GET','Consultar equipo','Inscripciones consume esta operación para obtener la plantilla.',[$id]],
        ['actualizarEquipo','POST','Actualizar equipo','Valida a los miembros de la nueva plantilla; las inscripciones previas no cambian.',array_merge([$id],$equipo)],
        ['eliminarEquipo','POST','Eliminar equipo','Da de baja al equipo. No cancela inscripciones anteriores.',[$id]],
    ],
    'torneos' => [
        ['crearTorneo','POST','Crear torneo','El torneo se crea en estado Proximo. El cupo cuenta equipos o jugadores según la modalidad.',$torneo],
        ['listarTorneos','GET','Listar torneos','Muestra todos los torneos activos.',[]],
        ['consultarTorneo','GET','Consultar torneo','Inscripciones consume este endpoint para conocer modalidad, fecha, cupo y estado.',[$id]],
        ['actualizarTorneo','POST','Actualizar torneo','La modalidad y tamaño no cambian; el cupo solo aumenta. No se editan torneos finalizados o cancelados.',array_merge([$id],$torneo)],
        ['cambiarEstadoTorneo','POST','Cambiar estado','Abre las inscripciones o avanza el torneo. Finalizado y Cancelado son estados terminales.',[$id,['estado','Nuevo estado','select',true,['Proximo','Abierto','En curso','Finalizado','Cancelado']]]],
        ['eliminarTorneo','POST','Eliminar torneo','Da de baja el torneo; conserva el historial de inscripciones.',[$id]],
    ],
    'inscripciones' => [
        ['crearInscripcion','POST','Crear inscripción','Orquesta Torneos, Equipos y Jugadores. Indica solo ID de jugador O ID de equipo.',[['idTorneo','ID del torneo abierto','number',true],['idJugador','ID del jugador (solo modalidad individual)','number',false],['idEquipo','ID del equipo (solo modalidad por equipos)','number',false],['notas','Notas','text',false]]],
        ['listarInscripciones','GET','Listar inscripciones','Muestra confirmadas y canceladas. Puedes filtrar por torneo.',[['idTorneo','ID del torneo (opcional)','number',false]]],
        ['consultarInscripcion','GET','Consultar inscripción','Incluye la copia de la plantilla registrada.',[$id]],
        ['actualizarInscripcion','POST','Actualizar notas','Solo actualiza notas. Para cambiar participante, cancela y registra otra inscripción.',[$id,['notas','Notas','text',false]]],
        ['cancelarInscripcion','POST','Cancelar inscripción','Libera el cupo y a los jugadores; conserva el historial.',[$id]],
        ['eliminarInscripcion','POST','Eliminar inscripción','Elimina definitivamente la inscripción y libera su cupo.',[$id]],
    ],
];
