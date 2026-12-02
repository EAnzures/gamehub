'use strict';
// Cliente sencillo: arma una petición HTTP y muestra el JSON devuelto por PHP.
const servicio = window.servicioActual;
let urls = {};
let autenticado = false;
let registros = [];
const $ = selector => document.querySelector(selector);
const escapar = valor => String(valor ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const entidades = {jugadores:'Jugador',equipos:'Equipo',torneos:'Torneo',inscripciones:'Inscripcion'};

async function pedir(nombreServicio, operacion, metodo='GET', datos={}) {
  if (!autenticado) throw new Error('Primero introduce tu clave de administrador.');
  const url = new URL(operacion + '.php', urls[nombreServicio]);
  const opciones = {method:metodo, credentials:'include', headers:{}, signal:AbortSignal.timeout(50000)};
  if (metodo === 'GET') {
    for (const [nombre,valor] of Object.entries(datos)) if (valor !== '') url.searchParams.set(nombre,valor);
  } else {
    opciones.headers['Content-Type'] = 'application/json';
    opciones.body = JSON.stringify(datos);
  }
  const respuesta = await fetch(url, opciones);
  const json = await respuesta.json();
  if (respuesta.status === 401) mostrarSesion(false);
  return {codigo:respuesta.status, json};
}

function aviso(texto) { $('#aviso').textContent=texto; $('#aviso').hidden=false; }

async function actualizarLista() {
  if (servicio === 'inicio') return cargarResumen();
  const boton = $('#actualizar-lista');
  boton.disabled=true;
  try {
    const {json} = await pedir(servicio, 'listar' + servicio[0].toUpperCase() + servicio.slice(1));
    if (json.estado !== 'ok') throw new Error(json.mensaje);
    registros=json.datos;
    if (!registros.length) { $('#tabla').innerHTML='<p class="empty">Aún no hay registros. Usa el formulario de creación.</p>'; return; }
    const columnas={jugadores:['idJugador','nickname','nombre','correo'],equipos:['idEquipo','nombreEquipo','etiqueta','idCapitan','integrantes'],torneos:['idTorneo','nombreTorneo','videojuego','modalidad','fechaInicio','cupoMaximo','tamanoEquipo','estado'],inscripciones:['idInscripcion','participante','nombreTorneo','estado','plantilla','notas']}[servicio];
    $('#tabla').innerHTML='<table><thead><tr>'+columnas.map(c=>'<th>'+escapar(c)+'</th>').join('')+'<th>Acción</th></tr></thead><tbody>'+registros.map((r,i)=>'<tr>'+columnas.map(c=>{
      let valor=r[c];
      if(c==='plantilla') valor=valor.map(p=>p.nickname).join(', ');
      if(Array.isArray(valor)) valor=valor.join(', ');
      return '<td title="'+escapar(valor)+'">'+escapar(valor)+'</td>';
    }).join('')+'<td><button class="secondary" data-editar="'+i+'">Editar</button></td></tr>').join('')+'</tbody></table>';
  } catch(error) { aviso(error.message); }
  finally { boton.disabled=false; }
}

document.querySelectorAll('form[data-operacion]').forEach(formulario=>{
  formulario.addEventListener('submit', async evento=>{
    evento.preventDefault();
    const operacion=formulario.dataset.operacion;
    if (operacion.startsWith('eliminar') && !confirm('¿Confirmas la eliminación? Las bajas no se pueden deshacer desde este panel.')) return;
    if (operacion.startsWith('cancelar') && !confirm('¿Cancelar esta inscripción y liberar el lugar?')) return;
    const datos=Object.fromEntries(new FormData(formulario));
    for (const input of formulario.querySelectorAll('input[type="number"]')) {
      if(datos[input.name] !== '') datos[input.name]=Number(datos[input.name]);
    }
    for (const campo of formulario.querySelectorAll('[name]')) {
      if(!campo.required && campo.name!=='notas' && datos[campo.name]==='') delete datos[campo.name];
    }
    const contenedor=formulario.parentElement.querySelector('.response');
    const salida=contenedor.querySelector('pre');
    const estado=contenedor.querySelector('.status');
    const boton=evento.submitter;
    boton.disabled=true; contenedor.hidden=false; salida.textContent='Consultando servicio…'; estado.textContent='';
    try {
      const {codigo,json}=await pedir(servicio,operacion,formulario.dataset.metodo,datos);
      salida.textContent=JSON.stringify(json,null,2);
      estado.textContent='HTTP '+codigo;
      estado.className='status '+(json.estado==='ok'?'ok':'error');
      if(json.estado==='ok') await actualizarLista();
    } catch(error) {
      salida.textContent=error.message+' Si se interrumpió una escritura, actualiza la lista antes de reintentar.';
      estado.textContent='Sin respuesta'; estado.className='status error';
    } finally { boton.disabled=false; }
  });
});

async function consultarSesion(datos) {
  const opciones={credentials:'include', signal:AbortSignal.timeout(10000)};
  if(datos) Object.assign(opciones,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(datos)});
  const respuesta=await fetch('/comun/sesion.php',opciones);
  const json=await respuesta.json();
  if(!respuesta.ok) throw new Error(json.mensaje);
  return json.autenticado;
}
function mostrarSesion(activa) {
  autenticado=activa;
  $('#clave').value=''; $('#clave').required=!activa; $('#clave').hidden=activa;
  $('#acceso label').hidden=activa;
  $('#acceso button[type="submit"]').hidden=activa;
  $('#salir').hidden=!activa;
  $('#estado-acceso').textContent=activa?'Acceso activo en los cuatro servicios. Puedes cambiar de sección sin volver a iniciar sesión.':'Inicia sesión para consultar y modificar datos.';
  if(!activa){
    registros=[];
    if(servicio==='inicio'){
      document.querySelectorAll('.stat strong').forEach(el=>el.textContent='—');
      $('#proximos').innerHTML='<p class="empty">Inicia sesión para ver los torneos.</p>';
    }
    if($('#tabla')) $('#tabla').innerHTML='<p class="empty">Inicia sesión para consultar datos.</p>';
    document.querySelectorAll('.response').forEach(el=>{el.hidden=true;el.querySelector('pre').textContent='';});
  }
}
$('#acceso').addEventListener('submit',async evento=>{
  evento.preventDefault();
  const boton=evento.submitter; boton.disabled=true;
  try {
    const peticion=consultarSesion({accion:'ingresar',clave:$('#clave').value.trim()});
    $('#clave').value='';
    mostrarSesion(await peticion);
    $('#aviso').hidden=true;
    await actualizarLista();
  } catch(error){mostrarSesion(false);aviso(error.message);}
  finally{boton.disabled=false;}
});
$('#salir').addEventListener('click',async()=>{
  try{await consultarSesion({accion:'salir'});mostrarSesion(false);$('#aviso').hidden=true;}
  catch(error){aviso(error.message);}
});
$('#actualizar-lista')?.addEventListener('click',actualizarLista);
$('#tabla')?.addEventListener('click',evento=>{
  const boton=evento.target.closest('[data-editar]'); if(!boton) return;
  const fila=registros[Number(boton.dataset.editar)];
  const detalle=$('#op-actualizar'+entidades[servicio]);
  const formulario=detalle.querySelector('form');
  for (const campo of formulario.querySelectorAll('[name]')) {
    let valor=campo.name==='id'?fila['id'+entidades[servicio]]:fila[campo.name];
    campo.value=Array.isArray(valor)?valor.join(','):valor??'';
  }
  detalle.open=true; detalle.scrollIntoView({behavior:'smooth',block:'start'});
});

async function comprobar() {
  await Promise.all(Object.entries(urls).map(async([nombre,url])=>{
    const etiqueta=$('#salud-'+nombre); if(!etiqueta) return;
    try {
      const resp=await fetch(url+'salud.php',{signal:AbortSignal.timeout(5000)});
      const json=await resp.json(); if(!resp.ok||json.estado!=='ok') throw new Error();
      etiqueta.textContent='Servicio disponible'; etiqueta.className='health ok';
    } catch { etiqueta.textContent='Servicio no disponible'; etiqueta.className='health error'; }
  }));
}
$('#comprobar')?.addEventListener('click',comprobar);
async function iniciar() {
  try {
    const respuesta=await fetch('/comun/configPublica.php'); const config=await respuesta.json();
    if(!respuesta.ok) throw new Error(config.mensaje);
    urls=config.urls;
    document.querySelectorAll('[data-servicio]').forEach(enlace=>enlace.href=urls[enlace.dataset.servicio]);
    mostrarSesion(await consultarSesion());
    if(autenticado) await actualizarLista();
    await comprobar();
  } catch(error) { aviso(error.message); }
}
iniciar();

async function cargarResumen(){
  const datos={};
  await Promise.all(Object.keys(urls).map(async nombre=>{
    try{const {json}=await pedir(nombre,'listar'+nombre[0].toUpperCase()+nombre.slice(1));if(json.estado!=='ok')throw new Error(json.mensaje);datos[nombre]=json.datos;}
    catch(error){aviso('No se pudo actualizar '+nombre+': '+error.message);}
  }));
  for(const nombre of Object.keys(urls)){
    const lista=datos[nombre];
    $('#total-'+nombre).textContent=!lista?'—':nombre==='torneos'?lista.filter(t=>t.estado==='Abierto').length:nombre==='inscripciones'?lista.filter(i=>i.estado==='Confirmada').length:lista.length;
  }
  if(!datos.torneos){$('#proximos').innerHTML='<p class="empty">No se pudieron consultar los torneos.</p>';return;}
  const hoy=new Date().toLocaleDateString('en-CA',{timeZone:'America/Mexico_City'});
  const lista=datos.torneos.filter(t=>!['Finalizado','Cancelado'].includes(t.estado)&&t.fechaInicio>=hoy).sort((a,b)=>a.fechaInicio.localeCompare(b.fechaInicio)).slice(0,3);
  $('#proximos').innerHTML=lista.length?lista.map(t=>{
    const ocupados=datos.inscripciones?.filter(i=>i.idTorneo===t.idTorneo&&i.estado==='Confirmada').length;
    return '<article class="tournament-card"><div class="tournament-cover">'+escapar(t.videojuego)+'</div><div class="tournament-body"><span class="tag">'+escapar(t.estado)+'</span><h3>'+escapar(t.nombreTorneo)+'</h3><p>'+escapar(t.fechaInicio)+' · '+escapar(t.modalidad)+'</p><p>'+ (ocupados??'?')+' / '+t.cupoMaximo+' lugares ocupados</p><a class="button" href="'+escapar(urls.inscripciones)+'">Ver inscripciones</a></div></article>';
  }).join(''):'<p class="empty">Aún no hay próximos torneos. Crea uno para reunir a tu comunidad.</p>';
}
