"""Prueba opcional del cliente con Chrome. Requiere playwright; no es necesario para ejecutar GameHub."""
import json
import re
import urllib.request
from datetime import date, timedelta
from pathlib import Path
from uuid import uuid4
from playwright.sync_api import sync_playwright, expect

ROOT = Path(__file__).resolve().parents[1]
key = re.search(r"'claveAdmin'\s*=>\s*'([^']+)'", (ROOT / 'configuracion.php').read_text(encoding='utf-8')).group(1)
ports = {'jugadores':8001,'equipos':8002,'torneos':8003,'inscripciones':8004}
cleanup = []
def remove(service, entity, record_id):
    request = urllib.request.Request(f'http://127.0.0.1:{ports[service]}/{service}/eliminar{entity}.php', data=json.dumps({'id':record_id}).encode(), headers={'Content-Type':'application/json','X-API-Key':key},method='POST')
    with urllib.request.urlopen(request, timeout=10) as response:
        assert response.status == 200

def main():
    evidence=ROOT/'docs'/'evidencias'; evidence.mkdir(parents=True,exist_ok=True)
    errors=[]
    with sync_playwright() as p:
        browser=p.chromium.launch(headless=True, channel='chrome')
        page=browser.new_page(viewport={'width':1440,'height':1000}, locale='es-MX')
        page.on('pageerror',lambda error:errors.append(str(error)))
        page.on('dialog',lambda dialog:dialog.accept())
        def open_service(service):
            page.goto(f'http://127.0.0.1:{ports[service]}/{service}/')
            page.wait_for_function("document.querySelector('#estado-acceso').textContent.includes('Acceso activo') || document.querySelector('#estado-acceso').textContent.includes('Inicia sesión')")
            if page.locator('#clave').is_visible():
                page.locator('#clave').fill(key)
                page.locator('#acceso button[type="submit"]').click()
            expect(page.locator('#estado-acceso')).to_contain_text('Acceso activo')
            expect(page.locator('#actualizar-lista')).to_be_enabled()
        def operation(name, values):
            details=page.locator('#op-'+name)
            if not details.evaluate('(e)=>e.open'): details.locator('summary').click()
            for field,value in values.items():
                element=details.locator('[name="'+field+'"]')
                if element.evaluate('(e)=>e.tagName')=='SELECT': element.select_option(str(value))
                else: element.fill(str(value))
            details.locator('button[type="submit"]').click()
            expect(details.locator('.status')).to_contain_text('HTTP')
            expect(details.locator('button[type="submit"]')).to_be_enabled()
            result=json.loads(details.locator('pre').inner_text())
            return result
        try:
            page.goto('http://127.0.0.1:8003/')
            expect(page.locator('.health.ok')).to_have_count(4)
            page.screenshot(path=str(evidence/'inicio.png'),full_page=True)
            page.set_viewport_size({'width':390,'height':844})
            assert page.evaluate('document.documentElement.scrollWidth<=window.innerWidth')
            page.screenshot(path=str(evidence/'movil.png'),full_page=True)
            page.set_viewport_size({'width':1440,'height':1000})
            page.locator('#clave').fill('clave-incorrecta-de-longitud-valida')
            page.locator('#acceso button[type="submit"]').click()
            expect(page.locator('#aviso')).to_contain_text('incorrecta')
            open_service('jugadores')
            suffix=uuid4().hex[:6]
            created=operation('crearJugador',{'nombre':'Prueba de navegador','nickname':'QA'+suffix,'correo':suffix+'@example.com'})
            assert created['estado']=='ok',created
            player=created['idJugador']; cleanup.append(('jugadores','Jugador',player))
            # Un segundo jugador de prueba, para no depender de datos de ejemplo.
            created=operation('crearJugador',{'nombre':'Segundo participante','nickname':'QB'+suffix,'correo':'b'+suffix+'@example.com'})
            other=created['idJugador']; cleanup.append(('jugadores','Jugador',other))
            open_service('equipos')
            created=operation('crearEquipo',{'nombreEquipo':'Equipo QA '+suffix,'etiqueta':suffix,'idCapitan':player,'integrantes':f'{player},{other}'})
            assert created['estado']=='ok',created
            team=created['idEquipo']; cleanup.append(('equipos','Equipo',team))
            open_service('torneos')
            created=operation('crearTorneo',{'nombreTorneo':'Copa de prueba '+suffix,'videojuego':'Rocket League','modalidad':'Por equipos','fechaInicio':str(date.today()+timedelta(days=7)),'cupoMaximo':2,'tamanoEquipo':2})
            assert created['estado']=='ok',created
            tournament=created['idTorneo']; cleanup.append(('torneos','Torneo',tournament))
            assert operation('cambiarEstadoTorneo',{'id':tournament,'estado':'Abierto'})['estado']=='ok'
            page.screenshot(path=str(evidence/'torneos.png'),full_page=True)
            open_service('inscripciones')
            created=operation('crearInscripcion',{'idTorneo':tournament,'idEquipo':team,'notas':'Flujo desde el navegador'})
            assert created['estado']=='ok',created
            registration=created['idInscripcion']; cleanup.append(('inscripciones','Inscripcion',registration))
            page.screenshot(path=str(evidence/'inscripcion.png'),full_page=True)
            duplicate=operation('crearInscripcion',{'idTorneo':tournament,'idEquipo':team})
            assert duplicate['estado']=='error' and 'ya está inscrito' in duplicate['mensaje']
            assert operation('cancelarInscripcion',{'id':registration})['estado']=='ok'
            page.goto('http://127.0.0.1:8003/docs/api.html')
            expect(page.locator('details.doc')).to_have_count(5)
            page.locator('#servicio').select_option('inscripciones')
            expect(page.locator('details.doc')).to_have_count(6)
            assert not errors,errors
            (evidence/'navegador.txt').write_text('APROBADO: conexión a cuatro servicios; acceso inválido/válido; formularios de jugadores, equipos, torneos e inscripciones; apertura del torneo; duplicado; cancelación; contratos y vista móvil. Sin errores JavaScript.\n',encoding='utf-8')
            print('Prueba de Chrome aprobada. Capturas en docs/evidencias/.')
        finally:
            for item in reversed(cleanup): remove(*item)
            browser.close()

if __name__=='__main__': main()
