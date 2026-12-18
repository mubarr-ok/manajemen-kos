<?php

namespace App\Services\Simulasi;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportCompetitors
{
    public function import(string $path, string $extension): array
    {
        $extension = strtolower($extension);
        $rows = $extension === 'xlsx' ? $this->xlsxRows($path) : $this->csvRows($path);
        $header = array_map(fn ($value) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)), array_shift($rows) ?? []);
        $map = array_flip($header);
        foreach (['nama_kos', 'harga_bulanan', 'ada_ac'] as $required) {
            if (!array_key_exists($required, $map)) throw new RuntimeException("Kolom {$required} tidak ditemukan.");
        }

        $records = [];
        foreach ($rows as $index => $row) {
            if (!array_filter($row, fn ($value) => trim((string) $value) !== '')) continue;
            $data = [];
            foreach ($header as $column => $name) if ($name !== '') $data[$name] = trim((string) ($row[$column] ?? ''));
            $line = $index + 2;
            if (empty($data['nama_kos'])) throw new RuntimeException("Baris {$line}: nama_kos wajib diisi.");
            $priceText = trim($data['harga_bulanan'] ?? '');
            if (!preg_match('/^(?:Rp\s*)?[0-9][0-9.,\s]*$/iD', $priceText)) throw new RuntimeException("Baris {$line}: harga_bulanan harus berupa angka lebih dari nol.");
            $price = preg_replace('/\D/', '', $priceText);
            if ($price === '' || (int) $price <= 0) throw new RuntimeException("Baris {$line}: harga_bulanan harus lebih dari nol.");
            $ac = mb_strtolower($data['ada_ac'] ?? '');
            if (in_array($ac, ['ac', 'ya', '1', 'true'], true)) $data['ada_ac'] = 'Ya';
            elseif (in_array($ac, ['non-ac', 'tidak', '0', 'false'], true)) $data['ada_ac'] = 'Tidak';
            else throw new RuntimeException("Baris {$line}: ada_ac harus bernilai Ya atau Tidak.");
            $data['harga_bulanan'] = (int) $price;
            if (isset($data['km_dalam']) && !isset($data['jarak_km'])) $data['jarak_km'] = $data['km_dalam'];
            $records[] = ['row_number' => $line, 'data' => $data];
        }
        if (!$records) throw new RuntimeException('Berkas tidak memiliki baris kompetitor yang dapat diimpor.');

        $hash = hash_file('sha256', $path);
        $existing = DB::table('sim_datasets')->where('source', 'kompetitor')->where('sha256', $hash)->first();
        if ($existing) return ['unchanged' => true, 'count' => $existing->row_count];

        DB::transaction(function () use ($records, $hash, $path) {
            $id = DB::table('sim_datasets')->insertGetId([
                'source' => 'kompetitor', 'filename' => basename($path), 'sha256' => $hash,
                'row_count' => count($records), 'warnings' => json_encode([]), 'imported_at' => now('Asia/Jakarta'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($records as $record) DB::table('sim_records')->insert([
                'sim_dataset_id' => $id, 'sheet' => 'Kompetitor_3km', 'row_number' => $record['row_number'],
                'data' => json_encode($record['data'], JSON_UNESCAPED_UNICODE),
            ]);
        });

        return ['unchanged' => false, 'count' => count($records)];
    }

    private function xlsxRows(string $path): array
    {
        $sheets = app(XlsxReader::class)->read($path);
        if (empty($sheets['Kompetitor_3km'])) throw new RuntimeException('Workbook harus memiliki sheet Kompetitor_3km.');
        return array_values($sheets['Kompetitor_3km']);
    }

    private function csvRows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        $first = fgets($handle);
        if ($first === false) { fclose($handle); return []; }
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) $rows[] = $row;
        fclose($handle);
        return $rows;
    }
}
