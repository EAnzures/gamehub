"""Verifica la sesión compartida con Chrome, sin crear registros. Requiere playwright."""
import re
from pathlib import Path
from playwright.sync_api import sync_playwright
p=Path(__file__).resolve().parents[1]
config=(p/'configuracion.php').read_text(encoding='utf-8-sig')
key=re.search(r"'claveAdmin'\s*=>\s*'([^']+)'",config).group(1)
with sync_playwright() as pw:
    browser=pw.chromium.launch(channel='chrome',headless=True)
    ctx=browser.new_context()
    page=ctx.new_page()
    errors=[]
    page.on('pageerror',lambda e: errors.append(str(e)))
    page.goto('http://127.0.0.1:8003/')
    page.wait_for_function("document.querySelector('[data-servicio=jugadores]').href.includes('8001')")
    assert ctx.request.get('http://127.0.0.1:8001/jugadores/listarJugadores.php').status==401
    bad=ctx.request.post('http://127.0.0.1:8003/comun/sesion.php',data={'accion':'ingresar','clave':'incorrecta'},headers={'Origin':'http://127.0.0.1:8003'})
    assert bad.status==401
    page.fill('#clave',key)
    page.click('#acceso button[type=submit]')
    page.wait_for_function("document.querySelector('#estado-acceso').textContent.includes('Acceso activo')")
    for name,port in [('jugadores',8001),('equipos',8002),('torneos',8003),('inscripciones',8004)]:
        page.goto(f'http://127.0.0.1:{port}/{name}/')
        page.wait_for_function("document.querySelector('#estado-acceso').textContent.includes('Acceso activo')")
        page.wait_for_function("!document.querySelector('#actualizar-lista').disabled")
        assert page.locator('#aviso').is_hidden(),page.locator('#aviso').inner_text()
        assert ctx.request.get(f'http://127.0.0.1:{port}/{name}/listar{name.capitalize()}.php').status==200
    page.reload()
    page.wait_for_function("document.querySelector('#estado-acceso').textContent.includes('Acceso activo')")
    cookie=next(c for c in ctx.cookies() if c['name']=='GAMEHUBSESSID')
    assert cookie['httpOnly'] and cookie['sameSite']=='Strict' and key not in cookie['value']
    assert ctx.request.post('http://127.0.0.1:8001/jugadores/crearJugador.php',data={},headers={'Origin':'http://evil.test'}).status==403
    assert ctx.request.post('http://127.0.0.1:8001/jugadores/crearJugador.php',data={},headers={'Origin':'http://127.0.0.1:8004'}).status==422
    page.click('#salir')
    page.wait_for_function("!document.querySelector('#clave').hidden")
    for name,port in [('jugadores',8001),('equipos',8002),('torneos',8003),('inscripciones',8004)]:
        assert ctx.request.get(f'http://127.0.0.1:{port}/{name}/listar{name.capitalize()}.php').status==401
    assert ctx.request.get('http://127.0.0.1:8001/jugadores/listarJugadores.php',headers={'X-API-Key':key}).status==200
    assert not errors,errors
    browser.close()
print('PASS: login, cuatro servicios, recarga, cookie HttpOnly, origen, logout global y API key. Sin errores JS.')
