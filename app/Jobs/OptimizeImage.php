<?php

namespace App\Jobs;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\LaravelImageOptimizer\Facades\ImageOptimizer;

class OptimizeImage extends OptimizeMedia
{
    protected function optimizationType(): string
    {
        return 'image';
    }

    protected function supports(Media $media): bool
    {
        return $media->isImage();
    }

    protected function optimizeFile(string $relativePath, string $tempRelativePath): void
    {
        $disk = Storage::disk($this->media->disk);
        $source = $disk->readStream($relativePath);

        if (! is_resource($source)) {
            throw new RuntimeException("Unable to read media file: {$relativePath}");
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'media-opt-');

        if ($temporaryPath === false) {
            fclose($source);

            throw new RuntimeException('Unable to create a temporary image file.');
        }

        $extension = pathinfo($relativePath, PATHINFO_EXTENSION);
        $localPath = $temporaryPath;

        try {
            if ($extension !== '') {
                $localPath = "{$temporaryPath}.{$extension}";

                if (! rename($temporaryPath, $localPath)) {
                    throw new RuntimeException('Unable to prepare a temporary image file.');
                }
            }

            $destination = fopen($localPath, 'wb');

            if (! is_resource($destination)) {
                throw new RuntimeException('Unable to open the temporary image file.');
            }

            try {
                if (stream_copy_to_stream($source, $destination) === false) {
                    throw new RuntimeException("Unable to copy media file: {$relativePath}");
                }
            } finally {
                fclose($source);
                fclose($destination);
            }

            ImageOptimizer::optimize($localPath);

            $optimizedImage = fopen($localPath, 'rb');

            if (! is_resource($optimizedImage)) {
                throw new RuntimeException('Unable to read the optimized image.');
            }

            try {
                if (! $disk->writeStream($tempRelativePath, $optimizedImage)) {
                    throw new RuntimeException("Unable to write optimized media file: {$tempRelativePath}");
                }
            } finally {
                fclose($optimizedImage);
            }
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }

            if (file_exists($localPath)) {
                unlink($localPath);
            }

            if ($localPath !== $temporaryPath && file_exists($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }

    protected function temporaryExtension(string $relativePath): string
    {
        return pathinfo($relativePath, PATHINFO_EXTENSION);
    }
}
