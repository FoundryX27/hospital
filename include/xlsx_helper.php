<?php
// Native PHP CSV & XLSX Reader/Writer (ZipArchive + SimpleXML — zero external dependencies)

function hms_csv_safe($val): string {
    $s = (string)$val;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
}

function hms_xml_esc(string $s): string {
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function hms_col_letter(int $index): string {
    $letter = '';
    while ($index >= 0) {
        $letter = chr(($index % 26) + 65) . $letter;
        $index = (int)floor($index / 26) - 1;
    }
    return $letter;
}

function hms_col_index_from_ref(string $ref): int {
    if (!preg_match('/^([A-Z]+)/i', $ref, $m)) return 0;
    $letters = strtoupper($m[1]);
    $idx = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $idx = $idx * 26 + (ord($letters[$i]) - 64);
    }
    return $idx - 1;
}

function hms_excel_serial_to_date(float $serial): string {
    if ($serial < 1 || $serial > 100000) return (string)$serial;
    $unix = (int)round(($serial - 25569) * 86400);
    return gmdate('Y-m-d', $unix);
}

/**
 * Reads a CSV or XLSX file into ['headers' => [...], 'rows' => [[...], ...], 'total_rows' => int]
 */
function hms_read_spreadsheet(string $filePath, string $ext, int $maxRows = 10000): array {
    $ext = strtolower($ext);
    if ($ext === 'csv') {
        $fh = @fopen($filePath, 'rb');
        if (!$fh) throw new RuntimeException('Unable to open uploaded CSV file.');
        $headers = [];
        $rows = [];
        $first = true;
        while (($data = fgetcsv($fh)) !== false) {
            if ($first) {
                $first = false;
                // Strip UTF-8 BOM
                if (isset($data[0])) $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                $headers = array_map(fn($h) => trim((string)$h), $data);
                continue;
            }
            // Skip completely empty rows
            $nonEmpty = array_filter($data, fn($v) => trim((string)$v) !== '');
            if (!$nonEmpty) continue;
            if (count($rows) >= $maxRows) {
                fclose($fh);
                throw new RuntimeException("File exceeds the maximum limit of {$maxRows} rows.");
            }
            $row = [];
            foreach ($headers as $i => $h) {
                $val = isset($data[$i]) ? trim((string)$data[$i]) : '';
                // Neutralize leading spreadsheet formulas on import
                if ($val !== '' && $val[0] === '=') $val = ltrim($val, '=');
                $row[] = $val;
            }
            $rows[] = $row;
        }
        fclose($fh);
        return ['headers' => $headers, 'rows' => $rows, 'total_rows' => count($rows)];
    }

    if ($ext === 'xlsx') {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('PHP ZipArchive extension is required for XLSX files.');
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Corrupted or invalid XLSX workbook.');
        }
        // Guard against zip-bomb uncompressed size (> 80MB)
        $totalUncompressed = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $totalUncompressed += ($stat['size'] ?? 0);
            if ($totalUncompressed > 80 * 1024 * 1024) {
                $zip->close();
                throw new RuntimeException('Workbook exceeds safe uncompressed size limit.');
            }
        }
        // Reject macro-enabled workbooks
        if ($zip->locateName('xl/vbaProject.bin') !== false) {
            $zip->close();
            throw new RuntimeException('Macro-enabled Excel files are not permitted.');
        }

        // Load shared strings
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } else {
                        $txt = '';
                        foreach ($si->r as $run) $txt .= (string)$run->t;
                        $sharedStrings[] = $txt;
                    }
                }
            }
        }

        // Locate first worksheet
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            $zip->close();
            throw new RuntimeException('No worksheet found inside XLSX file.');
        }
        $xml = @simplexml_load_string($sheetXml);
        $zip->close();
        if (!$xml || !isset($xml->sheetData)) {
            throw new RuntimeException('Unable to parse worksheet XML.');
        }

        $headers = [];
        $rows = [];
        $rowIdx = 0;
        foreach ($xml->sheetData->row as $rNode) {
            $rowIdx++;
            $cells = [];
            $maxCol = -1;
            foreach ($rNode->c as $cNode) {
                $ref = (string)$cNode['r'];
                $colIdx = $ref !== '' ? hms_col_index_from_ref($ref) : ($maxCol + 1);
                if ($colIdx > $maxCol) $maxCol = $colIdx;
                $type = (string)$cNode['t'];
                // Reject formulas safely by returning blank if formula node exists without cached safe text
                if (isset($cNode->f)) {
                    $cells[$colIdx] = '';
                    continue;
                }
                if ($type === 's') {
                    $siIdx = (int)$cNode->v;
                    $cells[$colIdx] = trim($sharedStrings[$siIdx] ?? '');
                } elseif ($type === 'inlineStr') {
                    $cells[$colIdx] = trim((string)($cNode->is->t ?? ''));
                } elseif ($type === 'b') {
                    $cells[$colIdx] = ((string)$cNode->v === '1') ? 'TRUE' : 'FALSE';
                } else {
                    $cells[$colIdx] = trim((string)($cNode->v ?? ''));
                }
            }
            if ($rowIdx === 1) {
                for ($c = 0; $c <= $maxCol; $c++) $headers[] = $cells[$c] ?? '';
                continue;
            }
            $rowArr = [];
            $hasVal = false;
            for ($c = 0; $c < count($headers); $c++) {
                $v = $cells[$c] ?? '';
                if ($v !== '') $hasVal = true;
                $rowArr[] = $v;
            }
            if (!$hasVal) continue;
            if (count($rows) >= $maxRows) {
                throw new RuntimeException("File exceeds the maximum limit of {$maxRows} rows.");
            }
            $rows[] = $rowArr;
        }
        return ['headers' => $headers, 'rows' => $rows, 'total_rows' => count($rows)];
    }

    throw new RuntimeException('Unsupported file format. Please upload a CSV or XLSX file.');
}

/**
 * Generates and streams a real styled XLSX workbook with Global Hospitals branding.
 */
function hms_output_xlsx(string $filename, string $sheetName, array $headers, array $rows, array $instructions = [], bool $plainReimport = false): void {
    $tmp = tempnam(sys_get_temp_dir(), 'hmsxlsx_');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        http_response_code(500);
        die('Failed to create Excel workbook.');
    }

    $hasInstructions = !empty($instructions);

    // [Content_Types].xml
    $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    if ($hasInstructions) {
        $ct .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    }
    $ct .= '</Types>';
    $zip->addFromString('[Content_Types].xml', $ct);

    // _rels/.rels
    $zip->addFromString('_rels/.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>'
    );

    // xl/_rels/workbook.xml.rels
    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
    if ($hasInstructions) {
        $wbRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
        $wbRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
    } else {
        $wbRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
    }
    $wbRels .= '</Relationships>';
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

    // xl/workbook.xml
    $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . hms_xml_esc(substr($sheetName, 0, 31)) . '" sheetId="1" r:id="rId1"/>';
    if ($hasInstructions) {
        $wb .= '<sheet name="Instructions" sheetId="2" r:id="rId2"/>';
    }
    $wb .= '</sheets></workbook>';
    $zip->addFromString('xl/workbook.xml', $wb);

    // xl/styles.xml (0: default, 1: navy bold header, 2: alternating row, 3: title banner)
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="3">'
        . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F294D"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border/>'
        . '<border><bottom style="thin"><color rgb="FFE2E8F0"/></bottom></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="4">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="1" fillId="3" borderId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" applyFill="1" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '</cellXfs></styleSheet>';
    $zip->addFromString('xl/styles.xml', $styles);

    // Build sheet1.xml
    $colCount = max(1, count($headers));
    $lastCol = hms_col_letter($colCount - 1);
    $colsXml = '<cols>';
    for ($c = 0; $c < $colCount; $c++) {
        $w = max(14, min(32, strlen($headers[$c] ?? '') + 8));
        $colsXml .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
    }
    $colsXml .= '</cols>';

    $s1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . ($plainReimport ? '1' : '1') . '" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . $colsXml
        . '<sheetData>';

    // Row 1: Column Headers (always row 1 so files are cleanly re-importable!)
    $s1 .= '<row r="1" ht="24" customHeight="1">';
    foreach ($headers as $c => $h) {
        $ref = hms_col_letter($c) . '1';
        $s1 .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . hms_xml_esc((string)$h) . '</t></is></c>';
    }
    $s1 .= '</row>';

    // Data rows
    $rNum = 2;
    foreach ($rows as $idx => $row) {
        $styleIdx = ($idx % 2 === 1) ? 2 : 0;
        $s1 .= '<row r="' . $rNum . '" ht="19" customHeight="1">';
        $vals = array_values($row);
        foreach ($headers as $c => $_) {
            $ref = hms_col_letter($c) . $rNum;
            $val = hms_csv_safe($vals[$c] ?? '');
            $s1 .= '<c r="' . $ref . '" t="inlineStr" s="' . $styleIdx . '"><is><t>' . hms_xml_esc($val) . '</t></is></c>';
        }
        $s1 .= '</row>';
        $rNum++;
    }
    $s1 .= '</sheetData>'
        . '<autoFilter ref="A1:' . $lastCol . max(1, $rNum - 1) . '"/>'
        . '</worksheet>';
    $zip->addFromString('xl/worksheets/sheet1.xml', $s1);

    // Optional Instructions Sheet
    if ($hasInstructions) {
        $s2 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols><col min="1" max="1" width="28" customWidth="1"/><col min="2" max="2" width="68" customWidth="1"/></cols>'
            . '<sheetData>';
        $ir = 1;
        $s2 .= '<row r="1" ht="26" customHeight="1"><c r="A1" t="inlineStr" s="3"><is><t>Global Hospitals</t></is></c><c r="B1" t="inlineStr" s="3"><is><t>Import Template Instructions</t></is></c></row>';
        $ir = 2;
        foreach ($instructions as [$k, $v]) {
            $s2 .= '<row r="' . $ir . '" ht="20" customHeight="1">'
                . '<c r="A' . $ir . '" t="inlineStr" s="2"><is><t>' . hms_xml_esc($k) . '</t></is></c>'
                . '<c r="B' . $ir . '" t="inlineStr" s="0"><is><t>' . hms_xml_esc($v) . '</t></is></c>'
                . '</row>';
            $ir++;
        }
        $s2 .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet2.xml', $s2);
    }

    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: max-age=0');
    readfile($tmp);
    @unlink($tmp);
    exit;
}
