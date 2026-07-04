<?php

require_once '../core/config.php';
require_once '../core/auth.php';

require_admin('../');

$filter_bulan = isset($_GET['bulan']) ? str_pad($_GET['bulan'], 2, '0', STR_PAD_LEFT) : date('m');
$filter_tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$bulan_tahun = "$filter_tahun-$filter_bulan";

$nama_bulan_id = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

$rekap_data = [];

try {
    $stmt_rekap = $pdo->prepare('
        SELECT u.id as user_id, u.nama_lengkap, u.email,
               COALESCE(SUM(CASE WHEN a.status_masuk = "hadir" THEN 1 ELSE 0 END), 0) AS total_hadir,
               COALESCE(SUM(CASE WHEN a.status_masuk = "terlambat" THEN 1 ELSE 0 END), 0) AS total_terlambat,
               COALESCE(SUM(CASE WHEN a.status_masuk = "izin" THEN 1 ELSE 0 END), 0) AS total_izin,
               COALESCE(SUM(CASE WHEN a.status_masuk = "alfa" THEN 1 ELSE 0 END), 0) AS total_alfa
        FROM users u
        LEFT JOIN absensi a ON u.id = a.user_id AND DATE_FORMAT(a.tanggal, "%Y-%m") = :bulan_tahun
        WHERE u.role = "pegawai"
        GROUP BY u.id, u.nama_lengkap, u.email
        ORDER BY u.nama_lengkap ASC
    ');
    $stmt_rekap->execute([':bulan_tahun' => $bulan_tahun]);
    $rekap_data = $stmt_rekap->fetchAll();
} catch (PDOException $e) {
    die("Gagal menyiapkan data ekspor: " . $e->getMessage());
}

$rows = [];
$rows[] = [
    'Nama Lengkap Karyawan/Guru',
    'Email',
    'Hadir',
    'Terlambat',
    'Izin/Cuti',
    'Alfa (Tanpa Alasan)'
];

foreach ($rekap_data as $row) {
    $rows[] = [
        $row['nama_lengkap'],
        $row['email'],
        (int)$row['total_hadir'],
        (int)$row['total_terlambat'],
        (int)$row['total_izin'],
        (int)$row['total_alfa']
    ];
}

$sheetName = 'Rekap Kehadiran';
$fileName = 'rekap-kehadiran-' . $filter_tahun . '-' . $filter_bulan . '.xlsx';

function escapeXml($value)
{
    return htmlspecialchars((string)$value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
}

function columnLetter($index)
{
    $letter = '';
    while ($index > 0) {
        $modulo = ($index - 1) % 26;
        $letter = chr(65 + $modulo) . $letter;
        $index = intdiv($index - 1, 26);
    }

    return $letter;
}

function buildXlsx($sheetName, $rows, $filter_bulan, $filter_tahun, $nama_bulan_id)
{
    $tmpFile = tempnam(sys_get_temp_dir(), 'rekap');
    if ($tmpFile === false) {
        throw new RuntimeException('Gagal membuat file sementara Excel.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Gagal membuka arsip Excel.');
    }

    $sheetDataXml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData/></worksheet>');
    $sheetData = $sheetDataXml->sheetData;

    $cols = $sheetDataXml->addChild('cols');
    $widths = [35, 28, 10, 12, 12, 14];
    foreach ($widths as $index => $width) {
        $col = $cols->addChild('col');
        $col->addAttribute('min', $index + 1);
        $col->addAttribute('max', $index + 1);
        $col->addAttribute('width', $width);
        $col->addAttribute('customWidth', '1');
    }

    $titleRow = $sheetData->addChild('row');
    $titleRow->addAttribute('r', 1);
    $titleCell = $titleRow->addChild('c');
    $titleCell->addAttribute('r', 'A1');
    $titleCell->addAttribute('s', '1');
    $titleCell->addAttribute('t', 'inlineStr');
    $titleCell->addChild('is')->addChild('t', 'LAPORAN REKAPITULASI KEHADIRAN');

    $subtitleRow = $sheetData->addChild('row');
    $subtitleRow->addAttribute('r', 2);
    $subtitleCell = $subtitleRow->addChild('c');
    $subtitleCell->addAttribute('r', 'A2');
    $subtitleCell->addAttribute('s', '2');
    $subtitleCell->addAttribute('t', 'inlineStr');
    $subtitleCell->addChild('is')->addChild('t', 'Periode: ' . strtoupper($nama_bulan_id[$filter_bulan]) . ' ' . $filter_tahun);

    $infoRow = $sheetData->addChild('row');
    $infoRow->addAttribute('r', 3);
    $infoCell = $infoRow->addChild('c');
    $infoCell->addAttribute('r', 'A3');
    $infoCell->addAttribute('s', '3');
    $infoCell->addAttribute('t', 'inlineStr');
    $infoCell->addChild('is')->addChild('t', 'Diekspor pada: ' . date('d M Y H:i'));

    $headerRow = $sheetData->addChild('row');
    $headerRow->addAttribute('r', 4);
    foreach ($rows[0] as $colIndex => $value) {
        $cell = $headerRow->addChild('c');
        $cell->addAttribute('r', columnLetter($colIndex + 1) . '4');
        $cell->addAttribute('s', '2');
        $cell->addAttribute('t', 'inlineStr');
        $cell->addChild('is')->addChild('t', $value);
    }

    foreach ($rows as $rowIndex => $rowValues) {
        if ($rowIndex === 0) {
            continue;
        }

        $rowNode = $sheetData->addChild('row');
        $rowNode->addAttribute('r', $rowIndex + 4);

        foreach ($rowValues as $colIndex => $value) {
            $styleIndex = ($colIndex >= 2 && is_numeric($value)) ? '4' : '3';
            $cell = $rowNode->addChild('c');
            $cell->addAttribute('r', columnLetter($colIndex + 1) . ($rowIndex + 4));
            $cell->addAttribute('s', $styleIndex);

            if (is_numeric($value)) {
                $cell->addChild('v', (string)$value);
            } else {
                $cell->addAttribute('t', 'inlineStr');
                $cell->addChild('is')->addChild('t', $value);
            }
        }
    }

    $sheetDataXmlString = $sheetDataXml->asXML();

    $stylesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="3">
    <font>
      <sz val="11"/>
      <name val="Calibri"/>
      <family val="2"/>
      <scheme val="minor"/>
    </font>
    <font>
      <b/>
      <sz val="16"/>
      <color rgb="FFFFFFFF"/>
      <name val="Calibri"/>
      <family val="2"/>
      <scheme val="minor"/>
    </font>
    <font>
      <b/>
      <sz val="11"/>
      <color rgb="FF0F172A"/>
      <name val="Calibri"/>
      <family val="2"/>
      <scheme val="minor"/>
    </font>
  </fonts>
  <fills count="5">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFDDEAFE"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border/>
    <border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="5">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="1" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>
    <xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
  </cellXfs>
  <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML;

    $contentTypesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>
  <Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
</Types>
XML;

    $relsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>
</Relationships>
XML;

    $workbookXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="REKAP KEHADIRAN" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;

    $workbookRelsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;

    $appXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"
 xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">
  <Application>Microsoft Excel</Application>
</Properties>
XML;

    $coreXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"
 xmlns:dc="http://purl.org/dc/elements/1.1/"
 xmlns:dcterms="http://purl.org/dc/terms/"
 xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <dc:title>Rekap Kehadiran</dc:title>
  <dc:creator>Sistem Absensi</dc:creator>
</cp:coreProperties>
XML;

    $zip->addFromString('[Content_Types].xml', $contentTypesXml);
    $zip->addFromString('_rels/.rels', $relsXml);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetDataXmlString);
    $zip->addFromString('docProps/app.xml', $appXml);
    $zip->addFromString('docProps/core.xml', $coreXml);
    $zip->close();

    return $tmpFile;
}

try {
    $tmpFile = buildXlsx($sheetName, $rows, $filter_bulan, $filter_tahun, $nama_bulan_id);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Cache-Control: max-age=0');
    readfile($tmpFile);
    unlink($tmpFile);
    exit;
} catch (Exception $e) {
    die('Gagal membuat file Excel: ' . $e->getMessage());
}
