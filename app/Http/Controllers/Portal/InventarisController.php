<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarisStoreRequest;
use App\Http\Requests\InventarisUpdateRequest;
use App\Models\Inventaris;
use App\Services\InventarisService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InventarisController extends Controller
{
    private readonly InventarisService $service;

    public function __construct(InventarisService $service)
    {
        $this->service = $service;
    }

    public function index(): Response
    {
        return Inertia::render('Inventory/Index', [
            'baik' => fn () => $this->service->byCondition('baik')->items(),
            'rusak' => fn () => $this->service->byCondition('rusak')->items(),
            'hilang' => fn () => $this->service->byCondition('hilang')->items(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Inventaris::class);

        return Inertia::render('Inventory/Create');
    }

    public function store(InventarisStoreRequest $request): RedirectResponse
    {
        $this->authorize('create', Inventaris::class);

        $data = $request->validated();

        if ($request->hasFile('gambar_barang')) {
            $data['gambar_barang'] = MediaStorage::store($request->file('gambar_barang'), 'inventaris');
        }

        $this->service->create($data);

        return back()
            ->with('success', 'Inventaris berhasil ditambahkan.');
    }

    public function edit(int $id): RedirectResponse
    {
        $item = $this->service->findOrFail($id);
        $this->authorize('update', $item);

        return redirect()->route('admin.inventaris.index', ['edit' => $id]);
    }

    public function update(InventarisUpdateRequest $request, int $id): RedirectResponse
    {
        $inventaris = $this->service->findOrFail($id);
        $this->authorize('update', $inventaris);

        $data = $request->validated();

        if ($request->hasFile('gambar_barang')) {
            $data['gambar_barang'] = MediaStorage::store($request->file('gambar_barang'), 'inventaris');
        } else {
            unset($data['gambar_barang']);
        }

        $this->service->update($id, $data);

        if (isset($data['gambar_barang']) && $inventaris->gambar_barang) {
            MediaStorage::delete($inventaris->gambar_barang);
        }

        return back()
            ->with('success', 'Inventaris berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $inventaris = $this->service->findOrFail($id);
        $this->authorize('delete', $inventaris);

        $this->service->delete($id);

        if ($inventaris->gambar_barang) {
            MediaStorage::delete($inventaris->gambar_barang);
        }

        return back()->with('success', 'Inventaris berhasil dihapus.');
    }
}
