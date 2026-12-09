<?php

return [
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'date_format' => ':attribute harus menggunakan format :format.',
    'integer' => ':attribute harus berupa angka bulat.',
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'max' => [
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
    ],
    'between' => [
        'numeric' => ':attribute harus antara :min dan :max.',
    ],
    'unique' => ':attribute sudah digunakan.',
    'exists' => 'Pilihan :attribute tidak tersedia.',
    'after_or_equal' => ':attribute tidak boleh sebelum :date.',
    'attributes' => [
        'room_id' => 'kamar',
        'name' => 'nama',
        'phone' => 'nomor telepon',
        'email' => 'email',
        'started_at' => 'tanggal mulai tinggal',
        'moved_out_at' => 'tanggal pindah',
        'due_day' => 'tanggal jatuh tempo',
        'contract_ends_at' => 'tanggal akhir kontrak',
        'price' => 'harga sewa',
        'description' => 'catatan kamar',
        'tenant_id' => 'penghuni',
        'amount' => 'jumlah pembayaran',
        'period' => 'periode sewa',
        'paid_at' => 'tanggal pembayaran',
        'note' => 'catatan',
    ],
];
