<?php

if (!function_exists('hitung_biaya_admin')) {
    function hitung_biaya_admin($total_harga)
    {
        // <= 20.000.000 -> 0.5% | > 20.000.000 -> 0.75%
        if ($total_harga <= 20000000) {
            return $total_harga * 0.005;
        } else {
            return $total_harga * 0.0075;
        }
    }
}

if (!function_exists('hitung_diskon_kupon')) {
    function hitung_diskon_kupon($total_harga, $kupon_code)
    {
        // Validasi kode kupon (case-insensitive menggunakan strtoupper)
        $kupon = strtoupper(trim($kupon_code));
        
        if ($kupon === 'HEMAT') {
            return $total_harga * 0.15; // 15%
        } elseif ($kupon === 'SUPER') {
            return $total_harga * 0.20; // 20%
        }
        
        return 0; // Jika kode tidak valid atau kosong
    }
}

if (!function_exists('hitung_cashback')) {
    function hitung_cashback($total_harga)
    {
        // Syarat: > 10.000.000 -> 2% | Jika <= 10.000.000 -> 0
        if ($total_harga > 10000000) {
            return $total_harga * 0.02;
        }
        return 0;
    }
}