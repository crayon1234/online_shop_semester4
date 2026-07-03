<?php

/**
 * Menghitung PPN 12% dari total harga pembelian (tidak termasuk ongkir).
 *
 * @param float $total_harga Total harga sebelum PPN
 * @return float Nilai nominal PPN
 */
if (!function_exists('hitung_ppn')) {
    function hitung_ppn(float $total_harga): float
    {
        return $total_harga * 0.12;
    }
}

/**
 * Menghitung biaya admin berdasarkan total harga dengan tarif berjenjang:
 *  - <= Rp 15.000.000        : 0.5%
 *  - Rp 15.000.001 - 35.000.000 : 0.7%
 *  - > Rp 35.000.000         : 0.9%
 *
 * @param float $total_harga Total harga pembelian
 * @return array ['persen' => float, 'nominal' => float]
 */
if (!function_exists('hitung_biaya_admin')) {
    function hitung_biaya_admin(float $total_harga): array
    {
        if ($total_harga <= 15000000) {
            $persen = 0.5;
        } elseif ($total_harga <= 35000000) {
            $persen = 0.7;
        } else {
            $persen = 0.9;
        }

        $nominal = $total_harga * ($persen / 100);

        return [
            'persen'  => $persen,
            'nominal' => $nominal,
        ];
    }
}

/**
 * Menghitung diskon kupon berdasarkan kode kupon yang dimasukkan.
 *
 * Kode kupon yang valid:
 *  - HEMAT20   : 20%
 *  - HEMAT30   : 30%
 *  - MEMBER25  : 25%
 *
 * Diskon dihitung dari total harga pembelian (sebelum PPN dan biaya admin).
 * Jika kode tidak valid, diskon = 0.
 *
 * @param float  $total_harga Total harga pembelian
 * @param string $kupon_code  Kode kupon yang dimasukkan pelanggan
 * @return array ['persen' => float, 'nominal' => float, 'valid' => bool]
 */
if (!function_exists('hitung_diskon_kupon')) {
    function hitung_diskon_kupon(float $total_harga, string $kupon_code): array
    {
        $daftar_kupon = [
            'HEMAT20'  => 20,
            'HEMAT30'  => 30,
            'MEMBER25' => 25,
        ];

        // Case-insensitive: ubah input ke uppercase sebelum cek
        $kupon_upper = strtoupper(trim($kupon_code));

        if (isset($daftar_kupon[$kupon_upper])) {
            $persen  = $daftar_kupon[$kupon_upper];
            $nominal = $total_harga * ($persen / 100);
            $valid   = true;
        } else {
            $persen  = 0;
            $nominal = 0;
            $valid   = false;
        }

        return [
            'persen'  => $persen,
            'nominal' => $nominal,
            'valid'   => $valid,
        ];
    }
}
