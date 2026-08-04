@extends('layouts.app')

@section('title', 'AI Smart Reorder & Forecasting')

@section('content')
<div class="space-y-6">
    <!-- Header Section with Gradient Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-purple-900 via-indigo-900 to-blue-900 p-6 md:p-8 text-white shadow-xl">
        <div class="absolute right-0 top-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-purple-500/10 blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-purple-500/20 text-purple-200 border border-purple-400/30 backdrop-blur-md">
                        <svg class="w-3.5 h-3.5 text-purple-300 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        Predictive Inventory Engine v2.0
                    </span>
                </div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">AI Smart Reorder Recommendation</h1>
                <p class="mt-1 text-sm md:text-base text-purple-100/80 max-w-2xl">
                    Perhitungan otomatis **kapan** dan **berapa banyak** stok harus di-order ulang berdasarkan Supplier Lead Time, tren harian 30 hari, serta simulasi variabel eksternal (cuaca & libur).
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="document.getElementById('modal-lead-time').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-medium text-sm transition-all flex items-center gap-2 backdrop-blur-md">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Atur Lead Time Supplier
                </button>
            </div>
        </div>
    </div>

    <!-- Filter Simulator Bar -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <form method="GET" action="{{ route('laporan.ai_reorder') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-2">Variabel Cuaca</label>
                <div class="relative">
                    <select name="weather" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl focus:ring-purple-500 focus:border-purple-500 p-2.5 pr-8 transition">
                        <option value="cerah" {{ $analysis['weather'] == 'cerah' ? 'selected' : '' }}>☀️ Cerah / Normal (1.0x)</option>
                        <option value="panas" {{ $analysis['weather'] == 'panas' ? 'selected' : '' }}>🔥 Panas / Terik (+15% Demand)</option>
                        <option value="hujan_ringan" {{ $analysis['weather'] == 'hujan_ringan' ? 'selected' : '' }}>🌦️ Hujan Ringan (-5% Demand)</option>
                        <option value="hujan_deras" {{ $analysis['weather'] == 'hujan_deras' ? 'selected' : '' }}>⛈️ Hujan Deras / Badai (-20% Demand)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-2">Variabel Event / Libur</label>
                <select name="event" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl focus:ring-purple-500 focus:border-purple-500 p-2.5 transition">
                    <option value="biasa" {{ $analysis['event'] == 'biasa' ? 'selected' : '' }}>📅 Hari Kerja Normal (1.0x)</option>
                    <option value="weekend" {{ $analysis['event'] == 'weekend' ? 'selected' : '' }}>🎈 Akhir Pekan (+25% Demand)</option>
                    <option value="libur_nasional" {{ $analysis['event'] == 'libur_nasional' ? 'selected' : '' }}>🎉 Libur Nasional / Tanggal Merah (+50% Demand)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-2">Global Lead Time Override</label>
                <input type="number" name="lead_time" value="{{ request('lead_time') }}" placeholder="Default Per Produk" min="1" max="60" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl focus:ring-purple-500 focus:border-purple-500 p-2.5 transition">
            </div>

            <div>
                <button type="submit" class="w-full bg-purple-600 hover:bg-purple-700 text-white font-semibold py-2.5 px-4 rounded-xl shadow-sm transition duration-200 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Jalankan Simulasi AI
                </button>
            </div>
        </form>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Status Kritis Card -->
        <div class="bg-white p-5 rounded-2xl border-l-4 border-red-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Perlu Reorder Segera</p>
                <p class="text-3xl font-extrabold text-red-600 mt-1">{{ $analysis['total_kritis'] }} <span class="text-sm font-normal text-gray-500">Produk</span></p>
            </div>
            <div class="p-3 bg-red-50 rounded-xl text-red-600">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
        </div>

        <!-- Status Waspada Card -->
        <div class="bg-white p-5 rounded-2xl border-l-4 border-amber-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Status Waspada</p>
                <p class="text-3xl font-extrabold text-amber-600 mt-1">{{ $analysis['total_waspada'] }} <span class="text-sm font-normal text-gray-500">Produk</span></p>
            </div>
            <div class="p-3 bg-amber-50 rounded-xl text-amber-600">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <!-- Multiplier Dampak Card -->
        <div class="bg-white p-5 rounded-2xl border-l-4 border-purple-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Dampak Eksternal AI</p>
                <p class="text-3xl font-extrabold text-purple-600 mt-1">{{ number_format($analysis['multiplier_eksternal'], 2) }}x</p>
            </div>
            <div class="p-3 bg-purple-50 rounded-xl text-purple-600">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
        </div>

        <!-- Estimasi Biaya Restok Kritis -->
        <div class="bg-white p-5 rounded-2xl border-l-4 border-indigo-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Estimasi Modal Restok Kritis</p>
                <p class="text-2xl font-extrabold text-indigo-700 mt-1">Rp {{ number_format($analysis['total_estimasi_biaya'], 0, ',', '.') }}</p>
            </div>
            <div class="p-3 bg-indigo-50 rounded-xl text-indigo-600">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>
    </div>

    <!-- Main Recommendation Table & AI Cards -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Daftar Rekomendasi Restok Barang</h2>
                <p class="text-xs text-gray-500">Kalkulasi presisi mempertimbangkan buffer Safety Stock, lead time pengiriman, dan rekomendasi kemasan.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">● Kritis</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">● Waspada</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">● Aman</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
                        <th class="py-4 px-6">Produk & Supplier</th>
                        <th class="py-4 px-4 text-center">Stok Saat Ini</th>
                        <th class="py-4 px-4 text-center">Lead Time</th>
                        <th class="py-4 px-4 text-center">Tren Terjual/Hari</th>
                        <th class="py-4 px-4 text-center">Reorder Point (ROP)</th>
                        <th class="py-4 px-4 text-center">Tgl Rekomendasi Pesan</th>
                        <th class="py-4 px-6 text-center">Jumlah Order (Dalam Kemasan)</th>
                        <th class="py-4 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($analysis['items'] as $item)
                    <tr class="hover:bg-gray-50/60 transition {{ $item['status'] == 'KRITIS' ? 'bg-red-50/30' : '' }}">
                        <td class="py-4 px-6">
                            <div class="font-bold text-gray-900">{{ $item['nama'] }}</div>
                            <div class="text-xs text-gray-500 flex items-center gap-2 mt-0.5">
                                <span class="bg-gray-100 px-2 py-0.5 rounded font-mono">{{ $item['barcode'] }}</span>
                                <span>• Supplier: <strong class="text-gray-700">{{ $item['supplier_nama'] }}</strong></span>
                            </div>
                        </td>
                        <td class="py-4 px-4 text-center font-bold {{ $item['stok_saat_ini'] <= $item['reorder_point'] ? 'text-red-600' : 'text-gray-900' }}">
                            {{ $item['stok_saat_ini'] }} <span class="text-xs font-normal text-gray-400">unit</span>
                        </td>
                        <td class="py-4 px-4 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-semibold text-xs">
                                🚚 {{ $item['lead_time_hari'] }} Hari
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center">
                            <div class="font-semibold text-gray-900">{{ $item['adjusted_daily_sales'] }} <span class="text-xs font-normal text-gray-500">unit/hari</span></div>
                            <div class="text-[11px] text-gray-400">(Base: {{ $item['avg_daily_sales'] }})</div>
                        </td>
                        <td class="py-4 px-4 text-center font-semibold text-gray-800">
                            {{ $item['reorder_point'] }} <span class="text-xs text-gray-400 font-normal">unit</span>
                            <div class="text-[11px] text-gray-400">(SS: {{ $item['safety_stock'] }})</div>
                        </td>
                        <td class="py-4 px-4 text-center">
                            @if($item['status'] == 'KRITIS')
                                <span class="inline-flex items-center px-3 py-1 rounded-xl bg-red-600 text-white font-extrabold text-xs shadow-sm animate-pulse">
                                    {{ $item['tgl_reorder_disarankan'] }}
                                </span>
                            @elseif($item['status'] == 'WASPADA')
                                <span class="inline-flex items-center px-3 py-1 rounded-xl bg-amber-100 text-amber-800 font-bold text-xs">
                                    {{ $item['tgl_reorder_disarankan'] }}
                                </span>
                            @else
                                <span class="text-gray-600 font-medium text-xs">
                                    {{ $item['tgl_reorder_disarankan'] }}
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-6 text-center">
                            @if($item['reorder_qty_unit'] > 0)
                                <div class="font-extrabold text-purple-900 bg-purple-50 px-3 py-1.5 rounded-xl border border-purple-200/60 inline-block text-xs">
                                    📦 {{ $item['reorder_qty_kemasan'] }}
                                </div>
                                <div class="text-[11px] text-gray-500 mt-1">Est. Modal: Rp {{ number_format($item['estimasi_biaya'], 0, ',', '.') }}</div>
                            @else
                                <span class="text-gray-400 text-xs italic">Belum perlu order</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-center">
                            @if($item['status'] == 'KRITIS')
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-red-100 text-red-700 border border-red-200">
                                    SEGERA REORDER
                                </span>
                            @elseif($item['status'] == 'WASPADA')
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                    WASPADA
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700 border border-green-200">
                                    AMAN
                                </span>
                            @endif
                        </td>
                    </tr>
                    <tr class="bg-gradient-to-r from-purple-50/40 to-indigo-50/20 border-b border-gray-100">
                        <td colspan="8" class="py-3 px-6 text-xs text-gray-700">
                            <div class="flex items-start gap-2">
                                <span class="bg-purple-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded mt-0.5">AI INSIGHT</span>
                                <p class="leading-relaxed text-gray-700">{{ $item['ai_insight'] }}</p>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-gray-500">
                            Belum ada data produk tersedia.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit Lead Time & Supplier -->
<div id="modal-lead-time" class="hidden fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-gray-100 relative">
        <div class="flex items-center justify-between border-b pb-4 mb-4">
            <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Atur Lead Time & Supplier Produk
            </h3>
            <button onclick="document.getElementById('modal-lead-time').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
        </div>

        <form method="POST" action="{{ route('laporan.ai_reorder.update_settings') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Pilih Produk</label>
                <select name="produk_id" required class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl p-2.5 focus:ring-purple-500 focus:border-purple-500">
                    @foreach($produks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} (LT: {{ $p->lead_time_hari }} hari, Min: {{ $p->stok_minimal }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Supplier Lead Time (Hari Pengiriman)</label>
                <input type="number" name="lead_time_hari" required min="1" max="60" value="3" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl p-2.5 focus:ring-purple-500 focus:border-purple-500">
                <p class="text-[11px] text-gray-500 mt-1">Estimasi berapa hari pengiriman barang dari supplier sampai ke toko.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Buffer Stok Minimal (Pcs/Unit)</label>
                <input type="number" name="stok_minimal" required min="0" value="10" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl p-2.5 focus:ring-purple-500 focus:border-purple-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Nama Supplier (Opsional)</label>
                <input type="text" name="supplier_nama" placeholder="Contoh: PT Sumber Makmur" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl p-2.5 focus:ring-purple-500 focus:border-purple-500">
            </div>

            <div class="pt-4 border-t flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modal-lead-time').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 text-white text-sm font-semibold hover:bg-purple-700 shadow-sm">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
