<?php

namespace App\Services;

use Illuminate\Support\Collection;

class TopsisService
{
    /**
     * Definisi Kriteria SPK TOPSIS Pengiriman SeaSupply:
     * - C1: Biaya Kirim / Ongkir (Cost, bobot 20%)
     * - C2: Jarak Pengiriman KM dari Pademawu, Pamekasan (Cost, bobot 25%)
     * - C3: Kuantitas Pesanan dalam KG (Benefit, bobot 25%)
     * - C4: Batas Waktu Simpan / Urgensi Keawetan Produk (Benefit, bobot 30%)
     */
    public const CRITERIA = [
        'c1' => ['name' => 'Biaya Kirim (Ongkir)',   'type' => 'cost',    'weight' => 0.20],
        'c2' => ['name' => 'Jarak Pengiriman (km)',  'type' => 'cost',    'weight' => 0.25],
        'c3' => ['name' => 'Kuantitas Pesanan (kg)', 'type' => 'benefit', 'weight' => 0.25],
        'c4' => ['name' => 'Batas Waktu Simpan',     'type' => 'benefit', 'weight' => 0.30],
    ];

    /**
     * Mengembalikan daftar pesanan terurut berdasarkan Nilai Preferensi (Vi) tertinggi.
     *
     * @param Collection|array $orders
     * @return array<int, array<string, mixed>>
     */
    public function rankOrders($orders): array
    {
        return $this->calculateWithDetails($orders)['ranked_orders'];
    }

    /**
     * Menjalankan alur perhitungan matematis TOPSIS lengkap:
     * 1. Matriks Keputusan (X)
     * 2. Normalisasi Matriks (R)
     * 3. Matriks Normalisasi Terbobot (Y)
     * 4. Solusi Ideal Positif (A+) & Negatif (A-)
     * 5. Jarak Euclidean (D+ & D-)
     * 6. Nilai Preferensi Akhir (Vi = D- / (D+ + D-)) & Ranking
     *
     * @param Collection|array $orders
     * @return array<string, mixed>
     */
    public function calculateWithDetails($orders): array
    {
        $collection = $orders instanceof Collection ? $orders : collect($orders);

        if ($collection->isEmpty()) {
            return [
                'criteria'          => self::CRITERIA,
                'decision_matrix'   => [],
                'normalized_matrix' => [],
                'weighted_matrix'   => [],
                'ideal_positive'    => [],
                'ideal_negative'    => [],
                'ranked_orders'     => [],
            ];
        }

        // 1. Matriks Keputusan (X)
        $rows = [];
        foreach ($collection as $o) {
            $weightKg       = max(1.0, (float) $o->items->sum('quantity'));
            $address        = $o->delivery_address ?? 'Pamekasan, Madura';
            $distanceKm     = $this->estimateDistanceKm($address);
            $shippingCost   = $this->estimateShippingCost($distanceKm, $weightKg);
            $shelfLifeScore = $this->estimateShelfLifeUrgency($o);
            $firstItem      = $o->items->first();

            $rows[] = [
                'order_code'       => $o->order_code,
                'store_name'       => $o->store?->name ?? 'UMKM SeaSupply',
                'buyer_name'       => $o->recipient_name ?? ($o->buyer?->name ?? 'Pembeli'),
                'buyer_phone'      => $o->recipient_phone ?? '0812-3456-7890',
                'destination'      => $address,
                'distance_km'      => $distanceKm,
                'shipping_cost'    => $shippingCost,
                'total_amount'     => (int) $o->subtotal,
                'total_weight'     => $weightKg,
                'shelf_life_score' => $shelfLifeScore,
                'item_summary'     => ($firstItem?->product_name_snapshot ?? 'Olahan Laut')
                    . ($o->items->count() > 1 ? ' (+' . ($o->items->count() - 1) . ' item)' : ''),
                'status'           => $o->status,
                'date'             => $o->created_at?->format('d M Y, H:i') ?? now()->format('d M Y, H:i'),
                'c1'               => (float) $shippingCost,
                'c2'               => (float) $distanceKm,
                'c3'               => (float) $weightKg,
                'c4'               => (float) $shelfLifeScore,
            ];
        }

        // 2. Pembagi normalisasi & Matriks Normalisasi (R)
        $divisors = [];
        foreach (array_keys(self::CRITERIA) as $key) {
            $sumSquares = array_reduce($rows, fn ($carry, $r) => $carry + ($r[$key] ** 2), 0.0);
            $divisors[$key] = $sumSquares > 0 ? sqrt($sumSquares) : 1.0;
        }

        $normalizedMatrix = [];
        $weightedMatrix   = [];

        // 3. Matriks Normalisasi Terbobot (Y)
        foreach ($rows as $idx => $r) {
            $rRow = [];
            $yRow = [];
            foreach (self::CRITERIA as $key => $meta) {
                $rVal = $r[$key] / $divisors[$key];
                $rRow[$key] = round($rVal, 6);
                $yRow[$key] = round($rVal * $meta['weight'], 6);
            }
            $normalizedMatrix[$r['order_code']] = $rRow;
            $weightedMatrix[$idx]               = $yRow;
        }

        // 4. Solusi Ideal Positif (A+) dan Negatif (A-)
        $idealPositive = [];
        $idealNegative = [];

        foreach (self::CRITERIA as $key => $meta) {
            $colValues = array_column($weightedMatrix, $key);
            if ($meta['type'] === 'benefit') {
                $idealPositive[$key] = max($colValues);
                $idealNegative[$key] = min($colValues);
            } else {
                // Cost: semakin kecil semakin ideal
                $idealPositive[$key] = min($colValues);
                $idealNegative[$key] = max($colValues);
            }
        }

        // 5. Jarak Euclidean (D+ & D-) & 6. Nilai Preferensi (Vi)
        foreach ($rows as $idx => &$r) {
            $y = $weightedMatrix[$idx];
            $dPosSq = 0.0;
            $dNegSq = 0.0;

            foreach (array_keys(self::CRITERIA) as $key) {
                $dPosSq += ($y[$key] - $idealPositive[$key]) ** 2;
                $dNegSq += ($y[$key] - $idealNegative[$key]) ** 2;
            }

            $dPos = sqrt($dPosSq);
            $dNeg = sqrt($dNegSq);

            // Jika hanya ada 1 alternatif (D+ == 0 && D- == 0), beri nilai preferensi 1.0
            $vi = ($dPos + $dNeg) > 0 ? ($dNeg / ($dPos + $dNeg)) : 1.0;

            $r['d_pos']          = round($dPos, 6);
            $r['d_neg']          = round($dNeg, 6);
            $r['vi']             = round($vi, 4);
            $r['priority_badge'] = $r['vi'] >= 0.65 ? 'Tinggi' : ($r['vi'] >= 0.40 ? 'Sedang' : 'Normal');
        }
        unset($r);

        // Urutkan dari Vi tertinggi ke terendah
        usort($rows, fn ($a, $b) => $b['vi'] <=> $a['vi']);

        foreach ($rows as $idx => &$r) {
            $r['rank'] = $idx + 1;
        }
        unset($r);

        return [
            'criteria'          => self::CRITERIA,
            'decision_matrix'   => array_map(fn ($r) => [
                'order_code' => $r['order_code'],
                'c1'         => $r['c1'],
                'c2'         => $r['c2'],
                'c3'         => $r['c3'],
                'c4'         => $r['c4'],
            ], $rows),
            'normalized_matrix' => $normalizedMatrix,
            'weighted_matrix'   => $weightedMatrix,
            'ideal_positive'    => $idealPositive,
            'ideal_negative'    => $idealNegative,
            'ranked_orders'     => $rows,
        ];
    }

    /**
     * Estimasi jarak pengiriman (km) dari pusat UMKM di Pademawu, Pamekasan.
     */
    public function estimateDistanceKm(string $address): float
    {
        $lower = strtolower($address);

        if (str_contains($lower, 'sumenep')) {
            return 55.0;
        }
        if (str_contains($lower, 'pademawu')) {
            return 4.0;
        }
        if (str_contains($lower, 'pamekasan')) {
            return 8.0;
        }
        if (str_contains($lower, 'sampang')) {
            return 34.0;
        }
        if (str_contains($lower, 'bangkalan')) {
            return 68.0;
        }

        return 15.0;
    }

    /**
     * Estimasi biaya kirim (ongkir dalam IDR) berdasarkan jarak & berat.
     */
    public function estimateShippingCost(float $distanceKm, float $weightKg): int
    {
        return (int) round(10000 + ($distanceKm * 1000) + ($weightKg * 500));
    }

    /**
     * Skor batas waktu simpan / urgensi keawetan produk olahan laut (1-10).
     * Produk basah/segar (rajungan) lebih cepat rusak sehingga butuh prioritas kirim tinggi.
     */
    public function estimateShelfLifeUrgency($order): float
    {
        $names = strtolower($order->items->pluck('product_name_snapshot')->implode(' '));

        if (str_contains($names, 'rajungan') || str_contains($names, 'udang') || str_contains($names, 'cumi')) {
            return 9.0; // Produk segar / pasteurisasi (daya simpan singkat)
        }
        if (str_contains($names, 'ikan') && !str_contains($names, 'kerupuk')) {
            return 5.0; // Ikan kering / asap (daya simpan menengah)
        }

        return 3.0; // Kerupuk ikan / produk kering kemasan (daya simpan lama)
    }
}
