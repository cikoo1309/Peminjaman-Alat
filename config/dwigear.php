<?php

return [
    'app_name' => 'DwiGear',
    'school_name' => 'SMK TI Dwiguna',
    'tagline' => 'Sistem Peminjaman Alat IT Terpadu',
    'denda_per_hari' => (int) env('DWIGEAR_DENDA_PER_HARI', 2000),
    'kode_unik_length' => 6,
    'kode_unik_alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
    'pagination_per_page' => 10,
];
