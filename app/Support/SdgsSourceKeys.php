<?php

namespace App\Support;

class SdgsSourceKeys
{
    public const POPULATION_SUMMARY = 'population.summary';

    public const POPULATION_RELIGION = 'population.religion';

    public const POPULATION_EDUCATION = 'population.education';

    public const POPULATION_OCCUPATION = 'population.occupation';

    public const POPULATION_AGE = 'population.age';

    public const POPULATION_DEMOGRAPHICS = 'population.demographics';

    public const DESIL_HOUSEHOLD_WELFARE = 'desil.household_welfare';

    public const GEOGRAPHY_PROFILE = 'geography.profile';

    public const GEOGRAPHY_LAND_USE = 'geography.land_use';

    public const GEOGRAPHY_CLIMATE = 'geography.climate';

    public const INFRASTRUCTURE_EDUCATION = 'infrastructure.education';

    public const INFRASTRUCTURE_HEALTH = 'infrastructure.health';

    public const INFRASTRUCTURE_WORSHIP = 'infrastructure.worship';

    public const ECONOMY_JPS = 'economy.jps';

    public const ECONOMY_COOPERATIVE = 'economy.cooperative';

    public const GOVERNMENT_APBDES = 'government.apbdes';

    public const GOVERNMENT_LEGAL_PRODUCTS = 'government.legal_products';

    public const HEALTH_DISEASE = 'health.disease';

    public const SOURCES = [
        self::POPULATION_SUMMARY => ['label' => 'Ringkasan Penduduk', 'domain' => 'Kependudukan'],
        self::POPULATION_RELIGION => ['label' => 'Agama Penduduk', 'domain' => 'Kependudukan'],
        self::POPULATION_EDUCATION => ['label' => 'Pendidikan Penduduk', 'domain' => 'Kependudukan'],
        self::POPULATION_OCCUPATION => ['label' => 'Pekerjaan Penduduk', 'domain' => 'Kependudukan'],
        self::POPULATION_AGE => ['label' => 'Umur Penduduk', 'domain' => 'Kependudukan'],
        self::POPULATION_DEMOGRAPHICS => ['label' => 'Demografi Penduduk', 'domain' => 'Kependudukan'],
        self::DESIL_HOUSEHOLD_WELFARE => ['label' => 'Kesejahteraan Rumah Tangga', 'domain' => 'Desil'],
        self::GEOGRAPHY_PROFILE => ['label' => 'Profil Geografi', 'domain' => 'Geografi'],
        self::GEOGRAPHY_LAND_USE => ['label' => 'Penggunaan Lahan', 'domain' => 'Geografi'],
        self::GEOGRAPHY_CLIMATE => ['label' => 'Iklim', 'domain' => 'Geografi'],
        self::INFRASTRUCTURE_EDUCATION => ['label' => 'Infrastruktur Pendidikan', 'domain' => 'Infrastruktur'],
        self::INFRASTRUCTURE_HEALTH => ['label' => 'Infrastruktur Kesehatan', 'domain' => 'Infrastruktur'],
        self::INFRASTRUCTURE_WORSHIP => ['label' => 'Infrastruktur Tempat Ibadah', 'domain' => 'Infrastruktur'],
        self::ECONOMY_JPS => ['label' => 'Jaring Pengaman Sosial', 'domain' => 'Ekonomi'],
        self::ECONOMY_COOPERATIVE => ['label' => 'Koperasi', 'domain' => 'Ekonomi'],
        self::GOVERNMENT_APBDES => ['label' => 'APBDes', 'domain' => 'Pemerintahan'],
        self::GOVERNMENT_LEGAL_PRODUCTS => ['label' => 'Produk Hukum Desa', 'domain' => 'Pemerintahan'],
        self::HEALTH_DISEASE => ['label' => 'Penyakit', 'domain' => 'Kesehatan'],
    ];

    public static function all(): array
    {
        return self::SOURCES;
    }

    public static function keys(): array
    {
        return array_keys(self::SOURCES);
    }

    public static function exists(string $key): bool
    {
        return array_key_exists($key, self::SOURCES);
    }
}
