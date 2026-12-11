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

            // Dukungan parameter spesifik TOPSIS jika dicantumkan pada buyer_note
            if (!empty($o->buyer_note) && preg_match('/TOPSIS:\s*c1=([0-9.]+),\s*c2=([0-9.]+),\s*c3=([0-9.]+),\s*c4=([0-9.]+)/i', $o->buyer_note, $m)) {
                $shippingCost   = (float) $m[1];
                $distanceKm     = (float) $m[2];
                $weightKg       = (float) $m[3];
                $shelfLifeScore = (float) $m[4];
            }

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
                'date'             => ($o->created_at?->timezone('Asia/Jakarta') ?? now('Asia/Jakarta'))->format('d M Y, H:i') . ' WIB',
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

    /**
     * Data Simulasi SPK Metode TOPSIS Resmi (Validasi Nur Indah Qomariyah)
     * Kriteria: C1 Ongkir (Cost, 20%), C2 Jarak (Cost, 25%), C3 Kuantitas (Benefit, 25%), C4 Urgensi (Benefit, 30%)
     * 5 Sampel Pesanan: DO-001 s/d DO-005 dari Pademawu, Pamekasan ke Pamekasan & Sumenep.
     */
    public function getIndahSimulationData(): array
    {
        return [
            'criteria' => self::CRITERIA,
            'divisors' => [
                'c1' => 65711.49,
                'c2' => 79.01,
                'c3' => 19.98,
                'c4' => 8.43,
            ],
            'ideal_positive' => [
                'c1' => 0.0365, 'c2' => 0.0253, 'c3' => 0.1877, 'c4' => 0.1780
            ],
            'ideal_negative' => [
                'c1' => 0.1370, 'c2' => 0.1740, 'c3' => 0.0250, 'c4' => 0.0356
            ],
            'orders' => [
                [
                    'rank'           => 1,
                    'alt'            => 'A1',
                    'order_code'     => 'DO-001',
                    'product_name'   => 'Rajungan segar/rebus',
                    'destination'    => 'Pamekasan, Madura',
                    'c1'             => 15000,
                    'c2'             => 8,
                    'c3'             => 15.0,
                    'c4'             => 5,
                    'c4_label'       => 'Sangat mendesak',
                    'd_pos'          => 0.0091,
                    'd_neg'          => 0.2778,
                    'vi'             => 0.9682,
                    'priority_badge' => 'Tinggi',
                    'badge_class'    => 'bg-[#FAEAEA] text-[#C94C4C] border border-[#C94C4C]/30',
                ],
                [
                    'rank'           => 2,
                    'alt'            => 'A3',
                    'order_code'     => 'DO-003',
                    'product_name'   => 'Ikan kering/asin',
                    'destination'    => 'Pamekasan, Madura',
                    'c1'             => 12000,
                    'c2'             => 8,
                    'c3'             => 10.0,
                    'c4'             => 2,
                    'c4_label'       => 'Urgensi lebih rendah',
                    'd_pos'          => 0.1238,
                    'd_neg'          => 0.2085,
                    'vi'             => 0.6275,
                    'priority_badge' => 'Sedang',
                    'badge_class'    => 'bg-[#FDF6E3] text-[#D49A24] border border-[#D49A24]/30',
                ],
                [
                    'rank'           => 3,
                    'alt'            => 'A5',
                    'order_code'     => 'DO-005',
                    'product_name'   => 'Rajungan segar/rebus',
                    'destination'    => 'Pamekasan, Madura',
                    'c1'             => 18000,
                    'c2'             => 8,
                    'c3'             => 2.5,
                    'c4'             => 5,
                    'c4_label'       => 'Sangat mendesak',
                    'd_pos'          => 0.1575,
                    'd_neg'          => 0.2218,
                    'vi'             => 0.5848,
                    'priority_badge' => 'Sedang',
                    'badge_class'    => 'bg-[#FDF6E3] text-[#D49A24] border border-[#D49A24]/30',
                ],
                [
                    'rank'           => 4,
                    'alt'            => 'A2',
                    'order_code'     => 'DO-002',
                    'product_name'   => 'Ikan teri olahan basah',
                    'destination'    => 'Sumenep, Madura',
                    'c1'             => 45000,
                    'c2'             => 55,
                    'c3'             => 8.0,
                    'c4'             => 4,
                    'c4_label'       => 'Mendesak',
                    'd_pos'          => 0.2028,
                    'd_neg'          => 0.1306,
                    'vi'             => 0.3916,
                    'priority_badge' => 'Normal',
                    'badge_class'    => 'bg-[#EAF6F5] text-[#168C83] border border-[#83C5BE]',
                ],
                [
                    'rank'           => 5,
                    'alt'            => 'A4',
                    'order_code'     => 'DO-004',
                    'product_name'   => 'Kerupuk ikan matang/kering',
                    'destination'    => 'Sumenep, Madura',
                    'c1'             => 40000,
                    'c2'             => 55,
                    'c3'             => 2.0,
                    'c4'             => 1,
                    'c4_label'       => 'Tahan lama',
                    'd_pos'          => 0.2759,
                    'd_neg'          => 0.0152,
                    'vi'             => 0.0523,
                    'priority_badge' => 'Normal',
                    'badge_class'    => 'bg-[#EAF6F5] text-[#168C83] border border-[#83C5BE]',
                ],
            ],
        ];
    }
}
