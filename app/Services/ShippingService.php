<?php

namespace App\Services;

class ShippingService
{
    /**
     * Calculate shipping rates across couriers based on destination province and package weight.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calculateOptions(string $province, string $city, int $weightGrams, int $insuredValue = 0): array
    {
        $kg = max(1, (int) ceil($weightGrams / 1000));
        $normalizedProvince = strtolower($province);

        $zoneMultiplier = match (true) {
            str_contains($normalizedProvince, 'jakarta') => 1.0,
            str_contains($normalizedProvince, 'jawa') || str_contains($normalizedProvince, 'banten') || str_contains($normalizedProvince, 'yogyakarta') => 1.25,
            str_contains($normalizedProvince, 'bali') || str_contains($normalizedProvince, 'sumatera') => 1.65,
            default => 2.1,
        };

        $insuranceFee = max(5000, (int) round($insuredValue * 0.005));

        $options = [
            [
                'code' => 'jne_reg',
                'courier' => 'JNE',
                'service' => 'JNE Reguler (Packing Kayu Opsional)',
                'etd' => $zoneMultiplier <= 1.25 ? '1–2 Hari' : '3–5 Hari',
                'cost' => (int) (round((14000 * $kg * $zoneMultiplier) / 1000) * 1000),
                'insurance_fee' => $insuranceFee,
                'supports_cod' => false,
            ],
            [
                'code' => 'jne_yes',
                'courier' => 'JNE',
                'service' => 'JNE YES (Yakin Esok Sampai)',
                'etd' => '1 Hari',
                'cost' => (int) (round((26000 * $kg * $zoneMultiplier) / 1000) * 1000),
                'insurance_fee' => $insuranceFee,
                'supports_cod' => false,
            ],
            [
                'code' => 'sicepat_best',
                'courier' => 'SiCepat',
                'service' => 'SiCepat BEST (Besok Sampai Tujuan)',
                'etd' => $zoneMultiplier <= 1.25 ? '1 Hari' : '2–3 Hari',
                'cost' => (int) (round((21000 * $kg * $zoneMultiplier) / 1000) * 1000),
                'insurance_fee' => $insuranceFee,
                'supports_cod' => false,
            ],
            [
                'code' => 'jnt_ez',
                'courier' => 'J&T Express',
                'service' => 'J&T EZ Regular',
                'etd' => $zoneMultiplier <= 1.25 ? '1–3 Hari' : '3–5 Hari',
                'cost' => (int) (round((13000 * $kg * $zoneMultiplier) / 1000) * 1000),
                'insurance_fee' => $insuranceFee,
                'supports_cod' => false,
            ],
        ];

        if ($zoneMultiplier <= 1.0 && $kg <= 15) {
            $options[] = [
                'code' => 'instant_courier',
                'courier' => 'Voltara Instant',
                'service' => 'Same-Day / Instant Courier (Jabodetabek)',
                'etd' => '2–4 Jam',
                'cost' => 35000 + max(0, ($kg - 1) * 5000),
                'insurance_fee' => $insuranceFee,
                'supports_cod' => false,
            ];
        }

        return $options;
    }
}
