<?php

namespace Tests\Unit\Jobs;

use App\Jobs\CompressImageJob;
use App\Services\ImageOptimizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * @covers \App\Jobs\CompressImageJob
 */
class CompressImageJobTest extends TestCase
{
    public function test_job_implements_should_queue(): void
    {
        $job = new CompressImageJob('test/path/image.jpg');

        $this->assertTrue($job instanceof ShouldQueue);
        $this->assertEquals('test/path/image.jpg', $job->storagePath);
    }

    public function test_job_skips_when_storage_file_missing(): void
    {
        Bus::fake([CompressImageJob::class]);
        Queue::fake();

        $job = new CompressImageJob('nonexistent/path/missing.jpg');
        $job->handle(app(ImageOptimizer::class));

        // Should not throw, just log warning — dispatch itself is separate from handle
        $this->expectNotToPerformAssertions();
    }

    public function test_job_swaps_optimized_image_and_reads_size_key(): void
    {
        $relativePath = 'test-compress/sample-'.uniqid().'.jpg';
        $fullInput = storage_path('app/public/'.$relativePath);
        $dir = dirname($fullInput);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($fullInput, 'original-image-bytes');
        $optimizedPath = tempnam(sys_get_temp_dir(), 'opt_job_');
        file_put_contents($optimizedPath, 'optimized-bytes');

        try {
            $optimizer = $this->createMock(ImageOptimizer::class);
            $optimizer->expects($this->once())
                ->method('compress')
                ->with($fullInput)
                ->willReturn($optimizedPath);
            $optimizer->expects($this->once())
                ->method('swap')
                ->with($optimizedPath, $fullInput)
                ->willReturn([
                    'path' => $fullInput,
                    'size' => 15,
                ]);

            Log::shouldReceive('info')
                ->once()
                ->with('[CompressImage] done.', [
                    'storage_path' => $relativePath,
                    'final_size_bytes' => 15,
                ]);

            $job = new CompressImageJob($relativePath);
            $job->handle($optimizer);
        } finally {
            @unlink($fullInput);
            @unlink($optimizedPath);
            @rmdir($dir);
        }
    }
}
