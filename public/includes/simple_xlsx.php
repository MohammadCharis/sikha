<?php
// Simple XLSX exporter for attendance reports. No external dependencies.
function xlsxCol(int $n): string { $s=''; while($n>0){$n--; $s=chr(65+($n%26)).$s; $n=intdiv($n,26);} return $s; }
function xlsxXml(string $v): string { return htmlspecialchars($v, ENT_XML1 | ENT_COMPAT, 'UTF-8'); }
function xlsxInline(string $v): string { return '<is><t xml:space="preserve">'.xlsxXml($v).'</t></is>'; }

function exportPresensiXlsx(array $meta, array $rows): void {
    $cols = ['No','Tanggal','NIS','Nama','Kelas','Status','Jam Datang','Jam Pulang','Metode','Keterangan'];
    $lastCol = xlsxCol(count($cols));
    $statusStyle = ['HADIR'=>6,'TERLAMBAT'=>7,'IZIN'=>8,'SAKIT'=>9,'ALFA'=>10];

    $summary = ['HADIR'=>0,'TERLAMBAT'=>0,'IZIN'=>0,'SAKIT'=>0,'ALFA'=>0];
    foreach ($rows as $r) { $s = strtoupper((string)($r['status'] ?? '')); if (isset($summary[$s])) $summary[$s]++; }

    $sheetRows = [];
    $rnum = 1;
    // Title
    $sheetRows[] = '<row r=".$rnum." ht="22" customHeight="1"><c r="A'.$rnum.'" s="1" t="inlineStr">'.xlsxInline('LAPORAN PRESENSI SISWA').'</c></row>'; $rnum++;
    $sheetRows[] = '<row r=".$rnum." ht="18" customHeight="1"><c r="A'.$rnum.'" s="2" t="inlineStr">'.xlsxInline('SDI Khadijah Sukorejo - Sistem Kehadiran Siswa (SIKHA)').'</c></row>'; $rnum++;
    $sheetRows[] = '<row r=".$rnum." ht="8" customHeight="1"/>'; $rnum++;

    $info = [
        ['Periode', $meta['periode'] ?? '-'],
        ['Tanggal Mulai', $meta['tanggal_mulai'] ?? '-'],
        ['Tanggal Selesai', $meta['tanggal_selesai'] ?? '-'],
        ['Kelas', $meta['kelas'] ?? 'Semua Kelas'],
        ['Status', $meta['status'] ?? 'Semua Status'],
        ['Total Data', (string)count($rows)],
        ['Dicetak Pada', $meta['dicetak'] ?? date('d/m/Y H:i')],
    ];
    foreach ($info as [$label,$val]) {
        $sheetRows[] = '<row r="'.$rnum.'" ht="18" customHeight="1">'
            .'<c r="A'.$rnum.'" s="3" t="inlineStr">'.xlsxInline($label).'</c>'
            .'<c r="B'.$rnum.'" s="4" t="inlineStr">'.xlsxInline((string)$val).'</c>'
            .'</row>';
        $rnum++;
    }
    $sheetRows[] = '<row r="'.$rnum.'" ht="8" customHeight="1"/>'; $rnum++;

    // Header
    $headerRow = $rnum;
    $hcells='';
    foreach ($cols as $i=>$col) { $hcells .= '<c r="'.xlsxCol($i+1).$rnum.'" s="5" t="inlineStr">'.xlsxInline($col).'</c>'; }
    $sheetRows[] = '<row r="'.$rnum.'" ht="22" customHeight="1">'.$hcells.'</row>'; $rnum++;

    // Data
    $no=1;
    foreach ($rows as $row) {
        $st = strtoupper((string)($row['status'] ?? ''));
        $stStyle = $statusStyle[$st] ?? 11;
        $vals = [
            (string)$no++,
            (string)($row['tanggal'] ?? ''),
            (string)($row['nis'] ?? ''),
            (string)($row['nama'] ?? ''),
            (string)($row['kelas'] ?? ''),
            $st,
            (string)($row['jam_datang'] ?? '-'),
            (string)($row['jam_pulang'] ?? '-'),
            (string)($row['metode'] ?? '-'),
            (string)($row['keterangan'] ?? '-'),
        ];
        $cells='';
        foreach ($vals as $i=>$v) {
            if ($i === 5) {
                $style = $stStyle;
            } elseif (in_array($i, [3, 9], true)) {
                $style = 11; // left aligned text
            } else {
                $style = 13; // center aligned
            }
            $cells .= '<c r="'.xlsxCol($i+1).$rnum.'" s="'.$style.'" t="inlineStr">'.xlsxInline($v).'</c>';
        }
        $sheetRows[] = '<row r="'.$rnum.'" ht="18" customHeight="1">'.$cells.'</row>';
        $rnum++;
    }

    // Summary
    $sheetRows[] = '<row r="'.$rnum.'" ht="8" customHeight="1"/>'; $rnum++;
    $sheetRows[] = '<row r="'.$rnum.'" ht="20" customHeight="1"><c r="A'.$rnum.'" s="12" t="inlineStr">'.xlsxInline('Ringkasan').'</c><c r="B'.$rnum.'" s="12" t="inlineStr">'.xlsxInline('Jumlah').'</c></row>'; $rnum++;
    foreach ([['Hadir','HADIR',6],['Terlambat','TERLAMBAT',7],['Izin','IZIN',8],['Sakit','SAKIT',9],['Alfa','ALFA',10],['Total',null,12]] as [$label,$key,$style]) {
        $val = $key ? (string)$summary[$key] : (string)count($rows);
        $sheetRows[] = '<row r="'.$rnum.'"><c r="A'.$rnum.'" s="'.$style.'" t="inlineStr">'.xlsxInline($label).'</c><c r="B'.$rnum.'" s="'.$style.'" t="inlineStr">'.xlsxInline($val).'</c></row>';
        $rnum++;
    }
    $lastDataRow = $rnum - 1;

    $mergeCells = '<mergeCells count="2"><mergeCell ref="A1:'.$lastCol.'1"/><mergeCell ref="A2:'.$lastCol.'2"/></mergeCells>';
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        .'<dimension ref="A1:'.$lastCol.$lastDataRow.'"/>'
        .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow+1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        .'<sheetFormatPr defaultRowHeight="16"/>'
        .'<cols>'
        .'<col min="1" max="1" width="5" customWidth="1"/>'
        .'<col min="2" max="2" width="13" customWidth="1"/>'
        .'<col min="3" max="3" width="14" customWidth="1"/>'
        .'<col min="4" max="4" width="28" customWidth="1"/>'
        .'<col min="5" max="5" width="14" customWidth="1"/>'
        .'<col min="6" max="6" width="13" customWidth="1"/>'
        .'<col min="7" max="7" width="12" customWidth="1"/>'
        .'<col min="8" max="8" width="12" customWidth="1"/>'
        .'<col min="9" max="9" width="10" customWidth="1"/>'
        .'<col min="10" max="10" width="24" customWidth="1"/>'
        .'</cols>'
        .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
        .$mergeCells
        .'<autoFilter ref="A'.$headerRow.':'.$lastCol.($headerRow + count($rows)).'"/>'
        .'</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        .'<fonts count="5">'
        .'<font><sz val="11"/><name val="Calibri"/></font>'
        .'<font><b/><sz val="18"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
        .'<font><sz val="11"/><color rgb="FF475569"/><name val="Calibri"/></font>'
        .'<font><b/><sz val="11"/><color rgb="FF334155"/><name val="Calibri"/></font>'
        .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        .'</fonts>'
        .'<fills count="8">'
        .'<fill><patternFill patternType="none"/></fill>'
        .'<fill><patternFill patternType="gray125"/></fill>'
        .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/><bgColor indexed="64"/></patternFill></fill>' // header
        .'<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/><bgColor indexed="64"/></patternFill></fill>' // hadir
        .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/><bgColor indexed="64"/></patternFill></fill>' // terlambat
        .'<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor indexed="64"/></patternFill></fill>' // izin
        .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFEDD5"/><bgColor indexed="64"/></patternFill></fill>' // sakit
        .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>' // alfa
        .'</fills>'
        .'<borders count="2">'
        .'<border><left/><right/><top/><bottom/><diagonal/></border>'
        .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
        .'</borders>'
        .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        .'<cellXfs count="13">'
        .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' //0 default
        .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //1 title
        .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //2 subtitle
        .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center"/></xf>' //3 label
        .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>' //4 value
        .'<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //5 header
        .'<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //6 hadir
        .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //7 terlambat
        .'<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //8 izin
        .'<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //9 sakit
        .'<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' //10 alfa
        .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' //11 normal
        .'<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' //12 summary
        .'</cellXfs>'
        .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        .'</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        .'<workbookPr/>'
        .'<bookViews><workbookView visibility="visible" minimized="0" showHorizontalScroll="1" showVerticalScroll="1" showSheetTabs="1" tabRatio="600" firstSheet="0" activeTab="0" autoFilterDateGrouping="1"/></bookViews>'
        .'<sheets><sheet name="Laporan Presensi" sheetId="1" state="visible" r:id="rId1"/></sheets>'
        .'<definedNames/><calcPr calcId="191029" fullCalcOnLoad="1"/>'
        .'</workbook>';
    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        .'</Relationships>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        .'<Default Extension="xml" ContentType="application/xml"/>'
        .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
        .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
        .'</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
        .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
        .'</Relationships>';
    $createdAt = gmdate('Y-m-d\TH:i:s\Z');
    $coreXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
        .'<dc:title>Laporan Presensi Siswa</dc:title><dc:creator>SIKHA</dc:creator><cp:lastModifiedBy>SIKHA</cp:lastModifiedBy>'
        .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$createdAt.'</dcterms:created>'
        .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$createdAt.'</dcterms:modified>'
        .'</cp:coreProperties>';
    $appXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
        .'<Application>Microsoft Excel</Application><DocSecurity>0</DocSecurity><ScaleCrop>false</ScaleCrop>'
        .'<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>1</vt:i4></vt:variant></vt:vector></HeadingPairs>'
        .'<TitlesOfParts><vt:vector size="1" baseType="lpstr"><vt:lpstr>Laporan Presensi</vt:lpstr></vt:vector></TitlesOfParts>'
        .'<Company>SDI Khadijah Sukorejo</Company><LinksUpToDate>false</LinksUpToDate><SharedDoc>false</SharedDoc><HyperlinksChanged>false</HyperlinksChanged><AppVersion>16.0300</AppVersion>'
        .'</Properties>';

    if (!class_exists('ZipArchive')) {
        http_response_code(500);
        exit('Ekspor Excel gagal: ekstensi ZipArchive tidak tersedia.');
    }

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx_');
    if ($tmp === false) {
        http_response_code(500);
        exit('Ekspor Excel gagal: tidak dapat membuat file sementara.');
    }
    @unlink($tmp);

    $zip = new ZipArchive();
    $opened = $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    if ($opened !== true) {
        http_response_code(500);
        exit('Ekspor Excel gagal: tidak dapat membuat arsip XLSX.');
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('docProps/core.xml', $coreXml);
    $zip->addFromString('docProps/app.xml', $appXml);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();

    $filename = $meta['filename'] ?? 'laporan_presensi.xlsx';
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
    if ($filename === '' || !str_ends_with(strtolower($filename), '.xlsx')) {
        $filename = 'laporan_presensi.xlsx';
    }

    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: max-age=0, no-store, no-cache, must-revalidate');
    header('Pragma: public');
    header('Expires: 0');

    $fp = fopen($tmp, 'rb');
    if ($fp !== false) {
        fpassthru($fp);
        fclose($fp);
    }
    @unlink($tmp);
    exit;
}
