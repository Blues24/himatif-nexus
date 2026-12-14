<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BannerStoreRequest;
use App\Http\Requests\BannerUpdateRequest;
use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Http\RedirectResponse;

class BannerController extends Controller
{
    public function __construct(private readonly BannerService $service) {}

    public function store(BannerStoreRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return back()->with('success', 'Banner utama berhasil ditambahkan.');
    }

    public function update(BannerUpdateRequest $request, Banner $banner): RedirectResponse
    {
        $this->service->update($banner, $request->validated());

        return back()->with('success', 'Banner utama berhasil diperbarui.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->service->delete($banner);

        return back()->with('success', 'Banner utama berhasil dihapus.');
    }
}
