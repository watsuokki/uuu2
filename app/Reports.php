<?php
/**
 * Экспорт отчёта о доходах в Excel (.xlsx) и HTML.
 *
 * Файл Excel собирается без сторонних библиотек: это ZIP-архив с XML-частями
 * формата Office Open XML (используется расширение PHP zip).
 */

declare(strict_types=1);

final class Reports
{
    private const HOTEL = 'Гостиничный комплекс «Олимп»';

    private const MONTHS = [
        'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
        'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
    ];

    /**
     * @param list<array{title: string, description: string, contracts: int, total: float}> $rows
     */
    public static function xlsx(DateTimeImmutable $from, DateTimeImmutable $to, array $rows): string
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Расширение PHP zip не установлено — экспорт в Excel недоступен.');
        }

        $sheetRows = [];
        $sheetRows[] = self::row(1, [self::cell('A1', self::HOTEL, 5)], 26);
        $sheetRows[] = self::row(2, [self::cell(
            'A2',
            sprintf('Отчёт о доходах за период %s — %s', self::ruDate($from), self::ruDate($to)),
            6
        )], 18);
        $sheetRows[] = self::row(3, []);

        $header = ['№', 'Категория', 'Описание категории', 'Договоров', 'Сумма оплаты, ₽'];
        $cells = [];
        foreach ($header as $index => $text) {
            $cells[] = self::cell(chr(65 + $index) . '4', $text, 1);
        }
        $sheetRows[] = self::row(4, $cells, 30);

        $totalSum = 0.0;
        $totalCount = 0;
        foreach ($rows as $index => $item) {
            $line = $index + 5;
            $totalSum += $item['total'];
            $totalCount += $item['contracts'];
            $sheetRows[] = self::row($line, [
                self::cell('A' . $line, $index + 1, 4),
                self::cell('B' . $line, $item['title'], 2),
                self::cell('C' . $line, $item['description'], 2),
                self::cell('D' . $line, $item['contracts'], 4),
                self::cell('E' . $line, round($item['total'], 2), 3),
            ]);
        }

        $totalRow = 5 + count($rows);
        $sheetRows[] = self::row($totalRow, [
            self::cell('A' . $totalRow, '', 7),
            self::cell('B' . $totalRow, 'Итого', 7),
            self::cell('C' . $totalRow, '', 7),
            self::cell('D' . $totalRow, $totalCount, 9),
            self::cell('E' . $totalRow, round($totalSum, 2), 8),
        ], 22);

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:E' . $totalRow . '"/>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            . '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . '<cols>'
            . '<col min="1" max="1" width="6" customWidth="1"/>'
            . '<col min="2" max="2" width="18" customWidth="1"/>'
            . '<col min="3" max="3" width="52" customWidth="1"/>'
            . '<col min="4" max="4" width="12" customWidth="1"/>'
            . '<col min="5" max="5" width="20" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<mergeCells count="2"><mergeCell ref="A1:E1"/><mergeCell ref="A2:E2"/></mergeCells>'
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="portrait" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';

        $parts = [
            '[Content_Types].xml' => self::contentTypes(),
            '_rels/.rels' => self::rootRels(),
            'docProps/core.xml' => str_replace(
                '{created}',
                (new DateTimeImmutable('now'))->format('Y-m-d\TH:i:s\Z'),
                self::core()
            ),
            'docProps/app.xml' => self::app(),
            'xl/workbook.xml' => self::workbook(),
            'xl/_rels/workbook.xml.rels' => self::workbookRels(),
            'xl/styles.xml' => self::styles(),
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        // Временный файл создаём внутри data/tmp: в OpenServer и XAMPP каталог
        // проекта доступен всегда, а системный temp может быть закрыт open_basedir.
        $tmpDir = OLIMP_ROOT . '/data/tmp';
        if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
            $tmpDir = sys_get_temp_dir();
        }

        $path = @tempnam($tmpDir, 'xlsx-');
        if ($path === false) {
            throw new RuntimeException('Не удалось создать временный файл для Excel.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Не удалось собрать архив Excel.');
            }
            foreach ($parts as $name => $content) {
                $zip->addFromString($name, $content);
            }
            $zip->close();

            $data = file_get_contents($path);
            if ($data === false) {
                throw new RuntimeException('Не удалось прочитать собранный файл Excel.');
            }
            return $data;
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param list<array{title: string, description: string, contracts: int, total: float}> $rows
     */
    public static function html(DateTimeImmutable $from, DateTimeImmutable $to, array $rows,
                                string $generatedBy, DateTimeImmutable $generatedAt): string
    {
        $totalSum = 0.0;
        $totalCount = 0;
        $bodyRows = [];
        foreach ($rows as $index => $item) {
            $totalSum += $item['total'];
            $totalCount += $item['contracts'];
            $bodyRows[] = sprintf(
                '<tr><td class="num">%d</td><td class="cat">%s</td><td class="desc">%s</td>'
                . '<td class="count">%d</td><td class="sum">%s</td></tr>',
                $index + 1,
                self::e($item['title']),
                self::e($item['description']),
                (int) $item['contracts'],
                self::money($item['total'])
            );
        }

        $period = sprintf(
            'Период: %s — %s · сформирован %s в %s',
            self::ruDate($from),
            self::ruDate($to),
            self::ruLongDate($generatedAt),
            $generatedAt->format('H:i')
        );

        $css = <<<'CSS'
  :root { --ink:#14251d; --muted:#6e7469; --line:#ded7c8; --paper:#fdfbf6; --gold:#a9854e; }
  * { box-sizing: border-box; }
  body { margin:0; padding:48px 24px; background:#f2ede2; color:var(--ink);
         font:14px/1.55 "Segoe UI","Helvetica Neue",Arial,sans-serif; }
  .sheet { max-width:860px; margin:0 auto; background:var(--paper); border:1px solid var(--line);
           padding:56px 56px 40px; box-shadow:0 24px 60px -40px rgba(20,37,29,.45); }
  .brand { display:flex; justify-content:space-between; align-items:baseline;
           border-bottom:1px solid var(--line); padding-bottom:18px; }
  .brand-name { font-family:Georgia,"Times New Roman",serif; font-size:26px;
                letter-spacing:.14em; text-transform:uppercase; }
  .brand-sub { font-size:11px; letter-spacing:.18em; text-transform:uppercase; color:var(--muted); }
  h1 { font-family:Georgia,"Times New Roman",serif; font-weight:500; font-size:30px; margin:34px 0 6px; }
  .period { color:var(--muted); margin:0 0 30px; font-size:13px; letter-spacing:.04em; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; font-size:10px; letter-spacing:.16em; text-transform:uppercase;
             color:var(--muted); font-weight:600; padding:0 10px 10px; border-bottom:1px solid var(--ink); }
  tbody td { padding:13px 10px; border-bottom:1px solid var(--line); vertical-align:top; }
  tbody tr:nth-child(even) { background:#faf6ec; }
  .num { width:34px; color:var(--muted); font-variant-numeric:tabular-nums; }
  .cat { width:150px; font-weight:600; }
  .desc { color:#4a5049; font-size:13px; }
  .count { width:92px; text-align:center; font-variant-numeric:tabular-nums; }
  .sum { width:150px; text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  tfoot td { padding:16px 10px; border-top:2px solid var(--ink); border-bottom:none;
             font-weight:700; background:#f6efdf; }
  tfoot .sum { color:var(--gold); font-size:16px; }
  .meta { display:flex; justify-content:space-between; margin-top:44px; color:var(--muted); font-size:12px; }
  .sign { margin-top:56px; display:flex; gap:60px; font-size:12px; color:var(--muted); }
  .sign-line { border-bottom:1px solid var(--ink); width:200px; height:22px; }
  @media print {
    body { background:#fff; padding:0; }
    .sheet { box-shadow:none; border:none; max-width:none; padding:24px 8px; }
    tbody tr:nth-child(even) { background:transparent; }
  }
CSS;

        return '<!DOCTYPE html>'
            . '<html lang="ru"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Отчёт о доходах · Олимп</title>'
            . '<style>' . $css . '</style></head><body>'
            . '<div class="sheet">'
            . '<div class="brand"><div class="brand-name">Олимп</div>'
            . '<div class="brand-sub">Гостиничный комплекс · управление</div></div>'
            . '<h1>Отчёт о доходах</h1>'
            . '<p class="period">' . self::e($period) . '</p>'
            . '<table><thead><tr>'
            . '<th class="num">№</th><th class="cat">Категория</th>'
            . '<th class="desc">Описание категории</th><th class="count">Договоров</th>'
            . '<th class="sum">Сумма оплаты, ₽</th>'
            . '</tr></thead><tbody>'
            . implode('', $bodyRows)
            . '</tbody><tfoot><tr><td></td><td colspan="2">Итого за период</td>'
            . '<td class="count">' . $totalCount . '</td>'
            . '<td class="sum">' . self::money($totalSum) . '</td></tr></tfoot></table>'
            . '<div class="sign"><div><div class="sign-line"></div><div>Управляющий</div></div>'
            . '<div><div class="sign-line"></div><div>Дата</div></div></div>'
            . '<div class="meta"><span>Отчёт сформирован: ' . self::e($generatedBy) . '</span>'
            . '<span>OLIMP · hotel management system</span></div>'
            . '</div></body></html>';
    }

    public static function ruDate(DateTimeImmutable $date): string
    {
        return $date->format('d.m.Y');
    }

    public static function ruLongDate(DateTimeImmutable $date): string
    {
        return sprintf('%d %s %s г.', (int) $date->format('j'),
            self::MONTHS[(int) $date->format('n') - 1], $date->format('Y'));
    }

    public static function money(float $value): string
    {
        return number_format($value, 2, ',', "\u{00A0}") . "\u{00A0}₽";
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function xml(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function cell(string $ref, mixed $value, int $style): string
    {
        if ($value === null || $value === '') {
            return sprintf('<c r="%s" s="%d"/>', $ref, $style);
        }
        if (is_int($value) || is_float($value)) {
            $number = is_float($value)
                ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.')
                : (string) $value;
            return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $ref, $style, $number);
        }
        return sprintf(
            '<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>',
            $ref,
            $style,
            self::xml((string) $value)
        );
    }

    /**
     * @param list<string> $cells
     */
    private static function row(int $index, array $cells, ?int $height = null): string
    {
        $attributes = ' r="' . $index . '"';
        if ($height !== null) {
            $attributes .= ' ht="' . $height . '" customHeight="1"';
        }
        return '<row' . $attributes . '>' . implode('', $cells) . '</row>';
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Доходы" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function core(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"'
            . ' xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/"'
            . ' xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>Отчёт о доходах гостиницы</dc:title>'
            . '<dc:creator>OLIMP</dc:creator>'
            . '<cp:lastModifiedBy>OLIMP</cp:lastModifiedBy>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">{created}</dcterms:created>'
            . '</cp:coreProperties>';
    }

    private static function app(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            . '<Application>OLIMP</Application></Properties>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00\\ &quot;₽&quot;"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="11"/><color rgb="FF1B241F"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF14251D"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="16"/><color rgb="FF14251D"/><name val="Georgia"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF6E7469"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF14251D"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFE3CE"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF7F3EA"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFD8D2C4"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="10">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1">'
            . '<alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            . '<alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="right" vertical="top"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            . '<alignment horizontal="center" vertical="top"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1">'
            . '<alignment horizontal="right"/></xf>'
            . '<xf numFmtId="165" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1">'
            . '<alignment horizontal="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
