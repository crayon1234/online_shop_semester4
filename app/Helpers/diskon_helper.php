<?php

if (!function_exists('hitung_diskon')) {
    /**
     * Menghitung diskon berdasarkan total unit yang dibeli.
     *
     * Skenario diskon:
     *  - 1 unit       : 0%
     *  - 2 unit       : 5%
     *  - 3 - 4 unit   : 10%
     *  - 5 unit ke atas: 15%
     *
     * @param int   $total_unit  Total jumlah unit yang dibeli
     * @param float $total_harga Total harga sebelum diskon
     * @return array ['persen' => float, 'nominal' => float]
     */
    function hitung_diskon(int $total_unit, float $total_harga): array
    {
        if ($total_unit >= 5) {
            $persen = 15;
        } elseif ($total_unit >= 3) {
            $persen = 10;
        } elseif ($total_unit == 2) {
            $persen = 5;
        } else {
            $persen = 0;
        }

        $nominal = $total_harga * ($persen / 100);

        return [
            'persen'  => $persen,
            'nominal' => $nominal,
        ];
    }
}
