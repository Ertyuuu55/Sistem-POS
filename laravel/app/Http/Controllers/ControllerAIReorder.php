<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AIReorderService;
use App\Models\ProdukModel;

class ControllerAIReorder extends Controller
{
    protected $aiReorderService;

    public function __construct(AIReorderService $aiReorderService)
    {
        $this->aiReorderService = $aiReorderService;
    }

    /**
     * Display AI Smart Reorder dashboard.
     */
    public function index(Request $request)
    {
        $weather  = $request->get('weather', 'cerah');
        $event    = $request->get('event', 'biasa');
        $leadTime = $request->get('lead_time', null);

        $analysis = $this->aiReorderService->getReorderAnalysis($weather, $event, $leadTime);
        $produks  = ProdukModel::select('id', 'nama', 'lead_time_hari', 'stok_minimal', 'supplier_nama')->get();

        return view('admin.ai_reorder.index', compact('analysis', 'produks'));
    }

    /**
     * Update product reorder settings (lead time, stok minimal, supplier).
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'produk_id'     => 'required|exists:produks,id',
            'lead_time_hari'=> 'required|integer|min:1',
            'stok_minimal'  => 'required|integer|min:0',
            'supplier_nama' => 'nullable|string|max:255',
        ]);

        $produk = ProdukModel::findOrFail($request->produk_id);
        $produk->update([
            'lead_time_hari' => $request->lead_time_hari,
            'stok_minimal'   => $request->stok_minimal,
            'supplier_nama'  => $request->supplier_nama,
        ]);

        return redirect()->back()->with('success', "Pengaturan Lead Time & Reorder untuk {$produk->nama} berhasil diperbarui!");
    }
}
