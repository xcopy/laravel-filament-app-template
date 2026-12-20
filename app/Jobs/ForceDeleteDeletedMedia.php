<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Models\Media;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Number;

class ForceDeleteDeletedMedia implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $deletedFiles = 0;
        $totalSizeBytes = 0;

        Media::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(5))
            ->chunkById(100, function (Collection $media) use (&$deletedFiles, &$totalSizeBytes) {
                foreach ($media as $item) {
                    try {
                        $size = $item->size;

                        if ($item->forceDelete()) {
                            $deletedFiles++;
                            $totalSizeBytes += $size;
                        }
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
            });

        if ($deletedFiles === 0) {
            return;
        }

        Notification::make()
            ->title(__('Deleted media cleanup completed'))
            ->body(__('Force-deleted :count media files, totaling :size.', [
                'count' => Number::format($deletedFiles),
                'size' => Number::fileSize($totalSizeBytes, precision: 2),
            ]))
            ->sendToDatabase(User::role(Role::SuperAdmin)->get());
    }
}
