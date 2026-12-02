"""Diagramas vectoriales propios; PNG opcional con el navegador de pruebas."""
import html
import os
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'docs' / 'diagramas'


def text(x, y, content, size=15, color='#26345e', anchor='middle'):
    return f'<text x="{x}" y="{y}" text-anchor="{anchor}" font-family="Arial,sans-serif" font-size="{size}" fill="{color}">{html.escape(content)}</text>'


def box(x, y, w, h, title, detail='', fill='#eef2ff'):
    return (f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="9" fill="{fill}" stroke="#7784a6"/>'
            + text(x+w/2, y+28, title, 17) + (text(x+w/2, y+49, detail, 12, '#526079') if detail else ''))


def arrow(x1, y1, x2, y2, label='', offset=-10):
    return (f'<path d="M{x1},{y1} L{x2},{y2}" fill="none" stroke="#586d9c" stroke-width="2" marker-end="url(#arrow)"/>'
            + (text((x1+x2)/2, (y1+y2)/2+offset, label, 12) if label else ''))


def svg(title, content, height=650):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="1100" height="{height}" viewBox="0 0 1100 {height}">
    <defs><marker id="arrow" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto"><path d="M0 0 L8 4 L0 8z" fill="#586d9c"/></marker></defs>
    <rect width="1100" height="{height}" fill="white"/>{text(550,40,title,24)}{content}</svg>'''


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    architecture = box(30,250,190,75,'Cliente web','Consumidor / administrador')
    architecture += box(320,250,210,75,'Inscripciones','Coordina la admisión', '#eaf6e3')
    architecture += box(710,90,200,75,'Jugadores','Identidad y estado')
    architecture += box(710,250,200,75,'Equipos','Plantilla y capitán')
    architecture += box(710,410,200,75,'Torneos','Reglas y capacidad')
    architecture += arrow(220,287,320,287,'POST')
    architecture += arrow(530,270,710,130,'GET jugador')
    architecture += arrow(530,287,710,287,'GET equipo')
    architecture += arrow(530,305,710,445,'GET torneo')
    architecture += arrow(810,250,810,165,'') + text(920,210,'Validar miembros',12)
    architecture += box(30,90,220,75,'Catálogo estático','README + cuatro OpenAPI','#f5f3ed')
    architecture += arrow(140,250,140,165,'Consultar',-8)
    architecture += text(550,555,'El cliente también consume directamente el CRUD de Jugadores, Equipos y Torneos.',15)
    architecture += text(550,585,'Comunicación HTTP + JSON. Cada proveedor conserva sus propios datos.',15)
    (OUT/'architecture.svg').write_text(svg('Arquitectura SOA · GameHub', architecture),encoding='utf-8')

    deployment = box(25,250,180,75,'Navegador','HTML + JavaScript')
    deployment += '<rect x="265" y="75" width="800" height="490" rx="15" fill="#f9fafc" stroke="#c1c9db"/>'
    deployment += text(665,105,'Equipo local · PHP 8.2 · cuatro procesos independientes',18)
    for index,(service,port,db) in enumerate([('Jugadores',8001,'jugadores.sqlite'),('Equipos',8002,'equipos.sqlite'),('Torneos',8003,'torneos.sqlite'),('Inscripciones',8004,'inscripciones.sqlite')]):
        y = 130+index*100
        deployment += box(390,y,250,70,service,f'127.0.0.1:{port}')
        deployment += box(790,y,225,70,db,'SQLite independiente','#eaf6e3')
        deployment += arrow(640,y+35,790,y+35,'SQL local')
        deployment += arrow(205,287,390,y+35)
    deployment += text(550,610,'Iniciar.ps1 supervisa los procesos. comun/ comparte utilidades, no tablas.',15)
    (OUT/'deployment.svg').write_text(svg('Componentes y despliegue local',deployment),encoding='utf-8')

    sequence = ''
    columns = [('Cliente',85),('Inscripciones',290),('Torneos',490),('Equipos',680),('Jugadores',870),('Base local',1020)]
    for title,x in columns:
        sequence += box(x-68,75,136,55,title)
        sequence += f'<line x1="{x}" y1="130" x2="{x}" y2="790" stroke="#b7bfd1" stroke-dasharray="5 5"/>'
    messages = [(85,290,'POST inscripción'),(290,490,'GET torneo'),(490,290,'Reglas y cupo'),(290,680,'GET equipo'),(680,290,'Plantilla'),(290,870,'GET jugador (por miembro)'),(870,290,'Jugador activo'),(290,1020,'BEGIN IMMEDIATE + comprobar cupo/duplicados'),(290,1020,'INSERT inscripción + ocupación'),(290,1020,'COMMIT'),(1020,290,'Transacción confirmada'),(290,85,'201 Confirmada + plantilla')]
    for i,(start,end,label) in enumerate(messages):
        sequence += arrow(start,165+i*54,end,165+i*54,label)
    sequence += text(550,820,'Errores: 401 acceso · 404 inexistente · 409 conflicto · 422 validación · 503 dependencia caída',14)
    sequence += text(550,850,'Si falla la validación remota no se escribe; si falla la transacción local se revierte.',14)
    (OUT/'sequence.svg').write_text(svg('Secuencia · Inscripción por equipos',sequence,890),encoding='utf-8')
    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        print('SVG generados. La generación opcional de PNG requiere Playwright y Chrome.')
        return
    with sync_playwright() as p:
        custom = os.getenv('BROWSER_EXECUTABLE')
        browser = p.chromium.launch(headless=True, **({'executable_path':custom} if custom else {'channel':'chrome'}))
        page = browser.new_page(viewport={'width':1120,'height':920}, device_scale_factor=2)
        for source in OUT.glob('*.svg'):
            page.set_content(source.read_text(encoding='utf-8'))
            page.locator('svg').screenshot(path=str(source.with_suffix('.png')))
        browser.close()
    print('Diagramas SVG y PNG generados en docs/diagramas/.')


if __name__ == '__main__':
    main()
