"""Genera el entregable DOCX desde la fuente Markdown sin servicios externos."""
import re
from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt, RGBColor

ROOT = Path(__file__).resolve().parents[1]


def main():
    document = Document()
    section = document.sections[0]
    section.top_margin = section.bottom_margin = Inches(.75)
    section.left_margin = section.right_margin = Inches(.8)
    normal = document.styles['Normal']
    normal.font.name = 'Calibri'
    normal.font.size = Pt(10)
    normal.paragraph_format.space_after = Pt(7)
    for name in ['Title', 'Heading 1', 'Heading 2']:
        document.styles[name].font.color.rgb = RGBColor.from_string('26345E')
    lines = (ROOT / 'docs' / 'INFORME_TECNICO.md').read_text(encoding='utf-8').splitlines()
    index = 0
    while index < len(lines):
        line = lines[index]
        if line.startswith('|'):
            rows = []
            while index < len(lines) and lines[index].startswith('|'):
                cells = [c.strip() for c in lines[index].strip('|').split('|')]
                if not all(re.fullmatch(r'[- :]+', c) for c in cells):
                    rows.append(cells)
                index += 1
            table = document.add_table(rows=1, cols=len(rows[0]))
            table.style = 'Light Shading Accent 1'
            for cell, text in zip(table.rows[0].cells, rows[0]):
                cell.text = text
            for row in rows[1:]:
                for cell, text in zip(table.add_row().cells, row):
                    cell.text = text
            document.add_paragraph()
            continue
        if line.startswith('# '):
            document.add_heading(line[2:], 0)
        elif line.startswith('## '):
            document.add_heading(line[3:], 1)
        elif line.startswith('- '):
            document.add_paragraph(line[2:], 'List Bullet')
        elif re.match(r'^\d+\. ', line):
            document.add_paragraph(re.sub(r'^\d+\. ', '', line), 'List Number')
        elif line:
            document.add_paragraph(line)
        index += 1
    document.add_page_break()
    document.add_heading('Anexo A. Diagramas', 1)
    for filename, title in [('architecture', 'Arquitectura SOA'), ('deployment', 'Componentes y despliegue'), ('sequence', 'Secuencia de inscripción por equipos')]:
        image = ROOT / 'docs' / 'diagramas' / f'{filename}.png'
        document.add_heading(title, 2)
        if image.exists():
            document.add_picture(str(image), width=Inches(6.5))
        else:
            document.add_paragraph('Consultar DIAGRAMAS.md y diagramas/' + filename + '.svg.')
    document.add_page_break()
    document.add_heading('Anexo B. Evidencia de interfaz', 1)
    screenshot = ROOT / 'docs' / 'evidencias' / 'inscripcion.png'
    if screenshot.exists():
        document.add_paragraph('Captura del proceso por equipos en Chrome con datos de prueba ficticios.')
        document.add_picture(str(screenshot), height=Inches(7.5))
    footer = section.footer.paragraphs[0]
    footer.text = 'GameHub | Proyecto integrador SOA | Versión 1.0'
    footer.style = document.styles['Caption']
    document.core_properties.title = 'GameHub — Informe técnico SOA'
    document.core_properties.subject = 'Gestión de torneos, equipos, jugadores e inscripciones'
    document.core_properties.author = 'Equipo 2'
    output = ROOT / 'docs' / 'INFORME_TECNICO.docx'
    document.save(output)
    print('Documento generado: docs/INFORME_TECNICO.docx')


if __name__ == '__main__':
    main()
