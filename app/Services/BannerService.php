<?php

namespace App\Services;

use App\Models\Banner;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BannerService
{
    public function paginate(): LengthAwarePaginator
    {
        return Banner::query()->latest()->paginate(10)->withQueryString();
    }

    public function active(): ?Banner
    {
        return Banner::query()->where('is_active', true)->latest()->first();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Banner
    {
        $data['image_path'] = $data['image']->store('banners', 'public');
        unset($data['image']);

        return DB::transaction(function () use ($data): Banner {
            if ($data['is_active']) {
                Banner::query()->update(['is_active' => false]);
            }

            return Banner::query()->create($data);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Banner $banner, array $data): Banner
    {
        $image = $data['image'] ?? null;
        unset($data['image']);

        return DB::transaction(function () use ($banner, $data, $image): Banner {
            if ($data['is_active']) {
                Banner::query()->where('id', '!=', $banner->getKey())->update(['is_active' => false]);
            }

            if ($image instanceof UploadedFile) {
                $data['image_path'] = $image->store('banners', 'public');
            }

            $oldImagePath = $banner->image_path;
            $banner->update($data);

            if ($image instanceof UploadedFile && $oldImagePath) {
                Storage::disk('public')->delete($oldImagePath);
            }

            return $banner->refresh();
        });
    }

    public function delete(Banner $banner): void
    {
        $imagePath = $banner->image_path;
        $banner->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }
    }
}
