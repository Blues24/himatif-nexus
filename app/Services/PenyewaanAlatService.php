<?php

namespace App\Services;

use App\Models\Inventaris;
use App\Models\PenyewaanAlat;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PenyewaanAlatService extends BaseService
{
    protected string $model = PenyewaanAlat::class;

    protected array $fillableColumns = [
        'inventaris_alat_id',
        'user_id',
        'jumlah_pinjam',
        'tanggal_pinjam',
        'tanggal_kembali',
        'status',
    ];

    /**
     * Eager-load the related equipment and borrower so list and detail views
     * don't trigger N+1 lookups.
     *
     * @var array<string>
     */
    protected array $withRelations = ['inventarisAlat', 'user'];

    /**
     * Create a rental request after verifying stock availability atomically.
     * No stock is deducted yet — that happens on approval.
     */
    public function submitRequest(array $data): object
    {
        $data['status'] = $data['status'] ?? 'pending';

        return DB::transaction(function () use ($data) {
            $inventory = Inventaris::query()
                ->where('inventaris_id', $data['inventaris_alat_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($inventory->kondisi !== 'baik') {
                throw new \DomainException('Alat ini belum dapat dipinjam.');
            }

            if ($inventory->stok < $data['jumlah_pinjam']) {
                throw new \DomainException('Stok alat tidak mencukupi.');
            }

            $record = app($this->model)->create(Arr::only($data, $this->fillableColumns));

            $this->afterCreate($record, $data);

            return $record;
        });
    }

    /**
     * Approve or reject a rental request. Approval deducts stock atomically.
     */
    public function handleRequest(string|int $id, string $action): bool
    {
        if (! in_array($action, ['approve', 'reject'])) {
            throw new \InvalidArgumentException('Aksi tidak valid.');
        }

        $statusMap = ['approve' => 'disetujui', 'reject' => 'ditolak'];

        return DB::transaction(function () use ($id, $action, $statusMap): bool {
            $request = PenyewaanAlat::query()->where($this->getKey(), $id)->lockForUpdate()->firstOrFail();

            if ($request->status !== 'pending') {
                throw new \DomainException('Permintaan ini sudah diproses.');
            }

            if ($action === 'approve') {
                $inventory = Inventaris::query()
                    ->where('inventaris_id', $request->inventaris_alat_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($inventory->stok < $request->jumlah_pinjam) {
                    throw new \DomainException('Stok tidak mencukupi untuk persetujuan.');
                }

                $inventory->decrement('stok', $request->jumlah_pinjam);
            }

            return $request->update(['status' => $statusMap[$action]]);
        });
    }

    /**
     * Mark a rental as returned and restore the stock.
     */
    public function markReturned(string|int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $request = PenyewaanAlat::query()->where($this->getKey(), $id)->lockForUpdate()->firstOrFail();

            if ($request->status !== 'disetujui') {
                throw new \DomainException('Hanya peminjaman yang disetujui yang dapat ditandai kembali.');
            }

            $inventory = Inventaris::query()
                ->where('inventaris_id', $request->inventaris_alat_id)
                ->lockForUpdate()
                ->firstOrFail();

            $inventory->increment('stok', $request->jumlah_pinjam);

            return $request->update(['status' => 'dikembalikan']);
        });
    }

    /**
     * Resolve the model's primary key without hitting the container twice.
     */
    private function getKey(): string
    {
        return app(PenyewaanAlat::class)->getKeyName();
    }

    /**
     * Count or paginate pending rental requests.
     */
    public function pending(int $perPage = 15)
    {
        return $this->paginate(
            fn (\Illuminate\Database\Eloquent\Builder|PenyewaanAlat $q) => $q->where('status', 'pending')
        );
    }

    /**
     * Pending requests with equipment and borrower details for the dashboard view.
     *
     * @return Collection<int, array{id:int, nama_penyewa:string, nama_alat:string, tanggal_mulai:string, tanggal_selesai:string}>
     */
    public function pendingWithRelations(): Collection
    {
        return PenyewaanAlat::query()
            ->where('status', 'pending')
            ->with(['user', 'inventarisAlat'])
            ->get()
            ->map(fn (PenyewaanAlat $p) => [
                'id' => $p->id,
                'nama_penyewa' => $p->user?->nama ?? 'Unknown',
                'nama_alat' => $p->inventarisAlat?->nama_barang ?? 'Unknown',
                'tanggal_mulai' => $p->tanggal_pinjam?->format('Y-m-d'),
                'tanggal_selesai' => $p->tanggal_kembali?->format('Y-m-d'),
            ]);
    }
}
