<?php

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DanusSHop\ProdukController;
use App\Http\Controllers\DanusSHop\TransaksiController;
use App\Http\Controllers\Infokom\FormatifController;
use App\Http\Controllers\Infokom\KegiatanController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationStreamController;
use App\Http\Controllers\Portal\InventarisController;
use App\Http\Controllers\Portal\PenyewaanAlatController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureSseAuth;
use App\Services\BannerService;
use App\Services\FormatifService;
use App\Services\InventarisService;
use App\Services\KegiatanService;
use App\Services\PenyewaanAlatService;
use App\Services\ProdukService;
use App\Services\TransaksiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------|
| Public Routes
|--------------------------------------------------------------------------|
*/

$renderBeranda = function (KegiatanService $kegiatanService, FormatifService $formatifService) {
    return Inertia::render('Dashboard', [
        'latestKegiatans' => fn () => $kegiatanService->recentForBeranda(4),
        'latestArticles' => fn () => $formatifService->all(
            fn ($query) => $query
                ->where('status', 'publish')
                ->latest()
                ->limit(4)
        ),
    ]);
};

Route::get('/', $renderBeranda)->name('beranda');

Route::get('/beranda', $renderBeranda)->name('beranda.alt');

Route::get('/storage/{path}', MediaController::class)
    ->where('path', '.*')
    ->name('media.show');

Route::get('/dashboard', function (Request $request) {
    $user = $request->user()?->loadMissing('role');
    if ($user !== null && $user->isAdmin()) {
        return redirect()->route('admin.dashboard.index');
    }

    return redirect()->route('beranda');
})->name('dashboard');

/*
|--------------------------------------------------------------------------|
| Authenticated Routes
|--------------------------------------------------------------------------|
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------|
    | Notification SSE + JSON
    |--------------------------------------------------------------------------|
    */
    Route::get('/notifications', [NotificationStreamController::class, 'index'])
        ->middleware(EnsureSseAuth::class)
        ->name('notifications.index');

    Route::get('/notifications/stream', [NotificationStreamController::class, 'stream'])
        ->middleware(EnsureSseAuth::class)
        ->name('notifications.stream');
});

// Warta & Edukasi Informasi Publik
Route::get('/informasi', function (FormatifService $service, BannerService $bannerService) {
    return Inertia::render('Informasi', [
        'articles' => $service->paginate(
            fn ($query) => $query->where('status', 'publish')
        )->withQueryString(),
        'mainBanner' => $bannerService->active(),
    ]);
})->name('informasi');

Route::get('/informasi/{id}', function (int $id, FormatifService $service) {
    $article = $service->findOrFail($id);
    abort_unless($article->status === 'publish', 404);

    return Inertia::render('InformasiDetail', [
        'id' => $id,
        'article' => $article,
        'relatedArticles' => $service->all(fn ($query) => $query
            ->where('status', 'publish')
            ->where('formatif_id', '!=', $id)
            ->latest()
            ->limit(3)),
    ]);
})->whereNumber('id')->name('informasi.show');

// Penyewaan Inventaris Publik
Route::get('/penyewaan-inventaris', function (InventarisService $service) {
    return Inertia::render('PenyewaanInventaris', [
        'items' => $service->all(),
    ]);
})->name('penyewaan-inventaris');

Route::get('/penyewaan-inventaris/{id}', function (int $id, InventarisService $service) {
    $item = $service->findOrFail($id);

    return Inertia::render('Inventory/Show', [
        'item' => $item->only([
            'inventaris_id',
            'nama_barang',
            'stok',
            'kondisi',
            'gambar_barang',
        ]),
    ]);
})->whereNumber('id')->name('penyewaan-inventaris.show');

Route::get('/penyewaan-alat', function () {
    return redirect()->route('penyewaan-inventaris');
});

// Kegiatan Publik (Index & Detail)
Route::get('/kegiatan', [KegiatanController::class, 'index'])->name('kegiatan.index');
Route::get('/kegiatan/{id}', [KegiatanController::class, 'show'])->whereNumber('id')->name('kegiatan.show');

// Danus Shop: public browse, auth-restricted writes
Route::controller(ProdukController::class)->group(function () {
    Route::get('/produk', 'index')->name('produk.index');

    Route::middleware('auth')->group(function () {
        Route::get('/produk/create', 'create')->name('produk.create');
        Route::post('/produk', 'store')->name('produk.store');
        Route::get('/produk/{id}/edit', 'edit')->name('produk.edit');
        Route::patch('/produk/{id}', 'update')->name('produk.update');
        Route::delete('/produk/{id}', 'destroy')->name('produk.destroy');
    });

    Route::get('/produk/{id}', 'show')->whereNumber('id')->name('produk.show');
});

// Danus Shop: public order submission; transaction history requires auth
Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/{id}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::post('/transaksi/{id}/confirm', [TransaksiController::class, 'confirm'])->name('transaksi.confirm');
});

/*
|--------------------------------------------------------------------------|
| Formatif (Blog) - public browse, auth-restricted writes
|--------------------------------------------------------------------------|
*/

Route::controller(FormatifController::class)->group(function () {
    Route::get('/formatif', 'index')->name('formatif.index');
    Route::get('/formatif/published', 'published')->name('formatif.published');

    Route::middleware('auth')->group(function () {
        Route::get('/formatif/create', 'create')->name('formatif.create');
        Route::post('/formatif', 'store')->name('formatif.store');
        Route::get('/formatif/{id}/edit', 'edit')->name('formatif.edit');
        Route::patch('/formatif/{id}', 'update')->name('formatif.update');
        Route::delete('/formatif/{id}', 'destroy')->name('formatif.destroy');
    });

    Route::get('/formatif/{id}', 'show')->whereNumber('id')->name('formatif.show');
});

/*
|--------------------------------------------------------------------------|
| Penyewaan Alat - public browse, auth-restricted writes
|--------------------------------------------------------------------------|
*/

Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
Route::get('/penyewaan', [PenyewaanAlatController::class, 'index'])->name('penyewaan.index');
Route::post('/penyewaan', [PenyewaanAlatController::class, 'store'])->name('penyewaan.store');

Route::middleware(['auth', 'verified'])->group(function () {
    // Kegiatan Admin/Auth Writes
    Route::get('/kegiatan/create', [KegiatanController::class, 'create'])->name('kegiatan.create');
    Route::post('/kegiatan', [KegiatanController::class, 'store'])->name('kegiatan.store');
    Route::get('/kegiatan/{kegiatan}/edit', [KegiatanController::class, 'edit'])->name('kegiatan.edit');
    Route::put('/kegiatan/{kegiatan}', [KegiatanController::class, 'update'])->name('kegiatan.update');
    Route::delete('/kegiatan/{kegiatan}', [KegiatanController::class, 'destroy'])->name('kegiatan.destroy');

    // Inventaris CRUD
    Route::get('/inventaris/create', [InventarisController::class, 'create'])->name('inventaris.create');
    Route::post('/inventaris', [InventarisController::class, 'store'])->name('inventaris.store');
    Route::get('/inventaris/{inventaris}/edit', [InventarisController::class, 'edit'])->name('inventaris.edit');
    Route::put('/inventaris/{inventaris}', [InventarisController::class, 'update'])->name('inventaris.update');
    Route::delete('/inventaris/{inventaris}', [InventarisController::class, 'destroy'])->name('inventaris.destroy');

    // Penyewaan Alat CRUD
    Route::get('/penyewaan/create', [PenyewaanAlatController::class, 'create'])->name('penyewaan.create');
    Route::get('/penyewaan/{penyewaan}/edit', [PenyewaanAlatController::class, 'edit'])->name('penyewaan.edit');
    Route::put('/penyewaan/{penyewaan}', [PenyewaanAlatController::class, 'update'])->name('penyewaan.update');
    Route::delete('/penyewaan/{penyewaan}', [PenyewaanAlatController::class, 'destroy'])->name('penyewaan.destroy');
    Route::post('/penyewaan/{penyewaan}/approve', [PenyewaanAlatController::class, 'approve'])->name('penyewaan.approve');
    Route::post('/penyewaan/{penyewaan}/reject', [PenyewaanAlatController::class, 'reject'])->name('penyewaan.reject');
    Route::post('/penyewaan/{penyewaan}/return', [PenyewaanAlatController::class, 'markReturned'])->name('penyewaan.return');
});

/*
|--------------------------------------------------------------------------|
| Admin Routes
|--------------------------------------------------------------------------|
*/

Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::redirect('/', '/admin/dashboard');

    // Dashboard (BPH, Infokom, Danus, Manset — tampilan disesuaikan per role di frontend)
    Route::get('/dashboard', DashboardController::class)->name('dashboard.index');

    // Danus & BPH: Penjualan / Danus Shop
    Route::middleware('admin:BPH,Danus')->group(function () {
        $renderShop = function (Request $request, ProdukService $produkService, TransaksiService $transaksiService) {
            $editProductId = $request->query('edit');

            return Inertia::render('Admin/DanusShop', [
                'products' => $produkService->paginate()->withQueryString(),
                'orders' => $transaksiService->paginate()->withQueryString(),
                'editProduct' => filled($editProductId) && ctype_digit((string) $editProductId)
                    ? $produkService->findOrFail((int) $editProductId)->only([
                        'produk_id',
                        'nama_produk',
                        'deskripsi_produk',
                        'harga_produk',
                        'stok_produk',
                        'gambar_produk',
                    ])
                    : null,
                'pendingOrdersCount' => $transaksiService->count(
                    fn ($query) => $query->where('status_transaksi', 'menunggu')
                ),
            ]);
        };

        Route::get('/shop', $renderShop)->name('shop.index');
        Route::get('/penjualan', $renderShop)->name('penjualan.index');
        Route::post('/pesanan/{id}/confirm', [TransaksiController::class, 'confirm'])
            ->name('pesanan.confirm');
    });

    // Infokom & BPH: Informasi (Formatif) & Kegiatan
    Route::middleware('admin:BPH,Infokom')->group(function () {
        Route::get('/formatif', fn (FormatifService $service, BannerService $bannerService) => Inertia::render('Admin/Formatif', [
            'articles' => $service->paginate()->withQueryString(),
            'banners' => $bannerService->paginate(),
        ]))->name('formatif.index');
        Route::get('/informasi', fn (FormatifService $service, BannerService $bannerService) => Inertia::render('Admin/Formatif', [
            'articles' => $service->paginate()->withQueryString(),
            'banners' => $bannerService->paginate(),
        ]))->name('informasi.index');
        Route::get('/kegiatan', fn (KegiatanService $service) => Inertia::render('Admin/Kegiatan', [
            'events' => $service->paginate()->withQueryString(),
        ]))->name('kegiatan.index');
        Route::post('/banner', [BannerController::class, 'store'])->name('banner.store');
        Route::put('/banner/{banner}', [BannerController::class, 'update'])->name('banner.update');
        Route::delete('/banner/{banner}', [BannerController::class, 'destroy'])->name('banner.destroy');
    });

    // Manset & BPH: Penyewaan & Inventaris
    Route::middleware('admin:BPH,Manset')->group(function () {
        $renderInventory = function (Request $request, InventarisService $inventarisService, PenyewaanAlatService $penyewaanService) {
            $editItemId = $request->query('edit');

            return Inertia::render('Admin/Inventaris', [
                'inventoryItems' => $inventarisService->paginate()->withQueryString(),
                'rentals' => $penyewaanService->paginate()->withQueryString(),
                'editItem' => filled($editItemId) && ctype_digit((string) $editItemId)
                    ? $inventarisService->findOrFail((int) $editItemId)->only([
                        'inventaris_id',
                        'nama_barang',
                        'stok',
                        'kondisi',
                        'gambar_barang',
                    ])
                    : null,
            ]);
        };

        Route::get('/inventaris', $renderInventory)->name('inventaris.index');
        Route::get('/penyewaan', $renderInventory)->name('penyewaan.index');
    });

    // Khusus BPH: Manajemen Hak Akses
    Route::middleware('admin:BPH')->group(function () {
        Route::resource('hak-akses', UserController::class)
            ->names([
                'index' => 'hak-akses.index',
                'store' => 'hak-akses.store',
                'update' => 'hak-akses.update',
                'destroy' => 'hak-akses.destroy',
            ])
            ->parameters(['hak-akses' => 'user'])
            ->only(['index', 'store', 'update', 'destroy']);
    });
});

require __DIR__.'/auth.php';
