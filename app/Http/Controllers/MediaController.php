<?php

namespace App\Http\Controllers;

use App\Support\MediaStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /**
     * Serve stored public media files from the configured media disk.
     */
    public function __invoke(string $path): StreamedResponse
    {
        return MediaStorage::response($path);
    }
}
