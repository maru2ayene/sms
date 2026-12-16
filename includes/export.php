<?php
// Small dependency-free PDF and XLSX writers (no Composer or PHP extensions needed).

function pdf_download(string $file, string $title, array $info, array $heads, array $rows): void
{
    $enc = function (string $s): string {
        $s = function_exists('iconv') ? (string)@iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s) : $s;
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    };
    $text = fn($x, $y, $size, $s, $bold = false) => 'BT /' . ($bold ? 'B' : 'F') . " $size Tf $x $y Td (" . $enc($s) . ") Tj ET\n";
    // Column widths follow content length (A4 landscape: 782pt usable)
    $len = [];
    foreach ([$heads, ...$rows] as $r) foreach (array_values($r) as $i => $c) $len[$i] = max($len[$i] ?? 4, min(40, mb_strlen((string)$c)));
    $widths = array_map(fn($l) => 782 * $l / array_sum($len), $len);
    $line = function ($cells, $y, $bold) use ($widths, $text) {
        $x = 30; $out = '';
        foreach (array_values($cells) as $i => $c) { $out .= $text(round($x, 2), $y, 9, mb_strimwidth((string)$c, 0, max(3, (int)($widths[$i] / 5)), '..'), $bold); $x += $widths[$i]; }
        return $out;
    };
    $pages = []; $chunks = array_chunk($rows, 28) ?: [[]];
    foreach ($chunks as $n => $chunk) {
        $c = $text(30, 560, 15, $title, true); $y = 540;
        if ($n === 0) foreach ($info as $l) { $c .= $text(30, $y, 10, $l); $y -= 14; }
        $y -= 6; $c .= $line($heads, $y, true) . "30 " . ($y - 4) . " m 812 " . ($y - 4) . " l S\n"; $y -= 16;
        foreach ($chunk as $r) { $c .= $line($r, $y, false); $y -= 14; }
        $pages[] = $c . $text(740, 20, 8, 'Page ' . ($n + 1) . ' of ' . count($chunks));
    }
    $font = fn($b) => "<< /Type /Font /Subtype /Type1 /BaseFont /$b /Encoding /WinAnsiEncoding >>";
    $obj = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => $font('Helvetica'), 4 => $font('Helvetica-Bold')];
    $kids = []; $id = 5;
    foreach ($pages as $c) {
        $obj[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F 3 0 R /B 4 0 R >> >> /Contents ' . ($id + 1) . ' 0 R >>';
        $obj[$id + 1] = '<< /Length ' . strlen($c) . " >>\nstream\n$c\nendstream";
        $kids[] = "$id 0 R"; $id += 2;
    }
    $obj[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
    ksort($obj);
    $out = "%PDF-1.4\n"; $off = [];
    foreach ($obj as $i => $o) { $off[$i] = strlen($out); $out .= "$i 0 obj\n$o\nendobj\n"; }
    $x = strlen($out);
    $out .= "xref\n0 " . (count($obj) + 1) . "\n0000000000 65535 f \n";
    foreach ($off as $o) $out .= sprintf("%010d 00000 n \n", $o);
    $out .= "trailer\n<< /Size " . (count($obj) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
    header('Content-Type: application/pdf');
    header("Content-Disposition: attachment; filename=\"$file.pdf\"");
    echo $out;
    exit;
}

/** Store-only ZIP, enough for an XLSX package. */
function zip_bytes(array $files): string
{
    $data = ''; $dir = '';
    foreach ($files as $name => $body) {
        $meta = pack('vvvvvVVVvv', 20, 0, 0, 0, 0x21, crc32($body), strlen($body), strlen($body), strlen($name), 0);
        $dir .= "PK\x01\x02" . pack('v', 20) . $meta . pack('vvvVV', 0, 0, 0, 0, strlen($data)) . $name;
        $data .= "PK\x03\x04" . $meta . $name . $body;
    }
    return $data . $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($dir), strlen($data), 0);
}
function xlsx_download(string $file, array $heads, array $rows): void
{
    $sheet = '';
    foreach ([$heads, ...$rows] as $r) {
        $sheet .= '<row>';
        foreach ($r as $v) {
            // Text cells are inline strings, so a value such as "=1+1" is never run as a formula
            $sheet .= (is_int($v) || is_float($v)) ? "<c><v>$v</v></c>"
                : '<c t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$v), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
        }
        $sheet .= '</row>';
    }
    $h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $ns = 'http://schemas.openxmlformats.org';
    $ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
    $zip = zip_bytes([
        '[Content_Types].xml' => "$h<Types xmlns=\"$ns/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"$ct.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"$ct.worksheet+xml\"/></Types>",
        '_rels/.rels' => "$h<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
        'xl/workbook.xml' => "$h<workbook xmlns=\"$ns/spreadsheetml/2006/main\" xmlns:r=\"$ns/officeDocument/2006/relationships\"><sheets><sheet name=\"Report\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
        'xl/_rels/workbook.xml.rels' => "$h<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>",
        'xl/worksheets/sheet1.xml' => "$h<worksheet xmlns=\"$ns/spreadsheetml/2006/main\"><sheetData>$sheet</sheetData></worksheet>",
    ]);
    header("Content-Type: $ct.sheet");
    header("Content-Disposition: attachment; filename=\"$file.xlsx\"");
    echo $zip;
    exit;
}
