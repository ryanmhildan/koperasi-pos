<?php

/*
 * Koperasi rules that come from the AD/ART and may differ per koperasi.
 * Override them in .env; amounts are whole rupiah, percentages of the year's SHU.
 */
return [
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
