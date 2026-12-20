<?php

namespace App\Listeners;

use App\Jobs\OptimizeMedia;
use App\Models\Media;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use LogicException;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class DispatchMediaOptimization implements ShouldHandleEventsAfterCommit
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        if (! $event->media instanceof Media) {
            throw new LogicException(sprintf(
                'The media-added event must use the [%s] model.',
                Media::class,
            ));
        }

        OptimizeMedia::dispatchFor($event->media);
    }
}
