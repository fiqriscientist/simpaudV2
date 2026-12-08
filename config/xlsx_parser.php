<?php
/**
 * Parser ringan murni PHP untuk membaca file .xlsx dan .csv tanpa library eksternal / Composer.
 */
function parse_spreadsheet_rows(string $filepath, string $ext): array {
    $ext = strtolower($ext);
    if ($ext === 'csv') {
        $rows = [];
        if (($handle = fopen($filepath, 'r')) !== false) {
            // Detect delimiter (, or ;)
            $firstLine = fgets($handle);
            rewind($handle);
            $delim = (substr_count((string)$firstLine, ';') > substr_count((string)$firstLine, ',')) ? ';' : ',';
            while (($data = fgetcsv($handle, 0, $delim)) !== false) {
                if (isset($data[0])) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                }
                if (count(array_filter($data, fn($v) => trim((string)$v) !== '')) > 0) {
                    $rows[] = $data;
                }
            }
            fclose($handle);
        }
        return $rows;
    }

    if ($ext === 'xlsx') {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak aktif. Silakan aktifkan extension=zip di php.ini atau gunakan format CSV.');
        }
        $zip = new ZipArchive();
        if ($zip->open($filepath) !== true) {
            throw new RuntimeException('Gagal membuka file XLSX.');
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet pertama tidak ditemukan pada file XLSX.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $colLetters = preg_replace('/[0-9]+/', '', $ref);
                $colIndex = xlsx_col_to_index($colLetters);
                $type = (string)$c['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int)$c->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string)$c->is->t;
                } else {
                    $val = (string)$c->v;
                }
                while (count($rowData) < $colIndex) {
                    $rowData[] = '';
                }
                $rowData[$colIndex] = trim($val);
            }
            if (count(array_filter($rowData, fn($v) => trim((string)$v) !== '')) > 0) {
                $rows[] = $rowData;
            }
        }
        return $rows;
    }

    throw new RuntimeException('Format file tidak didukung. Gunakan file .xlsx atau .csv.');
}

function xlsx_col_to_index(string $letters): int {
    $letters = strtoupper($letters);
    $index = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
    }
    return max(0, $index - 1);
}

function normalize_excel_date($val): ?string {
    $val = trim((string)$val);
    if ($val === '') return null;
    if (is_numeric($val) && (float)$val > 10000) {
        $unix = ((int)$val - 25569) * 86400;
        return gmdate('Y-m-d', $unix);
    }
    $ts = strtotime(str_replace('/', '-', $val));
    return $ts ? date('Y-m-d', $ts) : null;
}
