<?php

/*
 * Koperasi rules that come from the AD/ART and may differ per koperasi.
 * Override them in .env; amounts are whole rupiah, percentages of the year's SHU.
 */
return [
    // Whether anyone can create an Anggota account at /register. Set to false when the
    // koperasi registers its members itself (Admin > Pengguna).
    // Public demo (portfolio): the login page lists the demo accounts made by
    // `php artisan koperasi:demo`, and those shared accounts cannot change passwords, roles or users.
    'demo' => (bool) env('KOPERASI_DEMO', false),

    'pendaftaran_terbuka' => (bool) env('KOPERASI_PENDAFTARAN_TERBUKA', true),

    // Monthly mandatory savings each member pays.
    'simpanan_wajib' => (int) env('KOPERASI_SIMPANAN_WAJIB', 50000),

    // One-time principal savings paid when joining.
    'simpanan_pokok' => (int) env('KOPERASI_SIMPANAN_POKOK', 100000),

    // SHU (Sisa Hasil Usaha) shares paid to members:
    // jasa modal: in proportion to each member's simpanan pokok + wajib;
    // jasa usaha: in proportion to each member's purchases at the koperasi.
    'shu_jasa_modal_persen' => (float) env('KOPERASI_SHU_JASA_MODAL', 20),
    'shu_jasa_usaha_persen' => (float) env('KOPERASI_SHU_JASA_USAHA', 25),
];
