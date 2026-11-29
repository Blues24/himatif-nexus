<?php

namespace App\Http\Controllers\DanusSHop;

use App\Helpers\CurrencyHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProdukStoreRequest;
use App\Http\Requests\ProdukUpdateRequest;
use App\Models\Produk;
use App\Services\ProdukService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProdukController extends Controller
{
    private readonly ProdukService $service;

    public function __construct(ProdukService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request): Response
    {
        $search = $request->query('q', '');

        return Inertia::render('Shop/Index', [
            'products' => fn () => filled($search)
                ? $this->service->search($search)->items()
                : $this->service->paginate()->items(),
            'lowStock' => fn () => $this->service->getLowStock()->map(fn ($p) => $p->only(['produk_id', 'nama_produk', 'stok_produk'])),
            'filters' => ['q' => $search],
        ]);
    }

    public function show(int $id): Response
    {
        $product = $this->service->findOrFail($id);

        return Inertia::render('Shop/Show', [
            'product' => [
                ...$product->only([
                    'produk_id', 'nama_produk', 'deskripsi_produk',
                    'harga_produk', 'stok_produk', 'gambar_produk',
                ]),
                'harga_formatted' => CurrencyHelper::format($product->harga_produk),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Produk::class);

        return Inertia::render('Shop/Create');
    }

    public function store(ProdukStoreRequest $request): RedirectResponse
    {
        $this->authorize('create', Produk::class);

        $data = $request->validated();

        if ($request->hasFile('gambar_produk')) {
            $data['gambar_produk'] = $request->file('gambar_produk')->store('produk', 'public');
        }

        $this->service->create($data);

        return back()
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $product = $this->service->findOrFail($id);
        $this->authorize('update', $product);

        return Inertia::render('Shop/Edit', [
            'product' => $product->only([
                'produk_id', 'nama_produk', 'deskripsi_produk',
                'harga_produk', 'stok_produk', 'gambar_produk',
            ]),
        ]);
    }

    public function update(ProdukUpdateRequest $request, int $id): RedirectResponse
    {
        $produk = $this->service->findOrFail($id);
        $this->authorize('update', $produk);

        $data = $request->validated();

        if ($request->hasFile('gambar_produk')) {
            $data['gambar_produk'] = $request->file('gambar_produk')->store('produk', 'public');
        } else {
            unset($data['gambar_produk']);
        }

        $this->service->update($id, $data);

        if (isset($data['gambar_produk']) && $produk->gambar_produk) {
            \Storage::disk('public')->delete($produk->gambar_produk);
        }

        return back()
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $produk = $this->service->findOrFail($id);
        $this->authorize('delete', $produk);

        $this->service->delete($id);

        if ($produk->gambar_produk) {
            \Storage::disk('public')->delete($produk->gambar_produk);
        }

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
