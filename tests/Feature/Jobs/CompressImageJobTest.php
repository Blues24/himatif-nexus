<?php

namespace Tests\Feature\Jobs;

use App\Jobs\CompressImageJob;
use App\Services\ImageOptimizer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompressImageJobTest extends TestCase
{
    public function test_compress_image_job_logs_swap_size_without_array_key_error(): void
    {
        $storagePath = 'compress-job-'.Str::random(8).'.jpg';
        $fullInput = storage_path('app/public/'.$storagePath);
        $optimizedPath = sys_get_temp_dir().'/optimized-'.Str::random(8).'.jpg';
        file_put_contents($fullInput, 'original');

        $optimizer = $this->mock(ImageOptimizer::class);
        $optimizer->shouldReceive('compress')->once()->with($fullInput)->andReturn($optimizedPath);
        $optimizer->shouldReceive('swap')->once()->with($optimizedPath, $fullInput)
            ->andReturn(['path' => $fullInput, 'size' => 2048]);

        Log::spy();

        try {
            (new CompressImageJob($storagePath))->handle($optimizer);

            Log::shouldHaveReceived('info')->once()->withArgs(
                fn (string $message, array $context): bool => $message === '[CompressImage] done.'
                    && ($context['final_size_bytes'] ?? null) === 2048
            );
        } finally {
            if (is_file($fullInput)) {
                unlink($fullInput);
            }
        }
    }
}
