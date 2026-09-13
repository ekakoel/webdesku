<?php

namespace App\Support;

class SdgsGoals
{
    private const COLORS = [
        '#e5243b', '#dda63a', '#4c9f38', '#c5192d', '#ff3a21', '#26bde2', '#fcc30b', '#a21942', '#fd6925',
        '#dd1367', '#fd9d24', '#bf8b2e', '#3f7e44', '#0a97d9', '#56c02b', '#00689d', '#19486a', '#3d7d3a',
    ];

    public const GOALS = [
        1 => 'Desa Tanpa Kemiskinan',
        2 => 'Desa Tanpa Kelaparan',
        3 => 'Desa Sehat dan Sejahtera',
        4 => 'Pendidikan Desa Berkualitas',
        5 => 'Kesetaraan Gender',
        6 => 'Desa Layak Air Bersih dan Sanitasi',
        7 => 'Desa Berenergi Bersih dan Terbarukan',
        8 => 'Pekerjaan Layak dan Pertumbuhan Ekonomi',
        9 => 'Infrastruktur dan Inovasi Desa',
        10 => 'Desa Tanpa Kesenjangan',
        11 => 'Kawasan Permukiman Desa Berkelanjutan',
        12 => 'Konsumsi dan Produksi Desa Sadar Lingkungan',
        13 => 'Desa Tanggap Perubahan Iklim',
        14 => 'Ekosistem Laut',
        15 => 'Ekosistem Daratan',
        16 => 'Perdamaian, Keadilan dan Kelembagaan Desa Dinamis',
        17 => 'Kemitraan untuk Pembangunan Desa',
        18 => 'Kelembagaan Desa Dinamis dan Budaya Desa Adaptif',
    ];

    public static function all(): array
    {
        return self::GOALS;
    }

    public static function numbers(): array
    {
        return array_keys(self::GOALS);
    }

    public static function presentation(): array
    {
        return collect(self::GOALS)->map(fn (string $name, int $number) => [
            'number' => $number,
            'name' => $name,
            'color' => self::COLORS[$number - 1],
        ])->values()->all();
    }
}
