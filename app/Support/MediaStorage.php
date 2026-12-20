<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaStorage
{
    /**
     * Resolve the configured filesystem disk name used for public media assets.
     */
    public static function diskName(): string
    {
        $disk = config('filesystems.media_disk', 'public');

        return is_string($disk) && $disk !== '' ? $disk : 'public';
    }

    /**
     * Resolve the configured filesystem disk instance for public media assets.
     */
    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    /**
     * Store an uploaded media file on the configured media disk.
     */
    public static function store(UploadedFile $file, string $directory): string|false
    {
        return $file->store($directory, self::diskName());
    }

    /**
     * Write raw file contents to the configured media disk.
     */
    public static function put(string $path, string $contents): bool
    {
        return self::disk()->put($path, $contents);
    }

    /**
     * Delete a stored media file from the configured media disk when present.
     */
    public static function delete(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        return self::disk()->delete($path);
    }

    /**
     * Sanitize a requested media path and reject traversal attempts.
     */
    public static function normalizePath(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }

        $trimmed = ltrim($path, '/');
        if ($trimmed === '') {
            return null;
        }

        foreach (explode('/', $trimmed) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $trimmed;
    }

    /**
     * Stream a stored media file from the configured media disk.
     */
    public static function response(string $path): StreamedResponse
    {
        $normalized = self::normalizePath($path);
        abort_if($normalized === null, 404);

        $disk = self::disk();
        abort_unless($disk->exists($normalized), 404);

        return $disk->response($normalized, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
