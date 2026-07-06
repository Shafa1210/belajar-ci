<?php

if (!function_exists('hitung_diskon')) {
    function hitung_diskon($totalHarga)
    {
        if ($totalHarga >= 50000000) {
            $persen = 15;
        } elseif ($totalHarga >= 30000000) {
            $persen = 10;
        } elseif ($totalHarga >= 10000000) {
            $persen = 5;
        } else {
            $persen = 0;
        }

        $nominalDiskon = ($persen / 100) * $totalHarga;

        return [
            'persen'  => $persen,
            'nominal' => $nominalDiskon
        ];
    }
}