<?php

namespace App\Http\Controllers\DanusSHop;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransaksiStoreRequest;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransaksiController extends Controller
{
    public function __construct(protected TransaksiService $service) {}

    public function index(Request $request): Response
    {
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->isBph() || $user->normalizedRole() === 'danus';

        return Inertia::render('Shop/Orders', [
            'transactions' => fn () => $this->service->paginate(
                $canViewAll ? null : fn ($query) => $query->where('user_id', $user->getAuthIdentifier())
            )->items(),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $transaction = $this->service->findOrFail($id);
        $user = $request->user()->loadMissing('role');
        $canViewAll = $user->isBph() || $user->normalizedRole() === 'danus';
        abort_unless($canViewAll || $transaction->user_id === $user->getAuthIdentifier(), 403);

        return Inertia::render('Shop/OrderDetail', [
            'transaction' => $transaction,
        ]);
    }

    public function store(TransaksiStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $userId = $request->user()?->getAuthIdentifier();
            $this->service->placeOrder(
                $userId !== null ? (string) $userId : null,
                (int) $data['produk_id'],
                (int) $data['quantity'],
                [
                    'nama_pemesan' => $data['nama_pemesan'],
                    'nim_kelas' => $data['nim_kelas'],
                    'no_whatsapp' => $data['no_whatsapp'],
                    'catatan' => $data['catatan'] ?? null,
                ],
            );
        } catch (\DomainException $exception) {
            return back()->withErrors(['quantity' => $exception->getMessage()]);
        }

        return back()->with('success', 'Pesanan tercatat. Danus akan mengonfirmasi pesananmu.');
    }

    public function confirm(Request $request, int $id): RedirectResponse
    {
        $user = $request->user()->loadMissing('role');
        abort_unless($user->isBph() || $user->hasAnyRole(['Danus', 'Danus Shop']), 403);

        try {
            $this->service->confirm($id);
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Transaksi dikonfirmasi.');
    }
}
