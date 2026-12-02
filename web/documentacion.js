'use strict';
const escapar = valor => String(valor ?? '').replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
async function cargar(){
 const nombre=document.querySelector('#servicio').value;
 const ruta='/docs/contratos/'+nombre+'.openapi.json';
 document.querySelector('#descargar').href=ruta;
 try{
  const respuesta=await fetch(ruta); if(!respuesta.ok) throw new Error('No se encontró el contrato.');
  const api=await respuesta.json();
  document.querySelector('#contenido').innerHTML=Object.entries(api.paths).map(([ruta,metodos])=>Object.entries(metodos).map(([metodo,op])=>{
    const cuerpo=op.requestBody?.content['application/json'].schema;
    const campos=cuerpo?Object.entries(cuerpo.properties).map(([nombre,s])=>[nombre,s,(cuerpo.required||[]).includes(nombre)]):(op.parameters||[]).map(p=>[p.name,p.schema,p.required]);
    return '<details class="doc"><summary><span class="method '+metodo+'">'+metodo.toUpperCase()+'</span> '+escapar(ruta)+'</summary><h3>'+escapar(op.summary)+'</h3><p>'+escapar(op.description)+'</p><p><b>Acceso:</b> sesión del panel o X-API-Key'+(metodo==='get'?' o X-Service-Key':'')+'</p><div class="table-wrap"><table><thead><tr><th>Campo</th><th>Tipo</th><th>Obligatorio</th><th>Descripción</th></tr></thead><tbody>'+campos.map(([n,s,r])=>'<tr><td>'+escapar(n)+'</td><td>'+escapar(s.type)+'</td><td>'+(r?'Sí':'No')+'</td><td>'+escapar(s.description)+(s.enum?' · '+escapar(s.enum.join(', ')):'')+'</td></tr>').join('')+'</tbody></table></div><p><b>Respuestas:</b> '+Object.entries(op.responses).map(([code,r])=>escapar(code+': '+r.description)).join(' · ')+'</p><p>Las respuestas usan JSON: <code>estado</code>, <code>mensaje</code> y, según la operación, <code>datos</code>, <code>total</code> o el identificador creado. Consulta el contrato descargable para los esquemas.</p></details>';
  }).join('')).join('');
 }catch(e){document.querySelector('#contenido').textContent=e.message;}
}
document.querySelector('#servicio').addEventListener('change',cargar);cargar();
