<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\PenyewaanAlatStoreRequest;
use App\Models\PenyewaanAlat;
use App\Services\PenyewaanAlatService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PenyewaanAlatController extends Controller
{
    private readonly PenyewaanAlatService $service;

    public function __construct(PenyewaanAlatService $service)
    {
        $this->service = $service;
    }

    public function index(): Response
    {
        $this->authorize('viewAny', PenyewaanAlat::class);

        return Inertia::render('Inventory/Loans', [
            'loans' => fn () => $this->service->paginate()->items(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Inventory/LoanCreate');
    }

    public function store(PenyewaanAlatStoreRequest $request): RedirectResponse
    {
        $this->authorize('create', PenyewaanAlat::class);
        $data = $request->validated();
        $data['user_id'] = $request->user()->user_uuid;

        try {
            $this->service->submitRequest($data);
        } catch (\DomainException $e) {
            return back()->withErrors(['jumlah_pinjam' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Permintaan peminjaman berhasil diajukan.');
    }

    public function approve(int $id): RedirectResponse
    {
        $penyewaan = $this->service->findOrFail($id);
        $this->authorize('approve', $penyewaan);

        try {
            $this->service->handleRequest($id, 'approve');
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Peminjaman disetujui.');
    }

    public function reject(int $id): RedirectResponse
    {
        $penyewaan = $this->service->findOrFail($id);
        $this->authorize('approve', $penyewaan);

        try {
            $this->service->handleRequest($id, 'reject');
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Peminjaman ditolak.');
    }

    public function markReturned(int $id): RedirectResponse
    {
        $penyewaan = $this->service->findOrFail($id);
        $this->authorize('approve', $penyewaan);

        try {
            $this->service->markReturned($id);
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Alat berhasil dikembalikan.');
    }
}
