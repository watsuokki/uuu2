"""Экспорт отчёта о доходах в форматы Excel (.xlsx) и HTML.

Используется только стандартная библиотека Python: .xlsx собирается как
ZIP-архив с XML-частями (Office Open XML), поэтому приложению не нужны
внешние зависимости.
"""

from __future__ import annotations

import io
import zipfile
from datetime import date, datetime
from html import escape
from xml.sax.saxutils import escape as xml_escape

HOTEL = "Гостиничный комплекс «Олимп»"

MONTHS = ["января", "февраля", "марта", "апреля", "мая", "июня",
          "июля", "августа", "сентября", "октября", "ноября", "декабря"]


# --------------------------------------------------------------------------
#  Форматирование
# --------------------------------------------------------------------------

def ru_date(value: date | str) -> str:
    if isinstance(value, str):
        value = date.fromisoformat(value)
    return f"{value.day:02d}.{value.month:02d}.{value.year}"


def ru_long_date(value: date) -> str:
    return f"{value.day} {MONTHS[value.month - 1]} {value.year} г."


def money(value: float) -> str:
    text = f"{value:,.2f}".replace(",", "\u00a0").replace(".", ",")
    return f"{text}\u00a0₽"


def money_plain(value: float) -> str:
    return f"{value:,.2f}".replace(",", " ")


# --------------------------------------------------------------------------
#  Excel
# --------------------------------------------------------------------------

CONTENT_TYPES = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
  <Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>
</Types>"""

ROOT_RELS = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>
</Relationships>"""

WORKBOOK = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Доходы" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>"""

WORKBOOK_RELS = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>"""

STYLES = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="2">
    <numFmt numFmtId="164" formatCode="#,##0.00\\ &quot;₽&quot;"/>
    <numFmt numFmtId="165" formatCode="#,##0"/>
  </numFmts>
  <fonts count="5">
    <font><sz val="11"/><color rgb="FF1B241F"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FF14251D"/><name val="Calibri"/></font>
    <font><b/><sz val="16"/><color rgb="FF14251D"/><name val="Georgia"/></font>
    <font><i/><sz val="10"/><color rgb="FF6E7469"/><name val="Calibri"/></font>
  </fonts>
  <fills count="5">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF14251D"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFEFE3CE"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF7F3EA"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border><left/><right/><top/><bottom style="thin"><color rgb="FFD8D2C4"/></bottom><diagonal/></border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="10">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center" wrapText="1"/>
    </xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
      <alignment vertical="top" wrapText="1"/>
    </xf>
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="top"/>
    </xf>
    <xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="top"/>
    </xf>
    <xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
    <xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1">
      <alignment horizontal="right"/>
    </xf>
    <xf numFmtId="165" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1">
      <alignment horizontal="center"/>
    </xf>
  </cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
</styleSheet>"""

CORE = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"
  xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/"
  xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <dc:title>Отчёт о доходах гостиницы</dc:title>
  <dc:creator>OLIMP</dc:creator>
  <cp:lastModifiedBy>OLIMP</cp:lastModifiedBy>
  <dcterms:created xsi:type="dcterms:W3CDTF">{created}</dcterms:created>
</cp:coreProperties>"""

APP = """<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">
  <Application>OLIMP</Application>
</Properties>"""


def _cell(ref: str, value, style: int) -> str:
    if value is None or value == "":
        return f'<c r="{ref}" s="{style}"/>'
    if isinstance(value, (int, float)):
        return f'<c r="{ref}" s="{style}"><v>{value}</v></c>'
    text = xml_escape(str(value))
    return (f'<c r="{ref}" s="{style}" t="inlineStr">'
            f'<is><t xml:space="preserve">{text}</t></is></c>')


def _row(index: int, cells: list[str], height: int | None = None) -> str:
    attrs = f' r="{index}"'
    if height:
        attrs += f' ht="{height}" customHeight="1"'
    return f"<row{attrs}>{''.join(cells)}</row>"


def build_report_xlsx(period_from: date, period_to: date, rows: list[dict],
                      checkouts: int | None = None) -> bytes:
    sheet_rows: list[str] = []
    sheet_rows.append(_row(1, [_cell("A1", "Гостиничный комплекс «Олимп»", 5)], 26))
    sheet_rows.append(_row(2, [_cell(
        "A2", f"Отчёт о доходах за период {ru_date(period_from)} — {ru_date(period_to)}", 6)], 18))
    sheet_rows.append(_row(3, []))
    header = ["№", "Категория", "Описание категории", "Договоров", "Сумма оплаты, ₽"]
    sheet_rows.append(_row(4, [_cell(f"{chr(65 + i)}4", text, 1) for i, text in enumerate(header)], 30))

    total_sum = 0.0
    total_count = 0
    for index, item in enumerate(rows, start=1):
        r = 4 + index
        total_sum += item["total"]
        total_count += item["contracts"]
        sheet_rows.append(_row(r, [
            _cell(f"A{r}", index, 4),
            _cell(f"B{r}", item["title"], 2),
            _cell(f"C{r}", item["description"], 2),
            _cell(f"D{r}", item["contracts"], 4),
            _cell(f"E{r}", round(item["total"], 2), 3),
        ]))

    total_row = 5 + len(rows)
    sheet_rows.append(_row(total_row, [
        _cell(f"A{total_row}", "", 7),
        _cell(f"B{total_row}", "Итого", 7),
        _cell(f"C{total_row}", "", 7),
        _cell(f"D{total_row}", total_count, 9),
        _cell(f"E{total_row}", round(total_sum, 2), 8),
    ], 22))

    sheet = f"""<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <dimension ref="A1:E{total_row}"/>
  <sheetViews>
    <sheetView workbookViewId="0" showGridLines="0">
      <pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>
    </sheetView>
  </sheetViews>
  <sheetFormatPr defaultRowHeight="18"/>
  <cols>
    <col min="1" max="1" width="6" customWidth="1"/>
    <col min="2" max="2" width="18" customWidth="1"/>
    <col min="3" max="3" width="52" customWidth="1"/>
    <col min="4" max="4" width="12" customWidth="1"/>
    <col min="5" max="5" width="20" customWidth="1"/>
  </cols>
  <sheetData>{''.join(sheet_rows)}</sheetData>
  <mergeCells count="2">
    <mergeCell ref="A1:E1"/>
    <mergeCell ref="A2:E2"/>
  </mergeCells>
  <pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>
  <pageSetup orientation="portrait" paperSize="9" fitToWidth="1" fitToHeight="0"/>
</worksheet>"""

    buffer = io.BytesIO()
    with zipfile.ZipFile(buffer, "w", zipfile.ZIP_DEFLATED) as archive:
        archive.writestr("[Content_Types].xml", CONTENT_TYPES)
        archive.writestr("_rels/.rels", ROOT_RELS)
        archive.writestr("docProps/core.xml", CORE.format(
            created=datetime.now().strftime("%Y-%m-%dT%H:%M:%SZ")))
        archive.writestr("docProps/app.xml", APP)
        archive.writestr("xl/workbook.xml", WORKBOOK)
        archive.writestr("xl/_rels/workbook.xml.rels", WORKBOOK_RELS)
        archive.writestr("xl/styles.xml", STYLES)
        archive.writestr("xl/worksheets/sheet1.xml", sheet)
    return buffer.getvalue()


# --------------------------------------------------------------------------
#  HTML
# --------------------------------------------------------------------------

def build_report_html(period_from: date, period_to: date, rows: list[dict],
                      generated_by: str, generated_at: datetime) -> str:
    total_sum = sum(item["total"] for item in rows)
    total_count = sum(item["contracts"] for item in rows)

    body_rows = "\n".join(
        f"""      <tr>
        <td class="num">{index}</td>
        <td class="cat">{escape(item['title'])}</td>
        <td class="desc">{escape(item['description'])}</td>
        <td class="count">{item['contracts']}</td>
        <td class="sum">{money(item['total'])}</td>
      </tr>"""
        for index, item in enumerate(rows, start=1)
    )

    return f"""<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Отчёт о доходах · Олимп</title>
<style>
  :root {{
    --ink: #14251d;
    --muted: #6e7469;
    --line: #ded7c8;
    --paper: #fdfbf6;
    --gold: #a9854e;
  }}
  * {{ box-sizing: border-box; }}
  body {{
    margin: 0;
    padding: 48px 24px;
    background: #f2ede2;
    color: var(--ink);
    font: 14px/1.55 "Segoe UI", "Helvetica Neue", Arial, sans-serif;
  }}
  .sheet {{
    max-width: 860px;
    margin: 0 auto;
    background: var(--paper);
    border: 1px solid var(--line);
    padding: 56px 56px 40px;
    box-shadow: 0 24px 60px -40px rgba(20, 37, 29, .45);
  }}
  .brand {{ display: flex; justify-content: space-between; align-items: baseline; border-bottom: 1px solid var(--line); padding-bottom: 18px; }}
  .brand-name {{ font-family: Georgia, "Times New Roman", serif; font-size: 26px; letter-spacing: .14em; text-transform: uppercase; }}
  .brand-sub {{ font-size: 11px; letter-spacing: .18em; text-transform: uppercase; color: var(--muted); }}
  h1 {{ font-family: Georgia, "Times New Roman", serif; font-weight: 500; font-size: 30px; margin: 34px 0 6px; }}
  .period {{ color: var(--muted); margin: 0 0 30px; font-size: 13px; letter-spacing: .04em; }}
  table {{ width: 100%; border-collapse: collapse; }}
  thead th {{
    text-align: left;
    font-size: 10px;
    letter-spacing: .16em;
    text-transform: uppercase;
    color: var(--muted);
    font-weight: 600;
    padding: 0 10px 10px;
    border-bottom: 1px solid var(--ink);
  }}
  tbody td {{ padding: 13px 10px; border-bottom: 1px solid var(--line); vertical-align: top; }}
  tbody tr:nth-child(even) {{ background: #faf6ec; }}
  .num {{ width: 34px; color: var(--muted); font-variant-numeric: tabular-nums; }}
  .cat {{ width: 150px; font-weight: 600; }}
  .desc {{ color: #4a5049; font-size: 13px; }}
  .count {{ width: 92px; text-align: center; font-variant-numeric: tabular-nums; }}
  .sum {{ width: 150px; text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }}
  tfoot td {{
    padding: 16px 10px;
    border-top: 2px solid var(--ink);
    border-bottom: none;
    font-weight: 700;
    background: #f6efdf;
  }}
  tfoot .sum {{ color: var(--gold); font-size: 16px; }}
  .meta {{ display: flex; justify-content: space-between; margin-top: 44px; color: var(--muted); font-size: 12px; }}
  .sign {{ margin-top: 56px; display: flex; gap: 60px; font-size: 12px; color: var(--muted); }}
  .sign-line {{ border-bottom: 1px solid var(--ink); width: 200px; height: 22px; }}
  @media print {{
    body {{ background: #fff; padding: 0; }}
    .sheet {{ box-shadow: none; border: none; max-width: none; padding: 24px 8px; }}
    tbody tr:nth-child(even) {{ background: transparent; }}
  }}
</style>
</head>
<body>
  <div class="sheet">
    <div class="brand">
      <div class="brand-name">Олимп</div>
      <div class="brand-sub">Гостиничный комплекс · управление</div>
    </div>
    <h1>Отчёт о доходах</h1>
    <p class="period">Период: {ru_date(period_from)} — {ru_date(period_to)} · сформирован {ru_long_date(generated_at.date())} в {generated_at.strftime('%H:%M')}</p>
    <table>
      <thead>
        <tr>
          <th class="num">№</th>
          <th class="cat">Категория</th>
          <th class="desc">Описание категории</th>
          <th class="count">Договоров</th>
          <th class="sum">Сумма оплаты, ₽</th>
        </tr>
      </thead>
      <tbody>
{body_rows}
      </tbody>
      <tfoot>
        <tr>
          <td></td>
          <td colspan="2">Итого за период</td>
          <td class="count">{total_count}</td>
          <td class="sum">{money(total_sum)}</td>
        </tr>
      </tfoot>
    </table>
    <div class="sign">
      <div>
        <div class="sign-line"></div>
        <div>Управляющий</div>
      </div>
      <div>
        <div class="sign-line"></div>
        <div>Дата</div>
      </div>
    </div>
    <div class="meta">
      <span>Отчёт сформирован: {escape(generated_by)}</span>
      <span>OLIMP · hotel management system</span>
    </div>
  </div>
</body>
</html>"""
