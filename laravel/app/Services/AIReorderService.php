<?php

namespace App\Services;

use App\Models\ProdukModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AIReorderService
{
    /**
     * Calculate smart reorder recommendation for all products or a specific product.
     */
    public function getReorderAnalysis($weather = 'cerah', $event = 'biasa', $globalLeadTimeOverride = null, $produkId = null)
    {
        $weatherMultipliers = [
            'cerah'        => 1.0,
            'panas'        => 1.15,
            'hujan_ringan' => 0.95,
            'hujan_deras'  => 0.80,
        ];

        $eventMultipliers = [
            'biasa'          => 1.0,
            'weekend'        => 1.25,
            'libur_nasional' => 1.50,
        ];

        $mWeather = $weatherMultipliers[$weather] ?? 1.0;
        $mEvent   = $eventMultipliers[$event] ?? 1.0;
        $mExt     = $mWeather * $mEvent;

        $query = ProdukModel::with('kemasan');
        if ($produkId) {
            $query->where('id', $produkId);
        }
        $produks = $query->get();

        $today = now();
        $results = [];

        $totalKritis = 0;
        $totalWaspada = 0;
        $totalAman = 0;
        $totalEstimasiBiayaRestok = 0;

        foreach ($produks as $produk) {
            $leadTime = $globalLeadTimeOverride ? max(1, (int)$globalLeadTimeOverride) : max(1, (int)($produk->lead_time_hari ?? 3));
            $stokMinimal = max(1, (int)($produk->stok_minimal ?? 10));
            $currentStock = (int)$produk->stok;

            // 1. Calculate sales history for past 30 days
            $startDate = now()->subDays(30)->startOfDay();
            $salesData = DB::table('detail_penjualans')
                ->join('penjualans', 'detail_penjualans.penjualan_id', '=', 'penjualans.id')
                ->where('detail_penjualans.produk_id', $produk->id)
                ->where('penjualans.created_at', '>=', $startDate)
                ->select(
                    DB::raw('DATE(penjualans.created_at) as date'),
                    DB::raw('SUM(detail_penjualans.jumlah * detail_penjualans.konversi_saat_itu) as total_unit')
                )
                ->groupBy(DB::raw('DATE(penjualans.created_at)'))
                ->pluck('total_unit', 'date')
                ->toArray();

            $daysInPeriod = 30;
            $totalSalesUnits = array_sum($salesData);
            $avgDailyDemandBase = $totalSalesUnits > 0 ? ($totalSalesUnits / $daysInPeriod) : 0.5; // fallback 0.5 jika belum ada penjualan

            // Standard deviation of daily sales
            $variance = 0;
            if (count($salesData) > 1) {
                foreach ($salesData as $dailyQty) {
                    $variance += pow($dailyQty - $avgDailyDemandBase, 2);
                }
                $variance = $variance / count($salesData);
            }
            $stdDev = sqrt($variance);

            // 2. Adjusted daily demand
            $adjustedDailyDemand = max(0.1, $avgDailyDemandBase * $mExt);

            // 3. Safety Stock (SS) with 95% service level factor (Z=1.65)
            $calculatedSS = (int)ceil(1.65 * $stdDev * sqrt($leadTime) * $mExt);
            $safetyStock = max($stokMinimal, $calculatedSS);

            // 4. Reorder Point (ROP)
            $reorderPoint = (int)ceil(($adjustedDailyDemand * $leadTime) + $safetyStock);

            // 5. Days remaining & estimated dates
            $daysRemaining = $currentStock > 0 ? ($currentStock / $adjustedDailyDemand) : 0;
            $estimatedStockoutDate = now()->addDays((int)floor($daysRemaining));

            // Recommended order date: stockout date minus lead time
            $rawOrderLeadDays = max(0, (int)floor($daysRemaining) - $leadTime);
            $recommendedOrderDate = now()->addDays($rawOrderLeadDays);

            $needsImmediateReorder = ($currentStock <= $reorderPoint) || ($daysRemaining <= $leadTime);

            if ($needsImmediateReorder) {
                $status = 'KRITIS'; // Harus reorder sekarang
                $recommendedOrderDateText = 'HARI INI (SEGERA)';
                $totalKritis++;
            } elseif ($daysRemaining <= ($leadTime * 2)) {
                $status = 'WASPADA';
                $recommendedOrderDateText = $recommendedOrderDate->translatedFormat('d M Y');
                $totalWaspada++;
            } else {
                $status = 'AMAN';
                $recommendedOrderDateText = $recommendedOrderDate->translatedFormat('d M Y');
                $totalAman++;
            }

            // 6. Recommended Reorder Quantity (EOQ / Target Stock)
            $reviewPeriod = 7; // Target penyediaan 7 hari ke depan setelah lead time
            $targetStockLevel = (int)ceil(($adjustedDailyDemand * ($leadTime + $reviewPeriod)) + $safetyStock);
            $rawQtyToReorder = max(0, $targetStockLevel - $currentStock);

            // Break down recommended qty into kemasan (Bal, Slop, Pcs)
            $kemasanBreakdown = $this->formatKemasanQty($produk, $rawQtyToReorder);

            // Calculate estimated restok cost using smallest unit cost or largest unit cost
            $hargaBeliUnit = $this->getHargaBeliTerkecil($produk);
            $estimasiBiaya = $rawQtyToReorder * $hargaBeliUnit;
            if ($status === 'KRITIS') {
                $totalEstimasiBiayaRestok += $estimasiBiaya;
            }

            // 7. AI Explanation Narration
            $aiInsight = $this->generateAIInsight($produk, $currentStock, $avgDailyDemandBase, $adjustedDailyDemand, $leadTime, $reorderPoint, $rawQtyToReorder, $status, $weather, $event, $mExt, $kemasanBreakdown['text']);

            $results[] = [
                'produk_id'             => $produk->id,
                'barcode'               => $produk->barcode,
                'nama'                  => $produk->nama,
                'stok_saat_ini'         => $currentStock,
                'supplier_nama'         => $produk->supplier_nama ?? 'Supplier Utama',
                'lead_time_hari'        => $leadTime,
                'stok_minimal'          => $stokMinimal,
                'avg_daily_sales'       => round($avgDailyDemandBase, 2),
                'adjusted_daily_sales'  => round($adjustedDailyDemand, 2),
                'safety_stock'          => $safetyStock,
                'reorder_point'         => $reorderPoint,
                'hari_tersisa'          => round($daysRemaining, 1),
                'tgl_estimasi_habis'    => $estimatedStockoutDate->translatedFormat('d M Y'),
                'tgl_reorder_disarankan'=> $recommendedOrderDateText,
                'status'                => $status,
                'reorder_qty_unit'      => $rawQtyToReorder,
                'reorder_qty_kemasan'   => $kemasanBreakdown['text'],
                'estimasi_biaya'        => $estimasiBiaya,
                'ai_insight'            => $aiInsight,
            ];
        }

        // Sort by priority: KRITIS first, then WASPADA, then AMAN
        usort($results, function ($a, $b) {
            $priority = ['KRITIS' => 1, 'WASPADA' => 2, 'AMAN' => 3];
            return $priority[$a['status']] <=> $priority[$b['status']];
        });

        return [
            'weather'                  => $weather,
            'event'                    => $event,
            'multiplier_eksternal'     => $mExt,
            'total_kritis'             => $totalKritis,
            'total_waspada'            => $totalWaspada,
            'total_aman'               => $totalAman,
            'total_estimasi_biaya'     => $totalEstimasiBiayaRestok,
            'items'                    => $results,
        ];
    }

    /**
     * Breakdown raw quantity into human readable packages (e.g., 2 Bal, 3 Slop, 5 Pcs).
     */
    private function formatKemasanQty($produk, $rawQty)
    {
        if ($rawQty <= 0) {
            return ['text' => '0 Unit', 'parts' => []];
        }

        $kemasans = $produk->kemasan->sortByDesc('konversi');
        if ($kemasans->isEmpty()) {
            return ['text' => $rawQty . ' Unit', 'parts' => []];
        }

        $remaining = $rawQty;
        $parts = [];

        foreach ($kemasans as $km) {
            $konversi = max(1, (int)$km->konversi);
            if ($remaining >= $konversi) {
                $count = (int)floor($remaining / $konversi);
                $remaining = $remaining % $konversi;
                $parts[] = $count . ' ' . ($km->satuan ?: $km->nama);
            }
        }

        if ($remaining > 0) {
            $parts[] = $remaining . ' Pcs';
        }

        return [
            'text' => implode(', ', $parts) . " (Total: {$rawQty} unit)",
            'parts' => $parts
        ];
    }

    /**
     * Get price of single smallest unit.
     */
    private function getHargaBeliTerkecil($produk)
    {
        $kemasanKecil = $produk->kemasan->where('konversi', 1)->first();
        if ($kemasanKecil) {
            return $kemasanKecil->harga_beli;
        }

        $kemasanAny = $produk->kemasan->first();
        if ($kemasanAny && $kemasanAny->konversi > 0) {
            return $kemasanAny->harga_beli / $kemasanAny->konversi;
        }

        return 0;
    }

    /**
     * Generate AI insight narration. Supports Gemini API if configured or smart rule engine.
     */
    private function generateAIInsight($produk, $stok, $avgDaily, $adjDaily, $leadTime, $rop, $qtyReorder, $status, $weather, $event, $mExt, $qtyKemasanText)
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!empty($apiKey)) {
            try {
                $prompt = "Sebagai sistem AI Inventory POS, berikan 2 kalimat ringkas rekomendasi restok untuk produk '{$produk->nama}'. Data: Stok saat ini={$stok}, Rata-rata Penjualan/hari={$avgDaily}, Penjualan disesuaikan faktor cuaca ({$weather}) & libur ({$event}) (multiplier={$mExt})={$adjDaily}/hari, Supplier Lead Time={$leadTime} hari, Reorder Point={$rop}, Jumlah rekomendasi order={$qtyKemasanText}, Status={$status}. Jelaskan alasan kapan harus pesan dan berapa banyak.";

                $response = Http::timeout(4)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}", [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]]
                    ]
                ]);

                if ($response->successful()) {
                    $json = $response->json();
                    $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    if ($text) {
                        return trim($text);
                    }
                }
            } catch (\Exception $e) {
                // Fallback to rule-based engine on network timeout / missing key
            }
        }

        // Rule-Based Intelligent AI Narration Engine (Fallback / Default)
        $weatherLabel = [
            'cerah' => 'cuaca cerah',
            'panas' => 'lonjakan cuaca panas (+15%)',
            'hujan_ringan' => 'cuaca hujan ringan',
            'hujan_deras' => 'cuaca hujan deras (-20%)'
        ][$weather] ?? 'kondisi cuaca';

        $eventLabel = [
            'biasa' => 'hari kerja normal',
            'weekend' => 'peningkatan akhir pekan (+25%)',
            'libur_nasional' => 'lonjakan libur nasional (+50%)'
        ][$event] ?? 'kondisi event';

        if ($status === 'KRITIS') {
            return "🔥 STATUS KRITIS: Stok ({$stok} unit) telah menyentuh/di bawah titik pemesanan ulang (ROP: {$rop} unit). Berdasarkan {$weatherLabel} & {$eventLabel}, estimasi penjualan mencapai " . round($adjDaily, 1) . " unit/hari. Segera lakukan reorder sebanyak {$qtyKemasanText} hari ini agar stok tiba sebelum habis dalam {$leadTime} hari.";
        } elseif ($status === 'WASPADA') {
            return "⚠️ WASPADA: Stok tersisa untuk lead time {$leadTime} hari ke depan. Pertimbangkan untuk memesan {$qtyKemasanText} dalam 1-2 hari ke depan untuk mengantisipasi tren harian ({$weatherLabel}).";
        } else {
            return "✅ STOK AMAN: Stok ({$stok} unit) masih mencukupi kebutuhan operasional dengan perkiraan penjualan " . round($adjDaily, 1) . " unit/hari. Reorder Point ditetapkan pada {$rop} unit.";
        }
    }
}
