<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FormatifService;
use App\Services\InventarisService;
use App\Services\KegiatanService;
use App\Services\PenyewaanAlatService;
use App\Services\ProdukService;
use App\Services\TransaksiService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        TransaksiService $transaksiService,
        PenyewaanAlatService $penyewaanService,
        KegiatanService $kegiatanService,
        FormatifService $formatifService,
        ProdukService $produkService,
        InventarisService $inventarisService,
    ): Response {
        $role = $request->user()->normalizedRole();
        $showAll = $role === 'bph';
        $showDanus = $showAll || $role === 'danus';
        $showManset = $showAll || $role === 'manset';
        $showInfokom = $showAll || $role === 'infokom';

        $stats = [];
        $data = [];

        if ($showDanus) {
            $lowStockProducts = $produkService->getLowStock();
            $stats['total_products'] = $produkService->count();
            $stats['pending_orders'] = $transaksiService->count(
                fn ($query) => $query->where('status_transaksi', 'menunggu')
            );
            $stats['low_stock_products'] = $lowStockProducts->count();
            $data['recentOrders'] = $transaksiService->recent();
            $data['lowStockProducts'] = $lowStockProducts->map(fn ($product) => [
                'id' => $product->produk_id,
                'name' => $product->nama_produk,
                'stock' => $product->stok_produk,
            ]);
        }

        if ($showManset) {
            $inventoryItems = $inventarisService->all();
            $stats['pending_rentals'] = $penyewaanService->count(
                fn ($query) => $query->where('status', 'pending')
            );
            $stats['active_rentals'] = $penyewaanService->count(
                fn ($query) => $query->where('status', 'disetujui')
            );
            $stats['inventory_units'] = $inventoryItems->sum('stok');
            $data['pendingRentals'] = $penyewaanService->pendingWithRelations();
            $data['inventoryItems'] = $inventoryItems->map(fn ($item) => [
                'id' => $item->inventaris_id,
                'name' => $item->nama_barang,
                'stock' => $item->stok,
                'condition' => $item->kondisi,
            ]);
        }

        if ($showInfokom) {
            $upcomingEvents = $kegiatanService->upcoming();
            $stats['upcoming_events'] = $upcomingEvents->count();
            $stats['published_articles'] = $formatifService->count(
                fn ($query) => $query->where('status', 'publish')
            );
            $stats['draft_articles'] = $formatifService->count(
                fn ($query) => $query->where('status', 'draft')
            );
            $data['upcomingEvents'] = $upcomingEvents->map(fn ($activity) => [
                'id' => $activity->kegiatan_id,
                'name' => $activity->nama_kegiatan,
                'date' => $activity->tanggal_pelaksanaan?->format('Y-m-d'),
                'status' => $activity->status_kegiatan,
            ]);
            $data['recentArticles'] = $formatifService->all(
                fn ($query) => $query->latest()->limit(5)
            )->map(fn ($article) => [
                'id' => $article->formatif_id,
                'title' => $article->judul,
                'status' => $article->status,
            ]);
        }

        return Inertia::render('Admin/Dashboard', [
            'role' => $role,
            'stats' => $stats,
            ...$data,
        ]);
    }
}
