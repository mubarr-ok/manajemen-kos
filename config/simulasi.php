<?php

return [
    // Skenario tersembunyi tetap tersedia di kode dan data lama; ubah daftar ini untuk menampilkannya kembali.
    'visible_scenarios' => ['increase'],
    'monte_carlo_iterations' => 2000,
    'projection_months' => 24,
    'maximum_rent_increase' => 0.20,
    'rent_increase_search_steps' => 40,
    'maximum_renewal_probability' => 1.0,
    'minimum_renewal_probability' => 0.0,
    'fallback_renewal_rate' => 0.70,
    'days_per_month' => 30,
    'renovation_roi_periods' => [12, 24, 36],
    'renovation_npv_months' => 36,
    'renovation_payback_warning_months' => 60,
    'stress_occupancy_steps' => [0, 0.1, 0.2, 0.3],
    'stress_cost_steps' => [0, 0.1, 0.2],
    'default_seed' => 20261217,
    'renewal_delta' => ['rendah' => -0.10, 'basis' => -0.05, 'tinggi' => 0.00],
    'new_tenant_delta' => ['rendah' => -0.20, 'basis' => 0.00, 'tinggi' => 0.10],
    'renovation' => [
        'kosmetik' => ['cost'=>[1000000,3000000,6000000], 'empty_days'=>[2,7,14], 'premium'=>[0.03,0.08,0.12]],
        'sedang' => ['cost'=>[5000000,10000000,20000000], 'empty_days'=>[7,14,30], 'premium'=>[0.08,0.15,0.25]],
        'berat' => ['cost'=>[15000000,30000000,60000000], 'empty_days'=>[14,30,60], 'premium'=>[0.15,0.25,0.40]],
        'tambah_ac' => ['cost'=>[2000000,4000000,7000000], 'empty_days'=>[1,5,14], 'premium'=>[0.08,0.15,0.25]],
        'tambah_kamar_mandi' => ['cost'=>[8000000,15000000,30000000], 'empty_days'=>[7,21,45], 'premium'=>[0.10,0.20,0.35]],
    ],
];
