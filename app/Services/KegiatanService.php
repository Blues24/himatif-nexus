<?php

namespace App\Services;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class KegiatanService extends BaseService
{
    protected string $model = Kegiatan::class;

    protected array $fillableColumns = [
        'nama_kegiatan',
        'deskripsi_kegiatan',
        'tanggal_pelaksanaan',
        'waktu_pelaksanaan',
        'lokasi_kegiatan',
        'target_sasaran',
        'tautan_pendaftaran',
        'judul_dokumentasi',
        'deskripsi_dokumentasi',
        'tautan_dokumentasi',
        'manfaat_luaran',
        'status_kegiatan',
        'gambar_kegiatan',
    ];

    protected array $withRelations = ['tautan'];

    /** @var array<string> Roles that receive notifications on new kegain. */
    protected array $notifyRoles = ['BPH', 'Infokom'];

    /**
     * Filter kegain by status enum (rencana, berjalan, selesai).
     */
    public function byStatus(string $status): LengthAwarePaginator
    {
        return $this->paginate(
            fn (\Illuminate\Database\Eloquent\Builder|Kegiatan $q) => $q->where('status_kegiatan', $status)
        );
    }

    /**
     * Search kegain by name or description.
     */
    public function search(string $keyword): LengthAwarePaginator
    {
        return $this->paginate(
            fn (\Illuminate\Database\Eloquent\Builder|Kegiatan $q) => $q->where('nama_kegiatan', 'like', "%{$keyword}%")
                ->orWhere('deskripsi_kegiatan', 'like', "%{$keyword}%")
        );
    }

    /**
     * Apply public ordering so active and upcoming activities always precede completed ones.
     */
    public function applyPublicOrdering(Builder $query): Builder
    {
        return $query->reorder()
            ->orderByRaw("CASE WHEN status_kegiatan = 'selesai' THEN 1 ELSE 0 END ASC")
            ->orderByRaw("CASE WHEN status_kegiatan != 'selesai' THEN tanggal_pelaksanaan END ASC")
            ->orderByRaw("CASE WHEN status_kegiatan = 'selesai' THEN tanggal_pelaksanaan END DESC")
            ->orderByDesc('created_at')
            ->orderByDesc('kegiatan_id');
    }

    /**
     * Paginate kegiatan for public listing with upcoming/ongoing items kept on the left.
     */
    public function paginateForPublic(?string $status = null): LengthAwarePaginator
    {
        return $this->paginate(function (Builder $query) use ($status): Builder {
            if ($status !== null && $status !== '') {
                $query->where('status_kegiatan', $status);
            }

            return $this->applyPublicOrdering($query);
        });
    }

    /**
     * Fetch recent kegiatan for the public home feed prioritizing upcoming/ongoing activities.
     *
     * @return Collection<int, Kegiatan>
     */
    public function recentForBeranda(int $limit = 4): Collection
    {
        return $this->applyPublicOrdering($this->model::query())
            ->limit($limit)
            ->get();
    }

    /**
     * Get upcoming kegain sorted by date.
     *
     * @return Collection<int, Kegiatan>
     */
    public function upcoming(): Collection
    {
        return $this->model::query()
            ->where('status_kegiatan', '!=', 'selesai')
            ->where('tanggal_pelaksanaan', '>=', now()->toDateString())
            ->orderBy('tanggal_pelaksanaan', 'asc')
            ->get();
    }

    public function featured(): ?Kegiatan
    {
        return Kegiatan::query()
            ->where('tanggal_pelaksanaan', '>=', now()->toDateString())
            ->orderBy('tanggal_pelaksanaan')
            ->orderBy('kegiatan_id')
            ->first()
            ?? Kegiatan::query()->latest('tanggal_pelaksanaan')->latest('kegiatan_id')->first();
    }

    /**
     * Get other activities for the detail page recommendations.
     *
     * @return Collection<int, Kegiatan>
     */
    public function related(int $kegiatanId): Collection
    {
        return $this->model::query()
            ->where('kegiatan_id', '!=', $kegiatanId)
            ->orderByDesc('tanggal_pelaksanaan')
            ->limit(3)
            ->get();
    }

    /**
     * Get user IDs for the notification roles.
     *
     * @return array<int|string>
     */
    protected function getRoleUserIds(): array
    {
        return User::whereHas('role', function ($q) {
            $q->where('nama_role', $this->notifyRoles[0])
                ->orWhere('nama_role', $this->notifyRoles[1]);
        })->pluck('user_uuid')->all();
    }

    /**
     * {@inheritdoc}
     */
    protected function afterCreate(object $record, array $data): void
    {
        $this->syncTautan($record, $data);

        $userIds = $this->getRoleUserIds();
        if (empty($userIds)) {
            return;
        }

        $notification = [
            'type' => 'kegiatan',
            'title' => 'Kegiatan Baru: '.($record->nama_kegiatan ?? ''),
            'message' => 'Kegiatan "'.($record->nama_kegiatan ?? '').'" telah ditambahkan.',
            'data' => [
                'kegiatan_id' => $record->kegiatan_id,
                'status' => $record->status_kegiatan,
                'nama_kegiatan' => $record->nama_kegiatan,
            ],
        ];

        app(SseNotificationService::class)->broadcast($userIds, $notification);
    }

    /**
     * {@inheritdoc}
     */
    protected function afterUpdate(object $record, array $data): void
    {
        $this->syncTautan($record, $data);

        if (! isset($data['status_kegiatan'])) {
            return;
        }

        $oldStatus = $record->getOriginal('status_kegiatan');
        $newStatus = $data['status_kegiatan'];

        if ($oldStatus === $newStatus) {
            return;
        }

        $creatorId = $record->user_id ?? null;
        if (! $creatorId) {
            return;
        }

        $notification = [
            'type' => 'kegiatan',
            'title' => 'Status Kegiatan Diperbarui',
            'message' => "Kegiatan \"{$record->nama_kegiatan}\" berubah dari {$oldStatus} ke {$newStatus}.",
            'data' => [
                'kegiatan_id' => $record->kegiatan_id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'nama_kegiatan' => $record->nama_kegiatan,
            ],
        ];

        app(SseNotificationService::class)->push($creatorId, $notification);
    }

    /**
     * Sync tautan (links) for a kegiatan.
     */
    protected function syncTautan(Kegiatan $record, array $data): void
    {
        // Only sync if tautan is explicitly provided OR sync_tautan is truthy
        $hasTautan = array_key_exists('tautan', $data);
        $syncTautan = ! empty($data['sync_tautan']);

        if (! $hasTautan && ! $syncTautan) {
            return; // Legacy payload - do nothing, keep existing rows
        }

        $tautanData = $data['tautan'] ?? [];

        // Normalize and sort by urutan
        $normalizedTautan = collect($tautanData)->sortBy('urutan')->values();

        // If urutan not sequential, assign them
        foreach ($normalizedTautan as $index => $item) {
            if (! isset($item['urutan'])) {
                $item['urutan'] = $index;
            }
            $normalizedTautan[$index] = $item;
        }

        DB::transaction(function () use ($record, $normalizedTautan): void {
            // Delete existing and create new
            $record->tautan()->delete();
            if ($normalizedTautan->isNotEmpty()) {
                $record->tautan()->createMany($normalizedTautan->toArray());
            }

            // Sync tautan_pendaftaran with first gform link
            $firstGform = $normalizedTautan->firstWhere('jenis', 'gform');

            $record->tautan_pendaftaran = $firstGform['url'] ?? null;
            $record->saveQuietly();
        });
    }
}
