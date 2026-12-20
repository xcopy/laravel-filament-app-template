<?php

namespace App\Jobs;

use App\Models\Media;
use Mostafaznv\PdfOptimizer\Enums\PdfSettings;
use Mostafaznv\PdfOptimizer\Laravel\Facade\PdfOptimizer;
use RuntimeException;

class OptimizePdf extends OptimizeMedia
{
    protected function optimizationType(): string
    {
        return 'pdf';
    }

    protected function supports(Media $media): bool
    {
        return $media->isPdf();
    }

    protected function optimizeFile(string $relativePath, string $tempRelativePath): void
    {
        $result = PdfOptimizer::fromDisk($this->media->disk)
            ->open($relativePath)
            ->toDisk($this->media->disk)
            ->settings(PdfSettings::EBOOK)
            // limit the Ghostscript memory buffer (in bytes, ~100 MB) and speed up processing
            ->setExtraOptions([
                '-dBufferSpace=100000000',
                '-dMaxBitmap=100000000',
                '-dNumRenderingThreads=2',
            ])
            ->setTimeout(80) // should be less than worker's timeout
            ->optimize($tempRelativePath);

        if (! $result->status) {
            throw new RuntimeException("PdfOptimizer error: {$result->message}");
        }
    }

    protected function temporaryExtension(string $relativePath): string
    {
        return 'pdf';
    }
}
