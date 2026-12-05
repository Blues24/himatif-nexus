<?php

namespace App\Services;

use App\Models\Produk;
use App\Models\ShopDetail;
use App\Models\Transaksi;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransaksiService extends BaseService
{
    protected string $model = Transaksi::class;

    protected array $fillableColumns = [
        'user_id',
        'nama_pemesan',
        'nim_kelas',
        'no_whatsapp',
        'catatan',
        'total_bayar',
        'status_transaksi',
    ];

    protected array $withRelations = ['user', 'produk'];

    /**
     * Create transaction inside a DB transaction scope.
     */
    public function record(array $data): object
    {
        return parent::create($data);
    }

    /**
     * Place a merch order for a single product inside a DB transaction.
     *
     * @param  array{nama_pemesan?: ?string, nim_kelas?: ?string, no_whatsapp?: ?string, catatan?: ?string}  $buyerDetails
     */
    public function placeOrder(?string $userId, int $productId, int $quantity, array $buyerDetails = []): Transaksi
    {
        return DB::transaction(function () use ($userId, $productId, $quantity, $buyerDetails): Transaksi {
            $product = Produk::query()->whereKey($productId)->lockForUpdate()->firstOrFail();

            if ($product->stok_produk < $quantity) {
                throw new \DomainException('Stok produk tidak mencukupi.');
            }

            $unitPrice = number_format((float) $product->harga_produk, 2, '.', '');
            $transaction = Transaksi::query()->create([
                'user_id' => $userId,
                'nama_pemesan' => $buyerDetails['nama_pemesan'] ?? null,
                'nim_kelas' => $buyerDetails['nim_kelas'] ?? null,
                'no_whatsapp' => $buyerDetails['no_whatsapp'] ?? null,
                'catatan' => $buyerDetails['catatan'] ?? null,
                'total_bayar' => number_format((float) $unitPrice * $quantity, 2, '.', ''),
                'status_transaksi' => 'menunggu',
            ]);

            ShopDetail::query()->create([
                'transaksi_id' => $transaction->transaksi_id,
                'produk_id' => $product->produk_id,
                'quantity' => $quantity,
                'harga_satuan' => $unitPrice,
            ]);

            $product->decrement('stok_produk', $quantity);

            return $transaction->load(['user', 'produk']);
        });
    }

    /**
     * Filter by payment status.
     */
    public function byStatus(string $status): LengthAwarePaginator
    {
        return $this->paginate(
            fn (\Illuminate\Database\Eloquent\Builder|Transaksi $q) => $q->where('status_transaksi', $status)
        );
    }

    /**
     * Confirm a pending transaction.
     */
    public function confirm(int|string $id): bool
    {
        $primaryKey = app(Transaksi::class)->getKeyName();
        $transaction = app(Transaksi::class)->where($primaryKey, $id)->firstOrFail();

        if ($transaction->status_transaksi !== 'menunggu') {
            throw new \DomainException('Transaksi tidak dalam status menunggu');
        }

        return $transaction->update([
            'status_transaksi' => 'selesai',
        ]);
    }

    /**
     * Recent transactions ordered by created_at desc, limited to $limit rows.
     *
     * @return Collection<int, object>
     */
    public function recent(int $limit = 5): Collection
    {
        return app(Transaksi::class)
            ->with(['user', 'produk'])
            ->latest()
            ->take($limit)
            ->get()
            ->map(fn (Transaksi $t) => (object) [
                'id' => $t->transaksi_id,
                'no_pesanan' => 'ORD-'.str_pad((string) $t->transaksi_id, 6, '0', STR_PAD_LEFT),
                'nama_produk' => $t->produk->pluck('nama_produk')->join(', ') ?: 'Pesanan',
                'pemesan' => $t->nama_pemesan ?: ($t->user?->nama ?? 'Pelanggan'),
                'total' => $t->total_bayar,
                'status' => match ($t->status_transaksi) {
                    'menunggu' => 'Menunggu verifikasi',
                    'selesai' => 'Sudah diambil',
                    default => ucfirst($t->status_transaksi),
                },
            ]);
    }
}
