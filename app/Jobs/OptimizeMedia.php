<?php

namespace App\Jobs;

use App\Models\Media;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

abstract class OptimizeMedia implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 90; // Laravel Cloud's limit

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Media $media) {}

    public static function dispatchFor(Media $media, bool $sync = false): void
    {
        /** @var class-string<static>|null $dispatchable */
        $dispatchable = match (true) {
            $media->isPdf() => OptimizePdf::class,
            $media->isImage() => OptimizeImage::class,
            default => null
        };

        if ($dispatchable !== null) {
            call_user_func([$dispatchable, $sync ? 'dispatchSync' : 'dispatch'], $media);
        }
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping("media-opt-{$this->media->id}"))
                ->expireAfter(120)
                ->dontRelease(),
        ];
    }

    public function handle(): void
    {
        $this->media->refresh();

        if (! $this->supports($this->media) || $this->media->isOptimized()) {
            return;
        }

        $startedAt = $this->media->getOptimizingAt();

        if ($startedAt && Carbon::parse($startedAt)->addMinutes(10)->isFuture()) {
            return;
        }

        $attempts = $this->media->getOptimizationAttempts() + 1;

        $this->media->setCustomProperty('optimization_attempts', $attempts);
        $this->media->setCustomProperty('optimizing_at', now()->toIso8601String());
        $this->media->saveQuietly();

        $disk = Storage::disk($this->media->disk);
        $relativePath = $this->media->getPathRelativeToRoot();

        if (! $disk->exists($relativePath)) {
            $this->media->forgetCustomProperty('optimizing_at');
            $this->media->saveQuietly();

            return;
        }

        $originalSize = $this->media->size;
        $tempRelativePath = $this->temporaryPath($relativePath);

        try {
            $this->optimizeFile($relativePath, $tempRelativePath);

            if (! $disk->exists($tempRelativePath)) {
                throw new RuntimeException('Media optimizer did not create an output file.');
            }

            $compressedSize = $disk->size($tempRelativePath);

            if ($compressedSize > 0 && $compressedSize < $originalSize) {
                $disk->delete($relativePath);
                $disk->move($tempRelativePath, $relativePath);
                $this->media->size = $compressedSize;
            } else {
                $disk->delete($tempRelativePath);
            }

            $this->media->setCustomProperty('optimized', true);
            $this->media->saveQuietly();
        } catch (Throwable $exception) {
            if ($disk->exists($tempRelativePath)) {
                $disk->delete($tempRelativePath);
            }

            throw $exception;
        } finally {
            $this->media->forgetCustomProperty('optimizing_at');
            $this->media->saveQuietly();
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error("Job failed for Media ID {$this->media->id}: " . $exception?->getMessage());
    }

    abstract protected function optimizationType(): string;

    abstract protected function supports(Media $media): bool;

    abstract protected function optimizeFile(string $relativePath, string $tempRelativePath): void;

    abstract protected function temporaryExtension(string $relativePath): string;

    protected function temporaryPath(string $relativePath): string
    {
        $info = pathinfo($relativePath);
        $directory = $info['dirname'] === '.' ? '' : $info['dirname'] . '/';
        $extension = $this->temporaryExtension($relativePath);

        return $directory . $info['filename'] . '_opt_' . uniqid() . ($extension === '' ? '' : ".{$extension}");
    }
}
