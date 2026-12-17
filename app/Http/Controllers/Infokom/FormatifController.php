<?php

namespace App\Http\Controllers\Infokom;

use App\Http\Controllers\Controller;
use App\Http\Requests\FormatifStoreRequest;
use App\Http\Requests\FormatifUpdateRequest;
use App\Models\Formatif;
use App\Services\FormatifService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FormatifController extends Controller
{
    public function __construct(protected FormatifService $service) {}

    public function index(Request $request): Response
    {
        $search = $request->query('q', '');

        return Inertia::render('Blog/Index', [
            'formatifs' => fn () => filled($search)
                ? $this->service->search($search)->items()
                : $this->service->paginate()->items(),
            'filters' => ['q' => $search],
        ]);
    }

    public function show(int $id): Response
    {
        $formatif = $this->service->findOrFail($id);

        return Inertia::render('Blog/Show', [
            'formatif' => $formatif->only(['formatif_id', 'judul', 'slug', 'kategori', 'text_konten', 'thumbnail_path', 'status', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Formatif::class);

        return Inertia::render('Blog/Create');
    }

    public function store(FormatifStoreRequest $request): RedirectResponse
    {
        $this->authorize('create', Formatif::class);

        $data = $request->validated();

        if ($request->hasFile('thumbnail_path')) {
            $data['thumbnail_path'] = MediaStorage::store($request->file('thumbnail_path'), 'formatif');
        }

        $data['user_id'] = $request->user()->user_uuid;

        $this->service->create($data);

        return back()
            ->with('success', 'Formatif berhasil ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $formatif = $this->service->findOrFail($id);
        $this->authorize('update', $formatif);

        return Inertia::render('Blog/Edit', [
            'formatif' => $formatif,
        ]);
    }

    public function update(FormatifUpdateRequest $request, int $id): RedirectResponse
    {
        $formatif = $this->service->findOrFail($id);
        $this->authorize('update', $formatif);

        $data = $request->validated();

        if ($request->hasFile('thumbnail_path')) {
            $data['thumbnail_path'] = MediaStorage::store($request->file('thumbnail_path'), 'formatif');
        } else {
            unset($data['thumbnail_path']);
        }

        $this->service->update($id, $data);

        if (isset($data['thumbnail_path']) && $formatif->thumbnail_path) {
            MediaStorage::delete($formatif->thumbnail_path);
        }

        return back()
            ->with('success', 'Formatif berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $formatif = $this->service->findOrFail($id);
        $this->authorize('delete', $formatif);

        $this->service->delete($formatif->formatif_id);

        if ($formatif->thumbnail_path) {
            MediaStorage::delete($formatif->thumbnail_path);
        }

        return back()->with('success', 'Formatif berhasil dihapus.');
    }

    public function published(): Response
    {
        return Inertia::render('Blog/Index', [
            'formatifs' => fn () => $this->service->published()->items(),
            'filters' => ['q' => ''],
        ]);
    }
}
