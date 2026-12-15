<?php

namespace App\Http\Controllers\Infokom;

use App\Http\Controllers\Controller;
use App\Http\Requests\KegiatanStoreRequest;
use App\Http\Requests\KegiatanUpdateRequest;
use App\Models\Kegiatan;
use App\Services\KegiatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class KegiatanController extends Controller
{
    public function __construct(protected KegiatanService $service) {}

    public function index(Request $request): Response
    {
        $status = $request->query('status');

        return Inertia::render('Kegiatan', [
            'kegiatans' => fn () => filled($status)
                ? $this->service->byStatus($status)->withQueryString()
                : $this->service->paginate()->withQueryString(),
            'upcoming' => fn () => $this->service->upcoming(),
            'filters' => ['status' => $status],
        ]);
    }

    public function show(int $id): Response
    {
        $kegiatan = $this->service->findOrFail($id);

        return Inertia::render('KegiatanDetail', [
            'id' => $id,
            'kegiatan' => $kegiatan,
            'relatedKegiatans' => fn () => $this->service->all(
                fn ($query) => $query
                    ->where('kegiatan_id', '!=', $id)
                    ->latest()
                    ->limit(3)
            ),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Kegiatan::class);

        return Inertia::render('Infokom/Kegiatan/Create');
    }

    public function store(KegiatanStoreRequest $request): RedirectResponse
    {
        $this->authorize('create', Kegiatan::class);

        $data = $request->validated();

        if ($request->hasFile('gambar_kegiatan')) {
            $data['gambar_kegiatan'] = $request->file('gambar_kegiatan')->store('kegiatan', 'public');
        } else {
            unset($data['gambar_kegiatan']);
        }

        $this->service->create($data);

        return back()
            ->with('success', 'Kegiatan berhasil ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $kegiatan = $this->service->findOrFail($id);
        $this->authorize('update', $kegiatan);

        return Inertia::render('Infokom/Kegiatan/Edit', [
            'kegiatan' => $kegiatan->only([
                'kegiatan_id',
                'nama_kegiatan',
                'deskripsi_kegiatan',
                'tanggal_pelaksanaan',
                'waktu_pelaksanaan',
                'lokasi_kegiatan',
                'target_sasaran',
                'tautan_pendaftaran',
                'status_kegiatan',
                'gambar_kegiatan',
                'tautan',
            ]),
        ]);
    }

    public function update(KegiatanUpdateRequest $request, int $id): RedirectResponse
    {
        $kegiatan = $this->service->findOrFail($id);
        $this->authorize('update', $kegiatan);

        $data = $request->validated();

        if ($request->hasFile('gambar_kegiatan')) {
            $data['gambar_kegiatan'] = $request->file('gambar_kegiatan')->store('kegiatan', 'public');
        } else {
            unset($data['gambar_kegiatan']);
        }

        $this->service->update($id, $data);

        if (isset($data['gambar_kegiatan']) && $kegiatan->gambar_kegiatan) {
            Storage::disk('public')->delete($kegiatan->gambar_kegiatan);
        }

        return back()
            ->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kegiatan = $this->service->findOrFail($id);
        $this->authorize('delete', $kegiatan);

        $this->service->delete($id);

        if ($kegiatan->gambar_kegiatan) {
            Storage::disk('public')->delete($kegiatan->gambar_kegiatan);
        }

        return back()
            ->with('success', 'Kegiatan berhasil dihapus.');
    }
}
