<?php

namespace App\Services\Simulasi;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class XlsxReader
{
    public function read(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('Berkas XLSX rusak atau tidak dapat dibuka.');
        $expanded=0;for($i=0;$i<$zip->numFiles;$i++)$expanded+=(int)($zip->statIndex($i)['size']??0);
        if($expanded>20*1024*1024){$zip->close();throw new RuntimeException('Ukuran isi workbook melebihi batas 20 MB.');}
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $root = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            foreach ($root?->si ?? [] as $item) $shared[] = implode('', array_map('strval', $item->xpath('.//*[local-name()="t"]') ?: []));
        }
        $workbook = simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'), SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        $rels = simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'), SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        $targets = [];
        foreach ($rels?->Relationship ?? [] as $rel) $targets[(string) $rel['Id']] = (string) $rel['Target'];
        $sheets = [];
        foreach ($workbook?->sheets?->sheet ?? [] as $sheet) {
            $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = $targets[$id] ?? '';
            if (!$target || str_contains($target, '..')) continue;
            $file = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
            $xml = $zip->getFromName($file);
            if ($xml === false) continue;
            $root = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            if (!$root) continue;
            $rows = [];
            foreach ($root->sheetData->row ?? [] as $row) {
                $values = [];
                foreach ($row->c ?? [] as $cell) {
                    preg_match('/^[A-Z]+/', (string) $cell['r'], $match);
                    if (!$match) continue;
                    $col = 0;
                    foreach (str_split($match[0]) as $char) $col = $col * 26 + ord($char) - 64;
                    $value = (string) ($cell->v ?? '');
                    if ((string) $cell['t'] === 's') $value = $shared[(int) $value] ?? '';
                    if ((string) $cell['t'] === 'inlineStr') $value = implode('', array_map('strval', $cell->is->xpath('.//*[local-name()="t"]') ?: []));
                    $values[$col - 1] = trim($value);
                }
                if ($values) { ksort($values); $values = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values); $rows[(int) $row['r']] = array_values($values); }
            }
            $sheets[(string) $sheet['name']] = $rows;
        }
        $zip->close();
        return $sheets;
    }
}
