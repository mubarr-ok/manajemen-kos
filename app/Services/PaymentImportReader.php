<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class PaymentImportReader
{
    public const HEADERS = ['tanggal_bayar', 'nomor_kamar', 'nama_penghuni', 'periode', 'nominal'];
    public const MAX_DATA_ROWS = 2000;

    public function read(UploadedFile $file): array
    {
        return strtolower($file->getClientOriginalExtension()) === 'csv'
            ? $this->readCsv($file->getRealPath())
            : $this->readXlsx($file->getRealPath());
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($rows) >= self::MAX_DATA_ROWS + 1) {
                fclose($handle);
                throw new RuntimeException('Berkas hanya dapat memuat maksimal '.number_format(self::MAX_DATA_ROWS, 0, ',', '.').' baris pembayaran.');
            }

            $rows[] = array_map(fn ($value) => trim((string) $value), $row);
        }
        fclose($handle);
        if (isset($rows[0][0])) $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
        return $this->normalize($rows);
    }

    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('Berkas XLSX rusak atau tidak dapat dibuka.');
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) $size += (int) ($zip->statIndex($i)['size'] ?? 0);
        if ($size > 20 * 1024 * 1024) { $zip->close(); throw new RuntimeException('Isi berkas XLSX melebihi batas yang dapat diproses.'); }

        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $strings = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            if (!$strings) { $zip->close(); throw new RuntimeException('Daftar teks di berkas XLSX tidak valid.'); }
            foreach ($strings->si as $item) $shared[] = implode('', array_map('strval', $item->xpath('.//*[local-name()="t"]') ?: []));
        }

        $sheetName = 'xl/worksheets/sheet1.xml';
        if (($workbookXml = $zip->getFromName('xl/workbook.xml')) !== false) {
            $workbook = simplexml_load_string($workbookXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            $relationships = simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'), SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            $sheetId = (string) (($workbook?->sheets->sheet[0] ?? null)?->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] ?? '');
            if ($relationships && $sheetId !== '') {
                foreach ($relationships->Relationship as $relationship) {
                    if ((string) $relationship['Id'] === $sheetId) {
                        $target = ltrim((string) $relationship['Target'], '/');
                        $sheetName = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                        break;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName($sheetName);
        $zip->close();
        if ($sheetXml === false) throw new RuntimeException('Lembar pertama XLSX tidak ditemukan.');
        $sheet = simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if (!$sheet) throw new RuntimeException('Isi lembar XLSX tidak valid.');

        $rows = [];
        $sheetRowCount = 0;
        foreach ($sheet->sheetData->row ?? [] as $row) {
            if (++$sheetRowCount > self::MAX_DATA_ROWS + 1) {
                throw new RuntimeException('Berkas hanya dapat memuat maksimal '.number_format(self::MAX_DATA_ROWS, 0, ',', '.').' baris pembayaran.');
            }

            $values = [];
            foreach ($row->c ?? [] as $cell) {
                preg_match('/^[A-Z]+/', (string) $cell['r'], $column);
                if (!$column) continue;
                $index = 0;
                foreach (str_split($column[0]) as $letter) $index = $index * 26 + ord($letter) - 64;
                $index--;
                $value = (string) ($cell->v ?? '');
                if ((string) $cell['t'] === 's') $value = $shared[(int) $value] ?? '';
                if ((string) $cell['t'] === 'inlineStr') $value = implode('', array_map('strval', $cell->is->xpath('.//*[local-name()="t"]') ?: []));
                $values[$index] = trim($value);
            }
            if ($values) {
                $values = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values);
                ksort($values);
                $rows[] = array_values($values);
            }
        }
        return $this->normalize($rows);
    }

    private function normalize(array $rows): array
    {
        if (!$rows) throw new RuntimeException('Berkas tidak berisi baris data.');
        if (count($rows) > self::MAX_DATA_ROWS + 1) {
            throw new RuntimeException('Berkas hanya dapat memuat maksimal '.number_format(self::MAX_DATA_ROWS, 0, ',', '.').' baris pembayaran.');
        }

        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), array_shift($rows));
        if (count($headers) !== count(self::HEADERS) || count(array_unique($headers)) !== count(self::HEADERS)
            || array_diff(self::HEADERS, $headers) || array_diff($headers, self::HEADERS)) {
            throw new RuntimeException('Kolom berkas harus mencakup: '.implode(', ', self::HEADERS).'.');
        }

        $normalized = [];
        foreach ($rows as $index => $values) {
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) continue;
            $values = array_combine(self::HEADERS, array_map(fn ($header) => trim((string) ($values[array_search($header, $headers, true)] ?? '')), self::HEADERS));
            foreach (['tanggal_bayar', 'periode'] as $field) {
                if (is_numeric($values[$field]) && (float) $values[$field] > 0) {
                    $date = CarbonImmutable::create(1899, 12, 30)->addDays((int) $values[$field]);
                    $values[$field] = $field === 'periode' ? $date->format('Y-m') : $date->format('Y-m-d');
                }
            }
            $normalized[] = ['row_number' => $index + 2, 'values' => $values];
        }
        if (!$normalized) throw new RuntimeException('Berkas tidak memiliki baris pembayaran.');
        return $normalized;
    }
}
